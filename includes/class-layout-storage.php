<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/class-sql-diagnostic.php';

/** A lost connection must abort the transaction, never retry a write in autocommit. */
class Sage_Experimental_Transaction_DB extends wpdb {
    private array $sage_expected_queries = [];
    private bool $sage_query_rejected = false;
    private array $sage_rejection_diagnostic = [];
    public function query($query) {
        $outer = $this->sage_expected_queries === [];
        $this->sage_expected_queries[] = is_string($query) ? $this->remove_placeholder_escape($query) : null;
        if ($outer) add_filter('query', [$this, 'guard_transaction_query'], PHP_INT_MAX);
        try { return parent::query($query); }
        finally {
            array_pop($this->sage_expected_queries);
            if ($outer) remove_filter('query', [$this, 'guard_transaction_query'], PHP_INT_MAX);
        }
    }
    /** Observers run normally; a changed statement never reaches this transaction. */
    public function guard_transaction_query($query) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- Bounded 16-frame connection-isolation guard; arguments are excluded and no stack is logged.
        foreach (debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT | DEBUG_BACKTRACE_IGNORE_ARGS, 16) as $frame) {
            if (($frame['function'] ?? '') === 'query' && ($frame['object'] ?? null) instanceof wpdb) {
                if ($frame['object'] !== $this) return $query;
                break;
            }
        }
        if ($this->sage_expected_queries !== [] && $query === end($this->sage_expected_queries)) return $query;
        $expected=end($this->sage_expected_queries);
        // Hosting instrumentation can append inert SQL comments. Restore only the
        // exact expected command; a rewritten statement still fails closed.
        $original = Sage_Builder_SQL_Diagnostic::original_if_inert_comment_suffix($expected, $query);
        if ($original !== null) return $original;
        $this->sage_rejection_diagnostic=Sage_Builder_SQL_Diagnostic::comparison($expected,$query);
        $this->sage_query_rejected = true;
        return ''; // wpdb::query stops before executing an empty filtered query.
    }
    public function rejected_query(): bool { return $this->sage_query_rejected; }
    public function rejection_diagnostic(): array { return $this->sage_rejection_diagnostic; }

    public function check_connection($allow_bail = true) { return false; }
    public function close() {
        remove_filter('query', [$this,'remove_placeholder_escape'], 0);
        return parent::close();
    }
}

final class Sage_Builder_Layout_Storage {
    const REVISION_META = '_sage_builder_layout_revision';
    private $db;
    private $connect;
    private bool $sql_interference = false;
    private array $sql_diagnostic = [];

    public function __construct($db = null, $connect = null) {
        $this->db = $db ?: $GLOBALS['wpdb'];
        $this->connect = $connect ?: static fn() => new Sage_Experimental_Transaction_DB(DB_USER, DB_PASSWORD, DB_NAME, DB_HOST);
    }

    public static function valid_revision($revision) {
        return is_string($revision) && preg_match('/^(?:0|[a-f0-9]{32})$/D', $revision);
    }

    public function read($post_id) {
        return $this->read_rows($this->db, $post_id);
    }

    public function history($post_id) {
        $table = $this->db->postmeta;
        if (!is_int($post_id) || $post_id < 1 || !preg_match('/^[a-zA-Z0-9_]+$/D', $table)) return [];
        return (array)$this->db->get_results($this->db->prepare(
            "SELECT meta_id, meta_value FROM `$table` WHERE post_id = %d AND BINARY meta_key = %s ORDER BY meta_id DESC",
            $post_id, Sage_Page_Builder_Free_Alpha::BACKUP_META), ARRAY_A);
    }

    public static function history_policy() {
        $saved = get_option('_sage_builder_history_policy_v1', []);
        return ['page_size'=>is_array($saved) && in_array($saved['page_size'] ?? null, [10,20,50], true) ? $saved['page_size'] : 20,
            'retain_recent'=>is_array($saved) && is_int($saved['retain_recent'] ?? null) && $saved['retain_recent'] >= 0 && $saved['retain_recent'] <= 10000 ? $saved['retain_recent'] : 20,
            'cleanup'=>'disabled'];
    }

    /** List only bounded headers. Full snapshot JSON is fetched by read_history(). */
    public function history_page($post_id, $page = 1, $size = 20) {
        $table = $this->db->postmeta;
        if (!is_int($post_id) || $post_id < 1 || !preg_match('/^[a-zA-Z0-9_]+$/D', $table))
            return ['rows'=>[], 'total'=>0, 'page'=>1, 'pages'=>1, 'page_size'=>20];
        $size = in_array($size, [10,20,50], true) ? $size : 20;
        $total = (int)$this->db->get_var($this->db->prepare(
            "SELECT COUNT(*) FROM `$table` WHERE post_id = %d AND BINARY meta_key = %s", $post_id, Sage_Page_Builder_Free_Alpha::BACKUP_META));
        $pages = max(1, (int)ceil($total / $size)); $page = min($pages, max(1, (int)$page));
        $rows = (array)$this->db->get_results($this->db->prepare(
            "SELECT meta_id, LEFT(meta_value,64) AS history_header, OCTET_LENGTH(meta_value) AS stored_bytes FROM `$table` WHERE post_id = %d AND BINARY meta_key = %s ORDER BY meta_id DESC LIMIT %d OFFSET %d",
            $post_id, Sage_Page_Builder_Free_Alpha::BACKUP_META, $size, ($page - 1) * $size), ARRAY_A);
        foreach ($rows as &$row) {
            $row['created'] = preg_match('/s:7:"created";s:19:"([0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2})";/', (string)$row['history_header'], $match) ? $match[1] : '';
            unset($row['history_header']);
        }
        unset($row);
        return ['rows'=>$rows, 'total'=>$total, 'page'=>$page, 'pages'=>$pages, 'page_size'=>$size];
    }

    /** Avoid WordPress loading every history JSON for an ordinary Sage meta read.
     * Scoped to the selected page in the dedicated editor/save handlers. Other
     * metadata, frontend requests and explicit full-history API reads keep their API.
     */
    public static function editor_metadata($check, $post_id, $key, $single) {
        if ($check !== null || !is_admin() || !in_array($key, [Sage_Page_Builder_Free_Alpha::META, self::REVISION_META, Sage_Page_Builder_Free_Alpha::BACKUP_META], true)) return $check;
        // The filter provides editor-only metadata. Require access to the target post
        // even though these request parameters are used exclusively for read routing.
        if (!current_user_can('edit_post', $post_id)) return $check;
        // Read-only optimization; authorization and nonce checks for writes are
        // performed in their dedicated admin-post handlers, never in this filter.
        // Inspect only scalar, unslashed and validated navigation/form inputs.
        $target = null;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET navigation is read-only.
        $raw_page = isset($_GET['page']) && is_string($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        if ($raw_page === 'sage-page-builder') {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only page selection.
            $target = isset($_GET['edit']) && is_string($_GET['edit']) ? sanitize_text_field(wp_unslash($_GET['edit'])) : null;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Read-only route detection; write handlers verify a separate nonce.
        $raw_action = isset($_POST['action']) && is_string($_POST['action']) ? sanitize_key(wp_unslash($_POST['action'])) : '';
        if (str_starts_with($raw_action, 'sage_builder_')) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Read-only route detection; write handlers verify a separate nonce.
            $target = isset($_POST['sage_page_id']) && is_string($_POST['sage_page_id']) ? sanitize_text_field(wp_unslash($_POST['sage_page_id'])) : null;
        }
        if ((!is_string($target) && !is_int($target)) || !preg_match('/^[1-9][0-9]*$/D', (string)$target) || (int)$target !== (int)$post_id) return $check;
        global $wpdb;
        $table = $wpdb->postmeta;
        if (!preg_match('/^[a-zA-Z0-9_]+$/D', $table)) return $check;
        // Only the WordPress-owned postmeta identifier is interpolated. Its
        // characters are allowlisted above; values are parameterized.
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- WordPress-owned table name is allowlisted; fresh ordered values are essential to transactional readback; use no persistent cache.
        $values = $wpdb->get_col($wpdb->prepare("SELECT meta_value FROM `$table` WHERE post_id = %d AND BINARY meta_key = %s ORDER BY meta_id", $post_id, $key));
        if (!$values) return $single ? '' : [];
        return $single ? maybe_unserialize($values[0]) : array_map('maybe_unserialize', $values);
    }

    public function read_history($post_id, $backup_id) {
        return $this->history_row($this->db, $post_id, $backup_id);
    }

    private function history_row($db, $post_id, $backup_id, $lock = false) {
        $table = $this->db->postmeta;
        if (!is_int($post_id) || $post_id < 1 || !is_int($backup_id) || $backup_id < 1 || !preg_match('/^[a-zA-Z0-9_]+$/D', $table))
            return new WP_Error('history_invalid', 'Identificação do histórico inválida.');
        $row = $db->get_row($db->prepare(
            "SELECT meta_id, meta_value FROM `$table` WHERE meta_id = %d AND post_id = %d AND BINARY meta_key = %s".($lock ? ' FOR UPDATE' : ''),
            $backup_id, $post_id, Sage_Page_Builder_Free_Alpha::BACKUP_META), ARRAY_A);
        if (!is_array($row) || !is_string($row['meta_value'] ?? null)) return new WP_Error('history_missing', 'Versão do histórico não encontrada nesta página.');
        return ['meta_id'=>(int)$row['meta_id'], 'serialized'=>$row['meta_value']];
    }

    private function read_rows($db, $post_id, $lock = false) {
        $table = $this->db->postmeta;
        if (!is_int($post_id) || $post_id < 1 || !preg_match('/^[a-zA-Z0-9_]+$/D', $table))
            return new WP_Error('layout_storage', 'Invalid storage target.');
        $sql = "SELECT meta_id, meta_key, meta_value FROM `$table` WHERE post_id = %d AND BINARY meta_key IN (%s,%s) ORDER BY meta_id";
        if ($lock) $sql .= ' FOR UPDATE';
        $rows = $db->get_results($db->prepare($sql,$post_id,Sage_Page_Builder_Free_Alpha::META,self::REVISION_META),ARRAY_A);
        $by_key = [];
        foreach ((array)$rows as $row) {
            if (isset($by_key[$row['meta_key']])) return new WP_Error('layout_storage', 'Duplicate metadata.');
            $by_key[$row['meta_key']] = $row;
        }
        $layout = $by_key[Sage_Page_Builder_Free_Alpha::META] ?? null;
        $revision = $by_key[self::REVISION_META] ?? null;
        if (!$layout || !self::valid_revision($revision['meta_value'] ?? '0')
            || ($revision && $revision['meta_value'] === '0'))
            return new WP_Error('layout_storage', 'Layout or revision is unreadable.');
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Reads one post ID with fixed layout/revision keys; preserve transactional consistency.
        return ['meta_id'=>(int)$layout['meta_id'],'meta_value'=>$layout['meta_value'],
            'revision'=>$revision['meta_value'] ?? '0','revision_id'=>(int)($revision['meta_id'] ?? 0)];
    }

    private function verify_backup($db, $post_id, $backup_id, $serialized) {
        $table = $this->db->postmeta;
        $raw = $db->get_var($db->prepare("SELECT meta_value FROM `$table` WHERE meta_id = %d AND post_id = %d AND BINARY meta_key = %s",
            $backup_id,$post_id,Sage_Page_Builder_Free_Alpha::BACKUP_META));
        return is_string($raw) && $raw === $serialized;
    }

    public function commit($post_id,$expected,$encoded,$restore_source = null) {
        $this->sql_interference = false;
        $this->sql_diagnostic = [];
        $result = $this->commit_internal($post_id,$expected,$encoded,$restore_source);
        return $this->sql_interference
            ? new WP_Error('layout_sql_interference', 'Outro componente alterou uma consulta de salvamento. O resultado não foi confirmado; recarregue o editor e revise a integração antes de repetir.', ['status'=>503,'sql_diagnostic'=>$this->sql_diagnostic])
            : $result;
    }

    private function commit_internal($post_id,$expected,$encoded,$restore_source = null) {
        if ($restore_source !== null && (!is_array($restore_source) || array_keys($restore_source) !== ['meta_id','serialized']
            || !is_int($restore_source['meta_id']) || $restore_source['meta_id'] < 1 || !is_string($restore_source['serialized'])
            || strlen($restore_source['serialized']) > 2097152)) return new WP_Error('history_invalid', 'Invalid restore source.');
        if (!is_array($expected) || !isset($expected['meta_id'],$expected['meta_value'],$expected['revision'],$expected['revision_id'])
            || !is_string($encoded) || strlen($encoded)>1048576)
            return new WP_Error('layout_invalid','Invalid save.');
        $current = $this->read($post_id);
        if (is_wp_error($current)) return $current;
        if ($current !== $expected) return new WP_Error('layout_conflict','The layout revision changed.');
        if ($encoded === $expected['meta_value']) return true;

        $table = $this->db->postmeta;
        if (get_class($this->db) !== 'wpdb')
            return new WP_Error('layout_storage_driver','O adaptador de banco ativo não é suportado pelo gravador transacional. Nenhuma alteração realizada.', ['status'=>503]);
        $layout_key = Sage_Page_Builder_Free_Alpha::META;
        $backup_key = Sage_Page_Builder_Free_Alpha::BACKUP_META;
        $previous = $expected['meta_value'];
        $backup = ['created'=>current_time('mysql'),'hash'=>hash('sha256',$previous),'data'=>$previous,'revision'=>$expected['revision']];
        if (sanitize_meta($backup_key,$backup,'post',get_object_subtype('post',$post_id)) !== $backup
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Intentional WordPress core metadata hook for standard interoperability.
            || apply_filters('add_post_metadata',null,$post_id,$backup_key,$backup,false) !== null)
            return new WP_Error('layout_backup','Another component changed or intercepted the backup.');
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Intentional WordPress core metadata hook for standard interoperability.
        if (apply_filters('update_post_metadata',null,$post_id,$layout_key,$encoded,$previous) !== null)
            return new WP_Error('layout_write','Another component intercepted the save.');

        // Hooks run on the regular WordPress connection, outside our dedicated transaction.
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Intentional WordPress core metadata hook for standard interoperability.
        do_action('add_post_meta',$post_id,$backup_key,$backup);
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Intentional WordPress core metadata hook for standard interoperability.
        do_action('update_post_meta',$expected['meta_id'],$post_id,$layout_key,$encoded);
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Intentional WordPress core metadata hook for standard interoperability.
        do_action('update_postmeta',$expected['meta_id'],$post_id,$layout_key,$encoded);

        $tx = ($this->connect)();
        $tx->suppress_errors(true);
        $new_revision = bin2hex(random_bytes(16));
        $serialized = maybe_serialize($backup);
        if ($tx->query('START TRANSACTION') === false) {
            $this->sql_interference = $tx instanceof Sage_Experimental_Transaction_DB && $tx->rejected_query();
            if($this->sql_interference)$this->sql_diagnostic=$tx->rejection_diagnostic();
            $tx->close();
            return new WP_Error('layout_storage','Could not start a transaction.');
        }
        try {
            $locked = $this->read_rows($tx,$post_id,true);
            if (is_wp_error($locked)) return $locked;
            if ($locked !== $expected) return new WP_Error('layout_conflict','The layout revision changed.');
            if ($restore_source !== null) {
                $source = $this->history_row($tx, $post_id, $restore_source['meta_id'], true);
                if (is_wp_error($source)) return $source;
                if (!hash_equals($source['serialized'], $restore_source['serialized']))
                    return new WP_Error('history_conflict','A versão do histórico mudou. Nenhuma restauração realizada.');
            }
            $engine = $tx->get_row($tx->prepare('SHOW TABLE STATUS WHERE Name = %s',$table),ARRAY_A);
            if (strcasecmp($engine['Engine'] ?? '', 'InnoDB') !== 0)
                return new WP_Error('layout_storage','The experiment requires InnoDB.');
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Scoped by meta_id and post_id; compare-and-swap requires exact values.
            $insert = static fn($key,$value) => $tx->insert($table,['post_id'=>$post_id,'meta_key'=>$key,'meta_value'=>$value],['%d','%s','%s']);
            if ($insert($backup_key,$serialized) !== 1) return new WP_Error('layout_backup','Could not create the backup.');
            $backup_id = (int)$tx->insert_id;
            if (!$this->verify_backup($tx,$post_id,$backup_id,$serialized))
                return new WP_Error('layout_backup','Could not verify the backup.');

            $update = static fn($id,$key,$from,$to) => $tx->query($tx->prepare(
                "UPDATE `$table` SET meta_value = %s WHERE meta_id = %d AND post_id = %d AND BINARY meta_key = %s AND BINARY meta_value = %s",
                $to,$id,$post_id,$key,$from));
            $changed = $update($expected['meta_id'],$layout_key,$previous,$encoded);
            if ($changed !== 1) return new WP_Error($changed === 0 ? 'layout_conflict' : 'layout_write','Conditional write failed.');
            $advanced = $expected['revision_id']
                ? $update($expected['revision_id'],self::REVISION_META,$expected['revision'],$new_revision)
                : $insert(self::REVISION_META,$new_revision);
            if ($advanced !== 1) return new WP_Error('layout_write','Could not advance the revision.');
            // Even on a failed acknowledgement, the unique new revision can prove the commit.
            $tx->query('COMMIT');
        } finally {
            // Harmless after a confirmed commit. Rolls back on any early exit or uncertain acknowledgement.
            $tx->query('ROLLBACK');
            $this->sql_interference = $tx instanceof Sage_Experimental_Transaction_DB && $tx->rejected_query();
            if($this->sql_interference)$this->sql_diagnostic=$tx->rejection_diagnostic();
            $tx->close();
        }

        wp_cache_delete($post_id,'post_meta');
        $actual = $this->read($post_id);
        if (is_wp_error($actual) || $actual['meta_id'] !== $expected['meta_id'] || $actual['revision'] !== $new_revision
            || $actual['meta_value'] !== $encoded || !$this->verify_backup($this->db,$post_id,$backup_id,$serialized))
            return new WP_Error('layout_readback','Commit could not be verified; reload before retrying.');

        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Intentional WordPress core metadata hook for standard interoperability.
        do_action('added_post_meta',$backup_id,$post_id,$backup_key,$backup);
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Intentional WordPress core metadata hook for standard interoperability.
        do_action('updated_post_meta',$expected['meta_id'],$post_id,$layout_key,$encoded);
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Intentional WordPress core metadata hook for standard interoperability.
        do_action('updated_postmeta',$expected['meta_id'],$post_id,$layout_key,$encoded);
        $after_hooks = $this->read($post_id);
        if ($after_hooks !== $actual || !$this->verify_backup($this->db,$post_id,$backup_id,$serialized))
            return new WP_Error('layout_readback','A post-write hook changed the verified result.');
        return true;
    }
}
