<?php
if (!defined('ABSPATH')) exit;

/** Validate a historical document without rewriting any of its bytes. */
final class Sage_Builder_History_Layout_Validator {
    public static function same($a, $b): bool {
        if ((is_int($a) || is_float($a)) && (is_int($b) || is_float($b))) return is_finite((float)$a) && is_finite((float)$b) && $a == $b;
        if ($a instanceof stdClass && $b instanceof stdClass) {
            $a = get_object_vars($a); $b = get_object_vars($b); ksort($a); ksort($b);
        } elseif (is_object($a) || is_object($b)) return false;
        if (is_array($a) && is_array($b)) {
            if (array_keys($a) !== array_keys($b)) return false;
            foreach ($a as $key => $value) if (!self::same($value, $b[$key])) return false;
            return true;
        }
        return $a === $b;
    }

    public static function snapshot($serialized) {
        if (!is_string($serialized) || strlen($serialized) > 2097152) return new WP_Error('history_invalid', \Sage\Free\I18n\Catalog::text('Registro do histórico inválido.', 'runtime-message:Registro do histórico inválido.'));
        // Metadata is data, never an object to instantiate while inspecting a backup.
        $row = @unserialize($serialized, ['allowed_classes'=>false]);
        if (!is_array($row) || !is_string($row['data'] ?? null) || strlen($row['data']) > 1048576
            || !is_string($row['hash'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $row['hash'])
            || !hash_equals(hash('sha256', $row['data']), $row['hash'])
            || (isset($row['revision']) && !Sage_Builder_Layout_Storage::valid_revision($row['revision'])))
            return new WP_Error('history_integrity', \Sage\Free\I18n\Catalog::text('A integridade da versão do histórico não pôde ser confirmada.', 'runtime-message:A integridade da versão do histórico não pôde ser confirmada.'));
        return $row;
    }

    private static function pricing($item, $registry): bool {
        $incoming = json_decode(wp_json_encode($item), true);
        $allowed = ['name','price','currency','period','description','features','buttonText','url','highlight',
            'pricingName','pricingPrice','pricingPeriod','pricingFeatures','pricingButton','pricingUrl','pricingFeatured'];
        $base = ['type'=>'pricing'];
        if (!array_key_exists('name', $incoming) && !array_key_exists('pricingName', $incoming)) return false;
        if (!array_key_exists('price', $incoming) && !array_key_exists('pricingPrice', $incoming)) return false;
        foreach ($incoming as $key => $value) {
            if ($key === 'type') continue;
            // The shared registry validates presentation separately from pricing content.
            if ($key === 'sageResponsive') continue;
            if (!in_array($key, $allowed, true)) return false;
            $base[$key] = in_array($key, ['highlight','pricingFeatured'], true) ? false : '';
        }
        // A historical item must be checked against neutral values: passing the
        // snapshot as its own original would skip validation of unchanged URLs.
        return $registry->validate_edit('sage-pro/pricing', $incoming, $base) === true;
    }

    public static function validate($raw, array $free_types, callable $validate_free) {
        if (!is_string($raw) || strlen($raw) > 1048576 || substr(ltrim($raw), 0, 1) !== '[')
            return new WP_Error('history_invalid', 'Layout do histórico ausente ou maior que 1 MB.');
        try { $items = json_decode($raw, false, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING); }
        catch (\JsonException $error) { return new WP_Error('history_invalid', 'JSON do histórico inválido.'); }
        if (!is_array($items) || count($items) > 150 || !self::same($items, json_decode($raw)))
            return new WP_Error('history_invalid', 'Estrutura ou números do histórico incompatíveis. Limite: 150 blocos principais.');
        $registry = Sage_Builder_Extension_Registry::instance();
        $summary = ['root'=>count($items), 'total'=>0, 'free'=>0, 'pro'=>0, 'types'=>[]];
        $providers = [];
        $visit = function ($item, $nested, $path) use (&$visit, &$summary, &$providers, $registry, $free_types, $validate_free) {
            if (!$item instanceof stdClass || !is_string($item->type ?? null)) return new WP_Error('history_invalid', 'Bloco malformado em '.$path.'.');
            $type = $item->type;
            // `size` is also a generic Free style; only Pro's own fields distinguish its divider.
            $pro_divider = Sage_Builder_Widget_Provider::is_pro_divider($item);
            $free = in_array($type, $free_types, true) && !$pro_divider;
            $container = in_array($type, ['columns','grid'], true);
            $summary['total']++; $summary[$free ? 'free' : 'pro']++;
            if ($summary['total'] > 4650) return new WP_Error('history_invalid', 'O histórico excede o limite de 4650 blocos incluindo os aninhados.');
            $summary['types'][$type] = ($summary['types'][$type] ?? 0) + 1;
            if ($container && ((int)$nested >= 8 || !is_array($item->columns ?? null) || count($item->columns) < 1
                || count($item->columns) > ($type === 'grid' ? 12 : 6)))
                return new WP_Error('history_invalid', 'Contêiner incompatível em '.$path.'.');
            if ($free) {
                $valid = $validate_free($item, $nested);
                if ($valid !== true) return new WP_Error('history_invalid', 'Widget Free '.$type.' em '.$path.': configurações incompatíveis com a validação atual.');
            } else {
                $id = 'sage-pro/'.(['navmenu'=>'menu','pro-gallery'=>'gallery'][$type] ?? $type);
                if (!$registry->has_saver($id)) return new WP_Error('history_provider', 'Widget Pro '.$type.' em '.$path.': provedor de validação indisponível.');
                $valid = $type === 'pricing' ? self::pricing($item, $registry) : $registry->validate_edit($id, $item, null) === true;
                if (!$valid) return new WP_Error('history_invalid', 'Widget Pro '.$type.' em '.$path.': dados rejeitados pelo provedor.');
                $providers[$id] = true;
            }
            if ($container) foreach ($item->columns as $cell => $children) {
                if (!is_array($children) || count($children) > 25) return new WP_Error('history_invalid', 'Célula incompatível em '.$path.'. Limite: 25 blocos por célula.');
                foreach ($children as $i => $child) {
                    $valid = $visit($child, (int)$nested+1, $path.'.'.($cell + 1).'.'.($i + 1));
                    if (is_wp_error($valid)) return $valid;
                }
            }
            return true;
        };
        try {
            foreach ($items as $i => $item) {
                $valid = $visit($item, false, (string)($i + 1));
                if (is_wp_error($valid)) return $valid;
            }
            foreach (array_keys($providers) as $id) {
                // Re-check exact wire precision rather than accepting a rounded PHP float.
                if (!$registry->validate_wire($id, '[]', $raw, '[]')) return new WP_Error('history_invalid', 'A precisão dos dados Pro do histórico foi rejeitada.');
            }
        } catch (\Throwable $error) { return new WP_Error('history_invalid', 'Não foi possível validar integralmente esta versão.'); }
        return $summary;
    }
}
