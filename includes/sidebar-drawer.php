<?php
/** Fully functional Free drawer, recovered from the legacy sidebar_drawer format. */
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/drawer-cards.php';

final class Sage_Free_Sidebar_Drawer {
    // A new pointer deliberately does not reactivate the old global drawer option.
    const GLOBAL_OPTION = 'sage_builder_free_global_drawer_036';
    private static $printed = false;

    public static function register() {
        add_action('wp_enqueue_scripts', [self::class, 'enqueue_global']);
        add_action('wp_footer', [self::class, 'render_global'], 10);
        add_action('wp_footer', [self::class, 'print_late_styles'], 15);
    }

    private static function text($item, $key, $default = '', $limit = 200) {
        $value = $item[$key] ?? $default;
        return is_scalar($value) ? sanitize_text_field(substr((string) $value, 0, $limit)) : $default;
    }

    public static function clean($item, $depth = 0) {
        $entry = ['type' => 'sidebar_drawer', 'value' => ''];
        foreach (['sidebarTitle' => 'Menu lateral', 'sidebarButton' => 'Abrir menu'] as $key => $default) {
            $entry[$key] = self::text($item, $key, $default);
        }
        foreach (['sidebarText' => 2000, 'sidebarLinks' => 12000] as $key => $limit) {
            $value = $item[$key] ?? '';
            $entry[$key] = is_scalar($value) ? sanitize_textarea_field(substr((string) $value, 0, $limit)) : '';
        }
        $entry['sidebarSide'] = ($item['sidebarSide'] ?? '') === 'right' ? 'right' : 'left';
        $entry['sidebarScope'] = $depth === 0 && ($item['sidebarScope'] ?? '') === 'site' ? 'site' : 'page';
        foreach (['sidebarWidth' => [300,220,420], 'sidebarRadius' => [9,0,50], 'sidebarPadding' => [20,0,80], 'sidebarBorderWidth' => [1,0,12]] as $key => $range) {
            $value = $item[$key] ?? $range[0];
            $value = is_numeric($value) ? (int) $value : $range[0];
            $entry[$key] = min($range[2], max($range[1], $value));
        }
        $aliases = ['sidebarBg' => 'background', 'sidebarTitleColor' => 'color', 'sidebarTextColor' => 'color', 'sidebarBorderColor' => 'borderColor'];
        foreach (self::palette() as $key => $setting) {
            $color = sanitize_hex_color(self::text($item, $key, '', 20));
            if (!$color && isset($aliases[$key])) $color = sanitize_hex_color(self::text($item, $aliases[$key], '', 20));
            $entry[$key] = $color ?: $setting[1];
        }
        $entry = Sage_Free_Drawer_Cards::clean($entry, $item);
        $entry['sidebarShadow'] = ($item['sidebarShadow'] ?? '') === 'soft' ? 'soft' : 'none';
        return $entry;
    }

    private static function palette() {
        return [
            'sidebarBg' => ['--sage-sb-bg','#f8fafc'],
            'sidebarTitleColor' => ['--sage-sb-title','#222222'],
            'sidebarTextColor' => ['--sage-sb-text','#222222'],
            'sidebarLinkColor' => ['--sage-sb-link','#d00000'],
            'sidebarLinkHover' => ['--sage-sb-hover','#2563eb'],
            'sidebarBorderColor' => ['--sage-sb-border','#dbe3ef'],
            'sidebarButtonBg' => ['--sage-drawer-button-bg','#2563eb'],
            'sidebarButtonText' => ['--sage-drawer-button-text','#ffffff'],
        ];
    }

    private static function enqueue() {
        $base = dirname(__DIR__) . '/assets/';
        $url = plugin_dir_url(dirname(__DIR__) . '/sage-page-builder.php') . 'assets/';
        wp_enqueue_style('sage-builder-drawer', $url . 'sidebar-drawer.css', [], filemtime($base . 'sidebar-drawer.css'));
        wp_enqueue_script('sage-builder-drawer', $url . 'sidebar-drawer.js', [], filemtime($base . 'sidebar-drawer.js'), true);
    }

    public static function markup($item) {
        if (!is_array($item)) return '';
        $item = self::clean($item);
        self::enqueue();
        if ($item['sidebarDesign'] === 'cards') return Sage_Free_Drawer_Cards::markup($item);
        $styles = ['--sage-drawer-width:' . $item['sidebarWidth'] . 'px'];
        foreach (self::palette() as $key => $setting) $styles[] = $setting[0] . ':' . $item[$key];
        foreach (['sidebarRadius' => '--sage-sb-radius', 'sidebarPadding' => '--sage-sb-padding', 'sidebarBorderWidth' => '--sage-sb-border-width'] as $key => $property) {
            $styles[] = $property . ':' . $item[$key] . 'px';
        }
        $styles[] = '--sage-sb-shadow:' . ($item['sidebarShadow'] === 'soft' ? '0 8px 24px rgba(0,0,0,.12)' : 'none');
        $links = '';
        foreach (array_slice(preg_split('/\r\n|\r|\n/', $item['sidebarLinks']), 0, 20) as $line) {
            $parts = explode('|', $line, 2);
            if (count($parts) !== 2) continue;
            $label = trim($parts[0]);
            $url = trim($parts[1]);
            // No protocol-relative URLs, backslashes, control characters or executable schemes.
            if ($label === '' || preg_match('/[\\\\\x00-\x20\x7f]/', $url) || !preg_match('~^(https?://|/(?!/)|#)~i', $url)) continue;
            $url = esc_url($url, ['http', 'https']);
            if ($url === '') continue;
            $links .= '<a href="' . $url . '">' . esc_html($label) . '</a>';
        }
        $id = wp_unique_id('sage-drawer-');
        $title = $item['sidebarTitle'] ?: 'Menu lateral';
        $button = $item['sidebarButton'] ?: 'Abrir menu';
        return '<div class="sage-drawer-widget sage-drawer-' . esc_attr($item['sidebarSide']) . '" style="' . esc_attr(implode(';', $styles)) . '">' .
            '<button type="button" class="sage-drawer-trigger" aria-controls="' . esc_attr($id) . '" aria-haspopup="dialog" aria-expanded="false" aria-label="' . esc_attr($button) . '" data-label-open="' . esc_attr($button) . '" data-label-close="Fechar menu"><span aria-hidden="true">☰</span></button>' .
            '<div class="sage-drawer-overlay" hidden></div>' .
            '<aside id="' . esc_attr($id) . '" class="sage-drawer-panel" role="dialog" aria-modal="true" aria-label="' . esc_attr($title) . '" aria-hidden="true" tabindex="-1" inert>' .
            '<button type="button" class="sage-drawer-close" aria-label="Fechar menu"><span aria-hidden="true">×</span></button>' .
            '<h3>' . esc_html($title) . '</h3><p>' . nl2br(esc_html($item['sidebarText'])) . '</p>' .
            '<nav aria-label="Links da barra lateral">' . $links . '</nav></aside></div>';
    }

    /** Only an explicit, verified normal save by an administrator changes global ownership. */
    public static function sync_global($post_id, $raw) {
        if (!current_user_can('manage_options') || !current_user_can('edit_post', $post_id)) return;
        $items = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($items)) return;
        foreach ($items as $item) {
            if (is_array($item) && ($item['type'] ?? '') === 'sidebar_drawer' && ($item['sidebarScope'] ?? '') === 'site') {
                update_option(self::GLOBAL_OPTION, (int) $post_id, false);
                return;
            }
        }
        if ((int) get_option(self::GLOBAL_OPTION, 0) === (int) $post_id) update_option(self::GLOBAL_OPTION, 0, false);
    }

    private static function global_item() {
        $value = get_option(self::GLOBAL_OPTION, 0);
        if (!is_int($value) && !is_string($value)) return null;
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) return null;
        $page = get_post($id);
        if (!$page instanceof WP_Post || $page->post_type !== 'page' || $page->post_status !== 'publish' || !is_post_publicly_viewable($page) || $page->post_password !== '') return null;
        $raw = get_post_meta($id, '_sage_builder_layout', true);
        if (!is_string($raw) || strlen($raw) > 1048576) return null;
        $items = json_decode($raw, true);
        if (!is_array($items)) return null;
        foreach ($items as $item) {
            if (is_array($item) && ($item['type'] ?? '') === 'sidebar_drawer' && ($item['sidebarScope'] ?? '') === 'site') return ['page_id' => $id, 'widget' => $item];
        }
        return null;
    }

    public static function is_global_item($post_id, $item) {
        if (!is_array($item) || ($item['type'] ?? '') !== 'sidebar_drawer' || ($item['sidebarScope'] ?? '') !== 'site') return false;
        $active = self::global_item();
        return $active !== null && $active['page_id'] === (int) $post_id && $active['widget'] === $item;
    }

    public static function enqueue_global() {
        if (is_feed() || is_embed() || is_404()) return;
        if (self::global_item() !== null) { self::enqueue(); return; }
        // Load page-local drawer CSS in the head whenever the queried layout is known.
        if (is_singular()) {
            $raw = get_post_meta(get_queried_object_id(), '_sage_builder_layout', true);
            if (is_string($raw) && strlen($raw) <= 1048576) {
                $items = json_decode($raw, true);
                if (is_array($items) && self::contains_drawer($items)) self::enqueue();
            }
        }
    }

    private static function contains_drawer($items, $depth = 0) {
        foreach ($items as $item) {
            if (!is_array($item)) continue;
            if (($item['type'] ?? '') === 'sidebar_drawer') return true;
            if ($depth === 0 && in_array($item['type'] ?? '', ['columns','grid'], true) && isset($item['columns']) && is_array($item['columns'])) {
                foreach ($item['columns'] as $column) {
                    if (is_array($column) && self::contains_drawer($column, 1)) return true;
                }
            }
        }
        return false;
    }

    public static function render_global() {
        if (self::$printed || is_admin() || is_feed() || is_embed() || is_404()) return;
        $active = self::global_item();
        if ($active === null) return;
        self::$printed = true;
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup() validates and escapes every field at the output boundary.
        echo self::markup($active['widget']);
    }

    public static function print_late_styles() {
        if (wp_style_is('sage-builder-drawer', 'enqueued') && !wp_style_is('sage-builder-drawer', 'done')) wp_print_styles(['sage-builder-drawer']);
    }
}
