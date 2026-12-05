<?php
/**
 * Plugin Name: Sage Page Builder
 * Description: Visual page builder with responsive editing and 37 Free widgets, including Sidebar Drawer.
 * Version: 0.5.0.110
 * Author: sageenglish
 * Requires at least: 7.1.4
 * Requires PHP: 8.2
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Domain Path: /languages
 * Text Domain: sageenglish-website-builder
 */
if (!defined('ABSPATH')) exit;
// Refuse duplicate editions before loading shared classes. Never deactivate another
// plugin or change layout data. An unsupported duplicate setup fails with a notice.
if ((static function (): bool {
    $self = plugin_basename(__FILE__);
    $conflict = class_exists('Sage_Page_Builder_Free_Alpha', false);
    foreach ((array) get_option('active_plugins', []) as $active) {
        if (is_string($active) && $active !== $self && basename($active) === 'sage-page-builder.php') { $conflict = true; break; }
    }
    if (!$conflict) return false;
    $message = 'Outra cópia do Sage Free está ativa. Desative a cópia conflitante antes de ativar esta. / Another Sage Free copy is active. Deactivate the conflicting copy before activating this one.';
    register_activation_hook(__FILE__, static function () use ($message): void {
        wp_die(esc_html($message), 'Sage Page Builder', ['back_link'=>true]);
    });
    add_action('admin_notices', static function () use ($message): void {
        if (current_user_can('activate_plugins')) echo '<div class="notice notice-error"><p>'.esc_html($message).'</p></div>';
    });
    return true;
})()) return;

require_once __DIR__.'/includes/localization.php';
\Sage\Free\I18n\Catalog::register(__FILE__);
require_once __DIR__.'/includes/sidebar-drawer.php';
require_once __DIR__.'/includes/class-free-code-widgets.php';
require_once __DIR__.'/includes/class-responsive-engine.php';
require_once __DIR__.'/includes/class-container-engine.php';
require_once __DIR__.'/includes/class-global-styles.php';
require_once __DIR__.'/includes/class-extension-registry.php';
require_once __DIR__.'/includes/class-editor-resources.php';
require_once __DIR__.'/includes/class-layout-storage.php';
require_once __DIR__.'/includes/class-widget-provider.php';
require_once __DIR__.'/includes/class-gutenberg-widget-attrs.php';
require_once __DIR__.'/includes/class-mixed-layout-projector.php';
require_once __DIR__.'/includes/class-history-layout-validator.php';
require_once __DIR__.'/includes/class-accordion-operations.php';
add_action('init', array(Sage_Builder_Extension_Registry::instance(), 'initialize'), 5);
// Beta RC3: do not activate alongside another Sage Page Builder edition.
register_activation_hook(__FILE__, function () {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    // Detect the full edition even when its plugin directory was renamed.
    // Prevent colliding hooks, shortcodes and layout storage between editions.
    $main_is_active = is_plugin_active('sage-page-builder/sage-page-builder.php');
    foreach ((array) get_option('active_plugins', []) as $plugin_file) {
        if ($plugin_file === plugin_basename(__FILE__)) continue;
        if (basename((string) $plugin_file) !== 'sage-page-builder.php') continue;
        if (strpos((string) $plugin_file, 'sage-page-builder-free/') === 0 || strpos((string) $plugin_file, 'sage-page-builder-free/') === 0 || strpos((string) $plugin_file, 'sage-page-builder-free-alpha/') === 0) continue;
        $main_is_active = true;
        break;
    }
    if ($main_is_active || class_exists('Sage_Page_Builder', false)) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die('Outra edição do Sage Page Builder está ativa. O Sage Free não pode ser ativado junto com a edição completa. Use um WordPress de testes independente.');
    }
});


if (!class_exists('Sage_Page_Builder_Free_Alpha', false)) {
class Sage_Page_Builder_Free_Alpha {
    // Versão única para cabeçalho do plugin e interface do editor.
    const VERSION = '0.5.0.110';
    private $rendering_pages = [];
    private $last_save_error = null;
    private $last_saved_raw = null;
    private $active_render_post_id = 0;
    const META = '_sage_builder_layout';
    const BACKUP_META = '_sage_builder_history_165';
    const PAGE_INDEX_OPTION = 'sage_builder_free_page_index_v1';
    // Server-side Free allowlist. Never trust the widget palette or import UI.
    // Legacy Pro blocks may still be rendered from pre-existing data, but cannot
    // be introduced through Free saves, backups or imports.
    const FREE_WIDGETS = ['heading','text','button','image','gallery','divider','spacer','columns','grid','video','audio','iconbox','iconlist','socialicons','sidebar_drawer','starrating','imagecompare','simpletable','blockquote','breadcrumbs','sitelogo','locationmap','businesshours','contactcard','backtotop','sectionanchor','eventcard','printpage','sectionindex','simplefaq','noticebox','teamprofile','simplesteps','filedownload','codesnippet','free_custom_html','free_shortcode','shared_component'];

    public function __construct() {
        add_action('admin_menu', [$this, 'menu']);
        add_filter('sage_builder_validate_fragment',[$this,'validate_design_fragment'],10,2);
        add_filter('sage_builder_render_fragment',[$this,'render_design_fragment'],10,3);
        // Keep the page index current without scanning postmeta on every listing.
        add_action('added_post_meta', [$this, 'sync_page_index'], 10, 4);
        add_action('updated_post_meta', [$this, 'sync_page_index'], 10, 4);
        add_action('deleted_post_meta', [$this, 'sync_page_index'], 10, 4);
        add_action('wp_ajax_sage_builder_open_page', [$this, 'open_page_from_editor']);
        add_action('admin_post_sage_builder_create', [$this, 'create_page']);
        add_action('admin_post_sage_builder_save', [$this, 'save_builder_page']);
        add_action('admin_post_sage_builder_export', [$this, 'export_layout']);
        add_action('admin_post_sage_builder_import_preview', [$this, 'import_preview']);
        add_action('admin_post_sage_builder_import_confirm', [$this, 'import_confirm']);
        add_action('admin_post_sage_builder_restore', [$this, 'restore_backup']);
        add_action('admin_post_sage_builder_restore_preview', [$this, 'restore_preview']);
        add_action('admin_post_sage_builder_history_policy', [$this, 'history_policy_save']);
        add_filter('get_post_metadata', [Sage_Builder_Layout_Storage::class, 'editor_metadata'], 10, 4);
        add_action('admin_post_sage_builder_restore_cancel', [$this, 'restore_cancel']);
        // Editor visual exclusivo do menu Sage: não injetar metabox no WordPress/Gutenberg.
        // Salvamento do Sage ocorre exclusivamente pelo formulário dedicado (admin_post).
        add_action('admin_enqueue_scripts', [$this, 'enqueue']);
        add_filter('the_content', [$this, 'render'], 20);
        add_action('init', [$this, 'register_gutenberg_block']);
        add_action('init', [$this, 'register_page_shortcode']);
        add_action('wp_ajax_sage_builder_templates', [$this, 'templates_ajax']);
        add_action('wp_ajax_sage_free_code_preview', [$this, 'code_preview']);
        add_action('wp_ajax_sage_responsive_preview', [$this, 'responsive_preview']);
    }
    /** Read-only rendering through the same provider and asset pipeline as the public page. */
    public function responsive_preview() {
        if (!check_ajax_referer('sage_responsive_preview', 'nonce', false)) wp_send_json_error(['message'=>'Sessão expirada.'],403);
        $id=$this->posted_page_id('post_id');
        if (!$id || get_post_type($id)!=='page' || !current_user_can('edit_post',$id)) wp_send_json_error(['message'=>'Página não autorizada.'],403);
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON is validated by valid_layout and projected against the saved schema below.
        $raw=isset($_POST['layout'])&&is_string($_POST['layout'])?wp_unslash($_POST['layout']):null;
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The mixed-layout projector validates this JSON wire; text sanitization would corrupt it.
        $wire=isset($_POST['wire'])&&is_string($_POST['wire'])?wp_unslash($_POST['wire']):null;
        $existing=get_post_meta($id,self::META,true);
        if (!is_string($raw)||!is_string($wire)||!is_string($existing)||!$this->valid_layout($raw,true)) wp_send_json_error(['message'=>'Layout inválido.'],400);
        try {
            $projected=Sage_Builder_Mixed_Layout_Projector::project($existing,$raw,$wire,self::FREE_WIDGETS,function($item,$nested){
                return $this->valid_layout_item($item,$nested,false)?$this->clean_item($item,(int)$nested):false;
            });
        } catch (\Throwable $error) { $projected=false; }
        if (!is_string($projected)) wp_send_json_error(['message'=>'Um bloco não passou pela validação.'],400);
        if (class_exists('Sage_Pro_Commercial_Gate',false) && Sage_Pro_Commercial_Gate::changes_pro($existing,$projected) && !Sage_Pro_Commercial_Gate::authorized()) wp_send_json_error(['message'=>'A edição Pro exige licença autorizada.'],403);
        global $wp_query,$post,$wp_styles,$wp_scripts;
        $previous_query=$wp_query;$previous_post=$post;$previous_styles=wp_styles();$previous_scripts=wp_scripts();
        $override=static function($value,$object_id,$key)use($id,$projected){return (int)$object_id===$id&&$key===self::META?[$projected]:$value;};
        add_filter('get_post_metadata',$override,99,3);
        $wp_styles=clone $previous_styles;$wp_styles->queue=[];$wp_styles->done=[];$wp_styles->to_do=[];
        $wp_scripts=clone $previous_scripts;$wp_scripts->queue=[];$wp_scripts->done=[];$wp_scripts->to_do=[];
        $level=ob_get_level();$document=null;
        try {
            $wp_query=new WP_Query(['page_id'=>$id,'post_status'=>'any']);$post=get_post($id);
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress asset pipeline, not a custom hook.
            do_action('wp_enqueue_scripts');self::enqueue_front_assets();
            $html=$this->render_layout($id);
            ob_start();wp_print_styles();wp_print_head_scripts();$head=ob_get_clean();
            ob_start();wp_print_footer_scripts();$scripts=ob_get_clean();
            $document='<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><base href="'.esc_url(home_url('/')).'">'.$head.'</head><body class="'.esc_attr(implode(' ',get_body_class())).'">'.$html.$scripts.'</body></html>';
        } finally {
            while(ob_get_level()>$level)ob_end_clean();
            remove_filter('get_post_metadata',$override,99);
            $wp_query=$previous_query;$post=$previous_post;$wp_styles=$previous_styles;$wp_scripts=$previous_scripts;
        }
        wp_send_json_success(['html'=>$document]);
    }
    public function code_preview() {
        if (!check_ajax_referer('sage_free_code_preview', 'nonce', false)) wp_send_json_error(['message'=>'Sessão expirada.'],403);
        $id=$this->posted_page_id('post_id');
        if (!$id || get_post_type($id)!=='page' || !current_user_can('edit_post',$id)) wp_send_json_error(['message'=>'Página não autorizada.'],403);
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Shortcode preview uses the authorized native renderer; preserve the original shortcode text.
        $raw=isset($_POST['value']) && is_string($_POST['value']) ? wp_unslash($_POST['value']) : null;
        if (!is_string($raw) || strlen($raw)>100000) wp_send_json_error(['message'=>'Código inválido ou muito grande.'],400);
        $previous=$GLOBALS['post'] ?? null;
        $GLOBALS['post']=get_post($id); setup_postdata($GLOBALS['post']);
        try { $html=Sage_Free_Code_Widgets::shortcode($raw); }
        finally { wp_reset_postdata(); $GLOBALS['post']=$previous; }
        wp_send_json_success(['html'=>$html]);
    }
    // Entrada direta pelo editor de páginas do WordPress (Gutenberg).
    // Nunca converte automaticamente páginas com conteúdo ou criadas no Elementor.
    public function open_page_from_editor() {
        if (!check_ajax_referer('sage_builder_open_page', 'nonce', false)) {
            wp_send_json_error(['message'=>'Sessão expirada. Atualize a página.'], 403);
        }
        $id = $this->posted_page_id('post_id');
        $post = $id ? get_post($id) : null;
        if (!$post || $post->post_type !== 'page' || !current_user_can('edit_post', $id)) {
            wp_send_json_error(['message'=>\Sage\Free\I18n\Catalog::text('Página inválida ou sem permissão.', 'runtime-message:Página inválida ou sem permissão.')], 403);
        }
        if (!metadata_exists('post', $id, self::META)) {
            if (metadata_exists('post', $id, '_elementor_data') || get_post_meta($id, '_elementor_edit_mode', true)) {
                wp_send_json_error(['message'=>'Esta página já utiliza o Elementor. Crie uma página vazia para o Sage Builder.'], 409);
            }
            if (trim((string)$post->post_content) !== '') {
                wp_send_json_success(['url'=>admin_url('admin.php?page=sage-import-gutenberg&source_id='.$id),'requires_import_confirmation'=>true]);
            }
            // Do not report successful initialization if WordPress could not
            // persist the initial layout. Never touch the user's existing content.
            if (update_post_meta($id, self::META, '[]') === false) {
                wp_send_json_error(['message'=>'Não foi possível iniciar o layout Sage. Nenhuma alteração realizada.'], 500);
            }
            $this->ensure_content_block($id);
        }
        wp_send_json_success(['url'=>admin_url('admin.php?page=sage-page-builder&edit='.$id)]);
    }
    // Read submitted layout JSON without altering its characters.  A JSON body
    // must not be run through sanitize_text_field(): doing so can corrupt HTML,
    // Unicode, and embedded attributes.  The caller must validate the decoded
    // structure with valid_layout() before using or storing it.
    private static function layout_attribute(string $json): string {return htmlspecialchars($json,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8',true);}

    private function posted_layout_json($field = 'sage_builder_layout') {
        // Only the two known form fields can be read as layout JSON.
        // Never allow a future caller to request an arbitrary POST field.
        if (!in_array($field, ['sage_builder_layout', 'layout'], true)) return null;
        // filter_input reads the original, unslashed HTTP POST value. Keep JSON
        // bytes unchanged: the schema validator rejects invalid layouts later.
        $raw = filter_input(INPUT_POST, $field, FILTER_UNSAFE_RAW);
        if (!is_string($raw)) return null;
        if (!is_string($raw) || strlen($raw) > 1048576) return null;
        return $raw;
    }
    public function templates_ajax() {
        if (!current_user_can('edit_pages')) wp_send_json_error(\Sage\Free\I18n\Catalog::text('Sem permissão.', 'runtime-message:Sem permissão.'), 403);
        check_ajax_referer('sage_builder_templates', 'nonce');
        $key='_sage_builder_saved_templates';
        $saved=get_user_meta(get_current_user_id(), $key, true);
        if (!is_array($saved)) $saved=[];
        // Reject non-scalar AJAX fields before passing them to WordPress sanitizers.
        foreach (['task','name','layout','id'] as $field) {
            if (isset($_POST[$field]) && !is_string($_POST[$field])) {
                wp_send_json_error(\Sage\Free\I18n\Catalog::text('Campo inválido na solicitação da Biblioteca Sage.', 'editor-ui:Campo inválido na solicitação da Biblioteca Sage.'), 400);
            }
        }
        $template_json = $this->posted_layout_json('layout');
        if (isset($_POST['layout']) && $template_json === null) {
            wp_send_json_error(\Sage\Free\I18n\Catalog::text('Modelo inválido ou acima de 1 MB.', 'editor-ui:Modelo inválido ou acima de 1 MB.'), 413);
        }
        $action=isset($_POST['task']) ? sanitize_key(wp_unslash($_POST['task'])) : 'list';
        if ($action==='save') {
            $name=isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
            $name=substr(trim($name),0,80);
            if ($name==='') wp_send_json_error('Informe um nome.',400);
            if (count($saved)>=25) wp_send_json_error(\Sage\Free\I18n\Catalog::text('Limite de 25 modelos.', 'editor-ui:Limite de 25 modelos.'),400);
            $raw = $template_json !== null ? $template_json : '[]';
            // Biblioteca Sage: aplicar as mesmas regras de integridade do salvamento.
            // Rejeitar o modelo inteiro, sem eliminar blocos silenciosamente.
            if (!$this->valid_layout($raw)) {
                wp_send_json_error(\Sage\Free\I18n\Catalog::text('Modelo não salvo: layout inválido, com blocos incompatíveis ou tamanho excessivo.', 'editor-ui:Modelo não salvo: layout inválido, com blocos incompatíveis ou tamanho excessivo.'), 400);
            }
            $decoded=json_decode($raw,true);
            $clean=[];
            foreach ($decoded as $item) {
                $c=$this->clean_item($item);
                if (!is_array($c)) wp_send_json_error(\Sage\Free\I18n\Catalog::text('Modelo não salvo: falha na validação de um bloco.', 'editor-ui:Modelo não salvo: falha na validação de um bloco.'), 400);
                $clean[]=$c;
            }
            $id=wp_generate_uuid4();
            $saved[$id]=['name'=>$name,'items'=>$clean];
            // Free Alpha 0.1.12: cap the aggregate template payload, not just
            // individual templates, to avoid excessive user_meta database writes.
            $serialized_templates = wp_json_encode($saved, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (!is_string($serialized_templates) || strlen($serialized_templates) > 8388608) {
                wp_send_json_error(\Sage\Free\I18n\Catalog::text('Biblioteca Sage acima de 8 MB. Remova modelos antigos antes de salvar outro.', 'editor-ui:Biblioteca Sage acima de 8 MB. Remova modelos antigos antes de salvar outro.'), 413);
            }
            // Não anunciar sucesso até confirmar a persistência da Biblioteca Sage.
            $user_id=get_current_user_id();
            $written=update_user_meta($user_id,$key,$saved);
            if ($written === false) {
                wp_send_json_error(\Sage\Free\I18n\Catalog::text('Não foi possível gravar o modelo na Biblioteca Sage. Nenhum sucesso foi confirmado.', 'editor-ui:Não foi possível gravar o modelo na Biblioteca Sage. Nenhum sucesso foi confirmado.'), 500);
            }
            // Verifica a leitura real do dado recém-gravado; evita falso positivo.
            wp_cache_delete($user_id, 'user_meta');
            $confirmed=get_user_meta($user_id,$key,true);
            if (!is_array($confirmed) || !isset($confirmed[$id]) || $confirmed[$id]['name'] !== $name || $confirmed[$id]['items'] !== $clean) {
                wp_send_json_error(\Sage\Free\I18n\Catalog::text('O modelo não pôde ser confirmado após a gravação. Verifique a Biblioteca Sage.', 'editor-ui:O modelo não pôde ser confirmado após a gravação. Verifique a Biblioteca Sage.'), 500);
            }
        } elseif ($action==='delete') {
            // Não reportar sucesso quando o modelo não existe ou a exclusão falha.
            $id=isset($_POST['id']) ? sanitize_text_field(wp_unslash($_POST['id'])) : '';
            if ($id === '' || !isset($saved[$id])) {
                wp_send_json_error(\Sage\Free\I18n\Catalog::text('Modelo não encontrado; nenhuma alteração realizada.', 'editor-ui:Modelo não encontrado; nenhuma alteração realizada.'), 404);
            }
            unset($saved[$id]);
            $user_id=get_current_user_id();
            $written=update_user_meta($user_id,$key,$saved);
            if ($written === false) {
                wp_send_json_error(\Sage\Free\I18n\Catalog::text('Não foi possível excluir o modelo. Verifique a Biblioteca Sage.', 'editor-ui:Não foi possível excluir o modelo. Verifique a Biblioteca Sage.'), 500);
            }
            wp_cache_delete($user_id, 'user_meta');
            $confirmed=get_user_meta($user_id,$key,true);
            if (!is_array($confirmed) || isset($confirmed[$id])) {
                wp_send_json_error(\Sage\Free\I18n\Catalog::text('Não foi possível confirmar a exclusão do modelo.', 'editor-ui:Não foi possível confirmar a exclusão do modelo.'), 500);
            }
        } elseif ($action !== 'list') {
            wp_send_json_error('Operação de biblioteca não reconhecida.', 400);
        }
        wp_send_json_success($saved);
    }
    public function register_gutenberg_block() {
        wp_register_script('sage-builder-block', plugin_dir_url(__FILE__).'assets/block.js', ['wp-blocks','wp-element','wp-block-editor','wp-components','wp-server-side-render'], filemtime(plugin_dir_path(__FILE__).'assets/block.js'), true);
        // Frontend CSS is not guaranteed to be loaded in Gutenberg's editor canvas.
        // Limit this stylesheet to the Sage dynamic block editor preview.
        $preview_css = plugin_dir_path(__FILE__) . 'assets/gutenberg-preview.css';
        wp_register_style(
            'sage-builder-gutenberg-preview',
            plugin_dir_url(__FILE__) . 'assets/gutenberg-preview.css',
            [],
            filemtime($preview_css)
        );
        register_block_type('sage/builder', [
            'api_version'=>2,
            'editor_script'=>'sage-builder-block',
            'editor_style'=>'sage-builder-gutenberg-preview',
            'uses_context'=>['postId'],
            'render_callback'=>[$this, 'render_gutenberg_block'],
            'supports'=>['html'=>false, 'multiple'=>false],
        ]);
    }
    public function render_gutenberg_block($attributes = [], $content = '', $block = null) {
        // WordPress passes rendered content second and the WP_Block instance third.
        // Keep compatibility with established direct calls passing the block second.
        if ($block === null && is_object($content)) $block = $content;
        $post_id = is_object($block) && !empty($block->context['postId']) ? absint($block->context['postId']) : get_the_ID();
        if (!$post_id || get_post_type($post_id) !== 'page' || !metadata_exists('post', $post_id, self::META)) return '';
        $page = get_post($post_id);
        if (!$page || (!is_post_publicly_viewable($page) && !current_user_can('edit_post', $post_id)) || post_password_required($page)) return '';
        return $this->render_layout($post_id);
    }
    // Insere o bloco apenas quando o conteúdo da página Sage estiver vazio.
    // Nunca substitui conteúdo existente do WordPress ou páginas do Elementor.
    private function ensure_content_block($id) {
        if (!metadata_exists('post', $id, self::META)) return;
        $post=get_post($id);
        if (!$post || $post->post_type !== 'page') return;
        if (trim((string)$post->post_content) !== '') return;
        wp_update_post(['ID'=>$id, 'post_content'=>'<!-- wp:sage/builder /-->']);
    }
    public function menu() {
        add_menu_page('Sage Page Builder', 'Sage Page Builder', 'edit_pages', 'sage-page-builder', [$this, 'admin_page'], 'dashicons-layout', 26);
        add_submenu_page('sage-page-builder', 'Diagnóstico Beta', 'Diagnóstico Beta', 'manage_options', 'sage-free-diagnostics', [$this, 'diagnostics_page']);
    }
    // Beta preparation: read-only diagnostics; does not modify any Sage content.
    public function diagnostics_page() {
        if (!current_user_can('manage_options')) wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Sem permissão.', 'runtime-message:Sem permissão.')));
        global $wp_version;
        $files = ['assets/editor.js', 'assets/editor.css', 'assets/front.css', 'assets/i18n.js', 'assets/block.js', 'assets/open-editor.js'];
        $checks = [
            'WordPress 6.0 ou superior' => version_compare((string) $wp_version, '6.0', '>='),
            'PHP 8.2 ou superior' => version_compare(PHP_VERSION, '8.2', '>='),
            'Extensão JSON disponível' => extension_loaded('json'),
        ];
        foreach ($files as $file) {
            // Um arquivo existente mas vazio também impede a edição ou a renderização.
            $path = plugin_dir_path(__FILE__) . $file;
            $checks['Arquivo não vazio ' . $file] = is_file($path) && is_readable($path) && filesize($path) > 0;
        }
        $required_ok = count(array_filter($checks));
        $required_total = count($checks);
        $required_pending = $required_total - $required_ok;
        echo '<div class="wrap"><h1>Diagnóstico Sage Free Beta</h1>';
        echo '<p><strong>Requisitos obrigatórios:</strong> ' . esc_html((string) $required_ok) . '/' . esc_html((string) $required_total) . ' OK; ' . esc_html((string) $required_pending) . ' pendência(s). ';
        echo ($required_pending === 0 ? 'Verificações automáticas concluídas.' : 'Revise os itens com atenção antes de homologar.');
        echo '</p>';

        echo '<p>Versão: <strong>' . esc_html(self::VERSION) . '</strong>. Verificação somente leitura: não altera páginas, blocos ou configurações.</p>';
        echo '<table class="widefat striped" style="max-width:820px"><thead><tr><th>Verificação</th><th>Resultado</th></tr></thead><tbody>';
        foreach ($checks as $label => $pass) {
            echo '<tr><td>' . esc_html($label) . '</td><td>' . ($pass ? '<strong>OK</strong>' : '<strong>Atenção</strong>') . '</td></tr>';
        }
        echo '</tbody></table>';
        // Recomendações informativas, separadas dos requisitos obrigatórios.
        // Um ambiente local pode ter limites menores sem impedir a edição normal.
        $recommended = [
            'Limite de memória PHP recomendado: 128 MB ou mais' => (wp_convert_hr_to_bytes((string) ini_get('memory_limit')) >= 134217728 || trim((string) ini_get('memory_limit')) === '-1'),
            'Limite de POST recomendado: 2 MB ou mais' => wp_convert_hr_to_bytes((string) ini_get('post_max_size')) >= 2097152,
            'Limite de upload recomendado: 2 MB ou mais' => wp_convert_hr_to_bytes((string) ini_get('upload_max_filesize')) >= 2097152,
        ];
        echo '<h2>Recomendações para homologação</h2>';
        echo '<p>As recomendações abaixo não bloqueiam o plugin. Resultados de atenção indicam apenas que o ambiente merece revisão.</p>';
        echo '<table class="widefat striped" style="max-width:820px"><thead><tr><th>Recomendação</th><th>Resultado</th></tr></thead><tbody>';
        foreach ($recommended as $label => $pass) {
            echo '<tr><td>' . esc_html($label) . '</td><td>' . ($pass ? '<strong>OK</strong>' : '<strong>Revisar</strong>') . '</td></tr>';
        }
        echo '</tbody></table>';
        // Relatório reproduzível sem endereços locais, dados pessoais ou informações de páginas.
        $report = [
            'Sage Page Builder Free Beta - Relatório de diagnóstico',
            'Plugin: ' . self::VERSION,
            'WordPress: ' . (string) $wp_version,
            'PHP: ' . PHP_VERSION,
        ];
        foreach ($checks as $label => $pass) {
            $report[] = $label . ': ' . ($pass ? 'OK' : 'ATENÇÃO');
        }
        $report[] = 'Recomendações (não bloqueiam instalação):';
        foreach ($recommended as $label => $pass) {
            $report[] = $label . ': ' . ($pass ? 'OK' : 'REVISAR');
        }
        $report[] = 'Requisitos obrigatórios: ' . $required_ok . '/' . $required_total . ' OK; pendências: ' . $required_pending;
        $report[] = 'Testes funcionais no WordPress Studio: pendentes de confirmação manual';
        $report[] = 'Status de liberação pública: NÃO HOMOLOGADO AUTOMATICAMENTE';
        echo '<h2>Status de liberação</h2>';
        echo '<p><strong>Distribuição pública: não autorizada por este diagnóstico.</strong> ';
        echo 'Os requisitos técnicos são apenas uma parte da avaliação. ';
        echo 'A homologação funcional, a verificação de compatibilidade e a revisão Free/Pro devem ser realizadas manualmente antes do beta.</p>';
        echo '<h2>Checklist de homologação (manual)</h2>';
        echo '<p>Os itens abaixo não são verificados automaticamente e não significam aprovação do beta.</p>';
        echo '<ol>';
        foreach ([
            'Instalar e ativar em ambiente isolado sem erros fatais',
            'Abrir uma página existente sem modificar nem perder os blocos',
            'Criar e salvar uma página de teste; recarregar e conferir os widgets',
            'Conferir imagens e galeria nas visualizações de computador e celular',
            'Verificar permissões e independência de Gutenberg e Elementor',
            'Testar atualização, restauração de backup e ausência de regressões',
        ] as $item) echo '<li>' . esc_html($item) . '</li>';
        echo '</ol>';

        echo '<h2>Relatório para homologação</h2>';
        echo '<p>Selecione e copie o texto abaixo para registrar os resultados. Nenhuma informação é transmitida ou salva.</p>';
        echo '<textarea class="large-text code" readonly rows="' . esc_attr((string) count($report)) . '" style="max-width:820px" aria-label="Relatório de diagnóstico para copiar">' . esc_textarea(implode("\n", $report)) . '</textarea>';
        echo '<p>Este diagnóstico não substitui os testes funcionais no WordPress Studio.</p></div>';
    }
    // Never pass arrays or objects from POST through absint(): malformed requests
    // must be rejected rather than risking a PHP TypeError on PHP 8+.
    private function posted_page_id($field = 'sage_page_id') {
        // Only the dedicated Sage forms and Gutenberg open-editor action may supply page IDs.
        // Both entry points independently verify the request nonce and edit permissions.
        if (!in_array($field, ['sage_page_id', 'post_id'], true)) return 0;
        // Only accept a scalar ID from the original HTTP POST, not a coerced array.
        $submitted = filter_input(INPUT_POST, $field, FILTER_UNSAFE_RAW);
        if (!is_string($submitted)) return 0;
        // Numeric ID validation is independent from the request's nonce check.
        $value = sanitize_text_field($submitted);
        // Reject identifiers outside the decimal integer range, even if absint() would coerce them.
        if (!preg_match('/^[1-9][0-9]*$/D', $value)) return 0;
        if (filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) === false) return 0;
        return absint($value);
    }
    public function create_page() {
        if (!current_user_can('edit_pages')) wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Sem permissão.', 'runtime-message:Sem permissão.')));
        check_admin_referer('sage_builder_create');
        // Page titles must be single strings; malformed fields never reach sanitizers.
        $title_input = filter_input(INPUT_POST, 'sage_page_title', FILTER_UNSAFE_RAW);
        if (!is_string($title_input)) $title_input = '';
        if (!is_string($title_input)) wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Título inválido.', 'runtime-message:Título inválido.')), 'Sage Free', ['response'=>400]);
        $title = sanitize_text_field($title_input);
        if ($title === '') wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Informe o título da página.', 'runtime-message:Informe o título da página.')));
        $id = wp_insert_post(['post_type'=>'page', 'post_status'=>'draft', 'post_title'=>$title], true);
        if (is_wp_error($id)) wp_die(esc_html($id->get_error_message()));
        update_post_meta($id, self::META, '[]');
        $this->ensure_content_block($id);
        wp_safe_redirect(admin_url('admin.php?page=sage-page-builder&edit='.(int)$id.'&created=1'));
        exit;
    }
    public function save_builder_page() {
        $id = $this->posted_page_id();
        if (!$id || get_post_type($id) !== 'page' || !current_user_can('edit_post', $id)) wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Página inválida ou sem permissão.', 'runtime-message:Página inválida ou sem permissão.')), 'Sage Builder', ['response'=>403]);
        check_admin_referer('sage_builder_save_'.$id);
        // Apenas páginas que já foram criadas neste editor: nunca sobrescreve páginas antigas do Elementor.
        if (!metadata_exists('post', $id, self::META)) wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Esta página não foi criada no Sage Builder.', 'runtime-message:Esta página não foi criada no Sage Builder.')));
        // Reject malformed/oversized form fields before unslashing or decoding JSON.
        // WordPress forms must submit one scalar UTF-8 JSON string, never an array.
        // Do not sanitize JSON as plain text: strict schema validation below
        // preserves content safely while rejecting invalid Free blocks.
        $incoming = $this->posted_layout_json();
        if ($incoming === null) {
            wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Layout ausente, inválido ou maior que 1 MB. Nada foi sobrescrito.', 'editor-ui:Layout ausente, inválido ou maior que 1 MB. Nada foi sobrescrito.')), 'Sage Free', ['response'=>400]);
        }
        if (!is_string($incoming) || strlen($incoming)>1048576) {
            wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Layout inválido ou maior que 1 MB. Nada foi sobrescrito.', 'editor-ui:Layout inválido ou maior que 1 MB. Nada foi sobrescrito.')), 'Sage Free', ['response'=>400]);
        }
        $decoded=json_decode($incoming,true);
        if (!is_array($decoded) || (count($decoded)>0 && array_keys($decoded)!==range(0,count($decoded)-1))) wp_die(esc_html(\Sage\Free\I18n\Catalog::text('JSON inválido. Nada foi sobrescrito.', 'editor-ui:JSON inválido. Nada foi sobrescrito.')), 'Sage Free', ['response'=>400]);
        $base = filter_input(INPUT_POST, 'sage_layout_base', FILTER_UNSAFE_RAW);
        $nonce = filter_input(INPUT_POST, '_wpnonce', FILTER_UNSAFE_RAW);
        $operations = filter_input(INPUT_POST, 'sage_pricing_operations', FILTER_UNSAFE_RAW);
        $revision = filter_input(INPUT_POST, 'sage_layout_revision', FILTER_UNSAFE_RAW);
        $accordion = filter_input(INPUT_POST, 'sage_accordion_operations', FILTER_UNSAFE_RAW);
        $tabs = filter_input(INPUT_POST, 'sage_tabs_operations', FILTER_UNSAFE_RAW);
        $cta = filter_input(INPUT_POST, 'sage_cta_operations', FILTER_UNSAFE_RAW);
        $testimonial = filter_input(INPUT_POST, 'sage_testimonial_operations', FILTER_UNSAFE_RAW);
        $notice = filter_input(INPUT_POST, 'sage_notice_operations', FILTER_UNSAFE_RAW);
        $progress = filter_input(INPUT_POST, 'sage_progress_operations', FILTER_UNSAFE_RAW);
        $countdown = filter_input(INPUT_POST, 'sage_countdown_operations', FILTER_UNSAFE_RAW);
        $flipbox = filter_input(INPUT_POST, 'sage_flipbox_operations', FILTER_UNSAFE_RAW);
        $carousel = filter_input(INPUT_POST, 'sage_carousel_operations', FILTER_UNSAFE_RAW);
        $hotspot = filter_input(INPUT_POST, 'sage_hotspot_operations', FILTER_UNSAFE_RAW);
        $contact = filter_input(INPUT_POST, 'sage_contact_operations', FILTER_UNSAFE_RAW);
        $tooltip = filter_input(INPUT_POST, 'sage_tooltip_operations', FILTER_UNSAFE_RAW);
        $modal = filter_input(INPUT_POST, 'sage_modal_operations', FILTER_UNSAFE_RAW);
        $timeline = filter_input(INPUT_POST, 'sage_timeline_operations', FILTER_UNSAFE_RAW);
        $compare = filter_input(INPUT_POST, 'sage_compare_operations', FILTER_UNSAFE_RAW);
        $circle = filter_input(INPUT_POST, 'sage_circle_operations', FILTER_UNSAFE_RAW);
        $rating = filter_input(INPUT_POST, 'sage_rating_operations', FILTER_UNSAFE_RAW);
        $animated = filter_input(INPUT_POST, 'sage_animated_operations', FILTER_UNSAFE_RAW);
        $badge = filter_input(INPUT_POST, 'sage_badge_operations', FILTER_UNSAFE_RAW);
        $divider = filter_input(INPUT_POST, 'sage_divider_operations', FILTER_UNSAFE_RAW);
        $highlightbox = filter_input(INPUT_POST, 'sage_highlightbox_operations', FILTER_UNSAFE_RAW);
        $quotecard = filter_input(INPUT_POST, 'sage_quotecard_operations', FILTER_UNSAFE_RAW);
        $trustseal = filter_input(INPUT_POST, 'sage_trustseal_operations', FILTER_UNSAFE_RAW);
        $alertstrip = filter_input(INPUT_POST, 'sage_alertstrip_operations', FILTER_UNSAFE_RAW);
        $infocard = filter_input(INPUT_POST, 'sage_infocard_operations', FILTER_UNSAFE_RAW);
        $stepbadge = filter_input(INPUT_POST, 'sage_stepbadge_operations', FILTER_UNSAFE_RAW);
        $progressbar = filter_input(INPUT_POST, 'sage_progressbar_operations', FILTER_UNSAFE_RAW);
        $captiondivider = filter_input(INPUT_POST, 'sage_captiondivider_operations', FILTER_UNSAFE_RAW);
        $trendmetric = filter_input(INPUT_POST, 'sage_trendmetric_operations', FILTER_UNSAFE_RAW);
        $discountmeter = filter_input(INPUT_POST, 'sage_discountmeter_operations', FILTER_UNSAFE_RAW);
        $goaltracker = filter_input(INPUT_POST, 'sage_goaltracker_operations', FILTER_UNSAFE_RAW);
        $ringmeter = filter_input(INPUT_POST, 'sage_ringmeter_operations', FILTER_UNSAFE_RAW);
        $thermogauge = filter_input(INPUT_POST, 'sage_thermogauge_operations', FILTER_UNSAFE_RAW);
        $trafficlight = filter_input(INPUT_POST, 'sage_trafficlight_operations', FILTER_UNSAFE_RAW);
        $priorityflag = filter_input(INPUT_POST, 'sage_priorityflag_operations', FILTER_UNSAFE_RAW);
        $deadlinebadge = filter_input(INPUT_POST, 'sage_deadlinebadge_operations', FILTER_UNSAFE_RAW);
        $stockmeter = filter_input(INPUT_POST, 'sage_stockmeter_operations', FILTER_UNSAFE_RAW);
        $satisfaction = filter_input(INPUT_POST, 'sage_satisfaction_operations', FILTER_UNSAFE_RAW);
        $batterylevel = filter_input(INPUT_POST, 'sage_batterylevel_operations', FILTER_UNSAFE_RAW);
        $wifisignal = filter_input(INPUT_POST, 'sage_wifisignal_operations', FILTER_UNSAFE_RAW);
        $heartscore = filter_input(INPUT_POST, 'sage_heartscore_operations', FILTER_UNSAFE_RAW);
        $qualityscale = filter_input(INPUT_POST, 'sage_qualityscale_operations', FILTER_UNSAFE_RAW);
        $riskscale = filter_input(INPUT_POST, 'sage_riskscale_operations', FILTER_UNSAFE_RAW);
        $occupancy = filter_input(INPUT_POST, 'sage_occupancy_operations', FILTER_UNSAFE_RAW);
        $moodscale = filter_input(INPUT_POST, 'sage_moodscale_operations', FILTER_UNSAFE_RAW);
        $speedometer = filter_input(INPUT_POST, 'sage_speedometer_operations', FILTER_UNSAFE_RAW);
        $medalrank = filter_input(INPUT_POST, 'sage_medalrank_operations', FILTER_UNSAFE_RAW);
        $servicestatus = filter_input(INPUT_POST, 'sage_servicestatus_operations', FILTER_UNSAFE_RAW);
        $projectstatus = filter_input(INPUT_POST, 'sage_projectstatus_operations', FILTER_UNSAFE_RAW);
        $deliverystatus = filter_input(INPUT_POST, 'sage_deliverystatus_operations', FILTER_UNSAFE_RAW);
        $paymentstatus = filter_input(INPUT_POST, 'sage_paymentstatus_operations', FILTER_UNSAFE_RAW);
        $approvalstatus = filter_input(INPUT_POST, 'sage_approvalstatus_operations', FILTER_UNSAFE_RAW);
        $verificationstatus = filter_input(INPUT_POST, 'sage_verificationstatus_operations', FILTER_UNSAFE_RAW);
        $slastatus = filter_input(INPUT_POST, 'sage_slastatus_operations', FILTER_UNSAFE_RAW);
        $connectionstatus = filter_input(INPUT_POST, 'sage_connectionstatus_operations', FILTER_UNSAFE_RAW);
        $backupstatus = filter_input(INPUT_POST, 'sage_backupstatus_operations', FILTER_UNSAFE_RAW);
        $maintenancestatus = filter_input(INPUT_POST, 'sage_maintenancestatus_operations', FILTER_UNSAFE_RAW);
        $publicationstatus = filter_input(INPUT_POST, 'sage_publicationstatus_operations', FILTER_UNSAFE_RAW);
        $syncstatus = filter_input(INPUT_POST, 'sage_syncstatus_operations', FILTER_UNSAFE_RAW);
        $auditstatus = filter_input(INPUT_POST, 'sage_auditstatus_operations', FILTER_UNSAFE_RAW);
        $deploymentstatus = filter_input(INPUT_POST, 'sage_deploymentstatus_operations', FILTER_UNSAFE_RAW);
        $homologationstatus = filter_input(INPUT_POST, 'sage_homologationstatus_operations', FILTER_UNSAFE_RAW);
        $reviewstatus = filter_input(INPUT_POST, 'sage_reviewstatus_operations', FILTER_UNSAFE_RAW);
        $enrollmentstatus = filter_input(INPUT_POST, 'sage_enrollmentstatus_operations', FILTER_UNSAFE_RAW);
        $supportstatus = filter_input(INPUT_POST, 'sage_supportstatus_operations', FILTER_UNSAFE_RAW);
        $npsscore = filter_input(INPUT_POST, 'sage_npsscore_operations', FILTER_UNSAFE_RAW);
        $safetyindex = filter_input(INPUT_POST, 'sage_safetyindex_operations', FILTER_UNSAFE_RAW);
        $reliability = filter_input(INPUT_POST, 'sage_reliability_operations', FILTER_UNSAFE_RAW);
        $gradient = filter_input(INPUT_POST, 'sage_gradient_operations', FILTER_UNSAFE_RAW);
        $floating = filter_input(INPUT_POST, 'sage_floating_operations', FILTER_UNSAFE_RAW);
        $copybutton = filter_input(INPUT_POST, 'sage_copybutton_operations', FILTER_UNSAFE_RAW);
        $featurelist = filter_input(INPUT_POST, 'sage_featurelist_operations', FILTER_UNSAFE_RAW);
        $profilecard = filter_input(INPUT_POST, 'sage_profilecard_operations', FILTER_UNSAFE_RAW);
        $statcard = filter_input(INPUT_POST, 'sage_statcard_operations', FILTER_UNSAFE_RAW);
        $datatable = filter_input(INPUT_POST, 'sage_datatable_operations', FILTER_UNSAFE_RAW);
        $searchbar = filter_input(INPUT_POST, 'sage_searchbar_operations', FILTER_UNSAFE_RAW);
        $whatsapp = filter_input(INPUT_POST, 'sage_whatsapp_operations', FILTER_UNSAFE_RAW);
        $downloadbutton = filter_input(INPUT_POST, 'sage_downloadbutton_operations', FILTER_UNSAFE_RAW);
        $ticker = filter_input(INPUT_POST, 'sage_ticker_operations', FILTER_UNSAFE_RAW);
        $signal = filter_input(INPUT_POST, 'sage_signal_operations', FILTER_UNSAFE_RAW);
        $steps = filter_input(INPUT_POST, 'sage_steps_operations', FILTER_UNSAFE_RAW);
        $counter = filter_input(INPUT_POST, 'sage_counter_operations', FILTER_UNSAFE_RAW);
        $menu = filter_input(INPUT_POST, 'sage_menu_operations', FILTER_UNSAFE_RAW);
        $gallery = filter_input(INPUT_POST, 'sage_gallery_operations', FILTER_UNSAFE_RAW);
        $result = $this->save_editor_layout($id, $incoming, $base, $nonce, $operations, $revision, $accordion, $tabs, $cta, $testimonial, $notice, $progress, $counter, $menu, $gallery, $countdown, $flipbox, $carousel, $hotspot, $contact, $tooltip, $modal, $timeline, $compare, $circle, $signal, $steps, $rating, $animated, $badge, $divider, $highlightbox, $quotecard, $gradient, $ticker, $floating, $copybutton, $featurelist, $profilecard, $statcard, $datatable, $searchbar, $whatsapp, $downloadbutton, $trustseal, $alertstrip, $infocard, $stepbadge, $progressbar, $captiondivider, $trendmetric, $discountmeter, $goaltracker, $ringmeter, $thermogauge, $trafficlight, $priorityflag, $deadlinebadge, $stockmeter, $satisfaction, $batterylevel, $wifisignal, $heartscore, $qualityscale, $riskscale, $occupancy, $moodscale, $speedometer, $medalrank, $servicestatus, $projectstatus, $deliverystatus, $paymentstatus, $approvalstatus, $verificationstatus, $slastatus, $connectionstatus, $backupstatus, $maintenancestatus, $publicationstatus, $syncstatus, $auditstatus, $deploymentstatus, $homologationstatus, $reviewstatus, $enrollmentstatus, $supportstatus, $npsscore, $safetyindex, $reliability);
        if (is_wp_error($result)) {
            $status = $result->get_error_code() === 'layout_conflict' ? 409 : ($result->get_error_code() === 'layout_invalid' ? 400 : ($result->get_error_code() === 'layout_forbidden' ? 403 : 500));
            if (in_array($result->get_error_code(), ['layout_sql_interference','layout_storage_driver'], true)) $status = 503;
            $message=esc_html($result->get_error_message());
            $error_data=$result->get_error_data();
            if(current_user_can('manage_options') && is_array($error_data) && is_array($error_data['sql_diagnostic']??null)) {
                $message.='<details><summary>Diagnóstico SQL sanitizado (administrador)</summary><pre>'.esc_html(wp_json_encode($error_data['sql_diagnostic'],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)).'</pre></details>';
            }
            wp_die(wp_kses($message,['details'=>[],'summary'=>[],'pre'=>[]]), 'Sage Builder', ['response'=>(int)$status]);
        }
        $stored = get_post_meta($id, self::META, true);
        $layout_verified = is_string($stored) && $stored === $this->last_saved_raw && $this->valid_layout($stored, true);
        if (!$layout_verified) wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Não foi possível confirmar o layout gravado.', 'editor-ui:Não foi possível confirmar o layout gravado.')), 'Sage Free', ['response'=>500]);
        Sage_Free_Sidebar_Drawer::sync_global($id, $stored);
        $this->ensure_content_block($id);
        // 1.7.163: a fingerprint of the server-read layout for post-redirect verification.
        // This adds readback feedback without modifying how the layout is stored.
        $readback_fingerprint = $layout_verified ? hash('sha256', $stored) : '';
        // Keep a user-specific, server-side confirmation across later visits to the editor.
        if ($readback_fingerprint !== '') {
            update_user_meta(get_current_user_id(), '_sage_builder_last_verified_save_'.$id, [
                'hash' => $readback_fingerprint,
                'time' => time(),
            ]);
        }
        $return_url = admin_url('admin.php?page=sage-page-builder&edit='.$id.'&saved='.($layout_verified ? '1' : '0'));
        if ($readback_fingerprint !== '') $return_url = add_query_arg('sage_readback', $readback_fingerprint, $return_url);
        $attempt = filter_input(INPUT_POST, 'sage_save_attempt', FILTER_UNSAFE_RAW);
        if (is_string($attempt) && preg_match('/^[a-f0-9]{32}$/D', $attempt))
            $return_url = add_query_arg('sage_attempt', $attempt, $return_url);
        wp_safe_redirect($return_url);
        exit;
    }
    // URL page IDs are display/navigation inputs, not request authorization.
    // Reject malformed values instead of silently coercing them to another ID.
    private function query_page_id($field) {
        if (!in_array($field, ['edit', 'post'], true)) return 0;
        // Navigation is GET-only and read-only; there is no state change and
        // therefore no CSRF nonce requirement. Read it via the request filter
        // API and apply strict numeric validation before using the page ID.
        $input = filter_input(INPUT_GET, $field, FILTER_UNSAFE_RAW);
        if (!is_string($input)) return 0;
        $value = sanitize_text_field(wp_unslash($input));
        if (!preg_match('/^[1-9][0-9]*$/D', $value)) return 0;
        if (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) return 0;
        return absint($value);
    }
    public function admin_page() {
        if (!current_user_can('edit_pages')) wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Sem permissão.', 'runtime-message:Sem permissão.')));
        $id = $this->query_page_id('edit');
        echo '<div class="wrap sage-builder-admin-wrap"><h1>Sage Page Builder</h1><div class="sage-language-switch" aria-label="Idioma da interface / Interface language"><label for="sage-interface-language">Idioma / Language</label><select id="sage-interface-language"><option value="pt_BR">Português (Brasil)</option><option value="en_US">English</option></select><span class="description">Apenas a interface / Interface only</span></div>';
        // Diagnóstico de pré-instalação do Free: apenas leitura; nunca altera opções nem conteúdo.
        if (!$id) {
            global $wp_version;
            $php_ok = version_compare(PHP_VERSION, '8.2', '>=');
            $wp_ok = version_compare((string)$wp_version, '6.0', '>=');
            $json_ok = function_exists('json_encode') && function_exists('json_decode');
            $https_ok = is_ssl() || stripos((string)home_url('/'), 'https://') === 0;
            $checks = [
                ['WordPress 6.0 ou superior', (string)$wp_version, $wp_ok],
                ['PHP 8.2 ou superior', PHP_VERSION, $php_ok],
                ['Suporte a JSON', $json_ok ? 'Disponível' : 'Indisponível', $json_ok],
                ['HTTPS no site', $https_ok ? 'Ativo' : 'Não identificado', $https_ok],
            ];
            echo '<div class="sage-free-preflight" style="max-width:750px;background:#fff;border:1px solid #c3c4c7;padding:12px 18px;margin:18px 0;">';
            echo '<h2 style="margin:4px 0 8px;">Diagnóstico de compatibilidade — beta Free</h2>';
            echo '<p>Verificação informativa deste WordPress. Nenhuma configuração, página ou modelo foi alterado.</p>';
            echo '<table class="widefat striped"><thead><tr><th>Requisito</th><th>Resultado</th><th>Situação</th></tr></thead><tbody>';
            foreach ($checks as $check) {
                $label = $check[2] ? '✓ OK' : 'Atenção';
                echo '<tr><td>'.esc_html($check[0]).'</td><td>'.esc_html($check[1]).'</td><td>'.esc_html($label).'</td></tr>';
            }
            echo '</tbody></table><p class="description">Esta checagem não substitui instalação limpa, testes de segurança, plugins, temas ou desempenho. HTTPS depende da configuração do ambiente.</p></div>';
        }
        if ($id) {
            $page = get_post($id);
            if (!$page || $page->post_type !== 'page' || !current_user_can('edit_post', $id) || !metadata_exists('post', $id, self::META)) {
                echo '<p>Esta página não pertence ao Sage Builder.</p></div>'; return;
            }
            if (filter_input(INPUT_GET, 'created', FILTER_UNSAFE_RAW) !== null) echo '<div class="notice notice-success"><p>Rascunho criado!</p></div>';
            // Read-only diagnostic on EVERY editor visit; no dependence on redirect query args.
            $baseline = (new Sage_Builder_Layout_Storage())->read($id);
            $current_stored_layout = is_wp_error($baseline) ? null : $baseline['meta_value'];
            $current_revision = is_wp_error($baseline) ? '' : $baseline['revision'];
            $current_decoded = is_string($current_stored_layout) ? json_decode($current_stored_layout, true) : null;
            $current_valid = is_array($current_decoded) && (count($current_decoded) === 0 || array_keys($current_decoded) === range(0, count($current_decoded)-1));
            if ($current_valid) {
                $last_verified = get_user_meta(get_current_user_id(), '_sage_builder_last_verified_save_'.$id, true);
                $same_as_last_save = is_array($last_verified) && isset($last_verified['hash']) && is_string($last_verified['hash']) && hash_equals($last_verified['hash'], hash('sha256', $current_stored_layout));
                if ($same_as_last_save) {
                    echo ('<div class="notice notice-success"><p>' . esc_html(\Sage\Free\I18n\Catalog::text('✓ Salvamento confirmado: o layout armazenado no WordPress corresponde ao último salvamento verificado, com ', 'runtime-extra:✓ Salvamento confirmado: o layout armazenado no WordPress corresponde ao último salvamento verificado, com '))).(int)count($current_decoded).(esc_html(\Sage\Free\I18n\Catalog::text(' bloco(s). Esta confirmação permanece visível ao reabrir o editor. Não verifica plugins externos nem a página publicada.', 'runtime-extra: bloco(s). Esta confirmação permanece visível ao reabrir o editor. Não verifica plugins externos nem a página publicada.')) . '</p></div>');
                } else {
                    echo '<div class="notice notice-info"><p>✓ Layout armazenado no WordPress: '.(int)count($current_decoded).' bloco(s). A confirmação persistente de um novo salvamento estará disponível após um salvamento verificado. Nenhuma gravação foi feita por esta consulta.</p></div>';
                }
            } else {
                echo '<div class="notice notice-warning"><p>Não foi possível validar o layout armazenado no WordPress. Não salve novamente antes de revisar os dados.</p></div>';
            }
            // Failed write is still explicitly reported by the redirect status.
            if (filter_input(INPUT_GET, 'saved', FILTER_UNSAFE_RAW) === '0') echo '<div class="notice notice-error"><p>O layout não pôde ser confirmado. Revise os dados antes de outra gravação.</p></div>';
            echo '<p><a href="'.esc_url(admin_url('admin.php?page=sage-page-builder')).'">&larr; Voltar à lista</a></p>';
            echo '<h2>'.esc_html(get_the_title($id)).' <small>(rascunho ou página de testes)</small></h2>';
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
            echo '<input type="hidden" name="action" value="sage_builder_save"><input type="hidden" name="sage_page_id" value="'.(int)$id.'">';
            wp_nonce_field('sage_builder_save_'.$id);
            $layout = $current_stored_layout ?? '';
            echo '<input type="hidden" name="sage_layout_base" value="'.esc_attr(hash('sha256', $layout)).'">';
            echo '<input type="hidden" name="sage_layout_revision" value="'.esc_attr($current_revision).'">';
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- layout_attribute escapes quotes and double-encodes entities to preserve exact JSON.
            echo '<div id="sage-builder-root" data-layout="'.self::layout_attribute(is_string($layout) ? $layout : '[]').'"></div>';
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- layout_attribute escapes quotes and double-encodes entities to preserve exact JSON.
            echo '<input type="hidden" id="sage_builder_layout" name="sage_builder_layout" value="'.self::layout_attribute($layout).'">';
            // 1.7.169: read-only page identification near the save controls.
            // This prevents mistaking one test page for another without writing to the database.
            // 1.7.170: read-only publication status near the page ID to avoid confusing drafts and live pages.
            $sage_statuses = ['draft' => 'Rascunho', 'publish' => 'Publicada', 'private' => 'Privada', 'pending' => 'Pendente de revisão', 'future' => 'Agendada'];
            $sage_status_key = get_post_status($id);
            $sage_status_label = isset($sage_statuses[$sage_status_key]) ? $sage_statuses[$sage_status_key] : ucfirst((string)$sage_status_key);
            echo '<p class="sage-save-page-id" style="margin:10px 0 4px;color:#50575e;font-size:13px;">Página em edição: <strong>'.(int)$id.'</strong> — '.esc_html(get_the_title($id)).' <span style="margin-left:8px;padding:2px 7px;border:1px solid #c3c4c7;border-radius:10px;white-space:nowrap;">Status: '.esc_html($sage_status_label).'</span></p>';
            // 1.7.171: read-only WordPress post modification time; not a save-verification claim.
            $sage_modified_ts = get_post_modified_time('U', true, $id);
            if ($sage_modified_ts) {
                echo '<p class="sage-page-last-modified" style="margin:3px 0 9px;color:#50575e;font-size:12px;">Última modificação registrada: <strong>'.esc_html(wp_date('d/m/Y H:i', (int)$sage_modified_ts)).'</strong> (fuso horário do site).</p>';
            }
            // 1.7.175: use the original local WordPress post_date for drafts, whose post_date_gmt may be empty.
            // Read-only: do not update the post or infer a creation date from the modification date.
            $sage_created_local = isset($page->post_date) ? (string)$page->post_date : '';
            if ($sage_created_local !== '' && $sage_created_local !== '0000-00-00 00:00:00') {
                echo '<p class="sage-page-created" style="margin:3px 0 9px;color:#50575e;font-size:12px;">Página criada em: <strong>'.esc_html(mysql2date('d/m/Y H:i', $sage_created_local, false)).'</strong> (fuso horário do site).</p>';
            } else {
                echo '<p class="sage-page-created" style="margin:3px 0 9px;color:#50575e;font-size:12px;">Página criada em: <strong>Data de criação indisponível</strong>.</p>';
            }
            // 1.7.175: read-only copy of page metadata for diagnostics and support.
            $sage_info_lines = [
                'Página: '.(int)$id.' — '.get_the_title($id),
                'Status: '.$sage_status_label,
                'Última modificação: '.($sage_modified_ts ? wp_date('d/m/Y H:i', (int)$sage_modified_ts) : 'Indisponível'),
                'Criação: '.(($sage_created_local !== '' && $sage_created_local !== '0000-00-00 00:00:00') ? mysql2date('d/m/Y H:i', $sage_created_local, false) : 'Indisponível'),
                'Fuso horário: configuração do site'
            ];
            echo '<div class="sage-page-info-copy" style="margin:5px 0 14px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">';
            echo '<button type="button" class="button" id="sage-copy-page-info" data-copy="'.esc_attr(implode("\n", $sage_info_lines)).'">Copiar informações da página</button>';
            echo '<span id="sage-copy-page-info-status" role="status" aria-live="polite" style="font-size:12px;"></span></div>';
            // 1.7.175: accessible read-only preview for verifying exactly what will be copied.
            echo '<details class="sage-page-info-preview" style="margin:0 0 16px;max-width:760px;">';
            echo '<summary style="cursor:pointer;color:#2271b1;">Conferir informações antes de copiar</summary>';
            echo '<pre style="white-space:pre-wrap;overflow-wrap:anywhere;background:#f6f7f7;border:1px solid #c3c4c7;padding:10px 12px;border-radius:4px;">'.esc_html(implode("\n", $sage_info_lines)).'</pre>';
            echo '</details>';
            // Page-info copy behavior is loaded through wp_enqueue_script().
            // 1.7.178: read-only summary of the block types actually stored in WordPress.
            // This is deliberately based on saved post meta, not on unsaved editor changes.
            if ($current_valid) {
                // The Free dashboard lists Free types; legacy/Pro types remain in saved data.
                $sage_type_names = [
                    'heading'=>'Título', 'text'=>'Texto', 'button'=>'Botão', 'image'=>'Imagem',
                    'video'=>'Vídeo', 'audio'=>'Áudio', 'columns'=>'Contêiner / Colunas',
                    'grid'=>'Grade profissional', 'gallery'=>'Galeria', 'spacer'=>'Espaço',
                    'divider'=>'Divisor', 'iconbox'=>'Caixa de ícone',
                    'iconlist'=>'Lista de ícones', 'socialicons'=>'Ícones sociais',
                    'starrating'=>'Avaliação por Estrelas',
                    'imagecompare'=>'Comparação de Imagens',
                    'simpletable'=>'Tabela Simples',
                    'blockquote'=>'Citações',
                    'breadcrumbs'=>'Breadcrumbs',
                    'sitelogo'=>'Logotipo do Site',
                ];
                $sage_saved_labels = [];
                foreach ($current_decoded as $sage_block) {
                    $sage_type = is_array($sage_block) && isset($sage_block['type']) && is_string($sage_block['type']) ? $sage_block['type'] : '';
                    $sage_saved_labels[] = isset($sage_type_names[$sage_type]) ? $sage_type_names[$sage_type] : ($sage_type !== '' ? 'Bloco legado ('. $sage_type .')' : 'Bloco sem tipo');
                }
                echo '<details class="sage-saved-block-summary" style="margin:8px 0 14px;max-width:760px;">';
                echo '<summary style="cursor:pointer;color:#2271b1;">Conferir blocos armazenados no WordPress ('.(int)count($sage_saved_labels).')</summary>';
                if ($sage_saved_labels) {
                    echo '<ol style="margin:7px 0 8px 23px;">';
                    foreach ($sage_saved_labels as $sage_saved_label) echo '<li>'.esc_html($sage_saved_label).'</li>';
                    echo '</ol>';
                } else {
                    echo '<p>Não há blocos armazenados nesta página.</p>';
                }
                echo '<p style="font-size:12px;color:#50575e;margin:0 0 8px;">Consulta somente leitura. Não inclui alterações ainda não salvas.</p>';
                echo '</details>';
            }
            // 1.7.166: show a plain, high-visibility read-only status directly below Save.
            // Do not rely on the WordPress .notice classes, which some admin styles hide.
            submit_button('Salvar no Sage Builder');
            if ($current_valid) {
                if ($same_as_last_save) {
                    echo '<p class="sage-save-state" role="status" style="display:block!important;visibility:visible!important;opacity:1!important;position:static!important;max-width:760px;margin:14px 0 18px!important;padding:12px 14px!important;background:#e8f7ed!important;color:#165c32!important;border:2px solid #25834b!important;border-radius:5px;font-weight:600;line-height:1.5;">✓ Salvamento confirmado: '.(int)count($current_decoded).' bloco(s) recuperado(s) do WordPress e correspondentes ao último salvamento verificado.</p>';
                } else {
                    echo '<p class="sage-save-state" role="status" style="display:block!important;visibility:visible!important;opacity:1!important;position:static!important;max-width:760px;margin:14px 0 18px!important;padding:12px 14px!important;background:#edf5ff!important;color:#164d7e!important;border:2px solid #2271b1!important;border-radius:5px;line-height:1.5;"><strong>Layout armazenado no WordPress:</strong> '.(int)count($current_decoded).' bloco(s). Ainda não há um salvamento com confirmação persistente nesta página. Não salve apenas para gerar a mensagem se não houver alterações.</p>';
                }
            } else {
                echo '<p class="sage-save-state" role="alert" style="display:block!important;margin:14px 0;padding:12px;border:2px solid #b32d2e;background:#fff1f1;color:#891919;">Layout armazenado inválido. Não salve antes de revisar os dados.</p>';
            }
            echo '</form>';
            if ($this->can_create_initial_pricing($id, $current_decoded)) {
                $sample = wp_json_encode([[
                    'type' => 'pricing', 'name' => 'Plano Demonstração', 'price' => '49,00',
                    'currency' => 'R$', 'period' => '/mês', 'description' => 'Dados fictícios',
                    'features' => 'Recurso de demonstração', 'buttonText' => '', 'url' => '', 'highlight' => false,
                ]]);
                echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
                echo '<input type="hidden" name="action" value="sage_builder_save"><input type="hidden" name="sage_page_id" value="'.(int)$id.'">';
                wp_nonce_field('sage_builder_save_'.$id);
                echo '<input type="hidden" name="sage_layout_base" value="'.esc_attr(hash('sha256', $current_stored_layout)).'">';
                echo '<input type="hidden" name="sage_layout_revision" value="'.esc_attr($current_revision).'">';
                echo '<input type="hidden" name="sage_builder_layout" value="'.esc_attr($sample).'">';
                submit_button('Criar e salvar Tabela de Preços fictícia', 'secondary', 'sage_create_initial_pricing');
                echo '</form>';
            }
            echo '<p><a href="'.esc_url(get_preview_post_link($id)).'" target="_blank" rel="noopener"><strong>Pré-visualizar página no site</strong></a> &nbsp; | &nbsp; <a href="'.esc_url(get_edit_post_link($id)).'">Abrir no WordPress para publicar</a></p>';
            $this->backup_panel($id); 
        } else {
            echo '<p>Crie uma nova página de teste. Suas páginas existentes, feitas no Elementor, não serão alteradas.</p>';
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
            echo '<input type="hidden" name="action" value="sage_builder_create">';
            wp_nonce_field('sage_builder_create');
            echo '<label for="sage_page_title"><strong>Título da nova página</strong></label> ';
            echo '<input name="sage_page_title" id="sage_page_title" required placeholder="Minha página de teste" style="width:300px">';
            submit_button('Criar página de teste', 'primary', 'submit', false);
            echo '</form>';
            $sage_ids = $this->sage_page_ids();
            $pages = $sage_ids ? get_posts(['post_type'=>'page', 'post_status'=>['draft','publish','private','pending'], 'post__in'=>$sage_ids, 'posts_per_page'=>100, 'orderby'=>'modified', 'order'=>'DESC', 'no_found_rows'=>true, 'update_post_meta_cache'=>false, 'update_post_term_cache'=>false]) : [];
            if ($pages) {echo '<h2>Páginas do Sage Builder</h2><ul>'; foreach ($pages as $page) {if (current_user_can('edit_post', $page->ID)) echo '<li><a href="'.esc_url(admin_url('admin.php?page=sage-page-builder&edit='.$page->ID)).'">'.esc_html($page->post_title).'</a> — '.esc_html($page->post_status).'</li>';} echo '</ul>';}
        }
        echo '</div>';
    }
    // One-time migration for existing Sage pages. Later edits keep the index current.
    // The scan uses the posts table only, with postmeta cached in batches.
    private function sage_page_ids() {
        $stored = get_option(self::PAGE_INDEX_OPTION, null);
        if (is_array($stored)) {
            return array_values(array_unique(array_filter(array_map('absint', $stored))));
        }
        $ids = [];
        $offset = 0;
        $size = 200;
        do {
            $batch = get_posts([
                'post_type' => 'page', 'post_status' => 'any', 'posts_per_page' => $size,
                'offset' => $offset, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC',
                'no_found_rows' => true, 'suppress_filters' => false,
                'update_post_meta_cache' => false, 'update_post_term_cache' => false,
            ]);
            if (!$batch) break;
            update_meta_cache('post', $batch);
            foreach ($batch as $page_id) {
                if (metadata_exists('post', $page_id, self::META)) $ids[] = (int) $page_id;
            }
            $offset += count($batch);
        } while (count($batch) === $size);
        add_option(self::PAGE_INDEX_OPTION, $ids, '', false);
        return $ids;
    }
    public function sync_page_index($meta_id, $post_id, $meta_key, $meta_value) {
        if ($meta_key !== self::META || get_post_type($post_id) !== 'page') return;
        $stored = get_option(self::PAGE_INDEX_OPTION, null);
        // An unbuilt index will be populated on first listing, including this page.
        if (!is_array($stored)) return;
        $ids = array_values(array_unique(array_filter(array_map('absint', $stored))));
        $post_id = (int) $post_id;
        $ids = array_values(array_diff($ids, [$post_id]));
        if (metadata_exists('post', $post_id, self::META)) $ids[] = $post_id;
        update_option(self::PAGE_INDEX_OPTION, array_values(array_unique($ids)), false);
    }
    public function box() {
        add_meta_box('sage_builder', 'Sage Page Builder', [$this, 'editor'], 'page', 'normal', 'high');
    }
    public function editor($post) {
        wp_nonce_field('sage_builder_save', 'sage_builder_nonce');
        $layout = get_post_meta($post->ID, self::META, true);
        echo '<p>Adicione componentes, arraste para reordenar e edite o conteúdo. Salve ou atualize a página para publicar.</p>';
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- layout_attribute escapes quotes and double-encodes entities to preserve exact JSON.
        echo '<div id="sage-builder-root" data-layout="'.self::layout_attribute(is_string($layout) ? $layout : '').'"></div>';
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- layout_attribute escapes quotes and double-encodes entities to preserve exact JSON.
        echo '<input type="hidden" id="sage_builder_layout" name="sage_builder_layout" value="'.self::layout_attribute(is_string($layout) ? $layout : '').'">';
    }
    public function enqueue($hook) {
        if ($hook === 'toplevel_page_sage-page-builder') {
            wp_enqueue_style('sage-builder-admin', plugin_dir_url(__FILE__).'assets/editor.css', [], filemtime(plugin_dir_path(__FILE__).'assets/editor.css'));
            wp_enqueue_script('sage-builder-i18n', plugin_dir_url(__FILE__).'assets/i18n.js', ['wp-i18n'], filemtime(plugin_dir_path(__FILE__).'assets/i18n.js'), true);
            wp_enqueue_script('sage-builder-page-info-copy', plugin_dir_url(__FILE__).'assets/page-info-copy.js', [], self::VERSION, true);
            wp_enqueue_media();
            wp_enqueue_script('sage-responsive-engine', plugin_dir_url(__FILE__).'assets/responsive-engine.js', [], self::VERSION, true);
            wp_enqueue_script('sage-global-styles-editor', plugin_dir_url(__FILE__).'assets/global-styles.js', [], self::VERSION, true);
            wp_localize_script('sage-global-styles-editor','SageGlobalStylesConfig',Sage_Global_Styles::config());
            wp_enqueue_script('sage-container-engine', plugin_dir_url(__FILE__).'assets/container-engine.js', ['sage-responsive-engine'], self::VERSION, true);
            wp_enqueue_script('sage-builder-extension-registry', plugin_dir_url(__FILE__).'assets/extension-registry.js', ['sage-responsive-engine'], self::VERSION.'-'.filemtime(__DIR__.'/assets/extension-registry.js'), true);
            $extension_dependencies = ['sage-builder-extension-registry'];
            foreach (Sage_Builder_Extension_Registry::instance()->all() as $extension) {
                if (wp_script_is($extension['editor_script'], 'registered')) $extension_dependencies[] = $extension['editor_script'];
            }
            // Guarantee the circular Pro adapter loads before the catalog is sealed,
            // even if extension discovery was incomplete during hook dispatch.
            if (wp_script_is('sage-pro-steps-extension', 'registered') && !in_array('sage-pro-steps-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-steps-extension';
            }
            if (wp_script_is('sage-pro-signal-extension', 'registered') && !in_array('sage-pro-signal-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-signal-extension';
            }
            if (wp_script_is('sage-pro-featurelist-extension', 'registered') && !in_array('sage-pro-featurelist-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-featurelist-extension';
            }
            if (wp_script_is('sage-pro-profilecard-extension', 'registered') && !in_array('sage-pro-profilecard-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-profilecard-extension';
            }
            if (wp_script_is('sage-pro-statcard-extension', 'registered') && !in_array('sage-pro-statcard-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-statcard-extension';
            }
            if (wp_script_is('sage-pro-downloadbutton-extension', 'registered') && !in_array('sage-pro-downloadbutton-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-downloadbutton-extension';
            }
            if (wp_script_is('sage-pro-whatsapp-extension', 'registered') && !in_array('sage-pro-whatsapp-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-whatsapp-extension';
            }
            if (wp_script_is('sage-pro-searchbar-extension', 'registered') && !in_array('sage-pro-searchbar-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-searchbar-extension';
            }
            if (wp_script_is('sage-pro-datatable-extension', 'registered') && !in_array('sage-pro-datatable-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-datatable-extension';
            }
            if (wp_script_is('sage-pro-copybutton-extension', 'registered') && !in_array('sage-pro-copybutton-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-copybutton-extension';
            }
            if (wp_script_is('sage-pro-floating-extension', 'registered') && !in_array('sage-pro-floating-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-floating-extension';
            }
            if (wp_script_is('sage-pro-ticker-extension', 'registered') && !in_array('sage-pro-ticker-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-ticker-extension';
            }
            if (wp_script_is('sage-pro-gradient-extension', 'registered') && !in_array('sage-pro-gradient-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-gradient-extension';
            }
            if (wp_script_is('sage-pro-quotecard-extension', 'registered') && !in_array('sage-pro-quotecard-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-quotecard-extension';
            }
            if (wp_script_is('sage-pro-trustseal-extension', 'registered') && !in_array('sage-pro-trustseal-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-trustseal-extension';
            }
            if (wp_script_is('sage-pro-alertstrip-extension', 'registered') && !in_array('sage-pro-alertstrip-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-alertstrip-extension';
            }
            if (wp_script_is('sage-pro-infocard-extension', 'registered') && !in_array('sage-pro-infocard-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-infocard-extension';
            }
            if (wp_script_is('sage-pro-stepbadge-extension', 'registered') && !in_array('sage-pro-stepbadge-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-stepbadge-extension';
            }
            if (wp_script_is('sage-pro-progressbar-extension', 'registered') && !in_array('sage-pro-progressbar-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-progressbar-extension';
            }
            if (wp_script_is('sage-pro-captiondivider-extension', 'registered') && !in_array('sage-pro-captiondivider-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-captiondivider-extension';
            }
            if (wp_script_is('sage-pro-discountmeter-extension', 'registered') && !in_array('sage-pro-discountmeter-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-discountmeter-extension';
            }
            if (wp_script_is('sage-pro-goaltracker-extension', 'registered') && !in_array('sage-pro-goaltracker-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-goaltracker-extension';
            }
            if (wp_script_is('sage-pro-ringmeter-extension', 'registered') && !in_array('sage-pro-ringmeter-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-ringmeter-extension';
            }
            if (wp_script_is('sage-pro-thermogauge-extension', 'registered') && !in_array('sage-pro-thermogauge-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-thermogauge-extension';
            }
            if (wp_script_is('sage-pro-trafficlight-extension', 'registered') && !in_array('sage-pro-trafficlight-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-trafficlight-extension';
            }
            if (wp_script_is('sage-pro-priorityflag-extension', 'registered') && !in_array('sage-pro-priorityflag-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-priorityflag-extension';
            }
            if (wp_script_is('sage-pro-deadlinebadge-extension', 'registered') && !in_array('sage-pro-deadlinebadge-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-deadlinebadge-extension';
            }
            if (wp_script_is('sage-pro-stockmeter-extension', 'registered') && !in_array('sage-pro-stockmeter-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-stockmeter-extension';
            }
            if (wp_script_is('sage-pro-satisfaction-extension', 'registered') && !in_array('sage-pro-satisfaction-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-satisfaction-extension';
            }
            if (wp_script_is('sage-pro-batterylevel-extension', 'registered') && !in_array('sage-pro-batterylevel-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-batterylevel-extension';
            }
            if (wp_script_is('sage-pro-wifisignal-extension', 'registered') && !in_array('sage-pro-wifisignal-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-wifisignal-extension';
            }
            if (wp_script_is('sage-pro-heartscore-extension', 'registered') && !in_array('sage-pro-heartscore-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-heartscore-extension';
            }
            if (wp_script_is('sage-pro-qualityscale-extension', 'registered') && !in_array('sage-pro-qualityscale-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-qualityscale-extension';
            }
            if (wp_script_is('sage-pro-riskscale-extension', 'registered') && !in_array('sage-pro-riskscale-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-riskscale-extension';
            }
            if (wp_script_is('sage-pro-occupancy-extension', 'registered') && !in_array('sage-pro-occupancy-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-occupancy-extension';
            }
            if (wp_script_is('sage-pro-moodscale-extension', 'registered') && !in_array('sage-pro-moodscale-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-moodscale-extension';
            }
            if (wp_script_is('sage-pro-speedometer-extension', 'registered') && !in_array('sage-pro-speedometer-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-speedometer-extension';
            }
            if (wp_script_is('sage-pro-medalrank-extension', 'registered') && !in_array('sage-pro-medalrank-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-medalrank-extension';
            }
            if (wp_script_is('sage-pro-servicestatus-extension', 'registered') && !in_array('sage-pro-servicestatus-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-servicestatus-extension';
            }
            if (wp_script_is('sage-pro-projectstatus-extension', 'registered') && !in_array('sage-pro-projectstatus-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-projectstatus-extension';
            }
            if (wp_script_is('sage-pro-deliverystatus-extension', 'registered') && !in_array('sage-pro-deliverystatus-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-deliverystatus-extension';
            }
            if (wp_script_is('sage-pro-paymentstatus-extension', 'registered') && !in_array('sage-pro-paymentstatus-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-paymentstatus-extension';
            }
            if (wp_script_is('sage-pro-approvalstatus-extension', 'registered') && !in_array('sage-pro-approvalstatus-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-approvalstatus-extension';
            }
            if (wp_script_is('sage-pro-verificationstatus-extension', 'registered') && !in_array('sage-pro-verificationstatus-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-verificationstatus-extension';
            }
            if (wp_script_is('sage-pro-slastatus-extension', 'registered') && !in_array('sage-pro-slastatus-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-slastatus-extension';
            }
            if (wp_script_is('sage-pro-connectionstatus-extension', 'registered') && !in_array('sage-pro-connectionstatus-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-connectionstatus-extension';
            }
            if (wp_script_is('sage-pro-backupstatus-extension', 'registered') && !in_array('sage-pro-backupstatus-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-backupstatus-extension';
            }
            if (wp_script_is('sage-pro-maintenancestatus-extension', 'registered') && !in_array('sage-pro-maintenancestatus-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-maintenancestatus-extension';
            }
            if (wp_script_is('sage-pro-publicationstatus-extension', 'registered') && !in_array('sage-pro-publicationstatus-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-publicationstatus-extension';
            }
            // Load the Pro synchronization adapter as a dependency of extensions-ready.
            // The adapter must run before the JS registry is sealed. Rely on the
            // registered provider contract, not the save-ready status of the layout.
            $sync_provider = Sage_Builder_Extension_Registry::instance()->get('sage-pro/syncstatus');
            if (is_array($sync_provider)) {
                $sync_handle = 'sage-pro-syncstatus-extension';
                if (!wp_script_is($sync_handle, 'registered')) {
                    $sync_plugin = WP_PLUGIN_DIR . '/sage-page-builder-pro/sage-page-builder-pro.php';
                    $sync_file = dirname($sync_plugin) . '/assets/syncstatus-extension.js';
                    if (is_file($sync_file)) {
                        wp_register_script(
                            $sync_handle,
                            plugins_url('assets/syncstatus-extension.js', $sync_plugin),
                            ['sage-builder-extension-registry'],
                            (string) filemtime($sync_file),
                            true
                        );
                    }
                }
                if (wp_script_is($sync_handle, 'registered') && !in_array($sync_handle, $extension_dependencies, true)) {
                    $extension_dependencies[] = $sync_handle;
                }
            }
            // Load the Pro audit adapter as a dependency of extensions-ready.
            // The adapter must run before the JS registry is sealed. Rely on the
            // registered provider contract, not the save-ready status of the layout.
            $audit_provider = Sage_Builder_Extension_Registry::instance()->get('sage-pro/auditstatus');
            if (is_array($audit_provider)) {
                $audit_handle = 'sage-pro-auditstatus-extension';
                if (!wp_script_is($audit_handle, 'registered')) {
                    $audit_plugin = WP_PLUGIN_DIR . '/sage-page-builder-pro/sage-page-builder-pro.php';
                    $audit_file = dirname($audit_plugin) . '/assets/auditstatus-extension.js';
                    if (is_file($audit_file)) {
                        wp_register_script(
                            $audit_handle,
                            plugins_url('assets/auditstatus-extension.js', $audit_plugin),
                            ['sage-builder-extension-registry'],
                            (string) filemtime($audit_file),
                            true
                        );
                    }
                }
                if (wp_script_is($audit_handle, 'registered') && !in_array($audit_handle, $extension_dependencies, true)) {
                    $extension_dependencies[] = $audit_handle;
                }
            }
            // Load the Pro audit adapter as a dependency of extensions-ready.
            // The adapter must run before the JS registry is sealed. Rely on the
            // registered provider contract, not the save-ready status of the layout.
            $audit_provider = Sage_Builder_Extension_Registry::instance()->get('sage-pro/auditstatus');
            if (is_array($audit_provider)) {
                $audit_handle = 'sage-pro-auditstatus-extension';
                if (!wp_script_is($audit_handle, 'registered')) {
                    $audit_plugin = WP_PLUGIN_DIR . '/sage-page-builder-pro/sage-page-builder-pro.php';
                    $audit_file = dirname($audit_plugin) . '/assets/auditstatus-extension.js';
                    if (is_file($audit_file)) {
                        wp_register_script(
                            $audit_handle,
                            plugins_url('assets/auditstatus-extension.js', $audit_plugin),
                            ['sage-builder-extension-registry'],
                            (string) filemtime($audit_file),
                            true
                        );
                    }
                }
                if (wp_script_is($audit_handle, 'registered') && !in_array($audit_handle, $extension_dependencies, true)) {
                    $extension_dependencies[] = $audit_handle;
                }
            }
            // Load the Pro audit adapter as a dependency of extensions-ready.
            // The adapter must run before the JS registry is sealed. Rely on the
            // registered provider contract, not the save-ready status of the layout.
            $audit_provider = Sage_Builder_Extension_Registry::instance()->get('sage-pro/syncstatus');
            if (is_array($audit_provider)) {
                $audit_handle = 'sage-pro-syncstatus-extension';
                if (!wp_script_is($audit_handle, 'registered')) {
                    $audit_plugin = WP_PLUGIN_DIR . '/sage-page-builder-pro/sage-page-builder-pro.php';
                    $audit_file = dirname($audit_plugin) . '/assets/syncstatus-extension.js';
                    if (is_file($audit_file)) {
                        wp_register_script(
                            $audit_handle,
                            plugins_url('assets/syncstatus-extension.js', $audit_plugin),
                            ['sage-builder-extension-registry'],
                            (string) filemtime($audit_file),
                            true
                        );
                    }
                }
                if (wp_script_is($audit_handle, 'registered') && !in_array($audit_handle, $extension_dependencies, true)) {
                    $extension_dependencies[] = $audit_handle;
                }
            }
            // Load the Pro audit adapter as a dependency of extensions-ready.
            // The adapter must run before the JS registry is sealed. Rely on the
            // registered provider contract, not the save-ready status of the layout.
            $audit_provider = Sage_Builder_Extension_Registry::instance()->get('sage-pro/deploymentstatus');
            if (is_array($audit_provider)) {
                $audit_handle = 'sage-pro-deploymentstatus-extension';
                if (!wp_script_is($audit_handle, 'registered')) {
                    $audit_plugin = WP_PLUGIN_DIR . '/sage-page-builder-pro/sage-page-builder-pro.php';
                    $audit_file = dirname($audit_plugin) . '/assets/deploymentstatus-extension.js';
                    if (is_file($audit_file)) {
                        wp_register_script(
                            $audit_handle,
                            plugins_url('assets/deploymentstatus-extension.js', $audit_plugin),
                            ['sage-builder-extension-registry'],
                            (string) filemtime($audit_file),
                            true
                        );
                    }
                }
                if (wp_script_is($audit_handle, 'registered') && !in_array($audit_handle, $extension_dependencies, true)) {
                    $extension_dependencies[] = $audit_handle;
                }
            }
            if (wp_script_is('sage-pro-enrollmentstatus-extension', 'registered') && !in_array('sage-pro-enrollmentstatus-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-enrollmentstatus-extension';
            }
            if (wp_script_is('sage-pro-supportstatus-extension', 'registered') && !in_array('sage-pro-supportstatus-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-supportstatus-extension';
            }
            if (wp_script_is('sage-pro-npsscore-extension', 'registered') && !in_array('sage-pro-npsscore-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-npsscore-extension';
            }
            if (wp_script_is('sage-pro-safetyindex-extension', 'registered') && !in_array('sage-pro-safetyindex-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-safetyindex-extension';
            }
            if (wp_script_is('sage-pro-reliability-extension', 'registered') && !in_array('sage-pro-reliability-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-reliability-extension';
            }
            if (wp_script_is('sage-pro-trendmetric-extension', 'registered') && !in_array('sage-pro-trendmetric-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-trendmetric-extension';
            }
            if (wp_script_is('sage-pro-highlightbox-extension', 'registered') && !in_array('sage-pro-highlightbox-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-highlightbox-extension';
            }
            if (wp_script_is('sage-pro-divider-extension', 'registered') && !in_array('sage-pro-divider-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-divider-extension';
            }
            if (wp_script_is('sage-pro-badge-extension', 'registered') && !in_array('sage-pro-badge-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-badge-extension';
            }
            if (wp_script_is('sage-pro-animated-extension', 'registered') && !in_array('sage-pro-animated-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-animated-extension';
            }
            if (wp_script_is('sage-pro-rating-extension', 'registered') && !in_array('sage-pro-rating-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-rating-extension';
            }
            if (wp_script_is('sage-pro-circle-extension', 'registered') && !in_array('sage-pro-circle-extension', $extension_dependencies, true)) {
                $extension_dependencies[] = 'sage-pro-circle-extension';
            }
            wp_enqueue_script('sage-builder-extensions-ready', plugin_dir_url(__FILE__).'assets/extensions-ready.js', $extension_dependencies, self::VERSION.'-'.filemtime(__DIR__.'/assets/extensions-ready.js'), true);
            wp_enqueue_script('sage-builder-admin', plugin_dir_url(__FILE__).'assets/editor.js', ['media-views', 'sage-builder-extensions-ready', 'sage-responsive-engine', 'sage-container-engine', 'sage-global-styles-editor'], self::VERSION.'-'.filemtime(plugin_dir_path(__FILE__).'assets/editor.js'), true);
            wp_localize_script('sage-builder-admin', 'SageBuilder08', ['responsiveNonce'=>wp_create_nonce('sage_responsive_preview'),'codeNonce'=>wp_create_nonce('sage_free_code_preview'),'canCodeHtml'=>current_user_can('unfiltered_html'),'ajaxUrl'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('sage_builder_templates'),'version'=>self::VERSION,'menuSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/menu'),'gallerySave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/gallery'),'mixedSave'=>1,'pricingSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/pricing'),'accordionSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/accordion'),'tabsSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/tabs'),'ctaSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/cta'),'testimonialSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/testimonial'),'noticeSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/notice'),'counterSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/counter'),'countdownSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/countdown'),'flipboxSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/flipbox'),'carouselSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/carousel'),'hotspotSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/hotspot'),'contactSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/contact'),'tooltipSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/tooltip'),'modalSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/modal'),'timelineSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/timeline'),'compareSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/compare'),'circleSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/circle'),'ratingSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/rating'),'animatedSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/animated'),'badgeSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/badge'),'dividerSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/divider'),'highlightboxSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/highlightbox'),'quotecardSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/quotecard'),'trustsealSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/trustseal'),'alertstripSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/alertstrip'),'infocardSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/infocard'),'stepbadgeSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/stepbadge'),'progressbarSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/progressbar'),'captiondividerSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/captiondivider'),'trendmetricSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/trendmetric'),'discountmeterSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/discountmeter'),'goaltrackerSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/goaltracker'),'ringmeterSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/ringmeter'),'thermogaugeSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/thermogauge'),'trafficlightSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/trafficlight'),'priorityflagSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/priorityflag'),'deadlinebadgeSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/deadlinebadge'),'stockmeterSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/stockmeter'),'satisfactionSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/satisfaction'),'batterylevelSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/batterylevel'),'wifisignalSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/wifisignal'),'heartscoreSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/heartscore'),'qualityscaleSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/qualityscale'),'riskscaleSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/riskscale'),'occupancySave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/occupancy'),'moodscaleSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/moodscale'),'speedometerSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/speedometer'),'medalrankSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/medalrank'),'servicestatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/servicestatus'),'projectstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/projectstatus'),'deliverystatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/deliverystatus'),'paymentstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/paymentstatus'),'approvalstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/approvalstatus'),'verificationstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/verificationstatus'),'slastatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/slastatus'),'connectionstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/connectionstatus'),'backupstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/backupstatus'),'maintenancestatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/maintenancestatus'),'publicationstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/publicationstatus'),'syncstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/syncstatus'),'auditstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/auditstatus'),'deploymentstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/deploymentstatus'),'homologationstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/homologationstatus'),'reviewstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/reviewstatus'),'enrollmentstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/enrollmentstatus'),'supportstatusSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/supportstatus'),'npsscoreSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/npsscore'),'safetyindexSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/safetyindex'),'reliabilitySave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/reliability'),'gradientSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/gradient'),'floatingSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/floating'),'copybuttonSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/copybutton'),'featurelistSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/featurelist'),'profilecardSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/profilecard'),'statcardSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/statcard'),'datatableSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/datatable'),'searchbarSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/searchbar'),'whatsappSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/whatsapp'),'downloadbuttonSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/downloadbutton'),'tickerSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/ticker'),'signalSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/signal'),'stepsSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/steps'),'progressSave'=>Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/progress')]);
            // Correção defensiva para catálogos antigos retidos em cache de navegador/CDN.
            return;
        }
        // Botão junto às ações do editor de blocos; novas páginas são salvas como rascunho antes de abrir.
        if (in_array($hook, ['post.php', 'post-new.php'], true)) {
            $sage_screen = get_current_screen();
            // Integracao somente com o editor de blocos; nao interferir no editor classico/Elementor.
            $is_block_editor = $sage_screen && method_exists($sage_screen, 'is_block_editor') && $sage_screen->is_block_editor();
            $editing_id = $this->query_page_id('post');
            $existing_elementor = $editing_id && get_post_meta($editing_id, '_elementor_edit_mode', true) === 'builder'
                && !metadata_exists('post', $editing_id, self::META);
            if ($sage_screen && $sage_screen->post_type === 'page' && $is_block_editor
                && current_user_can('edit_pages') && !$existing_elementor) {
                $button_js = plugin_dir_path(__FILE__).'assets/open-editor.js';
                wp_enqueue_script('sage-builder-open-editor', plugin_dir_url(__FILE__).'assets/open-editor.js', ['wp-data','wp-dom-ready'], filemtime($button_js), true);
                wp_localize_script('sage-builder-open-editor', 'SageOpenEditor', [
                    'codeNonce'=>wp_create_nonce('sage_free_code_preview'),'canCodeHtml'=>current_user_can('unfiltered_html'),'ajaxUrl'=>admin_url('admin-ajax.php'),
                    'nonce'=>wp_create_nonce('sage_builder_open_page'),
                    'label'=>'Editar com Sage Page Builder',
                ]);
            }
        }
        // Não carregar CSS/JS do construtor dentro do editor nativo de páginas.
        return;
    }
    public function save($post_id) {
        // Native editor saves may fire for revisions/autosaves or other post types.
        // Never write Sage layout metadata outside an actual editable page.
        if (!is_numeric($post_id) || (int) $post_id < 1) return;
        $post_id = (int) $post_id;
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) return;
        if (get_post_type($post_id) !== 'page') return;
        if (!isset($_POST['sage_builder_nonce']) || !is_string($_POST['sage_builder_nonce'])
            || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sage_builder_nonce'])), 'sage_builder_save')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_page', $post_id)) return;
        $incoming = $this->posted_layout_json();
        if ($incoming === null) return;
        $existing=get_post_meta($post_id,self::META,true);
        if (!is_string($existing) || !is_array(json_decode($existing,true))) return;
        if (!is_string($incoming) || !$this->valid_layout($incoming, true)) return;
        $base = filter_input(INPUT_POST, 'sage_layout_base', FILTER_UNSAFE_RAW);
        $revision = filter_input(INPUT_POST, 'sage_layout_revision', FILTER_UNSAFE_RAW);
        if ($this->store_layout($post_id, $incoming, $base, false, null, $revision)) $this->ensure_content_block($post_id);
    }
    /** Only Free widgets are accepted from the Gutenberg converter. */
    public function normalize_gutenberg_layout(array $items) {
        $clean=[];
        foreach($items as $item) {
            if(!$this->valid_layout_item($item,false,false))return new WP_Error('import_schema','Bloco convertido fora do esquema Free.');
            $value=$this->clean_item($item);if(!is_array($value))return new WP_Error('import_schema','Não foi possível normalizar o bloco.');
            $clean[]=$value;
        }
        $json=wp_json_encode($clean,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        return is_string($json)&&$this->valid_layout($json,false)?$clean:new WP_Error('import_schema','Layout convertido inválido ou muito grande.');
    }
    public function preview_gutenberg_layout(array $items): string {
        $clean=$this->normalize_gutenberg_layout($items);if(is_wp_error($clean))return '';
        $html='';foreach($clean as $item)$html.=$this->render_item($item);return $html;
    }
    private function clean_item($item, $depth = 0) {
        $clean = $this->clean_item_content($item, $depth);
        if (!is_array($clean) || !is_array($item) || !array_key_exists('sageResponsive', $item)) return $clean;
        $responsive = Sage_Responsive_Engine::sanitize($item['sageResponsive']);
        if ($responsive === false) return null;
        if ($responsive) $clean['sageResponsive'] = $responsive;
        return $clean;
    }
    private function clean_item_content($item, $depth = 0) {
        if (!is_array($item) || !isset($item['type'])) return null;
        $type = $item['type'];
        if (!in_array($type, self::FREE_WIDGETS, true)) return null;
        if (in_array($type,['columns','grid'],true) && $depth >= 8) return null;
        if($type==='shared_component'&&isset($item['value'])&&(!is_string($item['value'])||($item['value']!==''&&!preg_match('/^[1-9][0-9]{0,17}$/D',$item['value']))))return null;
        if ($type === 'sidebar_drawer') return Sage_Free_Sidebar_Drawer::clean($item, $depth);
        $value = isset($item['value']) && is_string($item['value']) ? substr($item['value'], 0, 10000) : '';
        if ($type === 'free_custom_html') $value = Sage_Free_Code_Widgets::clean_html(is_string($item['value'] ?? null) ? $item['value'] : '');
        elseif ($type === 'free_shortcode') $value = wp_kses_post(is_string($item['value'] ?? null) ? $item['value'] : '');
        elseif ($type === 'text') $value = wp_kses_post($value);
        elseif (in_array($type,['image','video','audio'],true)) $value = esc_url_raw($value);
        else $value = sanitize_text_field($value);
        $entry = Sage_Gutenberg_Widget_Attrs::clean(['type'=>$type,'value'=>$value],$item);
        if ($type === 'free_custom_html') {
            $entry['htmlCss']=current_user_can('unfiltered_html') && is_string($item['htmlCss'] ?? null) ? $item['htmlCss'] : '';
            $entry['htmlHeight']=min(2000,max(120,(int)($item['htmlHeight'] ?? 480)));
        }
        if ($type === 'button') $entry['newTab'] = !empty($item['newTab']);
        if ($type === 'button') $entry['url'] = isset($item['url']) ? esc_url_raw($item['url']) : '';
        if (in_array($type,['video','audio'],true)) $entry['mediaTitle'] = isset($item['mediaTitle']) ? sanitize_text_field($item['mediaTitle']) : '';
        // Pro-only navmenu and alertbox sanitizers removed: neither type is accepted by the Free allowlist.
        if ($type === 'sitelogo') {
            $entry['logoWidth'] = min(600, max(40, (int)($item['logoWidth'] ?? 180)));
            $entry['logoAlign'] = in_array(($item['logoAlign'] ?? ''), ['left', 'center', 'right'], true) ? $item['logoAlign'] : 'left';
            $entry['logoLinkHome'] = !array_key_exists('logoLinkHome', $item) || !empty($item['logoLinkHome']);
        }
        if ($type === 'breadcrumbs') {
            $entry['crumbShowHome'] = !array_key_exists('crumbShowHome', $item) || !empty($item['crumbShowHome']);
            $entry['crumbShowCurrent'] = !array_key_exists('crumbShowCurrent', $item) || !empty($item['crumbShowCurrent']);
            $entry['crumbHomeLabel'] = isset($item['crumbHomeLabel']) && is_string($item['crumbHomeLabel'])
                ? sanitize_text_field(substr($item['crumbHomeLabel'], 0, 80)) : '';
            $entry['crumbSeparator'] = in_array(($item['crumbSeparator'] ?? ''), ['slash', 'chevron', 'dot'], true)
                ? $item['crumbSeparator'] : 'chevron';
        }
        if ($type === 'blockquote') {
            foreach (['quoteText' => 2500, 'quoteAuthor' => 150, 'quoteSource' => 180] as $key => $limit) {
                $raw = $item[$key] ?? '';
                $entry[$key] = is_string($raw) ? sanitize_text_field(substr($raw, 0, $limit)) : '';
            }
            $entry['quoteStyle'] = in_array(($item['quoteStyle'] ?? ''), ['plain', 'border', 'card'], true) ? $item['quoteStyle'] : 'border';
            $entry['quoteAlign'] = in_array(($item['quoteAlign'] ?? ''), ['left', 'center', 'right'], true) ? $item['quoteAlign'] : 'left';
            $entry['quoteColor'] = sanitize_hex_color((string)($item['quoteColor'] ?? '#2563eb')) ?: '#2563eb';
        }
        if ($type === 'simpletable') {
            // Tab-separated table cells, max 20 rows x 8 columns; no HTML permitted.
            $raw = $item['tableData'] ?? '';
            if (!is_string($raw)) $raw = '';
            $lines = preg_split('/\r\n|\r|\n/', substr($raw, 0, 16000));
            $normalized = [];
            foreach (array_slice($lines, 0, 20) as $line) {
                $cells = array_slice(explode("\t", $line), 0, 8);
                $normalized[] = implode("\t", array_map(static function ($cell) {
                    return sanitize_text_field(substr($cell, 0, 250));
                }, $cells));
            }
            $entry['tableData'] = implode("\n", $normalized);
            $entry['tableHeader'] = !array_key_exists('tableHeader', $item) || !empty($item['tableHeader']);
            $entry['tableCaption'] = sanitize_text_field(substr((string) ($item['tableCaption'] ?? ''), 0, 180));
            $entry['tableStriped'] = !empty($item['tableStriped']);
        }
        if ($type === 'imagecompare') {
            foreach (['compareBefore', 'compareAfter'] as $key) {
                $raw = $item[$key] ?? '';
                $entry[$key] = is_string($raw) ? esc_url_raw(substr($raw, 0, 2048), ['http','https']) : '';
            }
            foreach (['compareBeforeAlt', 'compareAfterAlt', 'compareBeforeLabel', 'compareAfterLabel'] as $key) {
                $raw = $item[$key] ?? '';
                $entry[$key] = is_string($raw) ? sanitize_text_field(substr($raw, 0, 300)) : '';
            }
            $entry['comparePosition'] = min(100, max(0, (int) ($item['comparePosition'] ?? 50)));
            $entry['compareOrientation'] = ($item['compareOrientation'] ?? '') === 'vertical' ? 'vertical' : 'horizontal';
        }
        if ($type === 'starrating') {
            $score = $item['ratingScore'] ?? 4.5;
            $scale = $item['ratingScale'] ?? 5;
            $entry['ratingScale'] = in_array((int) $scale, [5, 10], true) ? (int) $scale : 5;
            $entry['ratingScore'] = is_numeric($score)
                ? round(min($entry['ratingScale'], max(0, (float) $score)) * 2) / 2
                : 0;
            $entry['ratingLabel'] = sanitize_text_field(substr((string) ($item['ratingLabel'] ?? ''), 0, 160));
            $entry['ratingShowValue'] = !array_key_exists('ratingShowValue', $item) || !empty($item['ratingShowValue']);
            $entry['ratingColor'] = sanitize_hex_color((string) ($item['ratingColor'] ?? '#e5ab22')) ?: '#e5ab22';
            $entry['ratingSize'] = min(48, max(16, (int) ($item['ratingSize'] ?? 28)));
        }
        if ($type === 'socialicons') {
            $entry['socialHeading']=sanitize_text_field(substr((string)($item['socialHeading']??''),0,120));
            $entry['socialColor']=sanitize_hex_color((string)($item['socialColor']??'#2563eb')) ?: '#2563eb';
            foreach (['instagram','facebook','youtube','linkedin','whatsapp'] as $network) {
                $entry['social_'.$network]=esc_url_raw(substr((string)($item['social_'.$network]??''),0,1000));
            }
        }
        if ($type === 'iconlist') {
            $entry['iconListItems']=sanitize_textarea_field(substr((string)($item['iconListItems']??''),0,1800));
            $entry['iconListSymbol']=in_array(($item['iconListSymbol']??''),['check','star','arrow','heart'],true)?$item['iconListSymbol']:'check';
            $entry['iconListColor']=sanitize_hex_color((string)($item['iconListColor']??'#16a34a')) ?: '#16a34a';
        }
        if ($type === 'iconbox') {
            $allowed=['star','check','heart','book','lightbulb','globe','music','plane','mail','phone'];
            $icon=sanitize_key((string)($item['iconBoxIcon']??'star'));
            $entry['iconBoxIcon']=in_array($icon,$allowed,true)?$icon:'star';
            $entry['iconBoxTitle']=sanitize_text_field(substr((string)($item['iconBoxTitle']??''),0,160));
            $entry['iconBoxText']=sanitize_textarea_field(substr((string)($item['iconBoxText']??''),0,2000));
            $c=(string)($item['iconBoxColor']??'#2563eb');
            $entry['iconBoxColor']=preg_match('/^#[0-9a-fA-F]{6}$/',$c)?$c:'#2563eb';
        }
        if ($type === 'divider') {
            $entry['dividerThickness']=min(10,max(1,(int)($item['dividerThickness']??2)));
            $entry['dividerWidth']=min(100,max(10,(int)($item['dividerWidth']??100)));
            $color=(string)($item['dividerColor']??'#ccd8e5');
            $entry['dividerColor']=preg_match('/^#[0-9a-fA-F]{6}$/',$color)?$color:'#ccd8e5';
        }
        if ($type === 'gallery') {
            $entry['galleryColumns']=min(4,max(2,(int)($item['galleryColumns']??3)));
            $entry['galleryImages']=[];
            if (!empty($item['galleryImages']) && is_array($item['galleryImages'])) {
                foreach (array_slice($item['galleryImages'],0,24) as $picture) {
                    if (!is_array($picture)) continue;
                    // Alpha 0.1.28: validate gallery fields before WordPress sanitizers.
                    // Reject malformed URLs; retain image order and supported metadata.
                    $raw_url=$picture['url']??'';
                    if (!is_string($raw_url) || $raw_url==='') continue;
                    $url=esc_url_raw($raw_url, ['http','https']);
                    // Alpha 0.1.29: WordPress Studio uses local site domains that
                    // wp_http_validate_url() intentionally rejects as non-public.
                    // Permit a same-site HTTP(S) image without relaxing remote URL checks.
                    $image_host=wp_parse_url($url, PHP_URL_HOST);
                    $site_host=wp_parse_url(home_url('/'), PHP_URL_HOST);
                    $same_site=is_string($image_host) && is_string($site_host)
                        && $image_host!=='' && strcasecmp($image_host,$site_host)===0;
                    if (!$url || (!$same_site && !wp_http_validate_url($url))) continue;
                    $raw_alt=$picture['alt']??'';
                    $raw_caption=$picture['caption']??'';
                    $alt=is_string($raw_alt) ? sanitize_text_field(substr($raw_alt,0,500)) : '';
                    $caption=is_string($raw_caption) ? sanitize_text_field(substr($raw_caption,0,1000)) : '';
                    $entry['galleryImages'][]=['url'=>$url,'alt'=>$alt,'caption'=>$caption];
                }
            }
        }
        if ($type === 'video') $entry['videoAspect'] = in_array($item['videoAspect']??'16:9',['16:9','4:3','auto'],true) ? ($item['videoAspect']??'16:9') : '16:9';
        if ($type === 'video') $entry['videoPoster'] = isset($item['videoPoster']) ? esc_url_raw($item['videoPoster']) : '';
        if ($type === 'video') {
            $video_source = $item['videoSource'] ?? 'auto';
            $entry['videoSource'] = is_string($video_source) && in_array($video_source, ['auto','youtube','vimeo','dailymotion','videopress','hosted'], true) ? $video_source : 'auto';
            foreach (['videoAutoplay','videoMuted','videoLoop','videoControls','videoCaptions','videoPrivacy'] as $key) $entry[$key] = $key==='videoControls' ? (!array_key_exists($key,$item) || !empty($item[$key])) : !empty($item[$key]);
            foreach (['videoStart','videoEnd'] as $key) $entry[$key] = isset($item[$key]) && is_numeric($item[$key]) ? max(0,min(86400,(int)$item[$key])) : 0;
            $entry['videoCaptionsUrl'] = isset($item['videoCaptionsUrl']) ? esc_url_raw($item['videoCaptionsUrl']) : '';
        }
        if ($type === 'image') {
            $entry['alt'] = isset($item['alt']) ? sanitize_text_field($item['alt']) : '';
            $entry['imageCaption'] = isset($item['imageCaption']) ? sanitize_text_field($item['imageCaption']) : '';
            $entry['imageCaptionAlign'] = in_array(($item['imageCaptionAlign'] ?? 'center'), ['left','center','right'], true) ? ($item['imageCaptionAlign'] ?? 'center') : 'center';
            $entry['imageCaptionSize'] = in_array((int)($item['imageCaptionSize'] ?? 14), [12,14,16,18,20], true) ? (int)($item['imageCaptionSize'] ?? 14) : 14;
            $entry['imageCaptionWeight'] = (($item['imageCaptionWeight'] ?? 'normal') === 'bold') ? 'bold' : 'normal';
            $entry['imageCaptionStyle'] = (($item['imageCaptionStyle'] ?? 'normal') === 'italic') ? 'italic' : 'normal';
            $entry['imageCaptionDecoration'] = (($item['imageCaptionDecoration'] ?? 'none') === 'underline') ? 'underline' : 'none';
            $entry['imageCaptionGap'] = in_array((int)($item['imageCaptionGap'] ?? 8), [0,4,8,12,16,24], true) ? (int)($item['imageCaptionGap'] ?? 8) : 8;
            $entry['imageCaptionPadding'] = in_array((int)($item['imageCaptionPadding'] ?? 6), [0,4,6,8,12,16], true) ? (int)($item['imageCaptionPadding'] ?? 6) : 6;
            $entry['imageCaptionRadius'] = in_array((int)($item['imageCaptionRadius'] ?? 0), [0,4,8,12,16,24], true) ? (int)($item['imageCaptionRadius'] ?? 0) : 0;
            $entry['imageCaptionBorder'] = in_array((int)($item['imageCaptionBorder'] ?? 0), [0,1,2,3], true) ? (int)($item['imageCaptionBorder'] ?? 0) : 0;
            $entry['imageCaptionBorderStyle'] = in_array(($item['imageCaptionBorderStyle'] ?? 'solid'), ['solid','dashed','dotted','double'], true) ? ($item['imageCaptionBorderStyle'] ?? 'solid') : 'solid';
            $entry['imageCaptionLetterSpacing'] = in_array((int)($item['imageCaptionLetterSpacing'] ?? 0), [0,1,2,3], true) ? (int)($item['imageCaptionLetterSpacing'] ?? 0) : 0;
            $entry['imageCaptionLineHeight'] = in_array((int)($item['imageCaptionLineHeight'] ?? 140), [120,140,160,180,200], true) ? (int)($item['imageCaptionLineHeight'] ?? 140) : 140;
            $entry['imageCaptionFont'] = in_array(($item['imageCaptionFont'] ?? 'inherit'), ['inherit','arial','georgia','verdana','tahoma','trebuchet','times','courier','palatino','segoe','lucida','impact','system'], true) ? ($item['imageCaptionFont'] ?? 'inherit') : 'inherit';
            $entry['imageCaptionTransform'] = in_array(($item['imageCaptionTransform'] ?? 'none'), ['none','uppercase','lowercase','capitalize'], true) ? ($item['imageCaptionTransform'] ?? 'none') : 'none';
            $entry['imageCaptionBorderColor'] = sanitize_hex_color((string)($item['imageCaptionBorderColor'] ?? '#64748b')) ?: '#64748b';
            $entry['imageCaptionBackground'] = (($item['imageCaptionBackground'] ?? 'transparent') === 'transparent' ? 'transparent' : (sanitize_hex_color((string)($item['imageCaptionBackground'] ?? '')) ?: 'transparent'));
            $entry['imageCaptionColor'] = (($item['imageCaptionColor'] ?? 'inherit') === 'inherit' ? 'inherit' : (sanitize_hex_color($item['imageCaptionColor'] ?? '') ?: 'inherit'));
            $entry['imageLink'] = !empty($item['imageLink']) ? esc_url_raw((string)$item['imageLink'], ['http','https']) : '';
            foreach (['imageOffsetX','imageOffsetY'] as $offsetKey) {
                $entry[$offsetKey] = isset($item[$offsetKey]) && is_numeric($item[$offsetKey]) ? min(120,max(-120,(int)$item[$offsetKey])) : 0;
            }
        }
        foreach (['color','background','borderColor','gradientStart','gradientEnd'] as $key) {
            if (isset($item[$key]) && is_string($item[$key])) {
                $hex = sanitize_hex_color($item[$key]); if ($hex) $entry[$key] = $hex;
            }
        }
        if (isset($item['backgroundImage']) && is_string($item['backgroundImage'])) $entry['backgroundImage']=esc_url_raw($item['backgroundImage']);
        if (isset($item['gradientDirection']) && in_array($item['gradientDirection'], ['to right','to bottom','135deg'], true)) $entry['gradientDirection']=$item['gradientDirection'];
        if (isset($item['shadow']) && $item['shadow']==='soft') $entry['shadow']='soft';
        if (isset($item['align']) && in_array($item['align'], ['left','center','right'], true)) $entry['align']=$item['align'];
        if (isset($item['weight']) && $item['weight']==='bold') $entry['weight']='bold';
        if (in_array($type,['heading','text'],true)) {
            $allowed_fonts=['Arial, sans-serif','Georgia, serif','Verdana, sans-serif','Tahoma, sans-serif','Trebuchet MS, sans-serif','Times New Roman, serif','Courier New, monospace','Palatino Linotype, Book Antiqua, Palatino, serif'];
            if (isset($item['fontFamily']) && in_array($item['fontFamily'],$allowed_fonts,true)) $entry['fontFamily']=$item['fontFamily'];
            if (!empty($item['italic'])) $entry['italic']=true;
            if (isset($item['lineHeight']) && is_numeric($item['lineHeight'])) $entry['lineHeight']=min(3,max(1,(float)$item['lineHeight']));
            if (isset($item['letterSpacing']) && is_numeric($item['letterSpacing'])) $entry['letterSpacing']=min(10,max(-2,(float)$item['letterSpacing']));
        }
        foreach (['size','mobileSize','tabletSize','imageWidth','mediaWidth','blockWidth','radius','height','padding','margin','paddingTop','paddingRight','paddingBottom','paddingLeft','marginTop','marginRight','marginBottom','marginLeft','borderWidth','buttonPadX','buttonPadY','buttonMinHeight'] as $key) {
            if (isset($item[$key]) && is_numeric($item[$key])) {
                $limit = in_array($key,['size','mobileSize','tabletSize'],true) ? 96 : (in_array($key,['imageWidth','mediaWidth','blockWidth'],true) ? 100 : ($key === 'height' ? 240 : ($key === 'radius' ? 50 : ($key === 'borderWidth' ? 12 : 120))));
                $entry[$key] = min($limit, max(0,(int)$item[$key]));
            }
        }
        if (in_array($type,['columns','grid'],true)) {
            if ($type === 'grid') { $entry['gridCols']=min(4,max(2,(int)($item['gridCols']??2)));$entry['gridRows']=min(3,max(1,(int)($item['gridRows']??2))); }
            if (isset($item['verticalAlign']) && in_array($item['verticalAlign'],['start','center','end','stretch'],true)) $entry['verticalAlign']=$item['verticalAlign'];
            $entry['minHeight']=isset($item['minHeight']) && is_numeric($item['minHeight']) ? min(700,max(0,(int)$item['minHeight'])) : 0;
            $entry['equalButtons']=!empty($item['equalButtons']);
            $entry['mobileStack'] = !isset($item['mobileStack']) || (bool)$item['mobileStack'];
            if ($type==='columns') {
                foreach (['containerLayout'=>['grid','flex'],'containerJustify'=>['flex-start','center','flex-end','space-between','space-around','space-evenly'],'containerAlign'=>['stretch','flex-start','center','flex-end']] as $field=>$allowed) {
                    if (isset($item[$field]) && in_array($item[$field],$allowed,true)) $entry[$field]=$item[$field];
                }
                $entry['contentFlex']=!empty($item['contentFlex']);
                $entry['contentDirection']=($item['contentDirection']??'column')==='row'?'row':'column';
                $entry['contentJustify']=in_array($item['contentJustify']??'', ['flex-start','center','flex-end','space-between','space-around','space-evenly'],true)?$item['contentJustify']:'flex-start';
                $entry['contentAlign']=in_array($item['contentAlign']??'', ['stretch','flex-start','center','flex-end'],true)?$item['contentAlign']:'stretch';
                $entry['contentGap']=min(60,max(0,(int)($item['contentGap']??12)));
            }
            // Container appearance is persisted only for the columns widget.
            $entry['containerPadding'] = isset($item['containerPadding']) && is_numeric($item['containerPadding']) ? min(80,max(0,(int)$item['containerPadding'])) : 0;
            $entry['containerRadius'] = isset($item['containerRadius']) && is_numeric($item['containerRadius']) ? min(48,max(0,(int)$item['containerRadius'])) : 0;
            $entry['containerBg'] = isset($item['containerBg']) && preg_match('/^#[a-f0-9]{6}$/i',(string)$item['containerBg']) ? strtolower($item['containerBg']) : '';
            $entry['columnGap'] = isset($item['columnGap']) && is_numeric($item['columnGap']) ? min(60,max(0,(int)$item['columnGap'])) : 20;
            $entry['firstColumnWidth'] = isset($item['firstColumnWidth']) && is_numeric($item['firstColumnWidth']) ? min(80,max(20,(int)$item['firstColumnWidth'])) : 50;
            $cols = isset($item['columns']) && is_array($item['columns']) ? $item['columns'] : [];
            if ($type==='columns' && !empty($item['columnWidths']) && is_array($item['columnWidths'])) {
                $candidate=array_values($item['columnWidths']); $count=min(6,count($cols));
                if ($count>1 && count($candidate)===$count && count(array_filter($candidate,'is_numeric'))===$count) {
                    $values=array_map('floatval',$candidate);
                    if (min($values)>=1 && abs(array_sum($values)-100)<0.11) $entry['columnWidths']=$values;
                }
            }
            if ($type==='columns' && isset($item['columnPaddings']) && is_array($item['columnPaddings']) && count($item['columnPaddings'])===min(6,count($cols))) {
                $entry['columnPaddings']=array_map(static function($pad){$clamp=static function($v){return is_numeric($v)?min(80,max(0,(int)$v)):0;};if(is_array($pad))return ['top'=>$clamp($pad['top']??0),'right'=>$clamp($pad['right']??0),'bottom'=>$clamp($pad['bottom']??0),'left'=>$clamp($pad['left']??0)];return $clamp($pad);},array_values($item['columnPaddings']));
            }
            if ($type==='columns' && isset($item['columnBackgrounds']) && is_array($item['columnBackgrounds']) && count($item['columnBackgrounds'])===min(6,count($cols))) {
                $entry['columnBackgrounds']=array_map(static function($c){return is_string($c)&&preg_match('/^#[0-9a-f]{6}$/i',$c)?$c:'';},array_values($item['columnBackgrounds']));
            }
            foreach (['columnTextColors','columnLinkColors'] as $colorKey) {
                if ($type==='columns' && isset($item[$colorKey]) && is_array($item[$colorKey]) && count($item[$colorKey])===min(6,count($cols))) {
                    $entry[$colorKey]=array_map(static function($color){return is_string($color)&&preg_match('/^#[0-9a-f]{6}$/i',$color)?$color:'';},array_values($item[$colorKey]));
                }
            }
            foreach (['columnBorderWidths'=>12,'columnBorderRadii'=>60] as $key=>$limit) {
                if ($type==='columns' && isset($item[$key]) && is_array($item[$key]) && count($item[$key])===min(6,count($cols))) {
                    $entry[$key]=array_map(static function($v) use ($limit){return is_numeric($v)?min($limit,max(0,(int)$v)):0;},array_values($item[$key]));
                }
            }
            foreach (['columnEntranceDurations'=>[200,2500,780],'columnEntranceDelays'=>[0,2000,0]] as $key=>$bounds) {
                if ($type==='columns' && isset($item[$key]) && is_array($item[$key]) && count($item[$key])===min(6,count($cols))) {
                    $entry[$key]=array_map(static function($v) use ($bounds) {
                        return is_numeric($v) ? min($bounds[1],max($bounds[0],(int)$v)) : $bounds[2];
                    },array_values($item[$key]));
                }
            }
            if ($type==='columns' && isset($item['columnEntranceRepeats']) && is_array($item['columnEntranceRepeats']) && count($item['columnEntranceRepeats'])===min(6,count($cols))) {
                $entry['columnEntranceRepeats']=array_map(static function($v){return $v === true || $v === 1 || $v === '1';},array_values($item['columnEntranceRepeats']));
            }
            if ($type==='columns' && isset($item['columnEntranceEffects']) && is_array($item['columnEntranceEffects']) && count($item['columnEntranceEffects'])===min(6,count($cols))) {
                $entry['columnEntranceEffects']=array_map(static function($v){return in_array($v,['none','fade','slide','slide-down','slide-left','slide-right','rotate','flip','bounce','pulse','shake','swing','wobble','tada','jello','rubber-band','heartbeat','flash','zoom'],true)?$v:'none';},array_values($item['columnEntranceEffects']));
            }
            if ($type==='columns' && isset($item['columnHoverEffects']) && is_array($item['columnHoverEffects']) && count($item['columnHoverEffects'])===min(6,count($cols))) {
                $entry['columnHoverEffects']=array_map(static function($v){return in_array($v,['none','lift','shadow','scale'],true)?$v:'none';},array_values($item['columnHoverEffects']));
            }
            if ($type==='columns' && isset($item['columnShadows']) && is_array($item['columnShadows']) && count($item['columnShadows'])===min(6,count($cols))) {
                $entry['columnShadows']=array_map(static function($v){return in_array($v,['none','soft','medium','strong'],true)?$v:'none';},array_values($item['columnShadows']));
            }
            if ($type==='columns' && isset($item['columnBorderColors']) && is_array($item['columnBorderColors']) && count($item['columnBorderColors'])===min(6,count($cols))) {
                $entry['columnBorderColors']=array_map(static function($v){return is_string($v)&&preg_match('/^#[0-9a-f]{6}$/i',$v)?$v:'';},array_values($item['columnBorderColors']));
            }
            if ($type==='columns' && isset($item['columnMargins']) && is_array($item['columnMargins']) && count($item['columnMargins'])===min(6,count($cols))) {
                $entry['columnMargins']=array_map(static function($m){$cap=static function($v){return is_numeric($v)?min(60,max(0,(int)$v)):0;};if(is_array($m))return ['top'=>$cap($m['top']??0),'right'=>$cap($m['right']??0),'bottom'=>$cap($m['bottom']??0),'left'=>$cap($m['left']??0)];return $cap($m);},array_values($item['columnMargins']));
            }
            $entry['columns'] = [];
            foreach (array_slice($cols,0,$type==='grid'?12:6) as $col) {
                $clean_col=[];
                if (is_array($col)) foreach (array_slice($col,0,25) as $child) {
                    $clean_child=$this->clean_item($child,$depth+1);
                    if ($clean_child) $clean_col[]=$clean_child;
                }
                $entry['columns'][]=$clean_col;
            }
            if ($type==='grid') { $cellCount=$entry['gridCols']*$entry['gridRows'];$entry['columns']=array_slice(array_pad($entry['columns'],$cellCount,[]),0,$cellCount); } elseif (count($entry['columns'])<1) $entry['columns']=[[]];
        }
        if (isset($item['sageCells']) && in_array($type,['columns','grid'],true)) {
            $cells=Sage_Container_Engine::sanitize($item['sageCells'],count($entry['columns']??[]));
            if ($cells!==false) $entry['sageCells']=$cells;
        }
        return $entry;
    }
    // Pro content is opaque. It may be retained only if exactly equal to the saved version
    // at the same position. Free sanitizes and edits only its own widget types.
    // Align opaque Pro widgets by exact saved content rather than fixed indexes.
    // Free widgets may be inserted or reordered around them, but never rewrite them.
    private function legacy_alignment($incoming, $original, $depth = 0) {
        if (!is_array($incoming) || !is_array($original) || $depth > 1 || count($incoming) > ($depth ? 25 : 150)) return false;
        if ($incoming && array_keys($incoming) !== range(0,count($incoming)-1)) return false;
        if ($original && array_keys($original) !== range(0,count($original)-1)) return false;
        $used=[];
        $cursor=0;
        foreach ($original as $index=>$prior) {
            if (!is_array($prior) || !isset($prior['type']) || !is_string($prior['type'])) return false;
            if (in_array($prior['type'],self::FREE_WIDGETS,true)) continue;
            $found=false;
            for ($j=$cursor;$j<count($incoming);$j++) {
                if (isset($used[$j])) continue;
                if ($incoming[$j] === $prior) { $used[$j]=$index; $cursor=$j+1; $found=true; break; }
            }
            if (!$found) return false;
        }
        $result=[];
        $usedContainers=[];
        foreach ($incoming as $i=>$item) {
            if (!is_array($item) || empty($item['type']) || !is_string($item['type'])) return false;
            if (!in_array($item['type'],self::FREE_WIDGETS,true)) {
                if (!array_key_exists($i,$used)) return false;
                $result[$i]=$used[$i];
                continue;
            }
            if (in_array($item['type'],['columns','grid'],true)) {
                if ($depth || !isset($item['columns']) || !is_array($item['columns'])) return false;
                // Identify the source container by its unchanged legacy Pro children,
                // even if new Free blocks were inserted before the container.
                $proChildren = static function($columns) {
                    $found=[];
                    foreach ((array)$columns as $ci=>$col) {
                        foreach ((array)$col as $child) {
                            if (!is_array($child) || !isset($child['type']) || !is_string($child['type'])) return false;
                            if (!in_array($child['type'], self::FREE_WIDGETS, true)) $found[$ci][]=$child;
                        }
                    }
                    return $found;
                };
                $signature=$proChildren($item['columns']);
                if ($signature===false) return false;
                $sourceIndex=$i;
                if ($signature) {
                    $sourceIndex=null;
                    foreach ($original as $oi=>$candidate) {
                        if (!is_array($candidate) || ($candidate['type']??'')!==$item['type']) continue;
                        if ($proChildren($candidate['columns']??[])===$signature) {
                            if ($sourceIndex!==null) return false; // ambiguous; refuse save
                            $sourceIndex=$oi;
                        }
                    }
                    if ($sourceIndex===null) return false;
                    if ($item['type'] === 'grid') {
                        $capacity = $this->grid_cell_capacity($item);
                        if ($capacity < $this->grid_cell_capacity($original[$sourceIndex])
                            && max(array_keys($signature)) >= $capacity) return false;
                    }
                    if (isset($usedContainers[$sourceIndex])) return false;
                    $usedContainers[$sourceIndex]=true;
                }
                $oldcolumns=(($original[$sourceIndex]['type']??'')===$item['type'] && isset($original[$sourceIndex]['columns']) && is_array($original[$sourceIndex]['columns']))?$original[$sourceIndex]['columns']:[];
                $childMaps=[];
                foreach ($item['columns'] as $c=>$column) {
                    $map=$this->legacy_alignment($column,$oldcolumns[$c]??[],$depth+1);
                    if ($map===false) return false;
                    $childMaps[$c]=$map;
                }
                foreach ($oldcolumns as $c=>$oldcolumn) if (!array_key_exists($c,$item['columns'])) {
                    foreach ((array)$oldcolumn as $child) if (!in_array($child['type']??'',self::FREE_WIDGETS,true)) return false;
                }
                $result[$i]=['children'=>$childMaps,'prior'=>$oldcolumns];
            } elseif (!$this->valid_layout_item($item,$depth>0)) return false;
        }
        // A removed Free container must not silently remove its opaque Pro children.
        foreach ($original as $oi=>$prior) {
            if (!in_array($prior['type'], ['columns','grid'], true)) continue;
            foreach (($prior['columns'] ?? []) as $column) {
                foreach ((array)$column as $child) {
                    if (!in_array($child['type'] ?? '', self::FREE_WIDGETS, true)
                        && !isset($usedContainers[$oi])) return false;
                }
            }
        }
        return $result;
    }
    private function clean_mixed_tree($incoming,$old,$map,$depth=0) {
        $clean=[];
        foreach ($incoming as $i=>$item) {
            // Preserve unchanged stored Free records too; do not normalize their
            // unrelated fields while editing a neighboring Pro card.
            if (in_array($item['type'],self::FREE_WIDGETS,true) && in_array($item,$old,true)) {
                $clean[]=$item;
                continue;
            }
            if (!in_array($item['type'],self::FREE_WIDGETS,true)) {
                $clean[]=$old[$map[$i]];
                continue;
            }
            $sanitized=$this->clean_item($item,$depth);
            if (!$sanitized) return false;
            if (in_array($item['type'],['columns','grid'],true)) {
                $sanitized['columns']=[];
                $ref=$map[$i];
                foreach ($item['columns'] as $c=>$column) {
                    $nested=$this->clean_mixed_tree($column,$ref['prior'][$c]??[],$ref['children'][$c],$depth+1);
                    if ($nested===false) return false;
                    $sanitized['columns'][]=$nested;
                }
            }
            $clean[]=$sanitized;
        }
        return $clean;
    }
    /** The existing admin-post handler is the only editor transport. */
    public function save_editor_layout($post_id, $raw, $expected_hash, $nonce, $operations = null, $revision = null, $accordion = null, $tabs = null, $cta = null, $testimonial = null, $notice = null, $progress = null, $counter = null, $menu = null, $gallery = null, $countdown = null, $flipbox = null, $carousel = null, $hotspot = null, $contact = null, $tooltip = null, $modal = null, $timeline = null, $compare = null, $circle = null, $signal = null, $steps = null, $rating = null, $animated = null, $badge = null, $divider = null, $highlightbox = null, $quotecard = null, $gradient = null, $ticker = null, $floating = null, $copybutton = null, $featurelist = null, $profilecard = null, $statcard = null, $datatable = null, $searchbar = null, $whatsapp = null, $downloadbutton = null, $trustseal = null, $alertstrip = null, $infocard = null, $stepbadge = null, $progressbar = null, $captiondivider = null, $trendmetric = null, $discountmeter = null, $goaltracker = null, $ringmeter = null, $thermogauge = null, $trafficlight = null, $priorityflag = null, $deadlinebadge = null, $stockmeter = null, $satisfaction = null, $batterylevel = null, $wifisignal = null, $heartscore = null, $qualityscale = null, $riskscale = null, $occupancy = null, $moodscale = null, $speedometer = null, $medalrank = null, $servicestatus = null, $projectstatus = null, $deliverystatus = null, $paymentstatus = null, $approvalstatus = null, $verificationstatus = null, $slastatus = null, $connectionstatus = null, $backupstatus = null, $maintenancestatus = null, $publicationstatus = null, $syncstatus = null, $auditstatus = null, $deploymentstatus = null, $homologationstatus = null, $reviewstatus = null, $enrollmentstatus = null, $supportstatus = null, $npsscore = null, $safetyindex = null, $reliability = null) {
        if (!is_int($post_id) || $post_id < 1 || get_post_type($post_id) !== 'page' || !current_user_can('edit_post', $post_id)) return new WP_Error('layout_forbidden', \Sage\Free\I18n\Catalog::text('Página inválida ou sem permissão.', 'runtime-message:Página inválida ou sem permissão.'));
        if (!is_string($nonce) || !wp_verify_nonce($nonce, 'sage_builder_save_'.$post_id)) return new WP_Error('layout_nonce', 'Sessão expirada. Recarregue o editor.');
        $mixed = filter_input(INPUT_POST, 'sage_mixed_layout', FILTER_UNSAFE_RAW);
        if ($mixed !== null) {
            if (!is_string($mixed)) return new WP_Error('layout_invalid', \Sage\Free\I18n\Catalog::text('Envelope de salvamento inválido.', 'runtime-extra:Envelope de salvamento inválido.'));
            $attempt = filter_input(INPUT_POST, 'sage_save_attempt', FILTER_UNSAFE_RAW);
            if (!is_string($attempt) || !preg_match('/^[a-f0-9]{32}$/D', $attempt))
                return new WP_Error('layout_invalid', 'Identificação do envio ausente ou inválida. Nenhuma alteração realizada.');
            foreach ($_POST as $key => $value) {
                if ($key === 'sage_multi_pro_append' || preg_match('/^sage_[a-z0-9_-]+_operations$/D', (string)$key))
                    return new WP_Error('layout_invalid', \Sage\Free\I18n\Catalog::text('Protocolos de salvamento incompatíveis.', 'runtime-extra:Protocolos de salvamento incompatíveis.'));
            }
            return $this->save_mixed_editor_layout($post_id, $raw, $expected_hash, $revision, $mixed);
        }
        $multi_append = filter_input(INPUT_POST, 'sage_multi_pro_append', FILTER_UNSAFE_RAW);
        if ($multi_append !== null) {
            // The batch endpoint cannot be combined with any legacy per-widget operation.
            foreach ($_POST as $key => $value) {
                if (preg_match('/^sage_[a-z0-9_-]+_operations$/D', (string)$key)
                    && $key !== 'sage_multi_pro_append' && is_string($value) && $value !== '')
                    return new WP_Error('layout_invalid', 'Operações Pro incompatíveis. Nenhuma alteração realizada.');
            }
            if (!$this->store_verified_multi_pro_append($post_id, $raw, $expected_hash, $revision, $multi_append))
                return $this->last_save_error;
            return true;
        }
        if (!$this->store_layout($post_id, $raw, $expected_hash, true, $operations, $revision, $accordion, $tabs, $cta, $testimonial, $notice, $progress, $counter, $menu, $gallery, $countdown, $flipbox, $carousel, $hotspot, $contact, $tooltip, $modal, $timeline, $compare, $circle, $signal, $steps, $rating, $animated, $badge, $divider, $highlightbox, $quotecard, $gradient, $ticker, $floating, $copybutton, $featurelist, $profilecard, $statcard, $datatable, $searchbar, $whatsapp, $downloadbutton, $trustseal, $alertstrip, $infocard, $stepbadge, $progressbar, $captiondivider, $trendmetric, $discountmeter, $goaltracker, $ringmeter, $thermogauge, $trafficlight, $priorityflag, $deadlinebadge, $stockmeter, $satisfaction, $batterylevel, $wifisignal, $heartscore, $qualityscale, $riskscale, $occupancy, $moodscale, $speedometer, $medalrank, $servicestatus, $projectstatus, $deliverystatus, $paymentstatus, $approvalstatus, $verificationstatus, $slastatus, $connectionstatus, $backupstatus, $maintenancestatus, $publicationstatus, $syncstatus, $auditstatus, $deploymentstatus, $homologationstatus, $reviewstatus, $enrollmentstatus, $supportstatus, $npsscore, $safetyindex, $reliability)) return $this->last_save_error;
        return true;
    }
    /** Called only after the shared page capability and nonce checks. */
    private function save_mixed_editor_layout($post_id, $raw, $expected_hash, $revision, $wire) {
        if (!is_string($raw) || !$this->valid_layout($raw, true)
            || !is_string($expected_hash) || !preg_match('/^[a-f0-9]{64}$/D', $expected_hash))
            return new WP_Error('layout_invalid', 'Estrutura do layout inválida. Nenhuma alteração realizada.');
        $storage = new Sage_Builder_Layout_Storage();
        $row = $storage->read($post_id);
        if (is_wp_error($row)) return $row;
        if (!Sage_Builder_Layout_Storage::valid_revision($revision) || $revision !== $row['revision']
            || !hash_equals($expected_hash, hash('sha256', $row['meta_value'])))
            return new WP_Error('layout_conflict', 'O layout mudou em outra edição. Nada foi sobrescrito.');
        if (!$this->valid_layout($row['meta_value'], true))
            return new WP_Error('layout_invalid', \Sage\Free\I18n\Catalog::text('Layout salvo inválido. Nenhuma alteração realizada.', 'runtime-extra:Layout salvo inválido. Nenhuma alteração realizada.'));
        try {
            $encoded = Sage_Builder_Mixed_Layout_Projector::project($row['meta_value'], $raw, $wire, self::FREE_WIDGETS,
                function ($item, $nested) {
                    if (!$this->valid_layout_item($item, $nested, false)) return false;
                    return $this->clean_item($item, (int)$nested);
                });
        } catch (\Throwable $error) { $encoded = false; }
        if ($encoded === false)
            return new WP_Error('layout_invalid', 'Um bloco ou sua origem não passou pela validação. Nenhuma alteração realizada.');
        return $this->commit_editor_layout($storage, $post_id, $row, $encoded) ? true : $this->last_save_error;
    }
    private function prepare_pricing_edits($incoming, $old, &$edits, $prefix = array()) {
        foreach ($incoming as $index => &$item) {
            $path = array_merge($prefix, array($index));
            $previous = $old[$index] ?? null;
            if (($item['type'] ?? '') === 'pricing' && is_array($previous) && ($previous['type'] ?? '') === 'pricing' && $item !== $previous) {
                $valid = Sage_Builder_Extension_Registry::instance()->validate_edit('sage-pro/pricing', $item, $previous);
                if ($valid !== true) return false;
                $edits[] = array('path'=>$path, 'data'=>$item);
                $item = $previous;
            }
            if (in_array($item['type'] ?? '', array('columns','grid'), true) && isset($item['columns']) && is_array($item['columns'])) {
                foreach ($item['columns'] as $column_index => &$column) {
                    if (!is_array($column)) return false;
                    $prior = is_array($previous) && isset($previous['columns'][$column_index]) && is_array($previous['columns'][$column_index]) ? $previous['columns'][$column_index] : array();
                    $column = $this->prepare_pricing_edits($column, $prior, $edits, array_merge($path, array('columns', $column_index)));
                    if ($column === false) return false;
                }
                unset($column);
            }
        }
        unset($item);
        return $incoming;
    }
    private function can_create_initial_pricing($post_id, $original) {
        return defined('SAGE_VALIDATION_CREATE_PRICING')
            && SAGE_VALIDATION_CREATE_PRICING === true
            && $post_id === 54
            && get_option('siteurl') === 'http://localhost:10018'
            && get_post_status($post_id) === 'draft'
            && $original === []
            && Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/pricing');
    }
    // Targets are zero-based indexes in the hash-verified original, never in the submitted layout.
    private function apply_pricing_operations($original, $operations, $allow_edit = false) {
        $registry = Sage_Builder_Extension_Registry::instance();
        $extension = 'sage-pro/pricing';
        $copies = [];
        $deleted = [];
        $edited = [];
        $added = [];
        foreach ($operations as $operation) {
            if (!is_array($operation)) return false;
            $action = $operation['action'] ?? null;
            $with_item = $allow_edit && ($action === 'edit' || ($action === 'duplicate' && array_key_exists('item', $operation)));
            if (count($operation) !== ($with_item ? 3 : 2)) return false;
            if ($action === 'insert') {
                $item = $operation['item'] ?? null;
                if (!is_array($item) || !isset($item['name'], $item['price'])
                    || $registry->validate_edit($extension, $item, ['type' => 'pricing']) !== true) return false;
                $added[] = $item;
                continue;
            }

            $index = $operation['index'] ?? null;
            if (!is_int($index) || ($original[$index]['type'] ?? null) !== 'pricing') return false;
            if ($action === 'duplicate') {
                // A pending cell copy may be edited under the same rules as its source.
                $copy = $original[$index];
                if ($with_item) {
                    $copy = $operation['item'] ?? null;
                    if ($registry->validate_edit($extension, $copy, $original[$index]) !== true) return false;
                }
                $copies[$index][] = $copy;
            } elseif ($action === 'delete'
                && !isset($deleted[$index]) && !isset($edited[$index])) {
                $deleted[$index] = true;
            } elseif ($action === 'edit' && $allow_edit && !isset($deleted[$index]) && !isset($edited[$index])) {
                $item = $operation['item'] ?? null;
                if ($registry->validate_edit($extension, $item, $original[$index]) !== true) return false;
                $edited[$index] = $item;
            } else {
                return false;
            }
        }

        $result = [];
        foreach ($original as $index => $item) {
            if (!isset($deleted[$index])) $result[] = $edited[$index] ?? $item;
            foreach ($copies[$index] ?? [] as $copy) $result[] = $copy;
        }
        return array_merge($result, $added);
    }
    // Insert addresses an existing cell; the other actions address an original child.
    private function apply_nested_pricing_operations($original, $operations, $wire_operations) {
        $by_cell = [];
        foreach ($operations as $i => $operation) {
            $action = $operation['action'] ?? null;
            $path = $wire_operations[$i]->path ?? null;
            if (!is_array($path) || count($path) !== ($action === 'insert' ? 2 : 3)) return false;
            foreach ($path as $index) if (!is_int($index) || $index < 0) return false;
            [$container, $cell] = $path;
            $parent = $original[$container] ?? null;
            if (!in_array($parent['type'] ?? null, ['columns', 'grid'], true)
                || !isset($parent['columns'][$cell])
                || ($parent['type'] === 'grid' && $cell >= $this->grid_cell_capacity($parent))) return false;
            if (array_key_exists('index', $operation)) return false;
            unset($operation['path']);
            if ($action !== 'insert') $operation['index'] = $path[2];
            $by_cell[$container][$cell][] = $operation;
        }

        $result = $original;
        foreach ($by_cell as $container => $cells) {
            foreach ($cells as $cell => $commands) {
                $children = $this->apply_pricing_operations($original[$container]['columns'][$cell], $commands, true);
                if ($children === false || count($children) > 25) return false;
                $result[$container]['columns'][$cell] = $children;
            }
        }
        return $result;
    }
    private function grid_cell_capacity($item) {
        return min(4, max(2, (int)($item['gridCols'] ?? 2))) * min(3, max(1, (int)($item['gridRows'] ?? 2)));
    }
    /** Strict, atomic multi-type Pro append, without editing ANY existing block. */
    private function store_verified_multi_pro_append($post_id, $raw, $expected_hash, $revision, $wire) {
        $this->last_save_error = new WP_Error('layout_invalid', 'Dados inválidos. Nenhuma alteração realizada.');
        if (!is_string($wire) || strlen($wire) > 1048576 || !is_string($raw)
            || strlen($raw) > 1048576 || !$this->valid_layout($raw, true)
            || !is_string($expected_hash) || !preg_match('/^[a-f0-9]{64}$/D', $expected_hash)) return false;
        $storage = new Sage_Builder_Layout_Storage();
        $row = $storage->read($post_id);
        if (is_wp_error($row)) { $this->last_save_error = $row; return false; }
        $existing = $row['meta_value'];
        if (!Sage_Builder_Layout_Storage::valid_revision($revision) || $row['revision'] !== $revision
            || !hash_equals($expected_hash, hash('sha256', $existing))) {
            $this->last_save_error = new WP_Error('layout_conflict', 'O layout mudou em outra edição. Nada foi sobrescrito.');
            return false;
        }
        if (!$this->valid_layout($existing, true)) return false;
        $before = json_decode($existing, false, 512, JSON_BIGINT_AS_STRING);
        $after = json_decode($raw, false, 512, JSON_BIGINT_AS_STRING);
        $commands = json_decode($wire, false, 512, JSON_BIGINT_AS_STRING);
        if (!is_array($before) || !is_array($after) || !is_array($commands)
            || count($commands) < 1 || count($commands) > 150
            || count($after) !== count($before) + count($commands) || count($after) > 150) return false;
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        foreach ($before as $i => $old) {
            if (wp_json_encode($old, $flags) !== wp_json_encode($after[$i], $flags)) return false;
        }
        $registry = Sage_Builder_Extension_Registry::instance();
        $has_pro = false;
        foreach ($commands as $i => $cmd) {
            if (!$cmd instanceof stdClass || count(get_object_vars($cmd)) !== 2
                || !is_string($cmd->type ?? null) || !($cmd->item ?? null) instanceof stdClass
                || ($cmd->item->type ?? null) !== $cmd->type
                || !preg_match('/^[a-z][a-z0-9-]{1,50}$/D', $cmd->type)
                || wp_json_encode($cmd->item, $flags) !== wp_json_encode($after[count($before) + $i], $flags)) return false;
            // The Pro decorative divider shares its historical `type` with the Free divider.
            // Recognize only the complete, exact Pro shape; let its registered Pro
            // validator verify the values. Other dividers keep the Free sanitizer.
            $pro_divider_shape = Sage_Builder_Widget_Provider::is_pro_divider($cmd->item);
            if (in_array($cmd->type, self::FREE_WIDGETS, true) && !$pro_divider_shape) {
                // Reuse the normal Free sanitizer; never trust an appended Free item as opaque data.
                // Containers/grades have nested children and must use the standard save path.
                if (in_array($cmd->type, ['columns','grid'], true)) return false;
                $free = json_decode(wp_json_encode($cmd->item, $flags), true);
                if (!$this->valid_layout_item($free, false, false)) return false;
                $clean = $this->clean_item($free);
                if (!is_array($clean)) return false;
                $after[count($before) + $i] = json_decode(wp_json_encode($clean, $flags));
            } else {
                $extension = $cmd->type === 'navmenu' ? 'sage-pro/menu' : ($cmd->type === 'pro-gallery' ? 'sage-pro/gallery' : 'sage-pro/'.$cmd->type);
                if (!$registry->has_saver($extension)) {
                    $this->last_save_error = new WP_Error('layout_invalid', sprintf('Widget Pro %d (%s): validador indisponível. Nenhuma alteração realizada.', $i + 1, $cmd->type));
                    return false;
                }
                // Pricing's original validator is an array-to-array edit validator.
                // Validate a new card against an empty immutable schema rather than
                // passing null (which would reject every new Pricing card).
                if ($cmd->type === 'pricing') {
                    $pricing_base = array('type'=>'pricing','name'=>'','price'=>'','currency'=>'',
                        'period'=>'','description'=>'','features'=>'','buttonText'=>'',
                        'url'=>'','highlight'=>false);
                    $pricing_incoming = json_decode(wp_json_encode($cmd->item, $flags), true);
                    $valid_pro = is_array($pricing_incoming)
                        && $registry->validate_edit($extension, $pricing_incoming, $pricing_base) === true;
                } else {
                    $valid_pro = $registry->validate_edit($extension, $cmd->item, null) === true;
                }
                if (!$valid_pro) {
                    $this->last_save_error = new WP_Error('layout_invalid', sprintf('Widget Pro %d (%s): dados rejeitados pelo validador. Nenhuma alteração realizada.', $i + 1, $cmd->type));
                    return false;
                }
                $has_pro = true;
            }
        }
        if (!$has_pro) return false;
        $encoded = wp_json_encode($after, $flags);
        return is_string($encoded) && strlen($encoded) <= 1048576
            && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
    }
    private function store_layout($post_id, $raw, $expected_hash = null, $allow_pricing = false, $operations = null, $revision = null, $accordion = null, $tabs = null, $cta = null, $testimonial = null, $notice = null, $progress = null, $counter = null, $menu = null, $gallery = null, $countdown = null, $flipbox = null, $carousel = null, $hotspot = null, $contact = null, $tooltip = null, $modal = null, $timeline = null, $compare = null, $circle = null, $signal = null, $steps = null, $rating = null, $animated = null, $badge = null, $divider = null, $highlightbox = null, $quotecard = null, $gradient = null, $ticker = null, $floating = null, $copybutton = null, $featurelist = null, $profilecard = null, $statcard = null, $datatable = null, $searchbar = null, $whatsapp = null, $downloadbutton = null, $trustseal = null, $alertstrip = null, $infocard = null, $stepbadge = null, $progressbar = null, $captiondivider = null, $trendmetric = null, $discountmeter = null, $goaltracker = null, $ringmeter = null, $thermogauge = null, $trafficlight = null, $priorityflag = null, $deadlinebadge = null, $stockmeter = null, $satisfaction = null, $batterylevel = null, $wifisignal = null, $heartscore = null, $qualityscale = null, $riskscale = null, $occupancy = null, $moodscale = null, $speedometer = null, $medalrank = null, $servicestatus = null, $projectstatus = null, $deliverystatus = null, $paymentstatus = null, $approvalstatus = null, $verificationstatus = null, $slastatus = null, $connectionstatus = null, $backupstatus = null, $maintenancestatus = null, $publicationstatus = null, $syncstatus = null, $auditstatus = null, $deploymentstatus = null, $homologationstatus = null, $reviewstatus = null, $enrollmentstatus = null, $supportstatus = null, $npsscore = null, $safetyindex = null, $reliability = null) {
        $this->last_save_error = new WP_Error('layout_invalid', 'Dados inválidos. Nenhuma alteração realizada.');
        if (!is_string($expected_hash) || !preg_match('/^[a-f0-9]{64}$/D', $expected_hash) || !is_string($raw) || strlen($raw)>1048576 || !preg_match('/^\s*\[/',$raw) || !$this->valid_layout($raw, true)) return false;
        $storage = new Sage_Builder_Layout_Storage();
        $row = $storage->read($post_id);
        if (is_wp_error($row)) { $this->last_save_error=$row; return false; }
        $existing = $row['meta_value'];
        if (!Sage_Builder_Layout_Storage::valid_revision($revision) || $row['revision'] !== $revision
            || !hash_equals($expected_hash, hash('sha256', $existing))) { $this->last_save_error=new WP_Error('layout_conflict', \Sage\Free\I18n\Catalog::text('O layout mudou em outra edição. Recarregue e compare antes de salvar. Nada foi sobrescrito por esta tentativa.', 'runtime-extra:O layout mudou em outra edição. Recarregue e compare antes de salvar. Nada foi sobrescrito por esta tentativa.')); return false; }
        if (!$this->valid_layout($existing, true)) return false;
        $incoming=json_decode($raw,true); $old=json_decode($existing,true); $edits=array();
        if ($downloadbutton !== null) {
            if ($whatsapp !== null || $searchbar !== null || $datatable !== null || $operations !== null || $accordion !== null || $tabs !== null || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null || $quotecard !== null || $gradient !== null || $ticker !== null || $floating !== null || $copybutton !== null || $featurelist !== null || $profilecard !== null) return false;
            if (!$allow_pricing || !is_string($downloadbutton) || strlen($downloadbutton) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/downloadbutton')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $downloadbutton, 'downloadbutton');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $downloadbutton, 'downloadbutton');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }

        if ($whatsapp !== null) {
            if ($searchbar !== null || $datatable !== null || $operations !== null || $accordion !== null || $tabs !== null || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null || $quotecard !== null || $gradient !== null || $ticker !== null || $floating !== null || $copybutton !== null || $featurelist !== null || $profilecard !== null) return false;
            if (!$allow_pricing || !is_string($whatsapp) || strlen($whatsapp) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/whatsapp')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $whatsapp, 'whatsapp');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $whatsapp, 'whatsapp');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }

        if ($searchbar !== null) {
            if ($datatable !== null || $operations !== null || $accordion !== null || $tabs !== null || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null || $quotecard !== null || $gradient !== null || $ticker !== null || $floating !== null || $copybutton !== null || $featurelist !== null || $profilecard !== null) return false;
            if (!$allow_pricing || !is_string($searchbar) || strlen($searchbar) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/searchbar')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $searchbar, 'searchbar');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $searchbar, 'searchbar');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }

        if ($datatable !== null) {
            if ($operations !== null || $accordion !== null || $tabs !== null || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null || $quotecard !== null || $gradient !== null || $ticker !== null || $floating !== null || $copybutton !== null || $featurelist !== null || $profilecard !== null) return false;
            if (!$allow_pricing || !is_string($datatable) || strlen($datatable) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/datatable')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $datatable, 'datatable');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $datatable, 'datatable');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }

        if ($statcard !== null) {
            if ($datatable !== null || $operations !== null || $accordion !== null || $tabs !== null || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null || $quotecard !== null || $gradient !== null || $ticker !== null || $floating !== null || $copybutton !== null || $featurelist !== null || $profilecard !== null) return false;
            if (!$allow_pricing || !is_string($statcard) || strlen($statcard) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/statcard')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $statcard, 'statcard');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $statcard, 'statcard');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }

        if ($profilecard !== null && ($operations !== null || $accordion !== null || $tabs !== null || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null || $quotecard !== null || $gradient !== null || $ticker !== null || $floating !== null || $copybutton !== null || $featurelist !== null)) return false;
        if ($profilecard !== null) {
            if (!$allow_pricing || !is_string($profilecard) || strlen($profilecard) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/profilecard')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $profilecard, 'profilecard');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $profilecard, 'profilecard');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }

        if ($quotecard !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $trustseal !== null || !is_string($quotecard) || strlen($quotecard) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/quotecard')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $quotecard, 'quotecard');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $quotecard, 'quotecard');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($trustseal !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $alertstrip !== null || $stockmeter !== null || $satisfaction !== null || !is_string($trustseal) || strlen($trustseal) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/trustseal')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $trustseal, 'trustseal');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $trustseal, 'trustseal');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($alertstrip !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $infocard !== null || $trustseal !== null || $stockmeter !== null || $satisfaction !== null || !is_string($alertstrip) || strlen($alertstrip) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/alertstrip')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $alertstrip, 'alertstrip');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $alertstrip, 'alertstrip');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($infocard !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $stepbadge !== null || $alertstrip !== null || $trustseal !== null || $stockmeter !== null || $satisfaction !== null || !is_string($infocard) || strlen($infocard) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/infocard')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $infocard, 'infocard');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $infocard, 'infocard');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($stepbadge !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $progressbar !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $stockmeter !== null || $satisfaction !== null || !is_string($stepbadge) || strlen($stepbadge) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/stepbadge')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $stepbadge, 'stepbadge');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $stepbadge, 'stepbadge');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($progressbar !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $stockmeter !== null || $satisfaction !== null || !is_string($progressbar) || strlen($progressbar) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/progressbar')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $progressbar, 'progressbar');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $progressbar, 'progressbar');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($captiondivider !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $trendmetric !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $stockmeter !== null || $satisfaction !== null || !is_string($captiondivider) || strlen($captiondivider) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/captiondivider')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $captiondivider, 'captiondivider');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $captiondivider, 'captiondivider');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($trendmetric !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $discountmeter !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $stockmeter !== null || $satisfaction !== null || !is_string($trendmetric) || strlen($trendmetric) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/trendmetric')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $trendmetric, 'trendmetric');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $trendmetric, 'trendmetric');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($discountmeter !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $goaltracker !== null || $stockmeter !== null || $satisfaction !== null || !is_string($discountmeter) || strlen($discountmeter) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/discountmeter')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $discountmeter, 'discountmeter');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $discountmeter, 'discountmeter');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($goaltracker !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $ringmeter !== null || $stockmeter !== null || $satisfaction !== null || !is_string($goaltracker) || strlen($goaltracker) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/goaltracker')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $goaltracker, 'goaltracker');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $goaltracker, 'goaltracker');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($ringmeter !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $thermogauge !== null || $stockmeter !== null || $satisfaction !== null || !is_string($ringmeter) || strlen($ringmeter) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/ringmeter')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $ringmeter, 'ringmeter');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $ringmeter, 'ringmeter');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($thermogauge !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $trafficlight !== null || $stockmeter !== null || $satisfaction !== null || !is_string($thermogauge) || strlen($thermogauge) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/thermogauge')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $thermogauge, 'thermogauge');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $thermogauge, 'thermogauge');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($trafficlight !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $priorityflag !== null || $stockmeter !== null || $satisfaction !== null || !is_string($trafficlight) || strlen($trafficlight) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/trafficlight')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $trafficlight, 'trafficlight');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $trafficlight, 'trafficlight');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($priorityflag !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || !is_string($priorityflag) || strlen($priorityflag) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/priorityflag')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $priorityflag, 'priorityflag');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $priorityflag, 'priorityflag');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($deadlinebadge !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $stockmeter !== null || $satisfaction !== null || !is_string($deadlinebadge) || strlen($deadlinebadge) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/deadlinebadge')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $deadlinebadge, 'deadlinebadge');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $deadlinebadge, 'deadlinebadge');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($stockmeter !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $satisfaction !== null || !is_string($stockmeter) || strlen($stockmeter) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/stockmeter')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $stockmeter, 'stockmeter');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $stockmeter, 'stockmeter');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($satisfaction !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $batterylevel !== null || !is_string($satisfaction) || strlen($satisfaction) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/satisfaction')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $satisfaction, 'satisfaction');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $satisfaction, 'satisfaction');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($batterylevel !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($batterylevel) || strlen($batterylevel) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/batterylevel')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $batterylevel, 'batterylevel');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $batterylevel, 'batterylevel');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($wifisignal !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $heartscore !== null || $qualityscale !== null || !is_string($wifisignal) || strlen($wifisignal) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/wifisignal')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $wifisignal, 'wifisignal');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $wifisignal, 'wifisignal');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($heartscore !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $qualityscale !== null || !is_string($heartscore) || strlen($heartscore) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/heartscore')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $heartscore, 'heartscore');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $heartscore, 'heartscore');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($qualityscale !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $riskscale !== null || $occupancy !== null || $moodscale !== null || $speedometer !== null || $medalrank !== null || $servicestatus !== null || $projectstatus !== null || $deliverystatus !== null || $paymentstatus !== null || $approvalstatus !== null || $verificationstatus !== null || $slastatus !== null || $connectionstatus !== null || $backupstatus !== null || $maintenancestatus !== null || $publicationstatus !== null || $syncstatus !== null || $auditstatus !== null || $deploymentstatus !== null || $homologationstatus !== null || $reviewstatus !== null || $enrollmentstatus !== null || $supportstatus !== null || $npsscore !== null || $safetyindex !== null || $reliability !== null || !is_string($qualityscale) || strlen($qualityscale) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/qualityscale')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $qualityscale, 'qualityscale');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $qualityscale, 'qualityscale');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($riskscale !== null || $occupancy !== null || $moodscale !== null || $speedometer !== null || $medalrank !== null || $servicestatus !== null || $projectstatus !== null || $deliverystatus !== null || $paymentstatus !== null || $approvalstatus !== null || $verificationstatus !== null || $slastatus !== null || $connectionstatus !== null || $backupstatus !== null || $maintenancestatus !== null || $publicationstatus !== null || $syncstatus !== null || $auditstatus !== null || $deploymentstatus !== null || $homologationstatus !== null || $reviewstatus !== null || $enrollmentstatus !== null || $supportstatus !== null || $npsscore !== null || $safetyindex !== null || $reliability !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($riskscale) || strlen($riskscale) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/riskscale')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $riskscale, 'riskscale');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $riskscale, 'riskscale');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($occupancy !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($occupancy) || strlen($occupancy) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/occupancy')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $occupancy, 'occupancy');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $occupancy, 'occupancy');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($moodscale !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($moodscale) || strlen($moodscale) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/moodscale')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $moodscale, 'moodscale');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $moodscale, 'moodscale');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($speedometer !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($speedometer) || strlen($speedometer) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/speedometer')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $speedometer, 'speedometer');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $speedometer, 'speedometer');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($medalrank !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($medalrank) || strlen($medalrank) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/medalrank')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $medalrank, 'medalrank');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $medalrank, 'medalrank');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($servicestatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($servicestatus) || strlen($servicestatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/servicestatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $servicestatus, 'servicestatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $servicestatus, 'servicestatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($projectstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($projectstatus) || strlen($projectstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/projectstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $projectstatus, 'projectstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $projectstatus, 'projectstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($deliverystatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($deliverystatus) || strlen($deliverystatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/deliverystatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $deliverystatus, 'deliverystatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $deliverystatus, 'deliverystatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($paymentstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($paymentstatus) || strlen($paymentstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/paymentstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $paymentstatus, 'paymentstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $paymentstatus, 'paymentstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($approvalstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($approvalstatus) || strlen($approvalstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/approvalstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $approvalstatus, 'approvalstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $approvalstatus, 'approvalstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($verificationstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($verificationstatus) || strlen($verificationstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/verificationstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $verificationstatus, 'verificationstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $verificationstatus, 'verificationstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($slastatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($slastatus) || strlen($slastatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/slastatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $slastatus, 'slastatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $slastatus, 'slastatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($connectionstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($connectionstatus) || strlen($connectionstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/connectionstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $connectionstatus, 'connectionstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $connectionstatus, 'connectionstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($backupstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($backupstatus) || strlen($backupstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/backupstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $backupstatus, 'backupstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $backupstatus, 'backupstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($maintenancestatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($maintenancestatus) || strlen($maintenancestatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/maintenancestatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $maintenancestatus, 'maintenancestatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $maintenancestatus, 'maintenancestatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($publicationstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($publicationstatus) || strlen($publicationstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/publicationstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $publicationstatus, 'publicationstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $publicationstatus, 'publicationstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($syncstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($syncstatus) || strlen($syncstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/syncstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $syncstatus, 'syncstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $syncstatus, 'syncstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($auditstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($auditstatus) || strlen($auditstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/auditstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $auditstatus, 'auditstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $auditstatus, 'auditstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($deploymentstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($deploymentstatus) || strlen($deploymentstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/deploymentstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $deploymentstatus, 'deploymentstatus');
            if ($encoded === false) $encoded = Sage_Builder_Structured_Widget_Operations::project_verified_append($existing, $raw, $deploymentstatus, 'deploymentstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $deploymentstatus, 'deploymentstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($homologationstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($homologationstatus) || strlen($homologationstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/homologationstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $homologationstatus, 'homologationstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $homologationstatus, 'homologationstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($reviewstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($reviewstatus) || strlen($reviewstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/reviewstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $reviewstatus, 'reviewstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $reviewstatus, 'reviewstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($enrollmentstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($enrollmentstatus) || strlen($enrollmentstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/enrollmentstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $enrollmentstatus, 'enrollmentstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $enrollmentstatus, 'enrollmentstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($supportstatus !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($supportstatus) || strlen($supportstatus) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/supportstatus')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $supportstatus, 'supportstatus');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $supportstatus, 'supportstatus');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($npsscore !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($npsscore) || strlen($npsscore) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/npsscore')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $npsscore, 'npsscore');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $npsscore, 'npsscore');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($safetyindex !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($safetyindex) || strlen($safetyindex) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/safetyindex')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $safetyindex, 'safetyindex');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $safetyindex, 'safetyindex');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($reliability !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null
                || $quotecard !== null || $captiondivider !== null || $progressbar !== null || $stepbadge !== null || $infocard !== null || $alertstrip !== null || $trustseal !== null || $discountmeter !== null || $goaltracker !== null || $ringmeter !== null || $thermogauge !== null || $trafficlight !== null || $priorityflag !== null || $deadlinebadge !== null || $stockmeter !== null || $satisfaction !== null || $batterylevel !== null || $wifisignal !== null || $heartscore !== null || $qualityscale !== null || !is_string($reliability) || strlen($reliability) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/reliability')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $reliability, 'reliability');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $reliability, 'reliability');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($floating !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $copybutton !== null || $featurelist !== null || $profilecard !== null || $statcard !== null || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null || $quotecard !== null || $gradient !== null || $ticker !== null
                || !is_string($floating) || strlen($floating) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/floating')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $floating, 'floating');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $floating, 'floating');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($copybutton !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null || $quotecard !== null || $gradient !== null || $ticker !== null || $floating !== null
                || !is_string($copybutton) || strlen($copybutton) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/copybutton')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $copybutton, 'copybutton');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $copybutton, 'copybutton');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($featurelist !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null || $quotecard !== null || $gradient !== null || $ticker !== null || $floating !== null || $copybutton !== null
                || !is_string($featurelist) || strlen($featurelist) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/featurelist')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $featurelist, 'featurelist');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $featurelist, 'featurelist');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($ticker !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null || $quotecard !== null || $gradient !== null || $floating !== null || $copybutton !== null || $featurelist !== null
                || !is_string($ticker) || strlen($ticker) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/ticker')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $ticker, 'ticker');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $ticker, 'ticker');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($gradient !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null || $highlightbox !== null || $quotecard !== null
                || !is_string($gradient) || strlen($gradient) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/gradient')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $gradient, 'gradient');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $gradient, 'gradient');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($highlightbox !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null || $divider !== null
                || !is_string($highlightbox) || strlen($highlightbox) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/highlightbox')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $highlightbox, 'highlightbox');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $highlightbox, 'highlightbox');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($divider !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null || $badge !== null
                || !is_string($divider) || strlen($divider) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/divider')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $divider, 'divider');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $divider, 'divider');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($badge !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null || $animated !== null
                || !is_string($badge) || strlen($badge) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/badge')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $badge, 'badge');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $badge, 'badge');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($animated !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null || $rating !== null
                || !is_string($animated) || strlen($animated) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/animated')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $animated, 'animated');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $animated, 'animated');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($rating !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null
                || $signal !== null || $steps !== null
                || !is_string($rating) || strlen($rating) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/rating')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $rating, 'rating');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $rating, 'rating');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($steps !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null || $signal !== null
                || !is_string($steps) || strlen($steps) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/steps')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $steps, 'steps');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $steps, 'steps');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($signal !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $circle !== null || $steps !== null
                || !is_string($signal) || strlen($signal) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/signal')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $signal, 'signal');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $signal, 'signal');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($circle !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null || $tooltip !== null || $modal !== null || $timeline !== null || $compare !== null || $signal !== null
                || !is_string($circle) || strlen($circle) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/circle')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $circle, 'circle');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $circle, 'circle');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($compare !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null || $tooltip !== null || $modal !== null || $timeline !== null
                || !is_string($compare) || strlen($compare) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/compare')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $compare, 'compare');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $compare, 'compare');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($timeline !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null || $tooltip !== null || $modal !== null
                || !is_string($timeline) || strlen($timeline) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/timeline')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $timeline, 'timeline');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $timeline, 'timeline');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($modal !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null || $tooltip !== null
                || !is_string($modal) || strlen($modal) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/modal')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $modal, 'modal');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $modal, 'modal');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($tooltip !== null && ($operations !== null || $accordion !== null || $tabs !== null || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null)) return false;
        // Isolated local-test extension bridge. Every operation is separately
        // authorized against the sealed Pro registry and the original revision.
        // No changes are permitted to any unrelated Free or Pro blocks.
        if ($gallery !== null || $menu !== null) {
            $one_gallery = $gallery !== null;
            $wire = $one_gallery ? $gallery : $menu;
            $kind = $one_gallery ? 'pro-gallery' : 'navmenu';
            $extension_id = $one_gallery ? 'sage-pro/gallery' : 'sage-pro/menu';
            if (!$allow_pricing || ($gallery !== null && $menu !== null)
                || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null
                || $progress !== null || $counter !== null || $countdown !== null || $carousel !== null || $hotspot !== null || $contact !== null || $flipbox !== null
                || !Sage_Builder_Extension_Registry::instance()->has_saver($extension_id)) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $wire, $kind);
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($tooltip !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || !is_string($tooltip) || strlen($tooltip) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/tooltip')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $tooltip, 'tooltip');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $tooltip, 'tooltip');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($contact !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || $hotspot !== null
                || !is_string($contact) || strlen($contact) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/contact')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $contact, 'contact');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $contact, 'contact');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($hotspot !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null
                || $flipbox !== null || $carousel !== null || !is_string($hotspot) || strlen($hotspot) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/hotspot')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $hotspot, 'hotspot');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $hotspot, 'hotspot');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($carousel !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null || $flipbox !== null || $hotspot !== null || $contact !== null
                || !is_string($carousel) || strlen($carousel) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/carousel')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $carousel, 'carousel');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $carousel, 'carousel');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($flipbox !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $countdown !== null || $carousel !== null || $hotspot !== null || $contact !== null
                || !is_string($flipbox) || strlen($flipbox) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/flipbox')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $flipbox, 'flipbox');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $flipbox, 'flipbox');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($countdown !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null
                || $counter !== null || $menu !== null || $gallery !== null || $carousel !== null || $flipbox !== null || $hotspot !== null || $contact !== null
                || !is_string($countdown) || strlen($countdown) > 1048576
                || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/countdown')) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $countdown, 'countdown');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $countdown, 'countdown');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($counter !== null) {
            if (!$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null || $progress !== null || $countdown !== null
                || !is_string($counter) || strlen($counter) > 1048576) return false;
            $registry = Sage_Builder_Extension_Registry::instance();
            if (!$registry->validate_wire('sage-pro/counter', $existing, $raw, $counter)) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $counter, 'counter');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $counter, 'counter');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($progress !== null) {
            if ($countdown !== null || !$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null
                || $cta !== null || $testimonial !== null || $notice !== null) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $progress, 'progress');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $progress, 'progress');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($notice !== null) {
            if ($countdown !== null || !$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null || $cta !== null || $testimonial !== null) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $notice, 'notice');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $notice, 'notice');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($testimonial !== null) {
            if ($countdown !== null || !$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null || $cta !== null) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $testimonial, 'testimonial');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $testimonial, 'testimonial');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($cta !== null) {
            if ($countdown !== null || !$allow_pricing || $operations !== null || $accordion !== null || $tabs !== null) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $cta, 'cta');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $cta, 'cta');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($tabs !== null) {
            if ($countdown !== null || !$allow_pricing || $operations !== null || $accordion !== null) return false;
            $encoded = Sage_Builder_Structured_Widget_Operations::project($existing, $raw, $tabs, 'tabs');
            if ($encoded === false) $encoded = $this->project_mixed_initial_layout($existing, $raw, $tabs, 'tabs');
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($accordion !== null) {
            if ($countdown !== null || !$allow_pricing || $operations !== null) return false;
            $encoded = Sage_Builder_Accordion_Operations::project($existing, $raw, $accordion);
            return $encoded !== false && $this->commit_editor_layout($storage, $post_id, $row, $encoded);
        }
        if ($countdown !== null) return false;
        $nested_operations = false;
        if ($operations !== null) {
            if (!$allow_pricing || !Sage_Builder_Extension_Registry::instance()->has_saver('sage-pro/pricing')
                || !is_string($operations) || strlen($operations) > 1048576) return false;
            $wire_operations = json_decode($operations);
            if (!is_array($wire_operations) || !$wire_operations || count($wire_operations) > 150) return false;
            $commands = json_decode($operations, true);
            foreach ($wire_operations as $command) {
                if (!is_object($command)) return false;
                if (property_exists($command, 'path')) $nested_operations = true;
            }
            if ($nested_operations) {
                // Refuse layouts whose historical JSON shapes cannot survive associative decoding.
                if (wp_json_encode(json_decode($existing), JSON_PRESERVE_ZERO_FRACTION)
                    !== wp_json_encode($old, JSON_PRESERVE_ZERO_FRACTION)) return false;
                $projected = $this->apply_nested_pricing_operations($old, $commands, $wire_operations);
                // A cell command batch may change only its declared pricing targets.
                if ($projected === false || $incoming !== $projected) return false;
            } else {
                $old = $this->apply_pricing_operations($old, $commands);
                if ($old === false || count($old) > 150) return false;
            }
        }
        if ($nested_operations) {
            $clean = $projected;
        } elseif ($operations === null && $allow_pricing && $this->can_create_initial_pricing($post_id, $old)
            && count($incoming) === 1 && ($incoming[0]['type'] ?? '') === 'pricing') {
            $item = $incoming[0];
            if (!isset($item['name'], $item['price'])
                || Sage_Builder_Extension_Registry::instance()->validate_edit(
                    'sage-pro/pricing', $item, ['type' => 'pricing']
                ) !== true) return false;
            // Only the canonical pricing fields can differ from this type-only baseline.
            $clean = $incoming;
        } else {
            if ($allow_pricing) { $incoming=$this->prepare_pricing_edits($incoming,$old,$edits); if ($incoming===false) return false; }
            $alignment=$this->legacy_alignment($incoming,$old);
            if ($alignment===false) return false;
            try { $clean=$this->clean_mixed_tree($incoming,$old,$alignment); } catch (\Throwable $error) { return false; }
            if ($clean===false) return false;
            foreach ($edits as $edit) {
                $target =& $clean;
                foreach ($edit['path'] as $part) { if (!is_array($target) || !array_key_exists($part,$target)) return false; $target =& $target[$part]; }
                $target=$edit['data']; unset($target);
            }
        }
        $json_flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        if ($nested_operations) $json_flags |= JSON_PRESERVE_ZERO_FRACTION;
        $encoded = wp_json_encode($clean, $json_flags);
        if (!is_string($encoded) || strlen($encoded)>1048576) return false;
        return $this->commit_editor_layout($storage, $post_id, $row, $encoded);
    }

    /**
     * Safe, narrowly scoped mixed initial save: an EMPTY Sage layout may receive
     * new Free blocks and one kind of validated Pro block in a single commit.
     * This never updates an existing layout and never accepts opaque Pro content
     * without the signed operation and the provider's server-side validator.
     */
    private function project_mixed_initial_layout($existing, $raw, $wire, $type) {
        if (json_decode($existing, true) !== []) return false;
        if (!is_string($wire) || strlen($wire) > 1048576) return false;
        $commands = json_decode($wire, true);
        $incoming = json_decode($raw, true);
        if (!is_array($commands) || !$commands || count($commands) > 150 || !is_array($incoming)
            || !$incoming || count($incoming) > 150) return false;
        $registry = Sage_Builder_Extension_Registry::instance();
        $extension = $type === 'navmenu' ? 'sage-pro/menu' : ($type === 'pro-gallery' ? 'sage-pro/gallery' : 'sage-pro/'.$type);
        if (!$registry->has_saver($extension)) return false;
        $pro = [];
        foreach ($commands as $cmd) {
            if (!is_array($cmd) || array_keys($cmd) !== ['action', 'path', 'item']
                || $cmd['action'] !== 'insert' || $cmd['path'] !== []
                || !is_array($cmd['item']) || ($cmd['item']['type'] ?? null) !== $type
                || $registry->validate_edit($extension, (object)$cmd['item'], null) !== true) return false;
            $pro[] = $cmd['item'];
        }
        $result = []; $seen = 0; $seen_free = 0;
        foreach ($incoming as $item) {
            if (!is_array($item) || !is_string($item['type'] ?? null)) return false;
            if ($item['type'] === $type) {
                if (!isset($pro[$seen]) || $item !== $pro[$seen]) return false;
                $result[] = $item; $seen++;
            } elseif (in_array($item['type'], self::FREE_WIDGETS, true)) {
                if (!$this->valid_layout_item($item, false, false)) return false;
                $clean = $this->clean_item($item);
                if (!is_array($clean)) return false;
                $result[] = $clean; $seen_free++;
            } else return false;
        }
        if ($seen !== count($pro) || !$seen_free) return false;
        $encoded = wp_json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return is_string($encoded) && strlen($encoded) <= 1048576 ? $encoded : false;
    }

    private function commit_editor_layout($storage, $post_id, $row, $encoded) {
        $result=$storage->commit($post_id,$row,$encoded);
        if (is_wp_error($result)) { $this->last_save_error=$result; return false; }
        $this->last_saved_raw=$encoded;
        return true;
    }
    private function snapshot_legacy_safe($post_id,$raw) {
        // Store an exact backup even when legacy Pro widgets cannot be validated by the Free schema.
        if (!is_string($raw) || strlen($raw)>1048576 || !is_array(json_decode($raw,true))) return false;
        $row=['created'=>current_time('mysql'),'hash'=>hash('sha256',$raw),'data'=>$raw];
        // WordPress unslashes metadata on write: preserve JSON escapes exactly.
        return (bool)add_post_meta($post_id,self::BACKUP_META,wp_slash($row));
    }
    private function allowed_page($id) {
        if (!$id || get_post_type($id)!=='page' || !current_user_can('edit_post',$id) || !metadata_exists('post',$id,self::META)) wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Página não autorizada.', 'runtime-extra:Página não autorizada.')));
    }
    // 1.7.366: refuse malformed nested blocks before any write; never silently drop a column child.
    private function valid_layout_item($item, $nested = false, $allow_legacy = false) {
        if (!is_array($item) || !isset($item['type']) || !is_string($item['type'])) return false;
        // This mode is only a shape check. store_layout() must also match every
        // opaque widget against the previously stored data before allowing a save.
        if (!in_array($item['type'], self::FREE_WIDGETS, true)) return $allow_legacy;
        if (in_array($item['type'],['free_custom_html','free_shortcode'],true)) {
            foreach (['value','htmlCss'] as $key) if (isset($item[$key]) && (!is_string($item[$key]) || strlen($item[$key])>100000)) return false;
            if (isset($item['htmlHeight']) && !is_numeric($item['htmlHeight'])) return false;
        }
        if (isset($item['sageCells']) && (!in_array($item['type'], ['columns','grid'],true) || !is_array($item['columns']??null) || Sage_Container_Engine::sanitize($item['sageCells'],count($item['columns']??[]))===false)) return false;
        if($item['type']==='shared_component'&&(!is_string($item['value']??null)||($item['value']!==''&&!preg_match('/^[1-9][0-9]{0,17}$/D',$item['value']))))return false;
        if (array_key_exists('sageResponsive', $item) && Sage_Responsive_Engine::sanitize($item['sageResponsive']) === false) return false;
        $structured = ['sageCells','sageResponsive','columns','galleryImages','columnWidths','columnPaddings',
            'columnBackgrounds','columnTextColors','columnLinkColors','columnBorderWidths',
            'columnBorderRadii','columnEntranceDurations','columnEntranceDelays',
            'columnEntranceRepeats','columnEntranceEffects','columnHoverEffects',
            'columnShadows','columnBorderColors','columnMargins'];
        foreach ($item as $field=>$value) {
            if (is_array($value) && !in_array($field, $structured, true)) return false;
        }
        if ((int)$nested > 8 || ((int)$nested >= 8 && in_array($item['type'], ['columns','grid'], true))) return false;
        // Free Alpha 0.1.10: reject non-scalar values before WordPress text sanitizers.
        // A malformed import must not cause a PHP TypeError or partial overwrite.
        foreach (['value','alt','caption','url','mediaTitle','title','transcript','text','link','src'] as $field) {
            if (array_key_exists($field, $item) && !is_string($item[$field]) && !is_numeric($item[$field])) return false;
        }
        foreach (['galleryImages','videoItems','tracks'] as $collection) {
            if (!array_key_exists($collection, $item)) continue;
            if (!is_array($item[$collection]) || count($item[$collection]) > 100) return false;
            if (count($item[$collection]) && array_keys($item[$collection]) !== range(0, count($item[$collection])-1)) return false;
            foreach ($item[$collection] as $entry) {
                if (!is_array($entry)) return false;
                foreach (['url','title','alt','caption'] as $field) {
                    if (array_key_exists($field,$entry) && !is_string($entry[$field]) && !is_numeric($entry[$field])) return false;
                }
            }
        }
        if (!in_array($item['type'], ['columns','grid'], true)) return true;
        if (!isset($item['columns']) || !is_array($item['columns']) || count($item['columns']) > ($item['type']==='grid' ? 12 : 6)) return false;
        // Arrays must be ordered JSON lists; associative objects or sparse numeric keys
        // cannot be represented safely by the editor and must never be partially saved.
        if (count($item['columns']) > 0 && array_keys($item['columns']) !== range(0, count($item['columns']) - 1)) return false;
        foreach ($item['columns'] as $column) {
            if (!is_array($column) || count($column)>25) return false;
            if (count($column) > 0 && array_keys($column) !== range(0, count($column) - 1)) return false;
            foreach ($column as $child) if (!$this->valid_layout_item($child, (int)$nested+1, $allow_legacy)) return false;
        }
        return true;
    }
    private function valid_layout($raw, $allow_legacy = false) {
        if (!is_string($raw) || strlen($raw)>1048576) return false;
        if (substr(ltrim($raw), 0, 1) !== '[') return false;
        $v=json_decode($raw,true);
        return is_array($v) && (count($v)===0 || array_keys($v)===range(0,count($v)-1)) && count($v)<=150 && !array_filter($v, function($item) use ($allow_legacy){ return !$this->valid_layout_item($item, false, $allow_legacy); });
    }
    private function current_raw($id) { return (string)get_post_meta($id,self::META,true); }
    private function snapshot($id,$raw) {
        if (!$this->valid_layout($raw)) return false;
        $rows=get_post_meta($id,self::BACKUP_META,false);
        if (count($rows)>0) {
            $latest=end($rows);
            // Verify the stored backup before reusing it. Corrupted metadata must
            // never suppress a new snapshot or trigger a PHP TypeError.
            if (is_array($latest) && isset($latest['hash'], $latest['data'])
                && is_string($latest['hash']) && preg_match('/^[a-f0-9]{64}$/', $latest['hash'])
                && is_string($latest['data']) && hash_equals(hash('sha256', $latest['data']), $latest['hash'])
                && hash_equals($latest['hash'], hash('sha256', $raw))) return true;
        }
        $row=['created'=>current_time('mysql'),'hash'=>hash('sha256',$raw),'data'=>$raw];
        $ok=add_post_meta($id,self::BACKUP_META,wp_slash($row));
        if (!$ok) return false;
        // Retention is non-destructive in this release: never prune legacy backups.
        return true;
    }
    private function write_checked($id,$raw,$expected_hash,$revision) {
        // Verify integrity markers before comparing or writing anything.
        if (!is_string($expected_hash) || !preg_match('/^[a-f0-9]{64}$/', $expected_hash)
            || !is_string($raw) || strlen($raw) > 1048576) {
            return 'Dados de confirmação inválidos. Nenhuma alteração realizada.';
        }
        $storage = new Sage_Builder_Layout_Storage();
        $row = $storage->read($id);
        if (is_wp_error($row)) return $row->get_error_message();
        $existing = $row['meta_value'];
        if (!Sage_Builder_Layout_Storage::valid_revision($revision) || $row['revision'] !== $revision
            || !hash_equals($expected_hash,hash('sha256',$existing))) return \Sage\Free\I18n\Catalog::text('O layout mudou desde a verificação. Nenhuma alteração realizada.', 'runtime-message:O layout mudou desde a verificação. Nenhuma alteração realizada.');
        if (!$this->valid_layout($existing) || !$this->valid_layout($raw)) return 'JSON inválido. Nenhuma alteração realizada.';
        if ($existing===$raw) return 'O layout já é idêntico. Nada foi alterado.';
        // Backup and final byte-wise comparison are performed by the shared writer below.
        $data=json_decode($raw,true);
        $clean=[];
        try {
            foreach ($data as $item) { $c=$this->clean_item($item); if (!$c) return 'Bloco incompatível. Operação cancelada.'; $clean[]=$c; }
        } catch (\Throwable $error) {
            return 'Dados de bloco malformados. Nenhuma alteração realizada.';
        }
        $encoded=wp_json_encode($clean,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if (!$this->valid_layout($encoded) || count(json_decode($encoded,true))!==count($data)) return 'Falha na validação. Operação cancelada.';
        $result = $storage->commit($id, $row, $encoded);
        return is_wp_error($result) ? $result->get_error_message() : 'OK';
    }
    private function redirect_notice($id,$msg,$anchor='') {
        set_transient('sage_builder_notice_'.get_current_user_id().'_'.$id,$msg,120);
        wp_safe_redirect(admin_url('admin.php?page=sage-page-builder&edit='.$id).($anchor === 'import' ? '#sage-layout-import' : '')); exit;
    }
    public function export_layout() {
        $id=$this->posted_page_id();
        $this->allowed_page($id);
        check_admin_referer('sage_builder_export_'.$id);
        $raw=$this->current_raw($id);
        if (!$this->valid_layout($raw, true)) wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Layout inválido; exportação cancelada.', 'runtime-extra:Layout inválido; exportação cancelada.')));
        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="sage-layout-'.$id.'-'.gmdate('Ymd-His').'.json"');
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Raw, validated JSON download; HTML escaping would corrupt the exported backup.
        echo $raw; exit;
    }
    // Read-only diagnostics for an export containing opaque extension blocks.
    // This does NOT validate Pro schemas, authorize import, or persist uploaded data.
    private function inspect_mixed_import($raw) {
        if (!$this->valid_layout($raw, true)) return false;
        $blocks = json_decode($raw, true);
        if (!is_array($blocks)) return false;
        $free_count = 0;
        $extension_count = 0;
        $extension_types = [];
        foreach ($blocks as $block) {
            if (!is_array($block) || !isset($block['type']) || !is_string($block['type'])) return false;
            $type = $block['type'];
            if (in_array($type, self::FREE_WIDGETS, true)) {
                ++$free_count;
            } else {
                ++$extension_count;
                $extension_types[$type] = ($extension_types[$type] ?? 0) + 1;
            }
        }
        // Optional, authoritative read-only validation when the Pro plugin's
        // schema classes are actually loaded. Never infer that unknown types are Pro.
        $gallery_pass = 0;
        $gallery_fail = 0;
        $gallery_unchecked = 0;
        $other_external = 0;
        $can_validate_gallery = class_exists('Sage_Pro_Gallery_Validator')
            && class_exists('Sage_Pro_Menu_Validator');
        foreach ($blocks as $block) {
            if (!is_array($block) || ($block['type'] ?? '') === '') continue;
            if (in_array($block['type'], self::FREE_WIDGETS, true)) continue;
            if ($block['type'] !== 'pro-gallery') { ++$other_external; continue; }
            if (!$can_validate_gallery) { ++$gallery_unchecked; continue; }
            // Official Pro validator expects decoded JSON objects, not associative arrays.
            try {
                $gallery_object = json_decode(wp_json_encode($block));
                if (is_object($gallery_object) && Sage_Pro_Gallery_Validator::valid($gallery_object)) {
                    ++$gallery_pass;
                } else { ++$gallery_fail; }
            } catch (\Throwable $error) { ++$gallery_fail; }
        }
        // Read-only shape check for Free blocks; this is NOT an import approval.
        // Nested widgets are counted but never silently reclassified as valid.
        $free_shape_ok = 0;
        $free_shape_bad = 0;
        $nested_free = 0;
        $nested_external = 0;
        $nested_malformed = 0;
        foreach ($blocks as $block) {
            if (!is_array($block) || !isset($block['type']) || !is_string($block['type'])) continue;
            if (in_array($block['type'], self::FREE_WIDGETS, true)) {
                try {
                    if ($this->valid_layout_item($block, false, false)) ++$free_shape_ok;
                    else ++$free_shape_bad;
                } catch (\Throwable $error) { ++$free_shape_bad; }
            }
            // Only columns/grid contain nested builder blocks in the Free layout schema.
            // Keep this strictly bounded by the pre-existing valid_layout() limits.
            if (in_array($block['type'], ['columns', 'grid'], true)) {
                foreach (($block['columns'] ?? []) as $column) {
                    if (!is_array($column)) { ++$nested_malformed; continue; }
                    foreach ($column as $child) {
                        if (!is_array($child) || !isset($child['type']) || !is_string($child['type'])) {
                            ++$nested_malformed;
                        } elseif (in_array($child['type'], self::FREE_WIDGETS, true)) {
                            ++$nested_free;
                            try {
                                if (!$this->valid_layout_item($child, true, false)) ++$nested_malformed;
                            } catch (\Throwable $error) { ++$nested_malformed; }
                        } else { ++$nested_external; }
                    }
                }
            }
        }
        // Type labels originate from an uploaded file. Never display them directly.
        // A count, rather than untrusted labels, is enough for safe diagnostics.
        return [
            'blocks' => count($blocks),
            'free' => $free_count,
            'extension' => $extension_count,
            'kinds' => count($extension_types),
            'bytes' => strlen($raw),
            'sha256' => hash('sha256', $raw),
            'gallery_pass' => $gallery_pass,
            'gallery_fail' => $gallery_fail,
            'gallery_unchecked' => $gallery_unchecked,
            'other_external' => $other_external,
            'free_shape_ok' => $free_shape_ok,
            'free_shape_bad' => $free_shape_bad,
            'nested_free' => $nested_free,
            'nested_external' => $nested_external,
            'nested_malformed' => $nested_malformed,
        ];
    }
    private function import_notice($id,$message) {
        $this->redirect_notice($id,$message,'import');
    }
    public function import_preview() {
        $id=$this->posted_page_id();
        $this->allowed_page($id);
        check_admin_referer('sage_builder_import_'.$id);
        // Alpha 0.1.13: never trust client-provided upload size or field types.
        // Limit bytes read from disk to avoid excess memory use for forged uploads.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Uploaded file metadata is validated for type, size, extension and is_uploaded_file() below.
        $upload = isset($_FILES['sage_json']) ? $_FILES['sage_json'] : null;
        if (!is_array($upload) || !isset($upload['error'], $upload['size'], $upload['name'], $upload['tmp_name'])
            || !is_int($upload['error']) || $upload['error'] !== UPLOAD_ERR_OK
            || !is_int($upload['size']) || $upload['size'] <= 0 || $upload['size'] > 1048576
            || !is_string($upload['name']) || !is_string($upload['tmp_name'])) {
            $this->import_notice($id,'Arquivo ausente, inválido ou maior que 1 MB.');
        }
        if (strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)) !== 'json'
            || !is_uploaded_file($upload['tmp_name'])) {
            $this->import_notice($id,'Selecione um arquivo .json válido.');
        }
        $actual_size = filesize($upload['tmp_name']);
        if ($actual_size === false || $actual_size <= 0 || $actual_size > 1048576) {
            $this->import_notice($id,'Arquivo maior que 1 MB ou ilegível. Nada foi modificado.');
        }
        $raw = file_get_contents($upload['tmp_name'], false, null, 0, 1048577);
        // Fail closed if a file changes between stat and read or cannot be read.
        // Do not store a partial layout as a pending import.
        if (!is_string($raw) || strlen($raw) !== $actual_size || strlen($raw) !== $upload['size']) {
            $this->import_notice($id,'Arquivo incompleto ou alterado durante a leitura. Nada foi modificado.');
        }
        // A mixed layout may be exportable for safekeeping, but not safely
        // importable through this Free-only restoration endpoint. Distinguish
        // a structurally readable backup from an import-approved Free layout.
        // Never create or retain an import confirmation for mixed content.
        if (!$this->valid_layout($raw)) {
            delete_transient('sage_builder_import_'.get_current_user_id().'_'.$id);
            $inspection = $this->inspect_mixed_import($raw);
            if ($inspection !== false) {
                $this->import_notice($id,
                    'Inspeção somente leitura: '.$inspection['blocks'].' bloco(s) principal(is), '
                    .$inspection['free'].' Free e '.$inspection['extension'].' de tipos externos ('.$inspection['kinds'].' tipo(s) distinto(s)). '
                    .'Arquivo: '.$inspection['bytes'].' bytes; SHA-256: '.$inspection['sha256'].'. '
                    .'Galeria Pro (validador oficial disponível): '.$inspection['gallery_pass'].' válida(s), '.$inspection['gallery_fail'].' inválida(s); '.$inspection['gallery_unchecked'].' não verificada(s); outros tipos externos: '.$inspection['other_external'].'. '
                    .'Estrutura dos blocos Free principais: '.$inspection['free_shape_ok'].' compatível(is), '.$inspection['free_shape_bad'].' incompatível(is) com a checagem de formato. '
                    .'Blocos aninhados: '.$inspection['nested_free'].' Free, '.$inspection['nested_external'].' externos, '.$inspection['nested_malformed'].' malformado(s) identificados. '
                    .'Esta é uma checagem de estrutura, NÃO uma validação integral dos widgets, anexos, conteúdo ou segurança de restauração. '
                    .'Importação de layouts mistos continua BLOQUEADA. A restauração usa versões verificadas do histórico desta página. Nenhuma alteração realizada. '
                    .'Guarde o JSON e o backup completo do site.');
            }
            $this->import_notice($id,'JSON inválido ou estrutura incompatível. Nada foi modificado.');
        }
        $arr=json_decode($raw,true);
        try {
            foreach ($arr as $item) if (!$this->clean_item($item)) $this->import_notice($id,'Há blocos incompatíveis. Nada foi modificado.');
        } catch (\Throwable $error) {
            $this->import_notice($id,'Dados de bloco malformados. Nada foi modificado.');
        }
        $token=wp_generate_password(24,false,false);
        $baseline = (new Sage_Builder_Layout_Storage())->read($id);
        if (is_wp_error($baseline)) $this->import_notice($id, $baseline->get_error_message());
        set_transient('sage_builder_import_'.get_current_user_id().'_'.$id,[
            'token'=>$token,'raw'=>$raw,'current_hash'=>hash('sha256',$baseline['meta_value']),'revision'=>$baseline['revision']
        ],10*MINUTE_IN_SECONDS);
        $this->import_notice($id,'Arquivo verificado: '.count($arr).' blocos. Para importar, confira e confirme abaixo.');
    }
    public function import_confirm() {
        $id=$this->posted_page_id();
        $this->allowed_page($id);
        check_admin_referer('sage_builder_import_confirm_'.$id);
        $key='sage_builder_import_'.get_current_user_id().'_'.$id;
        $task=get_transient($key);
        delete_transient($key);
        // Alpha 0.1.15: validate transient and request shapes before comparing hashes.
        $token = isset($_POST['sage_token']) && is_string($_POST['sage_token']) ? sanitize_text_field(wp_unslash($_POST['sage_token'])) : null;
        if (!is_array($task) || !isset($task['token'], $task['raw'], $task['current_hash'])
            || !is_string($task['token']) || !is_string($task['raw']) || !is_string($task['current_hash'])
            || !is_string($token) || $token === '' || !hash_equals($task['token'], $token)
            || !preg_match('/^[a-f0-9]{64}$/', $task['current_hash'])) {
            $this->redirect_notice($id,\Sage\Free\I18n\Catalog::text('Confirmação expirada ou inválida. Envie o arquivo novamente.', 'runtime-extra:Confirmação expirada ou inválida. Envie o arquivo novamente.'));
        }
        // Defense in depth: never authorize a mixed Pro layout through the
        // Free import-confirm path, including stale or forged transients.
        if (!$this->valid_layout($task['raw'])) {
            $this->redirect_notice($id,\Sage\Free\I18n\Catalog::text('Importação de layouts mistos Free + Pro indisponível. Nada foi modificado.', 'runtime-extra:Importação de layouts mistos Free + Pro indisponível. Nada foi modificado.'));
        }
        $result=$this->write_checked($id,$task['raw'],$task['current_hash'],$task['revision'] ?? null);
        $this->redirect_notice($id,$result==='OK'?\Sage\Free\I18n\Catalog::text('Importação concluída. Backup anterior preservado.', 'runtime-extra:Importação concluída. Backup anterior preservado.'):$result);
    }
    private function restore_page($action) {
        $id = $this->posted_page_id();
        if (!$id || get_post_type($id) !== 'page' || !current_user_can('edit_post', $id) || !metadata_exists('post', $id, self::META))
            wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Página inválida ou sem permissão.', 'runtime-message:Página inválida ou sem permissão.')), 'Sage Builder', ['response'=>403]);
        check_admin_referer($action.'_'.$id);
        return $id;
    }
    private function restore_key($id) { return 'sage_builder_restore_preview_'.get_current_user_id().'_'.$id; }
    private function restore_task($id) {
        $task = get_transient($this->restore_key($id));
        if (!is_array($task) || ($task['version'] ?? null) !== 1 || !is_int($task['backup_id'] ?? null) || $task['backup_id'] < 1
            || !is_string($task['token'] ?? null) || !preg_match('/^[a-zA-Z0-9]{32}$/D', $task['token'])
            || !Sage_Builder_Layout_Storage::valid_revision($task['revision'] ?? null)) return false;
        foreach (['current_hash','snapshot_hash','serialized_hash'] as $key)
            if (!is_string($task[$key] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $task[$key])) return false;
        return $task;
    }
    private function validate_history_free($item, $nested) {
        $shell = clone $item;
        if (in_array($item->type, ['columns','grid'], true)) $shell->columns = array_fill(0, count($item->columns), []);
        $array = json_decode(wp_json_encode($shell), true);
        if (!$this->valid_layout_item($array, $nested, false)) return false;
        $clean = $this->clean_item($array, (int)$nested);
        if (!is_array($clean)) return false;
        $model = json_decode(wp_json_encode($clean));
        foreach (get_object_vars($shell) as $key => $value) {
            if (property_exists($model, $key)) {
                if (!Sage_Builder_History_Layout_Validator::same($value, $model->$key)) return false;
            } else {
                // Stable editor IDs are inert metadata, not fields to strip or regenerate.
                if (!in_array($key, ['id','widgetId','widget_id','blockId','clientId','uuid'], true)) return false;
                if (!(is_int($value) && $value > 0 && $value <= 9007199254740991)
                    && !(is_string($value) && preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.:-]{0,127}$/D', $value))) return false;
            }
        }
        return true;
    }
    private function history_candidate($id, $backup_id) {
        $source = (new Sage_Builder_Layout_Storage())->read_history($id, $backup_id);
        if (is_wp_error($source)) return $source;
        $snapshot = Sage_Builder_History_Layout_Validator::snapshot($source['serialized']);
        if (is_wp_error($snapshot)) return $snapshot;
        $summary = Sage_Builder_History_Layout_Validator::validate($snapshot['data'], self::FREE_WIDGETS,
            function ($item, $nested) { return $this->validate_history_free($item, $nested); });
        if (is_wp_error($summary)) return $summary;
        return ['source'=>$source, 'snapshot'=>$snapshot, 'summary'=>$summary];
    }
    public function restore_preview() {
        $id = $this->restore_page('sage_builder_restore_preview');
        // An invalid new selection must never leave an older confirmation active.
        delete_transient($this->restore_key($id));
        $backup_id = filter_input(INPUT_POST, 'backup_id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $hash = filter_input(INPUT_POST, 'current_hash', FILTER_UNSAFE_RAW);
        $revision = filter_input(INPUT_POST, 'current_revision', FILTER_UNSAFE_RAW);
        $baseline = (new Sage_Builder_Layout_Storage())->read($id);
        if (is_wp_error($baseline)) $this->redirect_notice($id, $baseline->get_error_message());
        if (!is_int($backup_id) || !is_string($hash) || !preg_match('/^[a-f0-9]{64}$/D', $hash)
            || !Sage_Builder_Layout_Storage::valid_revision($revision) || $revision !== $baseline['revision']
            || !hash_equals(hash('sha256', $baseline['meta_value']), $hash))
            $this->redirect_notice($id, \Sage\Free\I18n\Catalog::text('O layout ou a identificação da versão mudou. Verifique o histórico novamente. Nenhuma restauração realizada.', 'runtime-extra:O layout ou a identificação da versão mudou. Verifique o histórico novamente. Nenhuma restauração realizada.'));
        $candidate = $this->history_candidate($id, $backup_id);
        if (is_wp_error($candidate)) $this->redirect_notice($id, $candidate->get_error_message().' Nenhuma restauração realizada.');
        $task = ['version'=>1, 'backup_id'=>$backup_id, 'token'=>wp_generate_password(32, false, false),
            'current_hash'=>$hash, 'revision'=>$revision, 'snapshot_hash'=>$candidate['snapshot']['hash'],
            'serialized_hash'=>hash('sha256', $candidate['source']['serialized'])];
        if (!set_transient($this->restore_key($id), $task, 10 * MINUTE_IN_SECONDS))
            $this->redirect_notice($id, \Sage\Free\I18n\Catalog::text('Não foi possível preparar a conferência. Nenhuma restauração realizada.', 'runtime-extra:Não foi possível preparar a conferência. Nenhuma restauração realizada.'));
        $this->redirect_notice($id, \Sage\Free\I18n\Catalog::text('Versão verificada. Confira os dados selecionados antes de confirmar a restauração.', 'runtime-extra:Versão verificada. Confira os dados selecionados antes de confirmar a restauração.'));
    }
    public function restore_cancel() {
        $id = $this->restore_page('sage_builder_restore_cancel');
        $task = $this->restore_task($id);
        $token = filter_input(INPUT_POST, 'restore_token', FILTER_UNSAFE_RAW);
        if (!$task || !is_string($token) || !hash_equals($task['token'], $token))
            $this->redirect_notice($id, \Sage\Free\I18n\Catalog::text('Conferência expirada ou substituída. Nenhuma alteração no layout.', 'runtime-extra:Conferência expirada ou substituída. Nenhuma alteração no layout.'));
        delete_transient($this->restore_key($id));
        $this->redirect_notice($id, \Sage\Free\I18n\Catalog::text('Restauração cancelada. Nenhuma alteração no layout ou no histórico.', 'runtime-extra:Restauração cancelada. Nenhuma alteração no layout ou no histórico.'));
    }
    public function restore_backup() {
        $id = $this->restore_page('sage_builder_restore');
        $task = $this->restore_task($id);
        $token = filter_input(INPUT_POST, 'restore_token', FILTER_UNSAFE_RAW);
        if (!$task || !is_string($token) || !hash_equals($task['token'], $token))
            $this->redirect_notice($id, \Sage\Free\I18n\Catalog::text('Conferência expirada ou inválida. Selecione e confira a versão novamente.', 'runtime-extra:Conferência expirada ou inválida. Selecione e confira a versão novamente.'));
        // Every attempt requires its own preview; retries cannot replay a stale confirmation.
        delete_transient($this->restore_key($id));
        $candidate = $this->history_candidate($id, $task['backup_id']);
        if (is_wp_error($candidate)) $this->redirect_notice($id, $candidate->get_error_message().' Nenhuma restauração realizada.');
        if (!hash_equals($task['snapshot_hash'], $candidate['snapshot']['hash'])
            || !hash_equals($task['serialized_hash'], hash('sha256', $candidate['source']['serialized'])))
            $this->redirect_notice($id, \Sage\Free\I18n\Catalog::text('A versão do histórico mudou após a conferência. Nenhuma restauração realizada.', 'runtime-extra:A versão do histórico mudou após a conferência. Nenhuma restauração realizada.'));
        $storage = new Sage_Builder_Layout_Storage();
        $baseline = $storage->read($id);
        if (is_wp_error($baseline)) $this->redirect_notice($id, $baseline->get_error_message());
        if ($baseline['revision'] !== $task['revision'] || !hash_equals($task['current_hash'], hash('sha256', $baseline['meta_value'])))
            $this->redirect_notice($id, \Sage\Free\I18n\Catalog::text('O layout mudou após a conferência. Nenhuma restauração realizada.', 'runtime-extra:O layout mudou após a conferência. Nenhuma restauração realizada.'));
        if ($baseline['meta_value'] === $candidate['snapshot']['data'])
            $this->redirect_notice($id, \Sage\Free\I18n\Catalog::text('O layout já é idêntico à versão selecionada. Nenhuma gravação realizada.', 'runtime-extra:O layout já é idêntico à versão selecionada. Nenhuma gravação realizada.'));
        // The selected history row is rechecked under the same transaction lock.
        // The exact historical JSON is written, never a Free-only reconstruction.
        $result = $storage->commit($id, $baseline, $candidate['snapshot']['data'], $candidate['source']);
        if (is_wp_error($result)) $this->redirect_notice($id, $result->get_error_message().' Confira o histórico novamente antes de tentar outra restauração.');
        update_user_meta(get_current_user_id(), '_sage_builder_last_verified_save_'.$id,
            ['hash'=>$candidate['snapshot']['hash'], 'time'=>time()]);
        $this->redirect_notice($id, \Sage\Free\I18n\Catalog::text('Backup restaurado e conferido. A versão anterior também foi preservada em um novo backup.', 'runtime-extra:Backup restaurado e conferido. A versão anterior também foi preservada em um novo backup.'));
    }
    private function restore_preview_panel($id, $hash, $revision, $action) {
        $task = $this->restore_task($id);
        if (!$task) return;
        $candidate = $this->history_candidate($id, $task['backup_id']);
        if (is_wp_error($candidate)) { echo '<p role="status">'.esc_html($candidate->get_error_message()).'</p>'; return; }
        if (!hash_equals($task['serialized_hash'], hash('sha256', $candidate['source']['serialized']))
            || !hash_equals($task['snapshot_hash'], $candidate['snapshot']['hash']) || $revision !== $task['revision']
            || !hash_equals($task['current_hash'], $hash)) {
            echo '<p role="status">'.esc_html(\Sage\Free\I18n\Catalog::text('A versão salva ou o histórico mudou. Selecione a versão novamente; esta confirmação foi bloqueada.', 'mission101:A versão salva ou o histórico mudou. Selecione a versão novamente; esta confirmação foi bloqueada.')).'</p>'; return;
        }
        $row = $candidate['snapshot']; $summary = $candidate['summary'];
        echo ('<section class="sage-restore-preview" aria-label="' . esc_html(\Sage\Free\I18n\Catalog::text('Conferir versão do histórico', 'runtime-extra:Conferir versão do histórico')) . '"><h3>' . esc_html(\Sage\Free\I18n\Catalog::text('Conferir versão antes de restaurar', 'runtime-extra:Conferir versão antes de restaurar')) . '</h3>');
        echo '<p>'.esc_html(\Sage\Free\I18n\Catalog::text('Registro #', 'mission101:Registro #')).''.(int)$task['backup_id'].' — '.esc_html(is_scalar($row['created'] ?? null) ? (string)$row['created'] : \Sage\Free\I18n\Catalog::text('Data indisponível', 'mission101:Data indisponível')).'</p>';
        echo '<p>'.(int)$summary['root'].''.esc_html(\Sage\Free\I18n\Catalog::text(' blocos principais; ', 'mission101: blocos principais; ')).''.(int)$summary['total'].''.esc_html(\Sage\Free\I18n\Catalog::text(' incluindo os aninhados. Free: ', 'mission101: incluindo os aninhados. Free: ')).''.(int)$summary['free'].'; Pro: '.(int)$summary['pro'].'.</p>';
        echo '<p>'.esc_html(\Sage\Free\I18n\Catalog::text('SHA-256 da versão: ', 'mission101:SHA-256 da versão: ')).'<code>'.esc_html($row['hash']).'</code></p>';
        echo '<p>'.esc_html(\Sage\Free\I18n\Catalog::text('A confirmação vale por até 10 minutos e será recusada se a página ou esta versão do histórico mudar.', 'mission101:A confirmação vale por até 10 minutos e será recusada se a página ou esta versão do histórico mudar.')).'</p>';
        echo '<p>'.esc_html(\Sage\Free\I18n\Catalog::text('O backup preserva a versão atualmente salva. Alterações ainda não salvas no editor não fazem parte desse backup.', 'mission101:O backup preserva a versão atualmente salva. Alterações ainda não salvas no editor não fazem parte desse backup.')).'</p>';
        echo '<details><summary>'.esc_html(\Sage\Free\I18n\Catalog::text('Conferir ordem dos widgets', 'mission101:Conferir ordem dos widgets')).'</summary><ol>';
        foreach (json_decode($row['data']) as $item) {
            $label = $item->heading ?? $item->title ?? $item->label ?? $item->name ?? $item->value ?? '';
            echo '<li>'.esc_html($item->type).(is_scalar($label) ? ' — '.esc_html(mb_substr((string)$label, 0, 120)) : '').'</li>';
        }
        echo '</ol></details><details><summary>'.esc_html(\Sage\Free\I18n\Catalog::text('Conferir JSON completo: identificadores e configurações', 'mission101:Conferir JSON completo: identificadores e configurações')).'</summary><textarea class="large-text code sage-restore-json" readonly rows="12" aria-label="'.esc_html(\Sage\Free\I18n\Catalog::text('JSON da versão selecionada', 'mission101:JSON da versão selecionada')).'">'.esc_textarea($row['data']).'</textarea></details>';
        foreach (['sage_builder_restore'=>\Sage\Free\I18n\Catalog::text('Confirmar restauração com backup', 'runtime-extra:Confirmar restauração com backup'),'sage_builder_restore_cancel'=>\Sage\Free\I18n\Catalog::text('Cancelar restauração', 'runtime-extra:Cancelar restauração')] as $operation => $label) {
            echo '<form method="post" action="'.esc_url($action).'" class="sage-restore-confirm-form"><input type="hidden" name="action" value="'.esc_attr($operation).'"><input type="hidden" name="sage_page_id" value="'.(int)$id.'"><input type="hidden" name="restore_token" value="'.esc_attr($task['token']).'">';
            wp_nonce_field($operation.'_'.$id);
            submit_button($label, $operation === 'sage_builder_restore' ? 'primary' : 'secondary', 'submit', false,
                $operation === 'sage_builder_restore' ? ['data-sage-confirm-restore'=>'1'] : []);
            echo '</form>';
        }
        echo '</section>';
    }
    public function history_policy_save() {
        $id = $this->restore_page('sage_builder_history_policy');
        if (!current_user_can('manage_options')) wp_die(esc_html(\Sage\Free\I18n\Catalog::text('Sem permissão para configurar a política de histórico.', 'editor-ui:Sem permissão para configurar a política de histórico.')), 'Sage Builder', ['response'=>403]);
        $size = filter_input(INPUT_POST, 'history_page_size', FILTER_VALIDATE_INT);
        $retain = filter_input(INPUT_POST, 'history_retain_recent', FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>10000]]);
        if (!in_array($size, [10,20,50], true) || !is_int($retain))
            $this->redirect_notice($id, \Sage\Free\I18n\Catalog::text('Política inválida. Nenhuma versão foi removida.', 'editor-ui:Política inválida. Nenhuma versão foi removida.'));
        $policy = ['page_size'=>$size, 'retain_recent'=>$retain, 'cleanup'=>'disabled'];
        update_option('_sage_builder_history_policy_v1', $policy, false);
        if (get_option('_sage_builder_history_policy_v1') !== $policy)
            $this->redirect_notice($id, 'Não foi possível confirmar a política. Nenhuma versão foi removida.');
        $this->redirect_notice($id, \Sage\Free\I18n\Catalog::text('Política de histórico atualizada. Expurgo automático desativado; todos os snapshots foram preservados.', 'editor-ui:Política de histórico atualizada. Expurgo automático desativado; todos os snapshots foram preservados.'));
    }
    private function backup_panel($id) {
        $action=esc_url(admin_url('admin-post.php'));
        $baseline = (new Sage_Builder_Layout_Storage())->read($id);
        $hash = is_wp_error($baseline) ? '' : hash('sha256',$baseline['meta_value']);
        $revision = is_wp_error($baseline) ? '' : $baseline['revision'];
        echo '<div class="sage-i18n-backup"><hr><h2>Segurança do layout — v1.6.5</h2>';
        $key='sage_builder_notice_'.get_current_user_id().'_'.$id;
        $notice=get_transient($key);
        if ($notice !== false) {
            delete_transient($key);
            // A corrupted transient must not cause PHP errors in the editor.
            if (is_string($notice) && $notice !== '') {
                echo '<div class="notice notice-info"><p>'.esc_html($notice).'</p></div>';
            }
        }
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $action is generated via esc_url(admin_url('admin-post.php')).
        echo '<form method="post" action="'.esc_url($action).'"><input type="hidden" name="action" value="sage_builder_export"><input type="hidden" name="sage_page_id" value="'.(int)$id.'">';
        wp_nonce_field('sage_builder_export_'.$id);
        submit_button('Exportar layout JSON','secondary','submit',false);
        echo '</form>';
        echo '<div id="sage-layout-import" style="scroll-margin-top:24px"><h3>Importar layout</h3><p>O arquivo será verificado antes de habilitar a confirmação. Limite: 1 MB. Importar substitui o layout desta página, após backup.</p>';
        if (is_string($notice) && $notice !== '') {
            echo '<div role="status" aria-live="polite" style="padding:10px 12px;margin:10px 0;background:#f0f6fc;border-left:4px solid #2271b1;max-width:640px"><strong>Resultado da verificação:</strong> '.esc_html($notice).'</div>';
        }
        echo '<form method="post" enctype="multipart/form-data" action="'.esc_url($action).'"><input type="hidden" name="action" value="sage_builder_import_preview"><input type="hidden" name="sage_page_id" value="'.(int)$id.'">';
        wp_nonce_field('sage_builder_import_'.$id);
        echo '<input type="file" name="sage_json" accept=".json,application/json" required> ';
        submit_button('Verificar arquivo','secondary','submit',false);
        echo '</form></div>';
        $pending=get_transient('sage_builder_import_'.get_current_user_id().'_'.$id);
        if (is_array($pending) && isset($pending['current_hash'], $pending['raw'], $pending['token'])
            && is_string($pending['current_hash']) && preg_match('/^[a-f0-9]{64}$/', $pending['current_hash'])
            && is_string($pending['raw']) && strlen($pending['raw']) <= 1048576
            && is_string($pending['token']) && $pending['token'] !== ''
            && $this->valid_layout($pending['raw'])
            && ($pending['revision'] ?? null) === $revision
            && hash_equals($pending['current_hash'], $hash)) {
            echo '<p><strong>Arquivo pronto:</strong> '.count(json_decode($pending['raw'],true)).' blocos. Confirme a substituição somente se esta for a página certa.</p>';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $action is generated via esc_url(admin_url('admin-post.php')).
        echo '<form method="post" action="'.esc_url($action).'"><input type="hidden" name="action" value="sage_builder_import_confirm"><input type="hidden" name="sage_page_id" value="'.(int)$id.'"><input type="hidden" name="sage_token" value="'.esc_attr($pending['token']).'">';
            wp_nonce_field('sage_builder_import_confirm_'.$id);
            submit_button('Confirmar importação com backup','primary','submit',false);
            echo '</form>';
        }
        $this->restore_preview_panel($id, $hash, $revision, $action);
        $policy = Sage_Builder_Layout_Storage::history_policy();
        $requested = filter_input(INPUT_GET, 'sage_history_page', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: 1;
        $history = (new Sage_Builder_Layout_Storage())->history_page($id, $requested, $policy['page_size']);
        echo '<h3 id="sage-history-list">Histórico automático</h3><p>'.(int)$history['total'].' versões preservadas. Página '.(int)$history['page'].' de '.(int)$history['pages'].'.</p>';
        echo '<p>'.esc_html(\Sage\Free\I18n\Catalog::text('A lista carrega somente identificadores, datas e tamanhos. A integridade e o JSON completo são conferidos ao selecionar uma versão.', 'editor-ui:A lista carrega somente identificadores, datas e tamanhos. A integridade e o JSON completo são conferidos ao selecionar uma versão.')).'</p>';
        $recent = $policy['retain_recent'];
        echo '<p>'.esc_html($recent ? sprintf(\Sage\Free\I18n\Catalog::text('Faixa de retenção configurada: %d versões recentes. Expurgo automático desativado. As versões fora dessa faixa continuam preservadas e disponíveis nas páginas do histórico.', 'editor-ui:Faixa de retenção configurada: %d versões recentes. Expurgo automático desativado. As versões fora dessa faixa continuam preservadas e disponíveis nas páginas do histórico.'), (int)$recent) : \Sage\Free\I18n\Catalog::text('Faixa de retenção configurada: ilimitada. Expurgo automático desativado. As versões fora dessa faixa continuam preservadas e disponíveis nas páginas do histórico.', 'editor-ui:Faixa de retenção configurada: ilimitada. Expurgo automático desativado. As versões fora dessa faixa continuam preservadas e disponíveis nas páginas do histórico.')).'</p>';
        if (current_user_can('manage_options')) {
            echo '<details class="sage-history-policy"><summary>Configurar política de histórico deste site</summary><form method="post" action="'.esc_url($action).'"><input type="hidden" name="action" value="sage_builder_history_policy"><input type="hidden" name="sage_page_id" value="'.(int)$id.'">';
            wp_nonce_field('sage_builder_history_policy_'.$id);
            echo '<p><label>Versões por página <select name="history_page_size">';
            foreach ([10,20,50] as $size) echo '<option value="'.(int)$size.'"'.selected($policy['page_size'], $size, false).'>'.(int)$size.'</option>';
            echo '</select></label></p><p><label>Versões recentes na faixa de retenção (0 = ilimitada) <input type="number" name="history_retain_recent" min="0" max="10000" value="'.(int)$recent.'" required></label></p><p>Esta configuração não apaga nem agenda a exclusão de snapshots. O espaço em disco continuará crescendo enquanto todas as versões forem preservadas.</p>';
            submit_button('Salvar política sem excluir versões', 'secondary', 'submit', false);
            echo '</form></details>';
        }
        if (!$history['rows']) echo '<p>Nenhum backup automático ainda. Um backup é criado antes de cada alteração do layout.</p>';
        foreach ($history['rows'] as $index => $source) {
            $rank = ($history['page'] - 1) * $history['page_size'] + $index + 1;
            $summary = 'Versão #'.(int)$source['meta_id'].' — '.($source['created'] ?: \Sage\Free\I18n\Catalog::text('Data indisponível', 'mission101:Data indisponível')).' — '.(int)$source['stored_bytes'].' bytes';
            if ($recent && $rank > $recent) $summary .= ' — preservada fora da faixa recente';
            echo '<form method="post" action="'.esc_url($action).'" class="sage-history-preview-form" style="margin:8px 0"><input type="hidden" name="action" value="sage_builder_restore_preview"><input type="hidden" name="sage_page_id" value="'.(int)$id.'"><input type="hidden" name="backup_id" value="'.(int)$source['meta_id'].'"><input type="hidden" name="current_hash" value="'.esc_attr($hash).'"><input type="hidden" name="current_revision" value="'.esc_attr($revision).'">';
            wp_nonce_field('sage_builder_restore_preview_'.$id);
            echo '<span>'.esc_html($summary).' </span> ';
            submit_button('Conferir esta versão', 'secondary', 'submit', false);
            echo '</form>';
        }
        if ($history['pages'] > 1) {
            echo '<nav class="sage-history-pagination" aria-label="Páginas do histórico">';
            foreach (['Anterior'=>$history['page'] - 1, \Sage\Free\I18n\Catalog::text('Próxima', 'editor-ui:Próxima')=>$history['page'] + 1] as $label => $number) {
                if ($number < 1 || $number > $history['pages']) continue;
                $url = add_query_arg(['page'=>'sage-page-builder','edit'=>$id,'sage_history_page'=>$number], admin_url('admin.php'));
                echo '<a class="button" href="'.esc_url($url).'#sage-history-list">'.esc_html($label).'</a> ';
            }
            echo '</nav>';
        }
        echo '</div>';
    }
    private function render_item($item) {
        if (!is_array($item)) return '';
        return Sage_Responsive_Engine::wrap($item, Sage_Container_Engine::render($item, $this->render_item_content(Sage_Responsive_Engine::strip($item))));
    }
    private function render_item_content($item) {
        if (!is_array($item) || empty($item['type'])) return '';
        $type=$item['type'];$v=$item['value'] ?? '';
        if($type==='shared_component'){if(!is_string($v)||!preg_match('/^[1-9][0-9]{0,17}$/D',$v))return ''; $html=apply_filters('sage_shared_component_render','',(int)$v);return is_string($html)?$html:'';}
        if ($type === 'sidebar_drawer') return Sage_Free_Sidebar_Drawer::markup($item);
        // Free contains no Pro-specific widget rendering paths.
        // The companion Pro plugin may render a saved legacy widget through this hook.
        if (!in_array($type, self::FREE_WIDGETS, true) || Sage_Builder_Widget_Provider::is_pro_divider($item)) {
            // Only the separately installed Pro edition should supply HTML.
            // Do not cast unexpected hook return values (arrays / WP_Error).
            $pro_output = apply_filters('sage_page_builder_pro_widget_output', '', $item, $this->active_render_post_id);
            return is_string($pro_output) ? $pro_output : '';
        }

        $styles=[];
        foreach (['color'=>'color','background'=>'background-color'] as $key=>$css) {
            if (!empty($item[$key]) && sanitize_hex_color($item[$key])) $styles[]=$css.':'.sanitize_hex_color($item[$key]);
        }
        if (!empty($item['gradientStart']) && !empty($item['gradientEnd'])) $styles[]='background-image:linear-gradient('.(in_array($item['gradientDirection']??'', ['to right','to bottom','135deg'],true)?($item['gradientDirection'] ?? ''):'to right').','.sanitize_hex_color($item['gradientStart']).','.sanitize_hex_color($item['gradientEnd']).')';
        if (!empty($item['borderWidth']) && !empty($item['borderColor']) && sanitize_hex_color($item['borderColor'])) $styles[]='border:'.min(12,(int)$item['borderWidth']).'px solid '.sanitize_hex_color($item['borderColor']);
        if (($item['shadow'] ?? '')==='soft') $styles[]='box-shadow:0 5px 18px rgba(0,0,0,.16)';
        if (!empty($item['backgroundImage'])) { $bg=esc_url_raw($item['backgroundImage']); if (preg_match('~^https?://~i',$bg)) $styles[]='background-image:url("'.str_replace(['"', "'", '(', ')', '\\'], '', $bg).'");background-size:cover;background-position:center'; }
        if (!empty($item['align']) && in_array($item['align'],['left','center','right'],true)) $styles[]='text-align:'.$item['align'];
        // Botões a 100% no controle usam largura natural, como na prévia do editor.
        // Larguras menores que 100% continuam explícitas para layouts personalizados.
        if (in_array($type,['heading','text','button'],true) && !empty($item['blockWidth']) && !($type==='button' && (int)$item['blockWidth']>=100)) { $width=min(100,max(20,(int)$item['blockWidth'])); $styles[]='width:'.$width.'%'; $styles[]='max-width:100%'; $styles[]='box-sizing:border-box'; $a=$item['align']??'left'; $styles[]='margin-left:'.($a==='center'||$a==='right'?'auto':'0'); $styles[]='margin-right:'.($a==='center'?'auto':'0'); }
        if (($item['weight'] ?? '')==='bold') $styles[]='font-weight:700';
        if (in_array($type,['heading','text'],true)) {
            $fonts=['Arial, sans-serif','Georgia, serif','Verdana, sans-serif','Tahoma, sans-serif','Trebuchet MS, sans-serif','Times New Roman, serif','Courier New, monospace','Palatino Linotype, Book Antiqua, Palatino, serif'];
            if (in_array($item['fontFamily']??'', $fonts,true)) $styles[]='font-family:'.$item['fontFamily'];
            if (!empty($item['italic'])) $styles[]='font-style:italic';
            if (isset($item['lineHeight']) && is_numeric($item['lineHeight'])) $styles[]='line-height:'.min(3,max(1,(float)$item['lineHeight']));
            if (isset($item['letterSpacing']) && is_numeric($item['letterSpacing'])) $styles[]='letter-spacing:'.min(10,max(-2,(float)$item['letterSpacing'])).'px';
        }
        foreach (['size'=>'font-size','radius'=>'border-radius','padding'=>'padding','margin'=>'margin'] as $key=>$css) {
            if (isset($item[$key]) && is_numeric($item[$key])) $styles[]=$css.':'.min($key==='size'?96:120,max(0,(int)$item[$key])).'px';
        }
        foreach (['paddingTop'=>'padding-top','paddingRight'=>'padding-right','paddingBottom'=>'padding-bottom','paddingLeft'=>'padding-left','marginTop'=>'margin-top','marginRight'=>'margin-right','marginBottom'=>'margin-bottom','marginLeft'=>'margin-left'] as $key=>$css) {
            if (isset($item[$key]) && is_numeric($item[$key])) $styles[]=$css.':'.min(120,max(0,(int)$item[$key])).'px';
        }
        if ($type === 'button') {
            if (isset($item['buttonPadX'])) $styles[]='padding-left:'.min(80,max(0,(int)$item['buttonPadX'])).'px;padding-right:'.min(80,max(0,(int)$item['buttonPadX'])).'px';
            if (isset($item['buttonPadY'])) $styles[]='padding-top:'.min(60,max(0,(int)$item['buttonPadY'])).'px;padding-bottom:'.min(60,max(0,(int)$item['buttonPadY'])).'px';
            if (!empty($item['buttonMinHeight'])) $styles[]='min-height:'.min(120,max(0,(int)$item['buttonMinHeight'])).'px';
        }
        if (!empty($item['tabletSize']) && is_numeric($item['tabletSize'])) $styles[]='--sage-tablet-size:'.min(96,max(10,(int)$item['tabletSize'])).'px';
        if (!empty($item['mobileSize']) && is_numeric($item['mobileSize'])) $styles[]='--sage-mobile-size:'.min(96,max(10,(int)$item['mobileSize'])).'px';
        $style=$styles?' style="'.esc_attr(implode(';',$styles)).'"':'';
        $semantic=Sage_Gutenberg_Widget_Attrs::html($item);
        switch ($type) {
            case 'free_custom_html': return Sage_Free_Code_Widgets::frame($item);
            case 'free_shortcode': return Sage_Free_Code_Widgets::shortcode(is_string($v) ? $v : '');
            case 'heading':$level=min(6,max(1,(int)($item['headingLevel']??2)));return '<h'.$level.' class="sage-responsive-text"'.$style.$semantic.'>'.esc_html($v).'</h'.$level.'>';
            case 'text':return '<div class="sage-builder-text sage-responsive-text"'.$style.$semantic.'>'.wp_kses_post(wpautop($v)).'</div>';
            case 'image':
                // Alpha 0.1.27: ignore malformed legacy media data before escaping or casting.
                if (!is_string($v)) return '';
                $safe_image_url=esc_url($v, ['http','https']);
                if ($safe_image_url==='') return '';
                $safe_alt=isset($item['alt']) && is_string($item['alt']) ? $item['alt'] : '';
                $safe_link=isset($item['imageLink']) && is_string($item['imageLink']) ? $item['imageLink'] : '';
                $safe_caption=isset($item['imageCaption']) && is_string($item['imageCaption']) ? $item['imageCaption'] : '';
                $width=min(100,max(10,(int)($item['imageWidth']??100)));
                $radius=min(50,max(0,(int)($item['radius']??0)));
                $link=esc_url($safe_link, ['http','https']);
                $image='<img style="width:'.($link?100:$width).'%;max-width:100%;height:auto;border-radius:'.$radius.'px" loading="lazy" decoding="async" alt="'.esc_attr($safe_alt).'" src="'.$safe_image_url.'" />';
                if ($link) $image='<a href="'.$link.'" style="display:inline-block;width:'.$width.'%;max-width:100%;" aria-label="'.esc_attr($safe_alt ?: __('Abrir link da imagem','sageenglish-website-builder')).'">'.$image.'</a>';
                $offsetX=min(120,max(-120,(int)($item['imageOffsetX']??0)));
                $offsetY=min(120,max(-120,(int)($item['imageOffsetY']??0)));
                $image='<span style="display:block;position:relative;left:'.$offsetX.'px;top:'.$offsetY.'px;max-width:100%;">'.$image.'</span>';
                $caption = trim($safe_caption);
                if ($caption !== '') {
                    $captionAlign = in_array(($item['imageCaptionAlign'] ?? 'center'), ['left','center','right'], true) ? $item['imageCaptionAlign'] : 'center';
                    $captionSize = in_array((int)($item['imageCaptionSize'] ?? 14), [12,14,16,18,20], true) ? (int)($item['imageCaptionSize'] ?? 14) : 14;
                    $captionWeight = (($item['imageCaptionWeight'] ?? 'normal') === 'bold') ? 'bold' : 'normal';
                    $captionStyle = (($item['imageCaptionStyle'] ?? 'normal') === 'italic') ? 'italic' : 'normal';
                    $captionDecoration = (($item['imageCaptionDecoration'] ?? 'none') === 'underline') ? 'underline' : 'none';
                    $captionGap = in_array((int)($item['imageCaptionGap'] ?? 8), [0,4,8,12,16,24], true) ? (int)($item['imageCaptionGap'] ?? 8) : 8;
                    $captionPadding = in_array((int)($item['imageCaptionPadding'] ?? 6), [0,4,6,8,12,16], true) ? (int)($item['imageCaptionPadding'] ?? 6) : 6;
                    $captionPaddingX = [0=>0,4=>6,6=>10,8=>12,12=>18,16=>24][$captionPadding];
                    $captionRadius = in_array((int)($item['imageCaptionRadius'] ?? 0), [0,4,8,12,16,24], true) ? (int)($item['imageCaptionRadius'] ?? 0) : 0;
                    $captionBorder = in_array((int)($item['imageCaptionBorder'] ?? 0), [0,1,2,3], true) ? (int)($item['imageCaptionBorder'] ?? 0) : 0;
                    $captionBorderStyle = in_array(($item['imageCaptionBorderStyle'] ?? 'solid'), ['solid','dashed','dotted','double'], true) ? $item['imageCaptionBorderStyle'] : 'solid';
                    $captionLetterSpacing = in_array((int)($item['imageCaptionLetterSpacing'] ?? 0), [0,1,2,3], true) ? (int)($item['imageCaptionLetterSpacing'] ?? 0) : 0;
                    $captionLineHeight = in_array((int)($item['imageCaptionLineHeight'] ?? 140), [120,140,160,180,200], true) ? (int)($item['imageCaptionLineHeight'] ?? 140) : 140;
                    $captionFont = in_array(($item['imageCaptionFont'] ?? 'inherit'), ['inherit','arial','georgia','verdana','tahoma','trebuchet','times','courier','palatino','segoe','lucida','impact','system'], true) ? $item['imageCaptionFont'] : 'inherit';
                    $captionFontCss = ['inherit'=>'inherit','arial'=>'Arial, Helvetica, sans-serif','georgia'=>'Georgia, serif','verdana'=>'Verdana, Geneva, sans-serif','tahoma'=>'Tahoma, Geneva, sans-serif','trebuchet'=>'"Trebuchet MS", Arial, sans-serif','times'=>'"Times New Roman", Times, serif','courier'=>'"Courier New", Courier, monospace','palatino'=>'"Palatino Linotype", "Book Antiqua", Palatino, serif','segoe'=>'"Segoe UI", Arial, sans-serif','lucida'=>'"Lucida Sans Unicode", "Lucida Grande", sans-serif','impact'=>'Impact, Haettenschweiler, "Arial Narrow Bold", sans-serif','system'=>'system-ui, -apple-system, "Segoe UI", sans-serif'][$captionFont];
                    $captionTransform = in_array(($item['imageCaptionTransform'] ?? 'none'), ['none','uppercase','lowercase','capitalize'], true) ? $item['imageCaptionTransform'] : 'none';
                    $captionBorderColor = sanitize_hex_color((string)($item['imageCaptionBorderColor'] ?? '#64748b')) ?: '#64748b';
                    $captionBackground = (($item['imageCaptionBackground'] ?? 'transparent') === 'transparent' ? 'transparent' : (sanitize_hex_color((string)($item['imageCaptionBackground'] ?? '')) ?: 'transparent'));
                    $captionColor = (($item['imageCaptionColor'] ?? 'inherit') === 'inherit' ? 'inherit' : (sanitize_hex_color($item['imageCaptionColor'] ?? '') ?: 'inherit'));
                    $image .= '<figcaption class="sage-image-caption" style="text-align:'.esc_attr($captionAlign).';font-size:'.$captionSize.'px;letter-spacing:'.$captionLetterSpacing.'px;line-height:'.($captionLineHeight / 100).';text-transform:'.esc_attr($captionTransform).';font-family:'.esc_attr($captionFontCss).';font-weight:'.$captionWeight.';font-style:'.$captionStyle.';text-decoration:'.$captionDecoration.';margin-top:'.$captionGap.'px;color:'.esc_attr($captionColor).';background:'.esc_attr($captionBackground).';border-radius:'.$captionRadius.'px;border:'.($captionBorder ? $captionBorder.'px '.esc_attr($captionBorderStyle).' '.esc_attr($captionBorderColor) : '0').';padding:'.($captionBackground === 'transparent' ? '0' : $captionPadding.'px '.$captionPaddingX.'px').'">'.esc_html($caption).'</figcaption>'; 
                }
                return '<figure'.$style.$semantic.'>'.$image.'</figure>';
            case 'socialicons':
                $color=sanitize_hex_color((string)($item['socialColor']??'#2563eb')) ?: '#2563eb';
                $heading=trim((string)($item['socialHeading']??''));
                $html='<div class="sage-builder-social-icons"'.$style.'>';
                if ($heading!=='') $html.='<h3>'.esc_html($heading).'</h3>';
                $links='';
                foreach (['instagram'=>'Instagram','facebook'=>'Facebook','youtube'=>'YouTube','linkedin'=>'LinkedIn','whatsapp'=>'WhatsApp'] as $network=>$label) {
                    $url=esc_url((string)($item['social_'.$network]??''));
                    if ($url==='') continue;
                    $links.='<a class="sage-social-icon sage-social-'.$network.'" style="--sage-social-color:'.esc_attr($color).'" href="'.$url.'" target="_blank" rel="noopener noreferrer" aria-label="'.esc_attr($label).'">'.esc_html($label).'</a>';
                }
                $html.='<div class="sage-social-links">'.$links.'</div></div>';
                return $html;
            case 'codesnippet':
                $title = substr(sanitize_text_field((string)($item['snippetTitle'] ?? 'Código')), 0, 120);
                $lang = substr(sanitize_text_field((string)($item['snippetLanguage'] ?? 'Texto')), 0, 40);
                $content = substr((string)($item['snippetContent'] ?? ''), 0, 10000);
                $out = '<section class="sage-free-code-snippet"'.$style.'><div class="sage-free-code-header"><strong>'.esc_html($title).'</strong><span>'.esc_html($lang).'</span></div>';
                return $out.'<pre><code>'.esc_html($content).'</code></pre></section>';
            case 'filedownload':
                $title = substr(sanitize_text_field((string)($item['downloadTitle'] ?? 'Baixar arquivo')), 0, 140);
                $description = substr(sanitize_textarea_field((string)($item['downloadDescription'] ?? '')), 0, 500);
                $label = substr(sanitize_text_field((string)($item['downloadLabel'] ?? 'Baixar arquivo')), 0, 90);
                $url = esc_url(trim((string)($item['downloadUrl'] ?? '')), ['http', 'https']);
                $out = '<div class="sage-free-file-download"'.$style.'>';
                if ($title !== '') $out .= '<h3>'.esc_html($title).'</h3>';
                if ($description !== '') $out .= '<p>'.nl2br(esc_html($description)).'</p>';
                if ($url !== '') $out .= '<a class="sage-free-file-download-link" href="'.esc_url($url).'" target="_blank" rel="noopener noreferrer">'.esc_html($label ?: 'Baixar arquivo').'</a>';
                else $out .= '<span class="sage-free-file-download-missing">Adicione a URL do arquivo.</span>';
                return $out.'</div>';
            case 'simplesteps':
                $title = substr(sanitize_text_field((string)($item['stepsTitle'] ?? 'Como funciona')), 0, 140);
                $rows = preg_split('/\r\n|\r|\n/', (string)($item['stepsItems'] ?? ''));
                $out = '<section class="sage-free-simple-steps"'.$style.'>';
                if ($title !== '') $out .= '<h3>'.esc_html($title).'</h3>';
                $out .= '<ol>';
                foreach (array_slice((array)$rows, 0, 8) as $row) {
                    $parts = explode('|', (string)$row, 2);
                    $step_title = substr(sanitize_text_field(trim($parts[0])), 0, 130);
                    if ($step_title === '') continue;
                    $step_description = substr(sanitize_textarea_field(trim($parts[1] ?? '')), 0, 400);
                    $out .= '<li><strong>'.esc_html($step_title).'</strong>';
                    if ($step_description !== '') $out .= '<p>'.esc_html($step_description).'</p>';
                    $out .= '</li>';
                }
                return $out.'</ol></section>';
            case 'teamprofile':
                $name = substr(sanitize_text_field((string)($item['teamName'] ?? '')), 0, 120);
                $role = substr(sanitize_text_field((string)($item['teamRole'] ?? '')), 0, 120);
                $bio = substr(sanitize_textarea_field((string)($item['teamBio'] ?? '')), 0, 700);
                $photo = esc_url((string)($item['teamPhoto'] ?? ''), ['http', 'https']);
                $link = esc_url((string)($item['teamLink'] ?? ''), ['http', 'https']);
                $out = '<article class="sage-free-team-profile"'.$style.'>';
                if ($photo !== '') $out .= '<img class="sage-free-team-photo" loading="lazy" src="'.esc_url($photo).'" alt="'.esc_attr($name).'">';
                $out .= '<div class="sage-free-team-content"><h3>'.esc_html($name).'</h3>';
                if ($role !== '') $out .= '<p class="sage-free-team-role">'.esc_html($role).'</p>';
                if ($bio !== '') $out .= '<p>'.nl2br(esc_html($bio)).'</p>';
                if ($link !== '') $out .= '<a href="'.esc_url($link).'" target="_blank" rel="noopener noreferrer">'.esc_html__('Ver perfil', 'sageenglish-website-builder').'</a>';
                return $out.'</div></article>';
            case 'noticebox':
                $kind = sanitize_key((string)($item['noticeKind'] ?? 'info'));
                if (!in_array($kind, ['info', 'success', 'warning', 'error'], true)) $kind = 'info';
                $title = substr(sanitize_text_field((string)($item['noticeTitle'] ?? '')), 0, 150);
                $message = substr(sanitize_textarea_field((string)($item['noticeMessage'] ?? '')), 0, 1500);
                return '<aside class="sage-free-noticebox sage-free-notice-'.esc_attr($kind).'" role="'.($kind === 'error' ? 'alert' : 'note').'"'.$style.'>'
                    .($title !== '' ? '<strong class="sage-free-notice-title">'.esc_html($title).'</strong>' : '')
                    .'<p>'.nl2br(esc_html($message)).'</p></aside>';
            case 'simplefaq':
                $title = substr(sanitize_text_field((string)($item['faqTitle'] ?? 'Perguntas frequentes')), 0, 140);
                $rows = preg_split('/\r\n|\r|\n/', (string)($item['faqEntries'] ?? ''));
                $out = '';
                foreach (array_slice((array)$rows, 0, 12) as $row) {
                    $parts = explode('|', $row, 2);
                    if (count($parts) !== 2) continue;
                    $question = substr(sanitize_text_field(trim($parts[0])), 0, 200);
                    $answer = substr(sanitize_text_field(trim($parts[1])), 0, 800);
                    if ($question === '' || $answer === '') continue;
                    $out .= '<details class="sage-free-faq-entry"><summary>'.esc_html($question).'</summary><p>'.esc_html($answer).'</p></details>';
                }
                if ($out === '') return '';
                return '<section class="sage-free-simple-faq"'.$style.'>'
                    .($title !== '' ? '<h3>'.esc_html($title).'</h3>' : '').$out.'</section>';
            case 'sectionindex':
                $title = sanitize_text_field((string)($item['indexTitle'] ?? 'Nesta página'));
                $title = substr($title, 0, 140);
                $rows = preg_split('/\r\n|\r|\n/', (string)($item['indexLinks'] ?? 'Introdução | #introducao'));
                $rows = array_slice((array)$rows, 0, 20);
                $links = '';
                foreach ($rows as $row) {
                    $pieces = explode('|', $row, 2);
                    if (count($pieces) !== 2) continue;
                    $label = substr(sanitize_text_field(trim($pieces[0])), 0, 100);
                    $id = trim($pieces[1]);
                    $id = ltrim($id, '#');
                    if (!preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,63}$/D', $id) || $label === '') continue;
                    $links .= '<li><a href="#'.esc_attr($id).'">'.esc_html($label).'</a></li>';
                }
                if ($links === '') return '';
                return '<nav class="sage-free-section-index" aria-label="'.esc_attr($title !== '' ? $title : 'Índice da página').'"'.$style.'>'
                  .($title !== '' ? '<h3>'.esc_html($title).'</h3>' : '')
                  .'<ol>'.$links.'</ol></nav>';
            case 'printpage':
                $label = sanitize_text_field((string)($item['printLabel'] ?? 'Imprimir página'));
                $label = function_exists('mb_substr') ? substr($label, 0, 80) : substr($label, 0, 80);
                if ($label === '') $label = 'Imprimir página';
                $align = in_array(($item['printAlign'] ?? ''), ['left','center','right'], true) ? $item['printAlign'] : 'center';
                // Inline click handler contains only a fixed expression; label remains escaped text.
                return '<div class="sage-free-print-page sage-free-print-page-'.esc_attr($align).'"'.$style.'><button type="button" class="sage-free-print-page-button" onclick="window.print()">🖨 '.esc_html($label).'</button></div>';
            case 'eventcard':
                $title = sanitize_text_field((string)($item['eventTitle'] ?? 'Novo evento'));
                $date = sanitize_text_field((string)($item['eventDate'] ?? ''));
                $place = sanitize_text_field((string)($item['eventPlace'] ?? ''));
                $details = sanitize_textarea_field((string)($item['eventDetails'] ?? ''));
                $title = substr($title, 0, 180);
                $date = substr($date, 0, 120);
                $place = substr($place, 0, 180);
                $details = substr($details, 0, 1200);
                $html = '<section class="sage-free-event-card"'.$style.'>';
                if ($title !== '') $html .= '<h3>'.esc_html($title).'</h3>';
                if ($date !== '') $html .= '<p class="sage-free-event-date"><strong>Data:</strong> '.esc_html($date).'</p>';
                if ($place !== '') $html .= '<p class="sage-free-event-place"><strong>Local:</strong> '.esc_html($place).'</p>';
                if ($details !== '') $html .= '<p class="sage-free-event-details">'.nl2br(esc_html($details)).'</p>';
                return $html.'</section>';
            case 'sectionanchor':
                // IDs are restricted to safe ASCII characters and a conservative length.
                $anchor = strtolower((string)($item['anchorId'] ?? 'minha-secao'));
                $anchor = preg_replace('/[^a-z0-9_-]/', '-', $anchor);
                $anchor = substr($anchor, 0, 64);
                if ($anchor === '') $anchor = 'minha-secao';
                return '<span id="'.esc_attr($anchor).'" class="sage-free-section-anchor" style="display:block;scroll-margin-top:85px" aria-hidden="true"></span>';
            case 'backtotop':
                // Accessible anchor navigation; no JavaScript or untrusted markup.
                $label = sanitize_text_field((string)($item['topLabel'] ?? 'Voltar ao topo'));
                $label = function_exists('mb_substr') ? substr($label, 0, 80) : substr($label, 0, 80);
                if ($label === '') $label = 'Voltar ao topo';
                $align = in_array(($item['topAlign'] ?? ''), ['left','center','right'], true) ? $item['topAlign'] : 'right';
                $variant = in_array(($item['topVariant'] ?? ''), ['solid','outline'], true) ? $item['topVariant'] : 'solid';
                return '<div class="sage-free-back-to-top sage-free-back-to-top-'.esc_attr($align).'"'.$style.'><a class="sage-free-back-to-top-link sage-free-back-to-top-'.esc_attr($variant).'" href="#top" aria-label="'.esc_attr($label).'">↑ '.esc_html($label).'</a></div>';
            case 'contactcard':
                // User-provided fields are rendered as escaped text; no custom HTML.
                $name = sanitize_text_field((string)($item['contactName'] ?? 'Entre em contato'));
                $phone = sanitize_text_field((string)($item['contactPhone'] ?? ''));
                $email = sanitize_email((string)($item['contactEmail'] ?? ''));
                $address = sanitize_text_field((string)($item['contactAddress'] ?? ''));
                $html = '<section class="sage-free-contact-card"'.$style.'>';
                if ($name !== '') $html .= '<h3>'.esc_html($name).'</h3>';
                if ($phone !== '') {
                    $tel = preg_replace('/[^0-9+]/', '', $phone);
                    $html .= '<p><strong>'.esc_html__('Telefone', 'sageenglish-website-builder').': </strong>';
                    $html .= $tel !== '' ? '<a href="'.esc_url('tel:'.$tel, ['tel']).'">'.esc_html($phone).'</a>' : esc_html($phone);
                    $html .= '</p>';
                }
                if ($email !== '') $html .= '<p><strong>E-mail: </strong><a href="'.esc_url('mailto:'.$email, ['mailto']).'">'.esc_html($email).'</a></p>';
                if ($address !== '') $html .= '<p><strong>'.esc_html__('Endereço', 'sageenglish-website-builder').': </strong>'.esc_html($address).'</p>';
                $html .= '</section>';
                return $html;
            case 'businesshours':
                // Plain-text schedule; no user-provided HTML or code is executed.
                $title = sanitize_text_field((string)($item['hoursTitle'] ?? 'Horário de funcionamento'));
                $raw = (string)($item['hoursRows'] ?? "Segunda a sexta | 09:00–18:00\nSábado | 09:00–13:00\nDomingo | Fechado");
                $raw = function_exists('mb_substr') ? substr($raw, 0, 1800) : substr($raw, 0, 1800);
                $rows = preg_split('/\r\n|\r|\n/', $raw);
                $html = '<section class="sage-free-business-hours"'.$style.'>';
                if ($title !== '') $html .= '<h3>'.esc_html($title).'</h3>';
                $html .= '<dl class="sage-free-business-hours-list">';
                $count = 0;
                foreach ($rows as $row) {
                    if ($count >= 14) break;
                    $row = trim($row);
                    if ($row === '') continue;
                    $parts = explode('|', $row, 2);
                    $day = trim($parts[0]);
                    $hours = trim($parts[1] ?? '');
                    if ($day === '' || $hours === '') continue;
                    $html .= '<div class="sage-free-business-hours-row"><dt>'.esc_html($day).'</dt><dd>'.esc_html($hours).'</dd></div>';
                    $count++;
                }
                $html .= '</dl>';
                $note = sanitize_textarea_field((string)($item['hoursNote'] ?? ''));
                if ($note !== '') $html .= '<p class="sage-free-business-hours-note">'.nl2br(esc_html($note)).'</p>';
                $html .= '</section>';
                return $html;
            case 'locationmap':
                // URL is constructed server-side: users provide an address, never iframe HTML.
                $address = isset($item['mapAddress']) && is_string($item['mapAddress']) ? trim($item['mapAddress']) : '';
                if ($address === '') return '<div class="sage-location-map-empty"'.$style.'>'.esc_html__('Informe um endereço para exibir o mapa.', 'sageenglish-website-builder').'</div>';
                $address = function_exists('mb_substr') ? substr($address, 0, 240) : substr($address, 0, 240);
                $height = min(700, max(180, (int)($item['mapHeight'] ?? 360)));
                $title = isset($item['mapTitle']) && is_string($item['mapTitle']) ? trim($item['mapTitle']) : '';
                if ($title === '') $title = 'Mapa de localização';
                $title = function_exists('mb_substr') ? substr($title, 0, 120) : substr($title, 0, 120);
                $src = 'https://www.google.com/maps?q='.rawurlencode($address).'&output=embed';
                return '<div class="sage-free-location-map"'.$style.'><iframe title="'.esc_attr($title).'" src="'.esc_url($src, ['https']).'" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen style="display:block;width:100%;height:'.$height.'px;border:0;border-radius:8px" ></iframe></div>';
            case 'sitelogo':
                // Respect the site's Custom Logo, not a manually supplied URL.
                $width = min(600, max(40, (int)($item['logoWidth'] ?? 180)));
                $align = in_array(($item['logoAlign'] ?? ''), ['left', 'center', 'right'], true) ? $item['logoAlign'] : 'left';
                $link_home = !array_key_exists('logoLinkHome', $item) || !empty($item['logoLinkHome']);
                $logo_id = (int) get_theme_mod('custom_logo', 0);
                $site_name = (string) get_bloginfo('name');
                if ($logo_id > 0 && wp_attachment_is_image($logo_id)) {
                    $logo = wp_get_attachment_image($logo_id, 'full', false, [
                        'class' => 'sage-free-site-logo-image',
                        'alt' => $site_name,
                        'style' => 'max-width:100%;height:auto;width:'. $width .'px',
                        'loading' => 'lazy',
                    ]);
                } else {
                    // Text fallback ensures the widget never displays a broken image.
                    $logo = '<span class="sage-free-site-logo-fallback">'.esc_html($site_name !== '' ? $site_name : __('Home', 'sageenglish-website-builder')).'</span>';
                }
                // translators: %s: Name of the WordPress site linked by the logo.
                $body = $link_home ? '<a href="'.esc_url(home_url('/')).'" aria-label="'.esc_attr(sprintf(__('Go to %s home page', 'sageenglish-website-builder'), $site_name)).'">'.$logo.'</a>' : $logo;
                return '<div class="sage-free-site-logo sage-free-site-logo-'.esc_attr($align).'"'.$style.'>'.$body.'</div>';
            case 'breadcrumbs':
                // Build ancestry from WordPress, never from untrusted layout URLs.
                $page_id = (int) get_queried_object_id();
                if (!$page_id || get_post_type($page_id) !== 'page') $page_id = (int) get_the_ID();
                if (!$page_id || get_post_type($page_id) !== 'page') return '';
                $post = get_post($page_id);
                if (!$post) return '';
                $show_home = !array_key_exists('crumbShowHome', $item) || !empty($item['crumbShowHome']);
                $show_current = !array_key_exists('crumbShowCurrent', $item) || !empty($item['crumbShowCurrent']);
                $separator_type = in_array(($item['crumbSeparator'] ?? ''), ['slash','chevron','dot'], true)
                    ? $item['crumbSeparator'] : 'chevron';
                $separator_symbol = ['slash'=>'/', 'chevron'=>'›', 'dot'=>'·'][$separator_type];
                $crumbs = [];
                if ($show_home) {
                    $home_label = isset($item['crumbHomeLabel']) && is_string($item['crumbHomeLabel'])
                        ? sanitize_text_field(substr($item['crumbHomeLabel'], 0, 80)) : '';
                    if ($home_label === '') $home_label = __('Home', 'sageenglish-website-builder');
                    $crumbs[] = '<li><a href="'.esc_url(home_url('/')).'">'.esc_html($home_label).'</a></li>';
                }
                $ancestors = array_reverse(array_slice((array) get_post_ancestors($page_id), 0, 20));
                foreach ($ancestors as $ancestor_id) {
                    if (get_post_type($ancestor_id) !== 'page' || get_post_status($ancestor_id) !== 'publish') continue;
                    $url = get_permalink($ancestor_id);
                    $title = get_the_title($ancestor_id);
                    if (!$url || !is_string($title)) continue;
                    $crumbs[] = '<li><a href="'.esc_url($url).'">'.esc_html($title).'</a></li>';
                }
                if ($show_current) {
                    $title = get_the_title($page_id);
                    $crumbs[] = '<li><span aria-current="page">'.esc_html(is_string($title) ? $title : '').'</span></li>';
                }
                if (!$crumbs) return '';
                $items_html = implode('<li class="sage-crumb-separator" aria-hidden="true">'.esc_html($separator_symbol).'</li>', $crumbs);
                return '<nav class="sage-free-breadcrumbs" aria-label="'.esc_attr__('Breadcrumb', 'sageenglish-website-builder').'"'.$style.'><ol>'.$items_html.'</ol></nav>';
            case 'blockquote':
                $text = sanitize_text_field(substr((string)($item['quoteText'] ?? ''), 0, 2500));
                $author = sanitize_text_field(substr((string)($item['quoteAuthor'] ?? ''), 0, 150));
                $source = sanitize_text_field(substr((string)($item['quoteSource'] ?? ''), 0, 180));
                $variant = in_array(($item['quoteStyle'] ?? ''), ['plain', 'border', 'card'], true) ? $item['quoteStyle'] : 'border';
                $align = in_array(($item['quoteAlign'] ?? ''), ['left', 'center', 'right'], true) ? $item['quoteAlign'] : 'left';
                $color = sanitize_hex_color((string)($item['quoteColor'] ?? '#2563eb')) ?: '#2563eb';
                if ($text === '') return '';
                $html = '<figure class="sage-free-quote sage-free-quote-'.esc_attr($variant).' sage-free-quote-align-'.esc_attr($align).'" style="--sage-quote-accent:'.esc_attr($color).'"'. $style . '>';
                $html .= '<blockquote><p>'.esc_html($text).'</p></blockquote>';
                if ($author !== '' || $source !== '') {
                    $html .= '<figcaption>';
                    if ($author !== '') $html .= '<span class="sage-free-quote-author">'.esc_html($author).'</span>';
                    if ($source !== '') $html .= '<cite>'.esc_html($source).'</cite>';
                    $html .= '</figcaption>';
                }
                return $html.'</figure>';
            case 'simpletable':
                $raw = is_string($item['tableData'] ?? null) ? substr($item['tableData'], 0, 16000) : '';
                $lines = array_slice(preg_split('/\r\n|\r|\n/', $raw), 0, 20);
                $rows = [];
                foreach ($lines as $line) {
                    $cells = array_slice(explode("\t", $line), 0, 8);
                    $rows[] = array_map(static function ($cell) {
                        return sanitize_text_field(substr((string) $cell, 0, 250));
                    }, $cells);
                }
                if (!count($rows) || (count($rows) === 1 && count($rows[0]) === 1 && $rows[0][0] === '')) {
                    return '<p class="sage-table-empty">'.esc_html__('Add table rows in the editor.', 'sageenglish-website-builder').'</p>';
                }
                $caption = sanitize_text_field(substr((string) ($item['tableCaption'] ?? ''), 0, 180));
                $header = !array_key_exists('tableHeader', $item) || !empty($item['tableHeader']);
                $striped = !empty($item['tableStriped']);
                $html = '<div class="sage-simple-table-wrap'.($striped ? ' sage-simple-table-striped' : '').'"'.$style.'><table class="sage-simple-table">';
                if ($caption !== '') $html .= '<caption>'.esc_html($caption).'</caption>';
                foreach ($rows as $index => $cells) {
                    if ($index === 0 && $header) $html .= '<thead>';
                    if ($index === 1 && $header) $html .= '<tbody>';
                    if ($index === 0 && !$header) $html .= '<tbody>';
                    $html .= '<tr>';
                    foreach ($cells as $cell) {
                        $tag = ($index === 0 && $header) ? 'th' : 'td';
                        $html .= '<'.$tag.($tag === 'th' ? ' scope="col"' : '').'>'.esc_html($cell).'</'.$tag.'>';
                    }
                    $html .= '</tr>';
                    if ($index === 0 && $header) $html .= '</thead>';
                }
                if (!$header || count($rows) > 1) $html .= '</tbody>';
                return $html.'</table></div>';
            case 'imagecompare':
                $before = esc_url((string)($item['compareBefore'] ?? ''), ['http','https']);
                $after = esc_url((string)($item['compareAfter'] ?? ''), ['http','https']);
                if (!$before || !$after) return '<p class="sage-compare-missing">'.esc_html__('Select two images to compare.', 'sageenglish-website-builder').'</p>';
                $before_alt = sanitize_text_field((string)($item['compareBeforeAlt'] ?? ''));
                $after_alt = sanitize_text_field((string)($item['compareAfterAlt'] ?? ''));
                $before_label = sanitize_text_field((string)($item['compareBeforeLabel'] ?? 'Before'));
                $after_label = sanitize_text_field((string)($item['compareAfterLabel'] ?? 'After'));
                $pos = min(100, max(0, (int)($item['comparePosition'] ?? 50)));
                $orientation = ($item['compareOrientation'] ?? '') === 'vertical' ? 'vertical' : 'horizontal';
                $a11y = sprintf(
                    /* translators: 1: first image label, 2: second image label */
                    __('Image comparison: %1$s and %2$s', 'sageenglish-website-builder'),
                    $before_label, $after_label
                );
                $markup = '<div class="sage-image-compare" data-sage-compare="1" data-orientation="'.esc_attr($orientation).'" style="'.esc_attr('--sage-compare-pos:'.$pos.'%;'.implode(';', $styles)).'">';
                $markup .= '<div class="sage-image-compare-scene">';
                $markup .= '<img class="sage-compare-image sage-compare-after" src="'.$after.'" alt="'.esc_attr($after_alt).'" loading="lazy" decoding="async">';
                $markup .= '<img class="sage-compare-image sage-compare-before" src="'.$before.'" alt="'.esc_attr($before_alt).'" loading="lazy" decoding="async">';
                $markup .= '<span class="sage-compare-caption sage-compare-caption-before" aria-hidden="true">'.esc_html($before_label).'</span>';
                $markup .= '<span class="sage-compare-caption sage-compare-caption-after" aria-hidden="true">'.esc_html($after_label).'</span>';
                $markup .= '<span class="sage-compare-divider" aria-hidden="true"><span class="sage-compare-handle">↔</span></span>';
                $markup .= '</div>';
                $markup .= '<label class="sage-compare-control-label">'.esc_html($a11y)
                    .'<input class="sage-compare-slider" type="range" min="0" max="100" step="1" value="'.esc_attr($pos).'"'
                    .' aria-label="'.esc_attr($a11y).'" aria-valuetext="'.esc_attr($pos.'%').'"></label>';
                return $markup.'</div>';
            case 'starrating':
                $scale = in_array((int) ($item['ratingScale'] ?? 5), [5, 10], true) ? (int) ($item['ratingScale'] ?? 5) : 5;
                $score = isset($item['ratingScore']) && is_numeric($item['ratingScore']) ? min($scale, max(0, (float) $item['ratingScore'])) : 4.5;
                $score = round($score * 2) / 2;
                $score_text = number_format($score, 1, '.', '');
                $label = sanitize_text_field((string) ($item['ratingLabel'] ?? ''));
                $a11y = ($label !== '' ? $label . ': ' : '') . $score_text . ' / ' . $scale;
                $color = sanitize_hex_color((string) ($item['ratingColor'] ?? '#e5ab22')) ?: '#e5ab22';
                $size = min(48, max(16, (int) ($item['ratingSize'] ?? 28)));
                $show_value = !array_key_exists('ratingShowValue', $item) || !empty($item['ratingShowValue']);
                $stars = '';
                for ($i = 0; $i < $scale; $i++) {
                    $fraction = min(1, max(0, $score - $i));
                    $fill_width = (int) round($fraction * 100);
                    $stars .= '<span aria-hidden="true" style="position:relative;display:inline-block;font-size:'.esc_attr($size).'px;line-height:1;color:#9ca3af">☆<span style="position:absolute;left:0;top:0;width:'.esc_attr($fill_width).'%;height:100%;overflow:hidden;white-space:nowrap;color:'.esc_attr($color).'">★</span></span>';
                }
                return '<div class="sage-builder-star-rating"'.$style.' role="img" aria-label="'.esc_attr($a11y).'">'
                    .($label !== '' ? '<span class="sage-rating-label" aria-hidden="true">'.esc_html($label).'</span> ' : '')
                    .'<span class="sage-rating-stars">'.$stars.'</span>'
                    .($show_value ? ' <span class="sage-rating-value" aria-hidden="true">'.esc_html($score_text.' / '.$scale).'</span>' : '')
                    .'</div>';
            case 'iconlist':
                $lines=preg_split('/\r\n|\r|\n/',(string)($item['iconListItems']??''));
                $symbols=['check'=>'✓','star'=>'★','arrow'=>'➜','heart'=>'♥'];
                $symbol=$symbols[$item['iconListSymbol']??'check']??'✓';
                $color=sanitize_hex_color((string)($item['iconListColor']??'#16a34a')) ?: '#16a34a';
                $rows='';
                foreach(array_slice($lines,0,20) as $line) {
                    $line=trim($line);
                    if($line!=='') $rows.='<li><span class="sage-icon-list-mark" aria-hidden="true" style="color:'.esc_attr($color).'">'.$symbol.'</span><span>'.esc_html($line).'</span></li>';
                }
                return '<ul class="sage-builder-icon-list"'.$style.'>'.$rows.'</ul>';
            case 'iconbox':
                $symbols=['star'=>'★','check'=>'✓','heart'=>'♥','book'=>'▤','lightbulb'=>'☀','globe'=>'◎','music'=>'♫','plane'=>'✈','mail'=>'✉','phone'=>'☎'];
                $icon=$symbols[$item['iconBoxIcon']??'star']??'★';
                $color=(string)($item['iconBoxColor']??'#2563eb');
                if (!preg_match('/^#[0-9a-fA-F]{6}$/',$color)) $color='#2563eb';
                $title=esc_html($item['iconBoxTitle']??'');
                $body=esc_html($item['iconBoxText']??'');
                return '<div class="sage-builder-iconbox"'.$style.'><span class="sage-iconbox-symbol" aria-hidden="true" style="color:'.esc_attr($color).'">'.esc_html($icon).'</span><div class="sage-iconbox-content"><h3>'.($title?:'&nbsp;').'</h3><p>'.nl2br($body).'</p></div></div>';
            case 'divider':
                $thickness=min(10,max(1,(int)($item['dividerThickness']??2)));
                $width=min(100,max(10,(int)($item['dividerWidth']??100)));
                $color=(string)($item['dividerColor']??'#ccd8e5');
                if (!preg_match('/^#[0-9a-fA-F]{6}$/',$color)) $color='#ccd8e5';
                return '<div class="sage-builder-divider"'.$style.'><hr aria-hidden="true" style="border:0;border-top:'.esc_attr($thickness).'px solid '.esc_attr($color).';width:'.esc_attr($width).'%;margin:14px auto"></div>';
            case 'gallery':
                $cols=min(4,max(2,(int)($item['galleryColumns']??3)));
                // Alpha 0.1.26: render only valid image entries; never output an empty gallery.
                // Existing captions, alt text, image URLs, order and column settings are preserved.
                $figures='';
                $pictures=$item['galleryImages']??[];
                if (!is_array($pictures)) return '';
                foreach (array_slice($pictures,0,24) as $picture) {
                    if (!is_array($picture) || !isset($picture['url']) || !is_string($picture['url'])) continue;
                    $url=esc_url($picture['url'], ['http','https']);
                    if (!$url) continue;
                    $alt=isset($picture['alt']) && is_string($picture['alt']) ? $picture['alt'] : '';
                    $caption=isset($picture['caption']) && is_string($picture['caption']) ? $picture['caption'] : '';
                    $figures.='<figure><img loading="lazy" decoding="async" src="'.$url.'" alt="'.esc_attr($alt).'" />';
                    if ($caption!=='') $figures.='<figcaption>'.esc_html($caption).'</figcaption>';
                    $figures.='</figure>';
                }
                if ($figures==='') return '';
                return '<div class="sage-builder-gallery" role="group" aria-label="'.esc_attr__('Galeria de imagens','sageenglish-website-builder').'" style="--sage-gallery-columns:'.$cols.';'.esc_attr(implode(';',$styles)).'">'.$figures.'</div>';
            case 'audio':
                if (!wp_http_validate_url($v) || !preg_match('~\.(mp3|m4a|ogg|oga|wav)(?:[?#]|$)~i',$v)) return '';
                $width=min(100,max(20,(int)($item['mediaWidth']??100)));
                return '<div class="sage-builder-media sage-builder-audio"'.$style.'><audio controls preload="none" style="width:'.$width.'%;max-width:100%" aria-label="'.esc_attr($item['mediaTitle']?:'Áudio').'" src="'.esc_url($v).'"></audio></div>';
            case 'video':
                if (!wp_http_validate_url($v)) return '';
                $width=min(100,max(20,(int)($item['mediaWidth']??100)));
                $url=wp_parse_url($v);$host=strtolower($url['host']??'');$path=$url['path']??'';$embed='';$kind='';$videoId='';
                $source=$item['videoSource']??'auto';
                $autoplay=!empty($item['videoAutoplay']);$muted=!empty($item['videoMuted']);$loop=!empty($item['videoLoop']);
                $controls=!array_key_exists('videoControls',$item)||!empty($item['videoControls']);
                $captions=!empty($item['videoCaptions']);$privacy=!empty($item['videoPrivacy']);
                $begin=max(0,min(86400,(int)($item['videoStart']??0)));$end=max(0,min(86400,(int)($item['videoEnd']??0)));
                if (in_array($host,['youtube.com','www.youtube.com','m.youtube.com','youtu.be','www.youtu.be','youtube-nocookie.com','www.youtube-nocookie.com'],true) && in_array($source,['auto','youtube'],true)) {
                    $id='';parse_str($url['query']??'',$query);
                    if (strpos($host, 'youtu.be') !== false) $id=trim($path,'/');
                    elseif (preg_match('~^/(?:embed|shorts|live)/([a-zA-Z0-9_-]{11})~',$path,$m)) $id=$m[1];
                    else $id=$query['v']??'';
                    if (is_string($id) && preg_match('~^[a-zA-Z0-9_-]{11}$~',$id)) {$kind='youtube';$videoId=$id;$embed='https://www.'.($privacy?'youtube-nocookie':'youtube').'.com/embed/'.$id;}
                } elseif (in_array($host,['vimeo.com','www.vimeo.com','player.vimeo.com'],true) && in_array($source,['auto','vimeo'],true) && preg_match('~/(?:video/)?([0-9]+)~',$path,$m)) {$kind='vimeo';$embed='https://player.vimeo.com/video/'.$m[1];}
                elseif (in_array($host,['dailymotion.com','www.dailymotion.com','dai.ly','www.dai.ly'],true) && in_array($source,['auto','dailymotion'],true) && preg_match('~/(?:video/|embed/video/)?([a-zA-Z0-9]+)~',$path,$m)) {$kind='dailymotion';$embed='https://www.dailymotion.com/embed/video/'.$m[1];}
                elseif (in_array($host,['videopress.com','www.videopress.com'],true) && in_array($source,['auto','videopress'],true) && preg_match('~^/v/([a-zA-Z0-9]+)~',$path,$m)) {$kind='videopress';$embed='https://videopress.com/embed/'.$m[1];}
                $ratioClass=' sage-ratio-'.(in_array($item['videoAspect']??'16:9',['16:9','4:3','auto'],true) ? str_replace(':','-',($item['videoAspect']??'16:9')) : '16-9');
                $ratio=($item['videoAspect']??'16:9')==='4:3'?'4/3':'16/9';
                if ($embed) {
                    $params=[];
                    if ($kind==='youtube') {
                        $params=['autoplay'=>$autoplay?1:0,'mute'=>$muted?1:0,'controls'=>$controls?1:0,'loop'=>$loop?1:0,'cc_load_policy'=>$captions?1:0,'playsinline'=>1];
                        if($loop)$params['playlist']=$videoId;
                        if($begin)$params['start']=$begin;
                        if($end>$begin)$params['end']=$end;
                    } elseif ($kind==='vimeo') {
                        $params=['autoplay'=>$autoplay?1:0,'muted'=>$muted?1:0,'loop'=>$loop?1:0,'controls'=>$controls?1:0];
                        if ($begin) $params['#t']=$begin.'s';
                    } elseif ($kind==='dailymotion') $params=['autoplay'=>$autoplay?1:0,'mute'=>$muted?1:0,'queue-enable'=>0,'controls'=>$controls?1:0];
                    elseif ($kind==='videopress') $params=['autoplay'=>$autoplay?1:0,'loop'=>$loop?1:0,'muted'=>$muted?1:0];
                    if(isset($params['#t'])) {$fragment=$params['#t'];unset($params['#t']);}else $fragment='';
                    $embed=add_query_arg($params,$embed);if($fragment)$embed.='#t='.$fragment;
                    return '<div class="sage-builder-media sage-builder-video'.esc_attr($ratioClass).'"'.$style.'><iframe src="'.esc_url($embed).'" title="'.esc_attr($item['mediaTitle']?:'Vídeo').'" style="width:'.$width.'%;aspect-ratio:'.$ratio.';border:0" loading="lazy" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe></div>';
                }
                if ($source!=='auto' && $source!=='hosted') return '';
                if (!preg_match('~\.(mp4|webm|ogv)(?:[?#]|$)~i',$v)) return '';
                $poster= !empty($item['videoPoster']) && wp_http_validate_url($item['videoPoster']) ? ' poster="'.esc_url($item['videoPoster']).'"' : '';
                $attrs=($controls?' controls':'').($autoplay?' autoplay':'').($muted?' muted playsinline':'').($loop?' loop':'');
                $tracks='';$trackUrl=$item['videoCaptionsUrl']??'';
                if ($captions && wp_http_validate_url($trackUrl) && preg_match('~\.vtt(?:[?#]|$)~i',$trackUrl)) $tracks='<track kind="captions" src="'.esc_url($trackUrl).'" srclang="pt" label="Legendas" default>';
                return '<div class="sage-builder-media sage-builder-video'.esc_attr($ratioClass).'"'.$style.'><video'.$attrs.' preload="metadata" style="width:'.$width.'%;max-width:100%;height:auto"'.$poster.' src="'.esc_url($v).'">'.$tracks.'</video></div>';
            case 'button':if(empty($item['ariaLabel'])&&!empty($item['newTab']))$semantic.=' aria-label="'.esc_attr($v.' (abre em nova aba)').'"';return '<p class="sage-builder-button-row" style="text-align:'.esc_attr(in_array($item['align']??'left',['left','center','right'],true)?($item['align']??'left'):'left').'"><a class="sage-builder-button sage-responsive-text"'.$style.$semantic.' href="'.esc_url($item['url']??'#').'"'.(!empty($item['newTab'])?' target="_blank"':'').Sage_Gutenberg_Widget_Attrs::button_rel($item).'>'.esc_html($v).'</a></p>';
            case 'spacer':return '<div style="height:'.min(240,max(8,(int)($item['height']??32))).'px" aria-hidden="true"></div>';
            case 'grid':
            case 'columns':
                $is_grid=$type==='grid';
                $gap=isset($item['columnGap'])?min(60,max(0,(int)$item['columnGap'])):20;
                $class=isset($item['mobileStack']) && !$item['mobileStack'] ? 'sage-builder-columns sage-keep-mobile' : 'sage-builder-columns';
                if ($is_grid) { $class.=' sage-builder-grid'; $styles[]='--sage-grid-columns:'.min(4,max(2,(int)($item['gridCols']??2))); $styles[]='--sage-grid-cell-padding:'.min(40,max(0,(int)($item['gridCellPadding']??0))).'px'; $styles[]='--sage-grid-cell-align:'.(in_array(($item['gridCellAlign']??'start'),['start','center','end'],true)?($item['gridCellAlign'] ?? 'start'):'start'); }
                if (!$is_grid && ($item['containerLayout']??'grid')==='flex') { $class.=' sage-container-flex'; $styles[]='--sage-container-justify:'.(in_array($item['containerJustify']??'flex-start',['flex-start','center','flex-end','space-between','space-around','space-evenly'],true)?($item['containerJustify'] ?? 'flex-start'):'flex-start'); $styles[]='--sage-container-align:'.(in_array($item['containerAlign']??'stretch',['stretch','flex-start','center','flex-end'],true)?($item['containerAlign'] ?? 'stretch'):'stretch'); }
                if (!$is_grid) $class.=' sage-column-box-layout';
                if (!$is_grid) { $styles[]='--sage-container-columns:'.min(6,max(1,count($item['columns']??[[],[]]))); }
                if (!$is_grid && !empty($item['contentFlex']) && empty($item['equalButtons'])) {
                    $class.=' sage-content-flex';
                    $styles[]='--sage-content-direction:'.(($item['contentDirection']??'column')==='row'?'row':'column');
                    $styles[]='--sage-content-justify:'.(in_array($item['contentJustify']??'', ['flex-start','center','flex-end','space-between','space-around','space-evenly'],true)?($item['contentJustify'] ?? ''):'flex-start');
                    $styles[]='--sage-content-align:'.(in_array($item['contentAlign']??'', ['stretch','flex-start','center','flex-end'],true)?($item['contentAlign'] ?? ''):'stretch');
                    $styles[]='--sage-content-gap:'.min(60,max(0,(int)($item['contentGap']??12))).'px';
                }
                $styles[]='padding:'.min(80,max(0,(int)($item['containerPadding']??0))).'px';
                $styles[]='border-radius:'.min(48,max(0,(int)($item['containerRadius']??0))).'px';
                if (isset($item['containerBg']) && preg_match('/^#[a-f0-9]{6}$/i',(string)$item['containerBg'])) $styles[]='background-color:'.$item['containerBg'];
                $styles[]='gap:'.$gap.'px';
                if (!$is_grid) $styles[]='--sage-columns-gap:'.$gap.'px';
                $styles[]='align-items:'.(in_array($item['verticalAlign']??'start',['start','center','end','stretch'],true)?($item['verticalAlign'] ?? 'start'):'start');
                $styles[]='min-height:'.min(700,max(0,(int)($item['minHeight']??0))).'px';
                if (!empty($item['equalButtons'])) $class.=' sage-equal-buttons';
                if (!$is_grid && count($item['columns']??[]) === 2) { $ratio=isset($item['firstColumnWidth'])?min(80,max(20,(int)$item['firstColumnWidth'])):50; $styles[]='--sage-col-first-pct:'.$ratio.'%'; $styles[]='--sage-col-second-pct:'.(100-$ratio).'%'; $styles[]='--sage-col-first:'.$ratio.'fr'; $styles[]='--sage-col-second:'.(100-$ratio).'fr'; }
                $customWidths=[];
                if (!$is_grid && !empty($item['columnWidths']) && is_array($item['columnWidths']) && count($item['columnWidths'])===count($item['columns']??[])) {
                    $candidate=array_map('floatval',$item['columnWidths']);
                    if (count($candidate)>1 && min($candidate)>=1 && abs(array_sum($candidate)-100)<0.11) $customWidths=$candidate;
                }
                if ($customWidths) {
                    $class.=' sage-custom-widths';
                    $styles[]='grid-template-columns:'.implode(' ',array_map(static function($v){return 'minmax(0,'.max(1,$v).'fr)';},$customWidths));
                }
                $style=' style="'.esc_attr(implode(';',$styles)).'"';
                $html='<div class="'.$class.'"'.$style.'>';
                foreach (array_slice($item['columns']??[[],[]],0,$is_grid?12:6) as $columnIndex=>$column) {
                    $customStyle=$customWidths?' style="flex:'.esc_attr((string)$customWidths[$columnIndex]).' 1 0%"':'';
                    if (!$is_grid && isset($item['columnPaddings'][$columnIndex])) {
                        $rawpad=$item['columnPaddings'][$columnIndex];
                        $cap=static function($v){return min(80,max(0,(int)$v));};
                        $padding=is_array($rawpad)?implode(' ',[$cap($rawpad['top']??0).'px',$cap($rawpad['right']??0).'px',$cap($rawpad['bottom']??0).'px',$cap($rawpad['left']??0).'px']):$cap($rawpad).'px';
                        $customStyle=$customWidths?' style="flex:'.esc_attr((string)$customWidths[$columnIndex]).' 1 0%;padding:'.esc_attr($padding).'"':' style="padding:'.esc_attr($padding).'"';
                    }
                    if (!$is_grid && isset($item['columnMargins'][$columnIndex])) {
                        $rawmargin=$item['columnMargins'][$columnIndex];
                        $cap=static function($v){return min(60,max(0,(int)$v));};
                        $margin=is_array($rawmargin)?implode(' ',[$cap($rawmargin['top']??0).'px',$cap($rawmargin['right']??0).'px',$cap($rawmargin['bottom']??0).'px',$cap($rawmargin['left']??0).'px']):$cap($rawmargin).'px';
                        if ($customStyle) $customStyle=substr($customStyle,0,-1).';margin:'.esc_attr($margin).'"';
                        else $customStyle=' style="margin:'.esc_attr($margin).'"';
                    }
                    if (!$is_grid && isset($item['columnBackgrounds'][$columnIndex])) {
                        $bg=$item['columnBackgrounds'][$columnIndex];
                        if (is_string($bg) && preg_match('/^#[0-9a-f]{6}$/i',$bg)) {
                            if ($customStyle) $customStyle=substr($customStyle,0,-1).';background-color:'.esc_attr($bg).'"';
                            else $customStyle=' style="background-color:'.esc_attr($bg).'"';
                        }
                    }
                    if (!$is_grid) {
                        $borderWidth=min(12,max(0,(int)($item['columnBorderWidths'][$columnIndex]??0)));
                        $radius=min(60,max(0,(int)($item['columnBorderRadii'][$columnIndex]??0)));
                        $borderColor=$item['columnBorderColors'][$columnIndex]??'#d1d5db';
                        if (!is_string($borderColor)||!preg_match('/^#[0-9a-f]{6}$/i',$borderColor)) $borderColor='#d1d5db';
                        $style='border-radius:'.$radius.'px;box-sizing:border-box';
                        if ($borderWidth>0) $style.=';border:'.$borderWidth.'px solid '.$borderColor;
                        $shadow=$item['columnShadows'][$columnIndex]??'none';
                        $shadowCss=['soft'=>'0 4px 12px rgba(0,0,0,.12)','medium'=>'0 8px 22px rgba(0,0,0,.20)','strong'=>'0 12px 32px rgba(0,0,0,.30)'];
                        if (isset($shadowCss[$shadow])) $style.=';box-shadow:'.$shadowCss[$shadow];
                        if ($customStyle) $customStyle=substr($customStyle,0,-1).';'.esc_attr($style).'"';
                        else $customStyle=' style="'.esc_attr($style).'"';
                    }
                    if (!$is_grid) {
                        $hover=$item['columnHoverEffects'][$columnIndex]??'none';
                        if (in_array($hover,['lift','shadow','scale'],true)) {
                            $styleHover='--sage-hover-mode:'.$hover;
                            if ($customStyle) $customStyle=substr($customStyle,0,-1).';'.esc_attr($styleHover).'"';
                            else $customStyle=' style="'.esc_attr($styleHover).'"';
                        }
                    }
                    if (!$is_grid) {
                        $count=count($item['columns']??[[],[]]);
                        $share=$customWidths[$columnIndex]??($count===2?($columnIndex===0?$ratio:100-$ratio):100/max(1,$count));
                        $shareStyle='--sage-column-share:'.($share/100);
                        if ($customStyle) $customStyle=substr($customStyle,0,-1).';'.esc_attr($shareStyle).'"';
                        else $customStyle=' style="'.esc_attr($shareStyle).'"';
                    }
                    $extraClasses='';
                    // Auto contrast applies only when no column text color was chosen.
                    $explicitText=$item['columnTextColors'][$columnIndex]??'';
                    $colBg=$item['columnBackgrounds'][$columnIndex]??'';
                    if ((!is_string($explicitText) || !preg_match('/^#[0-9a-f]{6}$/i',$explicitText)) && is_string($colBg) && preg_match('/^#[0-9a-f]{6}$/i',$colBg)) {
                        $r=hexdec(substr($colBg,1,2));$g=hexdec(substr($colBg,3,2));$bl=hexdec(substr($colBg,5,2));
                        $brightness=(0.2126*$r+0.7152*$g+0.0722*$bl);
                        $autoColor=$brightness<145?'#ffffff':'#1f2937';
                        $extraClasses.=' sage-column-has-text-color';
                        if ($customStyle) $customStyle=substr($customStyle,0,-1).';--sage-col-text-color:'.esc_attr($autoColor).'"';
                        else $customStyle=' style="--sage-col-text-color:'.esc_attr($autoColor).'"';
                    }
                    foreach (['columnTextColors'=>'sage-column-has-text-color','columnLinkColors'=>'sage-column-has-link-color'] as $colorKey=>$className) {
                        $color=$item[$colorKey][$columnIndex]??'';
                        if (is_string($color) && preg_match('/^#[0-9a-f]{6}$/i',$color)) {
                            $extraClasses.=' '.$className;
                            $property=$colorKey==='columnTextColors'?'--sage-col-text-color':'--sage-col-link-color';
                            if ($customStyle) $customStyle=substr($customStyle,0,-1).';'.$property.':'.esc_attr($color).'"';
                            else $customStyle=' style="'.$property.':'.esc_attr($color).'"';
                        }
                    }
                    $hoverClass=(!$is_grid && in_array(($item['columnHoverEffects'][$columnIndex]??'none'),['lift','shadow','scale'],true))?' sage-column-hover-'.($item['columnHoverEffects'][$columnIndex]):'';
                    $entrance=(!$is_grid && in_array(($item['columnEntranceEffects'][$columnIndex]??'none'),['fade','slide','slide-down','slide-left','slide-right','rotate','flip','bounce','pulse','shake','swing','wobble','tada','jello','rubber-band','heartbeat','flash','zoom'],true))?' sage-entrance-'.($item['columnEntranceEffects'][$columnIndex]):'';
                    $timingAttrs='';
                    if ($entrance !== '') {
                        $duration=$item['columnEntranceDurations'][$columnIndex]??780;
                        $delay=$item['columnEntranceDelays'][$columnIndex]??0;
                        $duration=is_numeric($duration)?max(200,min(2500,(int)$duration)):780;
                        $delay=is_numeric($delay)?max(0,min(2000,(int)$delay)):0;
                        $timingAttrs=' data-sage-entrance-duration="'.esc_attr((string)$duration).'" data-sage-entrance-delay="'.esc_attr((string)$delay).'"';
                        if (!empty($item['columnEntranceRepeats'][$columnIndex])) $timingAttrs.=' data-sage-entrance-repeat="1"';
                    }
                    $html.='<div class="sage-builder-column'.esc_attr($extraClasses.$hoverClass.$entrance).'"'.$customStyle.$timingAttrs.'>';
                    $children=is_array($column)?array_slice($column,0,25):[];
                    // Align the last action button even if decorative spacers follow it.
                    // Keep ordinary blocks in their original positions whenever possible.
                    $button_index=-1;
                    if (!empty($item['equalButtons'])) {
                        for ($i=count($children)-1; $i>=0; $i--) {
                            $kind=$children[$i]['type']??'';
                            if ($kind==='spacer') continue;
                            if ($kind==='button') $button_index=$i;
                            break;
                        }
                    }
                    if ($button_index>=0) {
                        $button=$children[$button_index];
                        unset($children[$button_index]);
                        $html.='<div class="sage-builder-column-main">';
                        foreach ($children as $child) {
                            // Trailing decorative spacers should not change button alignment.
                            if (($child['type']??'')==='spacer' && $button_index>=0) continue;
                            $html.=$this->render_item($child);
                        }
                        $html.='</div><div class="sage-builder-column-footer">'.$this->render_item($button).'</div>';
                    } else {
                        foreach ($children as $child) $html.=$this->render_item($child);
                    }
                    $html.='</div>';
                }
                return $html.'</div>';
        }
        return '';
    }
    public function register_page_shortcode() {
        add_shortcode('sage_page', [$this, 'render_page_shortcode']);
    }

    public function render_page_shortcode($attributes = []) {
        $attributes = shortcode_atts(['id' => ''], $attributes, 'sage_page');
        $value = $attributes['id'];
        // Reject signs, decimals, arrays and overflowing integers instead of coercing them.
        if (!is_string($value) && !is_int($value)) return '';
        $value = (string) $value;
        if (!preg_match('/^[1-9][0-9]*$/D', $value)) return '';
        $post_id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($post_id === false) return '';
        $page = get_post($post_id);
        if (!$page instanceof WP_Post || $page->post_type !== 'page') return '';
        if (!in_array($page->post_status, ['publish', 'private', 'draft', 'pending', 'future'], true)) return '';
        // Never expose unpublished/private layouts through a public host page.
        if (!is_post_publicly_viewable($page) && !current_user_can('edit_post', $post_id)) return '';
        if (post_password_required($page)) return '';
        if (!metadata_exists('post', $post_id, self::META)) return '';
        if (isset($this->rendering_pages[$post_id]) || count($this->rendering_pages) >= 10) return '';
        self::enqueue_front_assets();
        // Render only saved Sage data, without filtering post_content or changing global $post.
        return $this->render_layout($post_id);
    }

    public static function enqueue_front_assets() {
        $base = plugin_dir_path(__FILE__) . 'assets/';
        $url = plugin_dir_url(__FILE__) . 'assets/';
        if (is_file($base . 'front.css')) {
            wp_enqueue_style('sage-builder-front', $url . 'front.css', [], filemtime($base . 'front.css'));
        }
        foreach (['entrance', 'column-video-align', 'image-compare'] as $asset) {
            if (is_file($base . $asset . '.js')) {
                wp_enqueue_script('sage-builder-' . $asset, $url . $asset . '.js', [], filemtime($base . $asset . '.js'), true);
            }
        }
    }

    private function render_layout($post_id) {
        $post_id = (int) $post_id;
        $page = get_post($post_id);
        // All entry points, including dynamic blocks and legacy pages, enforce
        // the source page's access rules before reading or rendering its layout.
        if (!$page instanceof WP_Post || $page->post_type !== 'page'
            || post_password_required($page)
            || (!is_post_publicly_viewable($page) && !current_user_can('edit_post', $post_id))) return '';
        // Shared guard also covers re-entry through Gutenberg and Pro rendering filters.
        if (isset($this->rendering_pages[$post_id]) || count($this->rendering_pages) >= 10) return '';
        $this->rendering_pages[$post_id] = true;
        $previous_render_post_id = $this->active_render_post_id;
        $this->active_render_post_id = $post_id;
        try {
            return $this->render_layout_contents($post_id);
        } finally {
            $this->active_render_post_id = $previous_render_post_id;
            unset($this->rendering_pages[$post_id]);
        }
    }

    /** Trusted saved design snapshots use the same validator and renderer as pages. */
    public function validate_design_fragment($previous, $raw) {
        return Sage_Builder_History_Layout_Validator::validate($raw,self::FREE_WIDGETS,fn($item)=>$this->valid_layout_item(json_decode(wp_json_encode($item),true),true,false));
    }
    public function render_design_fragment($previous, $items, $context) {
        if(is_string($previous)&&$previous!=='')return $previous;
        static $depth=0;if(!is_array($items)||$depth>=8)return '';
        ++$depth;$before=$this->active_render_post_id;$this->active_render_post_id=(int)$context;
        try {self::enqueue_front_assets();$out='<div class="sage-builder-content sage-design-fragment">';foreach($items as $item)if(is_array($item))$out.=$this->render_item($item);return $out.'</div>';}
        finally {$this->active_render_post_id=$before;--$depth;}
    }
    private function render_layout_contents($post_id) {
        $raw=get_post_meta($post_id,self::META,true);
        if (!is_string($raw) || !$raw) return '';
        $items=json_decode($raw,true);
        if (!is_array($items)) return '';
        // Free renders its own blocks; Pro controls any premium sidebar layout.
        // Preserve legacy JSON as-is; the companion Pro plugin may supply
        // complete layout HTML through a separate integration filter.
        $pro_layout = apply_filters('sage_page_builder_pro_layout_output', null, $items, $post_id);
        if (is_string($pro_layout)) return $pro_layout;
        $html = '<div class="sage-builder-page">';
        foreach ($items as $item) {
            if (Sage_Free_Sidebar_Drawer::is_global_item($post_id, $item)) continue;
            if (is_array($item)) $html .= $this->render_item($item);
        }
        return $html.'</div>';
    }
    public function render($content) {
        if (!is_singular('page') || !in_the_loop() || !is_main_query()) return $content;
        $id=get_the_ID();
        if (!metadata_exists('post',$id,self::META)) return $content;
        // O bloco dinâmico já exibe o conteúdo; evita duplicação.
        $post=get_post($id);
        if ($post && post_password_required($post)) return $content;
        if ($post && has_block('sage/builder', $post)) return $content;
        // Compatibilidade com páginas da versão 0.5 sem bloco.
        if ($post && trim((string)$post->post_content) !== '') return $content;
        return $this->render_layout($id);
    }
}
}
new Sage_Page_Builder_Free_Alpha();
require_once __DIR__.'/includes/class-gutenberg-import.php';
Sage_Free_Sidebar_Drawer::register();
// Alpha 0.1.32: evitar carregar recursos em feeds, embeds e respostas 404.
// Conserva a deteccao de paginas Sage e blocos do Gutenberg.
// Preserva scripts de páginas Sage e a gaveta global, sem afetar páginas comuns.
add_action('wp_enqueue_scripts', function () {
    // Estes contextos nao exibem a pagina Sage nem a gaveta global.
    // Evita requisicoes desnecessarias em feeds, embeds e paginas 404.
    if (is_feed() || is_embed() || is_404()) return;
    $is_sage_page = false;
    if (is_singular()) {
        $page_id = get_queried_object_id();
        $page = $page_id > 0 ? get_post($page_id) : null;
        // Detecta o bloco dinamico Sage mesmo em tipos de post diferentes de pagina.
        // Assim a otimizacao de assets nao deixa blocos existentes sem CSS/JS.
        $uses_sage_block = $page instanceof WP_Post && has_block('sage/builder', $page);
        $has_sage_layout = $page_id > 0 && metadata_exists('post', $page_id, '_sage_builder_layout');
        $is_sage_page = $uses_sage_block || ($page instanceof WP_Post && $page->post_type === 'page' && $has_sage_layout);
    }
    if (!$is_sage_page) return;
    $base = plugin_dir_path(__FILE__) . 'assets/';
    $url = plugin_dir_url(__FILE__) . 'assets/';
    $add_style = static function ($handle, $file) use ($base, $url) {
        if (is_file($base . $file)) {
            wp_enqueue_style($handle, $url . $file, [], filemtime($base . $file));
        }
    };
    $add_script = static function ($handle, $file, $footer = true) use ($base, $url) {
        if (is_file($base . $file)) {
            wp_enqueue_script($handle, $url . $file, [], filemtime($base . $file), $footer);
        }
    };
    $add_style('sage-builder-front', 'front.css');
    if ($is_sage_page) {
        // Free front-end assets only; Pro owns its own widget scripts.
        $add_script('sage-builder-entrance', 'entrance.js');
        $add_script('sage-builder-column-video-align', 'column-video-align.js');
        $add_script('sage-builder-image-compare', 'image-compare.js');
    }
});
