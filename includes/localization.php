<?php
namespace Sage\Free\I18n;
if (!defined('ABSPATH')) exit;
final class Catalog {
    private const DOMAIN = 'sageenglish-website-builder';
    private static string $main = '';
    private static string $locale = '';
    private static ?array $data = null;
    public static function register(string $main): void {
        self::$main = $main;
        add_action('init', [self::class,'load'], 1);
        add_action('change_locale', [self::class,'load'], 1);
        add_filter('sage_builder_i18n_catalogs', [self::class,'catalog']);
        add_action('admin_enqueue_scripts', [self::class,'export'], 1100);
        add_action('wp_ajax_sage_builder_locale', [self::class,'savePreference']);
    }
    public static function load($locale = null): void {
        $locale = is_string($locale) && $locale !== '' ? $locale : self::effectiveLocale();
        // Reload only this domain when the Sage preference changes. Bind the
        // selected file to the request locale, without changing WordPress/core locale.
        if (self::$locale !== $locale) unload_textdomain(self::DOMAIN);
        self::$locale = $locale;
        if (in_array($locale, ['pt_BR','en_US'], true)) {
            load_textdomain(self::DOMAIN, dirname(self::$main).'/languages/'.self::DOMAIN.'-'.$locale.'.mo', determine_locale());
        }
    }
    private static function effectiveLocale(): string {
        if (!is_admin()) return get_locale();
        $saved = get_user_meta(get_current_user_id(), '_sage_builder_ui_locale_v1', true);
        return in_array($saved, ['pt_BR','en_US'], true) ? $saved : get_user_locale();
    }
    public static function savePreference(): void {
        if (!current_user_can('edit_pages')) wp_send_json_error(['code'=>'forbidden'], 403);
        if ((!isset($_SERVER['REQUEST_METHOD']) || !is_string($_SERVER['REQUEST_METHOD']) || sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) !== 'POST')) wp_send_json_error(['code'=>'post_required'], 405);
        if (!isset($_POST['nonce']) || !is_string($_POST['nonce'])
            || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'sage_builder_locale_v1')) wp_send_json_error(['code'=>'invalid_nonce'], 403);
        $locale = isset($_POST['locale']) && is_string($_POST['locale']) ? sanitize_text_field(wp_unslash($_POST['locale'])) : '';
        if (!in_array($locale, ['pt_BR','en_US'], true)) wp_send_json_error(['code'=>'invalid_locale'], 400);
        $user = get_current_user_id();
        if (get_user_meta($user, '_sage_builder_ui_locale_v1', true) !== $locale) {
            if (update_user_meta($user, '_sage_builder_ui_locale_v1', $locale) === false
                || get_user_meta($user, '_sage_builder_ui_locale_v1', true) !== $locale) wp_send_json_error(['code'=>'write_failed'], 500);
        }
        wp_send_json_success(['locale'=>$locale]);
    }
    public static function catalog(array $catalogs): array {
        $data = self::data();
        if ($data) $catalogs[self::DOMAIN] = $data;
        return $catalogs;
    }
    private static function data(): array {
        if (self::$data !== null) return self::$data;
        $raw = file_get_contents(dirname(self::$main).'/languages/editor-catalog.json');
        $data = is_string($raw) && strlen($raw) <= 1048576 ? json_decode($raw, true) : null;
        return self::$data = is_array($data) && is_array($data['entries'] ?? null) && is_array($data['widgets'] ?? null) ? $data : [];
    }
    public static function text(string $message, string $context = ''): string {
        // Generated literal calls keep native extraction aligned with the bundled catalogs.
        static $translate = null;
        if ($translate === null) $translate = require __DIR__.'/native-messages.php';
        $native = $translate($message, $context);
        if ($native !== $message) return $native;
        // Bundled, source-aligned fallback also works where native language-pack
        // loading is unavailable. No core checks are altered or bypassed.
        $locale = self::$locale ?: self::effectiveLocale();
        if (!in_array($locale, ['pt_BR','en_US'], true)) return $native;
        foreach ((self::data()['entries'] ?? []) as $entry) {
            if ($entry['msgid'] === $message && $entry['context'] === $context) return $entry[$locale === 'en_US' ? 'en' : 'pt'];
        }
        return $native;
    }
    public static function export($hook): void {
        if ($hook !== 'toplevel_page_sage-page-builder' || !wp_script_is('sage-builder-i18n', 'enqueued')) return;
        $locale = self::effectiveLocale();
        $catalogs = apply_filters('sage_builder_i18n_catalogs', []);
        foreach ($catalogs as &$catalog) {
            // PHP-only errors and license administration do not belong in every
            // editor response. Avoid duplicating source text and widget strings.
            $catalog['entries'] = array_values(array_map(static fn($entry)=>[
                'context'=>$entry['context'], 'msgid'=>$entry['msgid'], 'en'=>$entry['en'],
            ], array_filter($catalog['entries'], static fn($entry)=>str_starts_with($entry['context'], 'editor-ui:')
                || str_starts_with($entry['context'], 'widget:') || str_starts_with($entry['context'], 'widget-description:'))));
            $catalog['widgets'] = array_map(static fn($widget)=>[
                'id'=>$widget['id'], 'type'=>$widget['type'], 'provider'=>$widget['provider'],
            ], $catalog['widgets']);
        }
        unset($catalog);
        $saved = get_user_meta(get_current_user_id(), '_sage_builder_ui_locale_v1', true);
        wp_localize_script('sage-builder-i18n', 'SageBuilderI18n', [
            'defaultLocale'=>$locale === 'en_US' ? 'en_US' : 'pt_BR',
            'catalogs'=>$catalogs,
            'savedLocale'=>in_array($saved, ['pt_BR','en_US'], true) ? $saved : '',
            'languageUrl'=>admin_url('admin-ajax.php'),
            'languageNonce'=>wp_create_nonce('sage_builder_locale_v1'),
        ]);
        wp_set_script_translations('sage-builder-i18n', self::DOMAIN, dirname(self::$main).'/languages');
    }
}
