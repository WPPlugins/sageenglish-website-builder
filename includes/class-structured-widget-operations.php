<?php
if (!defined('ABSPATH')) { exit; }

final class Sage_Builder_Structured_Widget_Operations {
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    public static function project(string $original, string $incoming, $operations, string $type) {
        $extension = self::extension($type);
        $registry = Sage_Builder_Extension_Registry::instance();
        if (!$registry->has_saver($extension) || !is_string($operations) || strlen($operations) > 1048576) return false;
        $layout = json_decode($original);
        $submitted = json_decode($incoming);
        $commands = json_decode($operations);
        if (!is_array($layout) || !is_array($submitted) || !is_array($commands)
            || !$commands || count($commands) > 150) return false;

        // Refuse numbers PHP cannot decode without losing precision in opaque widgets.
        if (wp_json_encode(json_decode($original, false, 512, JSON_BIGINT_AS_STRING), self::JSON_FLAGS)
            !== wp_json_encode($layout, self::JSON_FLAGS)) return false;

        // Addresses are relative to the verified revision, never to intermediate edits.
        $groups = [];
        foreach ($commands as $command) {
            if (!$command instanceof stdClass || !is_array($command->path ?? null)) return false;
            $action = $command->action ?? null;
            $path = $command->path;
            if (!in_array($action, ['insert', 'edit', 'duplicate', 'delete'], true)
                || count(get_object_vars($command)) !== (in_array($action, ['insert', 'edit'], true) ? 3 : 2)) return false;
            $insert = $action === 'insert';
            if (!in_array(count($path), $insert ? [0, 2] : [1, 3], true)) return false;
            foreach ($path as $part) if (!is_int($part) || $part < 0) return false;
            $index = $insert ? null : array_pop($path);
            if (!self::destination_exists($layout, $path)) return false;
            $key = implode(':', $path);
            $groups[$key]['path'] = $path;
            $groups[$key]['commands'][] = [$action, $index, $command->item ?? null];
        }

        // Apply cells first so root deletions and copies cannot shift their original paths.
        foreach ($groups as $key => $group) {
            if ($key === '') continue;
            [$container, $cell] = $group['path'];
            $blocks = self::apply($layout[$container]->columns[$cell], $group['commands'], 25, $registry, $type);
            if ($blocks === false) return false;
            $layout[$container]->columns[$cell] = $blocks;
        }
        if (isset($groups[''])) {
            $layout = self::apply($layout, $groups['']['commands'], 150, $registry, $type);
            if ($layout === false) return false;
        }
        $encoded = wp_json_encode($layout, self::JSON_FLAGS);
        if (!is_string($encoded) || strlen($encoded) > 1048576 || $encoded !== wp_json_encode($submitted, self::JSON_FLAGS)) return false;
        return $encoded;
    }

    /**
     * Conservative fallback for a new Pro widget appended to an already saved layout.
     * Existing blocks must be identical in JSON meaning; no edit, move or deletion.
     * Every inserted item requires an explicit server-validated operation.
     * The caller must still enforce the original layout revision/hash atomically.
     */
    public static function project_verified_append(string $original, string $incoming, $operations, string $type) {
        if (!is_string($operations) || strlen($operations) > 1048576) return false;
        $before = json_decode($original, false, 512, JSON_BIGINT_AS_STRING);
        $after = json_decode($incoming, false, 512, JSON_BIGINT_AS_STRING);
        $commands = json_decode($operations, false, 512, JSON_BIGINT_AS_STRING);
        if (!is_array($before) || !$before || !is_array($after) || !is_array($commands)
            || !$commands || count($commands) > 150 || count($after) > 150
            || count($after) !== count($before) + count($commands)) return false;
        $registry = Sage_Builder_Extension_Registry::instance();
        $extension = self::extension($type);
        if (!$registry->has_saver($extension)) return false;
        // Normalize only insignificant numeric JSON distinctions (e.g. 49 vs 49.0).
        // All text, properties, object structure, ordering and previous blocks must match.
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        foreach ($before as $i => $prior) {
            if (wp_json_encode($prior, $flags) !== wp_json_encode($after[$i], $flags)) return false;
        }
        foreach ($commands as $i => $command) {
            if (!$command instanceof stdClass || count(get_object_vars($command)) !== 3
                || ($command->action ?? null) !== 'insert' || ($command->path ?? null) !== []
                || !($command->item ?? null) instanceof stdClass
                || ($command->item->type ?? null) !== $type
                || $registry->validate_edit($extension, $command->item, null) !== true
                || wp_json_encode($command->item, $flags) !== wp_json_encode($after[count($before) + $i], $flags)) return false;
        }
        $encoded = wp_json_encode($after, $flags);
        return is_string($encoded) && strlen($encoded) <= 1048576 ? $encoded : false;
    }

    private static function destination_exists(array $layout, array $path): bool {
        if (!$path) return true;
        [$container, $cell] = $path;
        $parent = $layout[$container] ?? null;
        if (!in_array($parent->type ?? null, ['columns', 'grid'], true) || !is_array($parent->columns[$cell] ?? null)) return false;
        if ($parent->type === 'columns') return true;
        $capacity = min(4, max(2, (int)($parent->gridCols ?? 2))) * min(3, max(1, (int)($parent->gridRows ?? 2)));
        return $cell < $capacity;
    }

    private static function extension(string $type): string {
        return match ($type) {
            'navmenu' => 'sage-pro/menu',
            'pro-gallery' => 'sage-pro/gallery',
            default => 'sage-pro/'.$type,
        };
    }

    private static function apply(array $original, array $commands, int $limit, Sage_Builder_Extension_Registry $registry, string $type) {
        $extension = self::extension($type);
        $changes = [];
        $copies = [];
        $inserted = [];
        foreach ($commands as [$action, $index, $item]) {
            if ($action === 'insert') {
                if ($registry->validate_edit($extension, $item, null) !== true) return false;
                $inserted[] = $item;
                continue;
            }
            $previous = $original[$index] ?? null;
            if (($previous->type ?? null) !== $type
                || $registry->validate_edit($extension, $previous, $previous) !== true) return false;
            if ($action === 'duplicate') {
                $copies[$index][] = $previous;
                continue;
            }
            if (array_key_exists($index, $changes)) return false;
            if ($action === 'edit' && $registry->validate_edit($extension, $item, $previous) !== true) return false;
            $changes[$index] = $action === 'delete' ? null : $item;
        }
        $result = [];
        foreach ($original as $index => $item) {
            $next = array_key_exists($index, $changes) ? $changes[$index] : $item;
            if ($next !== null) $result[] = $next;
            foreach ($copies[$index] ?? [] as $copy) $result[] = $copy;
        }
        $result = array_merge($result, $inserted);
        return count($result) <= $limit ? $result : false;
    }
}
