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
            'sage-pro/countdown' => self::countdown_contract(),
            'sage-pro/flipbox' => self::flipbox_contract(),
            'sage-pro/carousel' => self::carousel_contract(),
            'sage-pro/hotspot' => self::hotspot_contract(),
            'sage-pro/contact' => self::contact_contract(),
            'sage-pro/tooltip' => self::tooltip_contract(),
            'sage-pro/modal' => self::modal_contract(),
            'sage-pro/timeline' => self::timeline_contract(),
            'sage-pro/compare' => self::compare_contract(),
            'sage-pro/circle' => self::circle_contract(),
            'sage-pro/rating' => self::rating_contract(),
            'sage-pro/animated' => self::animated_contract(),
            'sage-pro/badge' => self::badge_contract(),
            'sage-pro/divider' => self::divider_contract(),
            'sage-pro/highlightbox' => self::highlightbox_contract(),
            'sage-pro/quotecard' => self::quotecard_contract(),
            'sage-pro/trustseal' => self::trustseal_contract(),
            'sage-pro/alertstrip' => self::alertstrip_contract(),
            'sage-pro/infocard' => self::infocard_contract(),
            'sage-pro/stepbadge' => self::stepbadge_contract(),
            'sage-pro/progressbar' => self::progressbar_contract(),
            'sage-pro/captiondivider' => self::captiondivider_contract(),
            'sage-pro/trendmetric' => self::trendmetric_contract(),
            'sage-pro/discountmeter' => self::discountmeter_contract(),
            'sage-pro/goaltracker' => self::goaltracker_contract(),
            'sage-pro/ringmeter' => self::ringmeter_contract(),
            'sage-pro/thermogauge' => self::thermogauge_contract(),
            'sage-pro/trafficlight' => self::trafficlight_contract(),
            'sage-pro/priorityflag' => self::priorityflag_contract(),
            'sage-pro/deadlinebadge' => self::deadlinebadge_contract(),
            'sage-pro/stockmeter' => self::stockmeter_contract(),
            'sage-pro/satisfaction' => self::satisfaction_contract(),
            'sage-pro/batterylevel' => self::batterylevel_contract(),
            'sage-pro/wifisignal' => self::wifisignal_contract(),
            'sage-pro/heartscore' => self::heartscore_contract(),
            'sage-pro/qualityscale' => self::qualityscale_contract(),
            'sage-pro/riskscale' => self::riskscale_contract(),
            'sage-pro/occupancy' => self::occupancy_contract(),
            'sage-pro/moodscale' => self::moodscale_contract(),
            'sage-pro/speedometer' => self::speedometer_contract(),
            'sage-pro/medalrank' => self::medalrank_contract(),
            'sage-pro/servicestatus' => self::servicestatus_contract(),
            'sage-pro/projectstatus' => self::projectstatus_contract(),
            'sage-pro/deliverystatus' => self::deliverystatus_contract(),
            'sage-pro/paymentstatus' => self::paymentstatus_contract(),
            'sage-pro/approvalstatus' => self::approvalstatus_contract(),
            'sage-pro/verificationstatus' => self::verificationstatus_contract(),
            'sage-pro/slastatus' => self::slastatus_contract(),
            'sage-pro/connectionstatus' => self::connectionstatus_contract(),
            'sage-pro/backupstatus' => self::backupstatus_contract(),
            'sage-pro/maintenancestatus' => self::maintenancestatus_contract(),
            'sage-pro/publicationstatus' => self::publicationstatus_contract(),
            'sage-pro/syncstatus' => self::syncstatus_contract(),
            'sage-pro/auditstatus' => self::auditstatus_contract(),
            'sage-pro/deploymentstatus' => self::deploymentstatus_contract(),
            'sage-pro/homologationstatus' => self::homologationstatus_contract(),
            'sage-pro/reviewstatus' => self::reviewstatus_contract(),
            'sage-pro/enrollmentstatus' => self::enrollmentstatus_contract(),
            'sage-pro/supportstatus' => self::supportstatus_contract(),
            'sage-pro/npsscore' => self::npsscore_contract(),
            'sage-pro/safetyindex' => self::safetyindex_contract(),
            'sage-pro/reliability' => self::reliability_contract(),
            'sage-pro/gradient' => self::gradient_contract(),
            'sage-pro/floating' => self::floating_contract(),
            'sage-pro/copybutton' => self::copybutton_contract(),
            'sage-pro/featurelist' => self::featurelist_contract(),
            'sage-pro/profilecard' => self::profilecard_contract(),
            'sage-pro/statcard' => self::statcard_contract(),
            'sage-pro/datatable' => self::datatable_contract(),
            'sage-pro/searchbar' => self::searchbar_contract(),
            'sage-pro/whatsapp' => self::whatsapp_contract(),
            'sage-pro/downloadbutton' => self::downloadbutton_contract(),
            'sage-pro/ticker' => self::ticker_contract(),
            'sage-pro/signal' => self::signal_contract(),
            'sage-pro/steps' => self::steps_contract(),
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
        if($id==='sage-pro/contact'&&is_array($definition['fields']??null)&&!array_key_exists('advanced',$definition['fields']))$definition['fields']['advanced']='object';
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
        try {
            // Shared presentation metadata is outside each provider's strict content
            // schema. Validate it independently, then pass unmodified content fields
            // to the existing validator. Never mutate the caller's saved objects.
            $has_responsive = is_array($incoming) ? array_key_exists('sageResponsive', $incoming)
                : ($incoming instanceof stdClass && property_exists($incoming, 'sageResponsive'));
            if ($has_responsive) {
                $responsive = is_array($incoming) ? $incoming['sageResponsive'] : $incoming->sageResponsive;
                $clean = class_exists('Sage_Responsive_Engine') ? Sage_Responsive_Engine::sanitize($responsive) : false;
                $canonical = static function ($value) use (&$canonical) {
                    if (is_object($value)) $value = get_object_vars($value);
                    if (is_array($value)) {
                        if (!array_is_list($value)) ksort($value);
                        foreach ($value as $key => $entry) $value[$key] = $canonical($entry);
                    }
                    return $value;
                };
                if ($clean === false || wp_json_encode($canonical($responsive)) !== wp_json_encode($canonical($clean))) {
                    return new WP_Error('layout_invalid', 'Configuração responsiva inválida.');
                }
            }
            $strip = static function ($item) {
                if (is_array($item)) unset($item['sageResponsive']);
                elseif ($item instanceof stdClass) { $item = clone $item; unset($item->sageResponsive); }
                return $item;
            };
            return call_user_func($this->savers[$id], $strip($incoming), $strip($original));
        }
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

    private static function countdown_contract() {
        return [
            'id'=>'sage-pro/countdown','widget_type'=>'countdown','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-countdown-extension',
            'fields'=>['title'=>'string','deadline'=>'string','completedText'=>'string','accent'=>'string'],
        ];
    }

    private static function circle_contract() {
        return ['id'=>'sage-pro/circle','widget_type'=>'circle','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-circle-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function signal_contract() {
        return ['id'=>'sage-pro/signal','widget_type'=>'signal','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-signal-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function steps_contract() {
        return ['id'=>'sage-pro/steps','widget_type'=>'steps','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-steps-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function rating_contract() {
        return ['id'=>'sage-pro/rating','widget_type'=>'rating','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-rating-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function animated_contract() {
        return ['id'=>'sage-pro/animated','widget_type'=>'animated','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-animated-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function badge_contract() {
        return ['id'=>'sage-pro/badge','widget_type'=>'badge','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-badge-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function highlightbox_contract() {
        return ['id'=>'sage-pro/highlightbox','widget_type'=>'highlightbox','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-highlightbox-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function quotecard_contract() {
        return ['id'=>'sage-pro/quotecard','widget_type'=>'quotecard','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-quotecard-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function trustseal_contract() {
        return ['id'=>'sage-pro/trustseal','widget_type'=>'trustseal','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-trustseal-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function alertstrip_contract() {
        return ['id'=>'sage-pro/alertstrip','widget_type'=>'alertstrip','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-alertstrip-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function infocard_contract() {
        return ['id'=>'sage-pro/infocard','widget_type'=>'infocard','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-infocard-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function stepbadge_contract() {
        return ['id'=>'sage-pro/stepbadge','widget_type'=>'stepbadge','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-stepbadge-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function progressbar_contract() {
        return ['id'=>'sage-pro/progressbar','widget_type'=>'progressbar','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-progressbar-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function captiondivider_contract() {
        return ['id'=>'sage-pro/captiondivider','widget_type'=>'captiondivider','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-captiondivider-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function trendmetric_contract() {
        return ['id'=>'sage-pro/trendmetric','widget_type'=>'trendmetric','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-trendmetric-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function discountmeter_contract() {
        return ['id'=>'sage-pro/discountmeter','widget_type'=>'discountmeter','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-discountmeter-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function goaltracker_contract() {
        return ['id'=>'sage-pro/goaltracker','widget_type'=>'goaltracker','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-goaltracker-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function ringmeter_contract() {
        return ['id'=>'sage-pro/ringmeter','widget_type'=>'ringmeter','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-ringmeter-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function thermogauge_contract() {
        return ['id'=>'sage-pro/thermogauge','widget_type'=>'thermogauge','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-thermogauge-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function trafficlight_contract() {
        return ['id'=>'sage-pro/trafficlight','widget_type'=>'trafficlight','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-trafficlight-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function priorityflag_contract() {
        return ['id'=>'sage-pro/priorityflag','widget_type'=>'priorityflag','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-priorityflag-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function deadlinebadge_contract() {
        return ['id'=>'sage-pro/deadlinebadge','widget_type'=>'deadlinebadge','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-deadlinebadge-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function stockmeter_contract() {
        return ['id'=>'sage-pro/stockmeter','widget_type'=>'stockmeter','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-stockmeter-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function satisfaction_contract() {
        return ['id'=>'sage-pro/satisfaction','widget_type'=>'satisfaction','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-satisfaction-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function batterylevel_contract() {
        return ['id'=>'sage-pro/batterylevel','widget_type'=>'batterylevel','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-batterylevel-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function wifisignal_contract() {
        return ['id'=>'sage-pro/wifisignal','widget_type'=>'wifisignal','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-wifisignal-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function heartscore_contract() {
        return ['id'=>'sage-pro/heartscore','widget_type'=>'heartscore','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-heartscore-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function qualityscale_contract() {
        return ['id'=>'sage-pro/qualityscale','widget_type'=>'qualityscale','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-qualityscale-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function riskscale_contract() {
        return ['id'=>'sage-pro/riskscale','widget_type'=>'riskscale','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-riskscale-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function occupancy_contract() {
        return ['id'=>'sage-pro/occupancy','widget_type'=>'occupancy','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-occupancy-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function moodscale_contract() {
        return ['id'=>'sage-pro/moodscale','widget_type'=>'moodscale','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-moodscale-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function speedometer_contract() {
        return ['id'=>'sage-pro/speedometer','widget_type'=>'speedometer','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-speedometer-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function medalrank_contract() {
        return ['id'=>'sage-pro/medalrank','widget_type'=>'medalrank','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-medalrank-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function servicestatus_contract() {
        return ['id'=>'sage-pro/servicestatus','widget_type'=>'servicestatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-servicestatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function projectstatus_contract() {
        return ['id'=>'sage-pro/projectstatus','widget_type'=>'projectstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-projectstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function deliverystatus_contract() {
        return ['id'=>'sage-pro/deliverystatus','widget_type'=>'deliverystatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-deliverystatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function paymentstatus_contract() {
        return ['id'=>'sage-pro/paymentstatus','widget_type'=>'paymentstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-paymentstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function approvalstatus_contract() {
        return ['id'=>'sage-pro/approvalstatus','widget_type'=>'approvalstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-approvalstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function verificationstatus_contract() {
        return ['id'=>'sage-pro/verificationstatus','widget_type'=>'verificationstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-verificationstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function slastatus_contract() {
        return ['id'=>'sage-pro/slastatus','widget_type'=>'slastatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-slastatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function connectionstatus_contract() {
        return ['id'=>'sage-pro/connectionstatus','widget_type'=>'connectionstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-connectionstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function backupstatus_contract() {
        return ['id'=>'sage-pro/backupstatus','widget_type'=>'backupstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-backupstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function maintenancestatus_contract() {
        return ['id'=>'sage-pro/maintenancestatus','widget_type'=>'maintenancestatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-maintenancestatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function publicationstatus_contract() {
        return ['id'=>'sage-pro/publicationstatus','widget_type'=>'publicationstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-publicationstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function syncstatus_contract() {
        return ['id'=>'sage-pro/syncstatus','widget_type'=>'syncstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-syncstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function auditstatus_contract() {
        return ['id'=>'sage-pro/auditstatus','widget_type'=>'auditstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-auditstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function deploymentstatus_contract() {
        return ['id'=>'sage-pro/deploymentstatus','widget_type'=>'deploymentstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-deploymentstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function homologationstatus_contract() {
        return ['id'=>'sage-pro/homologationstatus','widget_type'=>'homologationstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-homologationstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function reviewstatus_contract() {
        return ['id'=>'sage-pro/reviewstatus','widget_type'=>'reviewstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-reviewstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function enrollmentstatus_contract() {
        return ['id'=>'sage-pro/enrollmentstatus','widget_type'=>'enrollmentstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-enrollmentstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function supportstatus_contract() {
        return ['id'=>'sage-pro/supportstatus','widget_type'=>'supportstatus','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-supportstatus-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function npsscore_contract() {
        return ['id'=>'sage-pro/npsscore','widget_type'=>'npsscore','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-npsscore-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function safetyindex_contract() {
        return ['id'=>'sage-pro/safetyindex','widget_type'=>'safetyindex','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-safetyindex-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function reliability_contract() {
        return ['id'=>'sage-pro/reliability','widget_type'=>'reliability','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-reliability-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function gradient_contract() {
        return ['id'=>'sage-pro/gradient','widget_type'=>'gradient','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-gradient-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function downloadbutton_contract() {
        return ['id'=>'sage-pro/downloadbutton','widget_type'=>'downloadbutton','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-downloadbutton-extension',
            'fields'=>['label'=>'string','content'=>'string','accent'=>'string','size'=>'integer']];
    }
    private static function whatsapp_contract() {
        return ['id'=>'sage-pro/whatsapp','widget_type'=>'whatsapp','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-whatsapp-extension',
            'fields'=>['label'=>'string','content'=>'string','accent'=>'string','size'=>'integer']];
    }
    private static function searchbar_contract() {
        return ['id'=>'sage-pro/searchbar','widget_type'=>'searchbar','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-searchbar-extension',
            'fields'=>['label'=>'string','content'=>'string','accent'=>'string','size'=>'integer']];
    }
    private static function copybutton_contract() {
        return ['id'=>'sage-pro/copybutton','widget_type'=>'copybutton','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-copybutton-extension',
            'fields'=>['label'=>'string','content'=>'string','accent'=>'string','size'=>'integer']];
    }
    private static function featurelist_contract() {
        return ['id'=>'sage-pro/featurelist','widget_type'=>'featurelist','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-featurelist-extension',
            'fields'=>['label'=>'string','content'=>'string','accent'=>'string','size'=>'integer']];
    }
    private static function profilecard_contract() {
        return ['id'=>'sage-pro/profilecard','widget_type'=>'profilecard','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-profilecard-extension',
            'fields'=>['label'=>'string','content'=>'string','accent'=>'string','size'=>'integer']];
    }
    private static function statcard_contract() {
        return ['id'=>'sage-pro/statcard','widget_type'=>'statcard','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-statcard-extension',
            'fields'=>['label'=>'string','content'=>'string','accent'=>'string','size'=>'integer']];
    }
    private static function datatable_contract() {
        return ['id'=>'sage-pro/datatable','widget_type'=>'datatable','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-datatable-extension',
            'fields'=>['label'=>'string','content'=>'string','accent'=>'string','size'=>'integer']];
    }
    private static function floating_contract() {
        return ['id'=>'sage-pro/floating','widget_type'=>'floating','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-floating-extension',
            'fields'=>['label'=>'string','url'=>'string','accent'=>'string','size'=>'integer']];
    }
    private static function ticker_contract() {
        return ['id'=>'sage-pro/ticker','widget_type'=>'ticker','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-ticker-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function divider_contract() {
        return ['id'=>'sage-pro/divider','widget_type'=>'divider','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-divider-extension',
            'fields'=>['label'=>'string','value'=>'integer','accent'=>'string','size'=>'integer']];
    }
    private static function compare_contract() {
        return ['id'=>'sage-pro/compare','widget_type'=>'compare','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-compare-extension',
            'fields'=>['title'=>'string','before'=>'string','after'=>'string','accent'=>'string']];
    }
    private static function timeline_contract() {
        return ['id'=>'sage-pro/timeline','widget_type'=>'timeline','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-timeline-extension',
            'fields'=>['date'=>'string','title'=>'string','description'=>'string','accent'=>'string']];
    }
    private static function modal_contract() {
        return ['id'=>'sage-pro/modal','widget_type'=>'modal','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-modal-extension',
            'fields'=>['buttonText'=>'string','title'=>'string','content'=>'string','accent'=>'string']];
    }
    private static function tooltip_contract() {
        return ['id'=>'sage-pro/tooltip','widget_type'=>'tooltip','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-tooltip-extension',
            'fields'=>['label'=>'string','content'=>'string','position'=>'string','accent'=>'string']];
    }
    private static function contact_contract() {
        return ['id'=>'sage-pro/contact','widget_type'=>'contact','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-contact-extension',
            'fields'=>['title'=>'string','description'=>'string','buttonText'=>'string','accent'=>'string','advanced'=>'object']];
    }
    private static function hotspot_contract() {
        return ['id'=>'sage-pro/hotspot','widget_type'=>'hotspot','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-hotspot-extension',
            'fields'=>['imageUrl'=>'string','imageAlt'=>'string','points'=>'array','accent'=>'string']];
    }
    private static function carousel_contract() {
        return [
            'id'=>'sage-pro/carousel','widget_type'=>'carousel','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-carousel-extension',
            'fields'=>['slides'=>'array','autoplay'=>'boolean','interval'=>'integer','accent'=>'string'],
        ];
    }
    private static function flipbox_contract() {
        return [
            'id'=>'sage-pro/flipbox','widget_type'=>'flipbox','api_version'=>1,'schema_version'=>1,
            'provider'=>'sage-page-builder-pro','editor_script'=>'sage-pro-flipbox-extension',
            'fields'=>['frontTitle'=>'string','frontText'=>'string','backTitle'=>'string','backText'=>'string','accent'=>'string'],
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
