<?php
if (!defined('ABSPATH')) exit;
/** Keep the existing WordPress registrations and dependencies; defer only known Pro assets. */
final class Sage_Builder_Editor_Resources {
    public static function enqueue($hook) {
        if ($hook !== 'toplevel_page_sage-page-builder') return;
        $scripts = wp_scripts(); $styles = wp_styles();
        $extensions = Sage_Builder_Extension_Registry::instance()->all();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET selects a read-only editor page; no state change.
        $page_id = isset($_GET['edit']) && is_scalar($_GET['edit']) ? absint(wp_unslash($_GET['edit'])) : 0;
        $layout = $page_id && current_user_can('edit_post', $page_id) ? get_post_meta($page_id, Sage_Page_Builder_Free_Alpha::META, true) : '';
        $needed = [];
        $walk = static function($blocks) use (&$walk, &$needed) {
            if (!is_array($blocks)) return;
            foreach ($blocks as $block) {
                if (!is_array($block)) continue;
                $type = $block['type'] ?? '';
                if ($type !== 'divider' || Sage_Builder_Widget_Provider::is_pro_divider($block)) $needed[$type] = true;
                if (in_array($type, ['columns','grid'], true)) foreach (($block['columns'] ?? []) as $cell) $walk($cell);
            }
        };
        $walk(json_decode(is_string($layout) ? $layout : '', true));
        $manifest = []; $deferred = []; $localized = [];
        $url = static function($object, $manager) {
            $src = $object->src;
            if (!$src) return '';
            if (!preg_match('#^(?:https?:)?//#', $src)) $src = $manager->base_url . $src;
            return $object->ver ? add_query_arg('ver', $object->ver, $src) : $src;
        };
        foreach ($extensions as $extension) {
            $handle = $extension['editor_script'];
            if (!isset($scripts->registered[$handle])) continue;
            $stem = preg_replace('/^sage-pro-|\-extension$/', '', $handle);
            $css = []; $js = [];
            foreach ($styles->queue as $style) {
                $object = $styles->registered[$style] ?? null;
                if ($object && str_contains((string)$object->src, '/sage-page-builder-pro/') && basename(wp_parse_url($object->src, PHP_URL_PATH)) === $stem.'.css') {
                    $css[$style] = ['url'=>$url($object,$styles),'media'=>$object->args ?: 'all'];
                }
            }
            // Preserve dependency order and all registered dependency handles.
            $visit = static function($key) use (&$visit,&$js,$scripts,$url) {
                if (isset($js[$key]) || $key === 'sage-builder-extension-registry') return;
                $object = $scripts->registered[$key] ?? null;
                if (!$object) return;
                if (!str_contains((string)$object->src, '/sage-page-builder-pro/')) { wp_enqueue_script($key); return; }
                foreach ($object->deps as $dep) $visit($dep);
                $js[$key] = ['url'=>$url($object,$scripts)];
            };
            $visit($handle);
            foreach ($scripts->queue as $key) {
                $object = $scripts->registered[$key] ?? null;
                if ($object && str_contains((string)$object->src, '/sage-page-builder-pro/') && basename(wp_parse_url($object->src, PHP_URL_PATH)) === $stem.'-interactions.js') $visit($key);
            }
            $initial = isset($needed[$extension['widget_type']]);
            foreach (array_keys($js) as $key) {
                if (!str_contains((string)$scripts->registered[$key]->src, '/sage-page-builder-pro/')) continue;
                $extra = $scripts->registered[$key]->extra;
                // Preserve scripts whose execution depends on WP inline ordering/translations.
                if (!empty($extra['before']) || !empty($extra['after']) || !empty($extra['textdomain'])) $initial = true;
            }
            $manifest[$extension['widget_type']] = ['id'=>$extension['id'],'initial'=>$initial,'css'=>$css,'js'=>$js];
            if (!$initial) {
                foreach (array_keys($css) as $key) wp_dequeue_style($key);
                foreach (array_keys($js) as $key) {
                    // Dependencies outside the Pro add-on stay managed by WordPress.
                    if (!str_contains((string)$scripts->registered[$key]->src, '/sage-page-builder-pro/')) continue;
                    if (!empty($scripts->registered[$key]->extra['data'])) $localized[$key]=$scripts->registered[$key]->extra['data'];
                    wp_dequeue_script($key); $deferred[$key]=true;
                }
            }
        }
        if (isset($scripts->registered['sage-builder-extensions-ready'])) {
            $scripts->registered['sage-builder-extensions-ready']->deps = array_values(array_filter($scripts->registered['sage-builder-extensions-ready']->deps, static fn($key)=>!isset($deferred[$key])));
        }
        wp_enqueue_script('sage-builder-progressive', plugin_dir_url(dirname(__FILE__)).'assets/progressive.js', ['sage-builder-extension-registry'], Sage_Page_Builder_Free_Alpha::VERSION, true);
        foreach ($localized as $data) wp_add_inline_script('sage-builder-progressive',$data,'before');
        wp_add_inline_script('sage-builder-progressive','window.SageBuilderResourceManifest='.wp_json_encode($manifest).';','before');
        $scripts->registered['sage-builder-admin']->deps[] = 'sage-builder-progressive';
    }
}
add_action('admin_enqueue_scripts',[Sage_Builder_Editor_Resources::class,'enqueue'],1000);
