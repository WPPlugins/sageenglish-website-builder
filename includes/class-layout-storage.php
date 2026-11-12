<?php
if (!defined('ABSPATH')) exit;

/** A lost connection must abort the transaction, never retry a write in autocommit. */
class Sage_Experimental_Transaction_DB extends wpdb {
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

    private function has_custom_sql_filters() {
        $groups = $GLOBALS['wp_filter']['query']->callbacks ?? [];
        foreach ($groups as $group) {
            foreach ($group as $entry) {
                $callback = $entry['function'];
                // Allow only the explicitly identified Gutenberg query callbacks.
                // Their SQL-comment queries do not target the Sage layout metadata.
                if (is_string($callback) && in_array($callback, [
                    'gutenberg_filter_comment_count_query_exclude_block_comments_7_2',
                    'gutenberg_exclude_internal_comment_types_from_lastcommentmodified_7_2',
                ], true)) continue;

                // WordPress.com Atomic hosting adds an SQL diagnostic COMMENT.
                // Reflection restricts the exception to its known source and lines;
                // arbitrary Closures remain blocked. No filter is removed or disabled.
                if ($callback instanceof Closure) {
                    try {
                        $where = new ReflectionFunction($callback);
                        $file = str_replace('\\', '/', (string) $where->getFileName());
                        if ($file === '/wordpress/mu-plugins/atomic-platform.php'
                            && $where->getStartLine() === 733
                            && $where->getEndLine() === 752)
                            continue;
                    } catch (ReflectionException $e) {
                        // Unknown callbacks must fail closed.
                    }
                }

                // wpdb::prepare adds the core callback to unescape placeholders.
                if (!is_array($callback) || !isset($callback[0], $callback[1])
                    || !is_object($callback[0]) || $callback[1] !== 'remove_placeholder_escape'
                    || (get_class($callback[0]) !== 'wpdb' && !($callback[0] instanceof Sage_Experimental_Transaction_DB)))
                    return true;
            }
        }
        return false;
    }

    public function commit($post_id,$expected,$encoded) {
        if (!is_array($expected) || !isset($expected['meta_id'],$expected['meta_value'],$expected['revision'],$expected['revision_id'])
            || !is_string($encoded) || strlen($encoded)>1048576)
            return new WP_Error('layout_invalid','Invalid save.');
        $current = $this->read($post_id);
        if (is_wp_error($current)) return $current;
        if ($current !== $expected) return new WP_Error('layout_conflict','The layout revision changed.');
        if ($encoded === $expected['meta_value']) return true;

        $table = $this->db->postmeta;
        if (get_class($this->db) !== 'wpdb' || $this->has_custom_sql_filters())
            return new WP_Error('layout_storage','The experiment requires an unmodified WordPress database connection.');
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
        if ($this->has_custom_sql_filters()) {
            $tx->close();
            return new WP_Error('layout_storage','A SQL filter can interfere with the transaction.');
        }
        $new_revision = bin2hex(random_bytes(16));
        $serialized = maybe_serialize($backup);
        if ($tx->query('START TRANSACTION') === false) {
            $tx->close();
            return new WP_Error('layout_storage','Could not start a transaction.');
        }
        try {
            $locked = $this->read_rows($tx,$post_id,true);
            if (is_wp_error($locked)) return $locked;
            if ($locked !== $expected) return new WP_Error('layout_conflict','The layout revision changed.');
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
