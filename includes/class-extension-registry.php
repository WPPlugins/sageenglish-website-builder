<?php
if (!defined('ABSPATH')) { exit; }

/** Trusted extension contracts; request permissions and nonce are checked separately. */
final class Sage_Builder_Extension_Registry {
    private static $instance;
    private $entries = array();
    private $state = 'pending';
    private $savers = array();
    private $wire_validators = array();

    public static function instance() {
        if (!self::$instance) self::$instance = new self();
        return self::$instance;
    }

    public function initialize() {
        if ($this->state !== 'pending') return;
        $this->state = 'registering';
        try {
            do_action('sage_builder_register_extensions', $this);
        } finally {
            $this->state = 'sealed';
        }
    }

    public function register($definition) {
        if ($this->state !== 'registering') return new WP_Error('registry_closed', 'Extension registration is closed.');
        $id = is_array($definition) ? ($definition['id'] ?? null) : null;
        $expected = match ($id) {
            'sage-pro/pricing' => self::pricing_contract(),
            'sage-pro/accordion' => self::accordion_contract(),
            'sage-pro/tabs' => self::tabs_contract(),
            'sage-pro/cta' => self::cta_contract(),
            'sage-pro/testimonial' => self::testimonial_contract(),
            'sage-pro/notice' => self::notice_contract(),
            'sage-pro/progress' => self::progress_contract(),
            'sage-pro/counter' => self::counter_contract(),
            'sage-pro/menu' => self::menu_contract(),
            'sage-pro/gallery' => self::gallery_contract(),
            default => null,
        };
        if (!is_array($definition)) return new WP_Error('invalid_definition', 'Expected an extension definition array.');
        if ($expected === null) return new WP_Error('unknown_extension', 'Unknown extension.');
        $keys = array_keys($definition); sort($keys);
        $expected_keys = array_keys($expected); sort($expected_keys);
        if ($keys !== $expected_keys) return new WP_Error('invalid_definition', 'Unknown or missing definition fields.');
        if ($definition['id'] !== $expected['id'] || $definition['widget_type'] !== $expected['widget_type']) return new WP_Error('unknown_extension', 'Unknown extension.');
        foreach (array('api_version', 'schema_version', 'provider', 'editor_script') as $key) {
            if ($definition[$key] !== $expected[$key]) return new WP_Error('incompatible_extension', 'Unsupported extension contract.');
        }
        if (!is_array($definition['fields']) || count($definition['fields']) !== count($expected['fields'])) return new WP_Error('incompatible_extension', 'Unsupported fields.');
        foreach ($expected['fields'] as $key => $type) {
            if (!array_key_exists($key, $definition['fields']) || $definition['fields'][$key] !== $type) return new WP_Error('incompatible_extension', 'Unsupported fields.');
        }
        if (isset($this->entries[$definition['id']])) return new WP_Error('duplicate_extension', 'Extension already registered.');
        // Store a canonical scalar-only value, with no callbacks or external objects.
        $this->entries[$definition['id']] = $expected;
        return true;
    }

    public function register_saver($id, $validator, $wire_validator = null) {
        if ($this->state !== 'registering') return new WP_Error('registry_closed', 'Extension registration is closed.');
        if (!is_string($id) || !isset($this->entries[$id])) return new WP_Error('unknown_extension', 'Unknown extension.');
        if (isset($this->savers[$id])) return new WP_Error('duplicate_saver', 'Saver already registered.');
        if (!is_callable($validator) || ($wire_validator !== null && !is_callable($wire_validator))) return new WP_Error('invalid_saver', 'Invalid validator.');
        $this->savers[$id] = $validator;
        if ($wire_validator !== null) $this->wire_validators[$id] = $wire_validator;
        return true;
    }
    public function has_saver($id) { return $this->state === 'sealed' && is_string($id) && isset($this->savers[$id]); }
    public function validate_edit($id, $incoming, $original) {
        if (!$this->has_saver($id)) return new WP_Error('layout_invalid', 'O provedor Pro não autoriza esta edição.');
        try { return call_user_func($this->savers[$id], $incoming, $original); }
        catch (\Throwable $error) { return new WP_Error('layout_invalid', 'Não foi possível validar os dados Pro.'); }
    }

    public function get($id) { return is_string($id) ? ($this->entries[$id] ?? null) : null; }
    public function all() { return array_values($this->entries); }
    public function is_sealed() { return $this->state === 'sealed'; }

    public function validate_wire($id, $original, $incoming, $operations): bool {
        if (!$this->has_saver($id)) return false;
        $validator = $this->wire_validators[$id] ?? null;
        return $validator === null || $validator($original, $incoming, $operations) === true;
    }

    private static function gallery_contract() {
        return [
            'id' => 'sage-pro/gallery', 'widget_type' => 'pro-gallery', 'api_version' => 1, 'schema_version' => 1,
            'provider' => 'sage-page-builder-pro', 'editor_script' => 'sage-pro-gallery-extension',
            'fields' => ['schemaVersion' => 'integer', 'heading' => 'string', 'items' => 'array',
                'columns' => 'object', 'style' => 'object', 'lightbox' => 'boolean'],
        ];
    }

    private static function menu_contract() {
        return [
        'id'=>'sage-pro/menu','widget_type'=>'navmenu','api_version'=>1,'schema_version'=>2,
        'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-menu-extension',
        'fields'=>['schemaVersion'=>'integer','source'=>'object','items'=>'array','label'=>'string',
            'orientation'=>'string','alignment'=>'string','typography'=>'object','spacing'=>'object',
            'states'=>'object','submenu'=>'object','responsive'=>'object','focus'=>'object'],
    ];
    }

    private static function counter_contract() {
        return [
            'id' => 'sage-pro/counter', 'widget_type' => 'counter',
            'api_version' => 1, 'schema_version' => 2,
            'provider' => 'sage-page-builder-pro', 'editor_script' => 'sage-pro-counter-extension',
            'fields' => ['label'=>'string', 'value'=>'number', 'prefix'=>'string', 'suffix'=>'string', 'duration'=>'integer','schemaVersion'=>'integer','startValue'=>'number','fontSize'=>'integer','fontWeight'=>'integer','fontFamily'=>'string','numberColor'=>'string','labelColor'=>'string','align'=>'string'],
        ];
    }

    private static function progress_contract() {
        return [
            'id' => 'sage-pro/progress', 'widget_type' => 'progress',
            'api_version' => 1, 'schema_version' => 1,
            'provider' => 'sage-page-builder-pro', 'editor_script' => 'sage-pro-progress-extension',
            'fields' => ['label'=>'string', 'value'=>'integer', 'showPercent'=>'boolean'],
        ];
    }

    private static function notice_contract() {
        return [
            'id' => 'sage-pro/notice', 'widget_type' => 'notice',
            'api_version' => 1, 'schema_version' => 1,
            'provider' => 'sage-page-builder-pro', 'editor_script' => 'sage-pro-notice-extension',
            'fields' => ['title'=>'string', 'message'=>'string', 'tone'=>'string'],
        ];
    }

    private static function testimonial_contract() {
        return [
            'id' => 'sage-pro/testimonial', 'widget_type' => 'testimonial',
            'api_version' => 1, 'schema_version' => 1,
            'provider' => 'sage-page-builder-pro', 'editor_script' => 'sage-pro-testimonial-extension',
            'fields' => ['quote'=>'string', 'author'=>'string', 'role'=>'string', 'rating'=>'integer'],
        ];
    }

    private static function cta_contract() {
        return [
            'id' => 'sage-pro/cta', 'widget_type' => 'cta',
            'api_version' => 1, 'schema_version' => 1,
            'provider' => 'sage-page-builder-pro', 'editor_script' => 'sage-pro-cta-extension',
            'fields' => ['heading'=>'string', 'description'=>'string', 'buttonText'=>'string', 'url'=>'string', 'newTab'=>'boolean'],
        ];
    }

    private static function tabs_contract() {
        return [
            'id' => 'sage-pro/tabs', 'widget_type' => 'tabs',
            'api_version' => 1, 'schema_version' => 1,
            'provider' => 'sage-page-builder-pro', 'editor_script' => 'sage-pro-tabs-extension',
            'fields' => ['items' => 'array'],
        ];
    }

    private static function accordion_contract() {
        return [
            'id' => 'sage-pro/accordion', 'widget_type' => 'accordion',
            'api_version' => 1, 'schema_version' => 1,
            'provider' => 'sage-page-builder-pro', 'editor_script' => 'sage-pro-accordion-extension',
            'fields' => ['items' => 'array'],
        ];
    }

    private static function pricing_contract() {
        return array(
            'id' => 'sage-pro/pricing', 'widget_type' => 'pricing',
            'api_version' => 1, 'schema_version' => 1,
            'provider' => 'sage-page-builder-pro', 'editor_script' => 'sage-pro-pricing-extension',
            'fields' => array('name'=>'string', 'price'=>'string', 'currency'=>'string', 'period'=>'string', 'description'=>'string', 'features'=>'string', 'buttonText'=>'string', 'url'=>'string', 'highlight'=>'boolean'),
        );
    }
}
