<?php
if (!defined('ABSPATH')) exit;

/** One validated candidate, one atomic storage commit. Paths refer to the saved revision. */
final class Sage_Builder_Mixed_Layout_Projector {
    private const FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    private static function same($a, $b): bool {
        return wp_json_encode($a, self::FLAGS) === wp_json_encode($b, self::FLAGS);
    }

    private static function entries(array $layout): array {
        $result = [];
        $walk = function ($items, $prefix, $depth) use (&$walk, &$result) {
            if ($depth > 8 || !is_array($items)) return;
            foreach ($items as $i => $item) {
                $path = array_merge($prefix, [$i]);
                $result[json_encode($path)] = $item;
                if (in_array($item->type ?? null, ['columns','grid'], true) && is_array($item->columns ?? null)) {
                    foreach ($item->columns as $cell => $children) $walk($children, array_merge($path, [$cell]), $depth+1);
                }
            }
        };
        $walk($layout, [], 0);
        return $result;
    }

    private static function extension(string $type): string {
        return 'sage-pro/'.(['navmenu'=>'menu','pro-gallery'=>'gallery'][$type] ?? $type);
    }

    private static function pro($item, $previous, $registry): bool {
        $id = self::extension($item->type);
        if (!$registry->has_saver($id)) return false;
        if ($item->type === 'pricing') {
            $base = $previous === null ? ['type'=>'pricing','name'=>'','price'=>'','currency'=>'',
                'period'=>'','description'=>'','features'=>'','buttonText'=>'','url'=>'','highlight'=>false]
                : json_decode(wp_json_encode($previous), true);
            return $registry->validate_edit($id, json_decode(wp_json_encode($item), true), $base) === true;
        }
        return $registry->validate_edit($id, $item, $previous) === true;
    }

    /** $clean_free validates and sanitizes ONE Free block (containers have empty cells). */
    public static function project(string $original, string $incoming, string $wire, array $free_types, callable $clean_free) {
        if (strlen($original) > 1048576 || strlen($incoming) > 1048576 || strlen($wire) > 1048576) return false;
        $before = json_decode($original, false, 512, JSON_BIGINT_AS_STRING);
        $after = json_decode($incoming, false, 512, JSON_BIGINT_AS_STRING);
        // Refuse an integer that PHP would otherwise silently turn into an opaque string.
        if (!self::same(json_decode($original), $before) || !self::same(json_decode($incoming), $after)) return false;
        $envelope = json_decode($wire);
        if (!is_array($before) || !is_array($after) || count($after) > 150
            || !$envelope instanceof stdClass || array_keys(get_object_vars($envelope)) !== ['version','entries']
            || $envelope->version !== 1 || !is_array($envelope->entries)) return false;
        $old = self::entries($before);
        $new = self::entries($after);
        if (count($envelope->entries) !== count($new) || count($new) > 4650) return false;
        $sources = [];
        foreach ($envelope->entries as $entry) {
            if (!$entry instanceof stdClass || array_keys(get_object_vars($entry)) !== ['path','source']
                || !is_array($entry->path) || (count($entry->path) < 1 || count($entry->path) > 17 || count($entry->path) % 2 !== 1)) return false;
            foreach ($entry->path as $part) if (!is_int($part) || $part < 0) return false;
            $key = json_encode($entry->path);
            if (!isset($new[$key]) || array_key_exists($key, $sources)) return false;
            if ($entry->source !== null) {
                if (!is_array($entry->source) || (count($entry->source) < 1 || count($entry->source) > 17 || count($entry->source) % 2 !== 1)) return false;
                foreach ($entry->source as $part) if (!is_int($part) || $part < 0) return false;
                if (!isset($old[json_encode($entry->source)])) return false;
            }
            $sources[$key] = $entry->source;
        }
        $registry = Sage_Builder_Extension_Registry::instance();
        $used = [];
        $visit = function ($item, array $path) use (&$visit, &$used, $old, $sources, $free_types, $clean_free, $registry) {
            if (!$item instanceof stdClass || !is_string($item->type ?? null)) return false;
            $source = $sources[json_encode($path)];
            $source_key = $source === null ? null : json_encode($source);
            $previous = $source_key === null ? null : $old[$source_key];
            if ($previous !== null && $previous->type !== $item->type) return false;
            if ($previous !== null && $item->type === 'divider'
                && Sage_Builder_Widget_Provider::is_pro_divider($previous) !== Sage_Builder_Widget_Provider::is_pro_divider($item)) return false;
            $copy = $source_key !== null && isset($used[$source_key]);
            if ($source_key !== null) $used[$source_key] = true;
            // Free and Pro dividers share a historical type. Pro fields must never enter the Free cleaner.
            $pro_divider = Sage_Builder_Widget_Provider::is_pro_divider($item);
            $free = in_array($item->type, $free_types, true) && !$pro_divider;
            $container = in_array($item->type, ['columns','grid'], true);
            if (!$container && $previous !== null && !$copy && self::same($item, $previous)) return $previous;
            if (!$free) return self::pro($item, $previous, $registry) ? $item : false;
            $array = json_decode(wp_json_encode($item), true);
            if ($container) {
                if (count($path) >= 17 || !is_array($item->columns ?? null)
                    || count($item->columns) < 1 || count($item->columns) > ($item->type === 'grid' ? 12 : 6)) return false;
                $array['columns'] = array_fill(0, count($item->columns), []);
            }
            $clean = $clean_free($array, intdiv(count($path)-1, 2));
            if (!is_array($clean)) return false;
            if ($item->type === 'divider' && $previous !== null) {
                foreach (['id','widgetId','widget_id','blockId','clientId','uuid'] as $identity) {
                    if (!property_exists($previous, $identity)) continue;
                    if (!property_exists($item, $identity) || !self::same($item->$identity, $previous->$identity)) return false;
                    $clean[$identity] = $previous->$identity;
                }
            }
            if ($container) {
                if (count($clean['columns']) !== count($item->columns)) return false;
                foreach ($item->columns as $cell => $children) {
                    if (!is_array($children) || count($children) > 25) return false;
                    $next = [];
                    foreach ($children as $j => $child) {
                        $validated = $visit($child, array_merge($path, [$cell,$j]));
                        if ($validated === false) return false;
                        $next[] = $validated;
                    }
                    $clean['columns'][$cell] = $next;
                }
                // Preserve all existing container settings when only its children changed.
                if ($previous !== null && !$copy) {
                    $a = clone $item; $b = clone $previous;
                    unset($a->columns, $b->columns);
                    if (self::same($a, $b)) {
                        $shell = clone $previous;
                        $shell->columns = $clean['columns'];
                        return $shell;
                    }
                }
            }
            return json_decode(wp_json_encode($clean));
        };
        $result = [];
        foreach ($after as $i => $item) {
            $validated = $visit($item, [$i]);
            if ($validated === false) return false;
            $result[] = $validated;
        }
        // Opaque legacy content can survive unchanged; removing it requires an available validator.
        foreach ($old as $key => $item) {
            if (isset($used[$key]) || (in_array($item->type, $free_types, true) && !Sage_Builder_Widget_Provider::is_pro_divider($item))) continue;
            if (!self::pro($item, $item, $registry)) return false;
        }
        // Retain lexical-number protection (not just decoded float checks) for providers such as Counter.
        foreach ($registry->all() as $definition) {
            if (!$registry->validate_wire($definition['id'], $original, $incoming, '[]')) return false;
        }
        $encoded = wp_json_encode($result, self::FLAGS);
        return is_string($encoded) && strlen($encoded) <= 1048576 ? $encoded : false;
    }
}
