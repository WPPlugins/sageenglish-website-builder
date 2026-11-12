<?php
if (!defined('ABSPATH')) { exit; }

require_once __DIR__.'/class-structured-widget-operations.php';

final class Sage_Builder_Accordion_Operations {
    public static function project(string $original, string $incoming, $operations) {
        return Sage_Builder_Structured_Widget_Operations::project($original, $incoming, $operations, 'accordion');
    }
}
