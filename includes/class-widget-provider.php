<?php
if (!defined('ABSPATH')) exit;

/** Shared discriminator: size is a generic Free style, never a provider marker. */
final class Sage_Builder_Widget_Provider {
    public static function is_pro_divider($item): bool {
        if (is_array($item)) return ($item['type'] ?? null) === 'divider'
            && (array_key_exists('accent', $item) || array_key_exists('label', $item));
        return $item instanceof stdClass && ($item->type ?? null) === 'divider'
            && (property_exists($item, 'accent') || property_exists($item, 'label'));
    }
}
