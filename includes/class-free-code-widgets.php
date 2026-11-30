<?php
/** Free code widgets: unique types keep companion Pro ownership unchanged. */
if (!defined('ABSPATH')) exit;
final class Sage_Free_Code_Widgets {
    public static function clean_html(string $html): string {
        if (current_user_can('unfiltered_html')) return $html;
        $allowed=wp_kses_allowed_html('post');
        // Interactive, script-free form controls; never allow event handlers or srcdoc.
        $common=['id'=>true,'class'=>true,'title'=>true,'aria-label'=>true];
        foreach ([
            'form'=>['action'=>true,'method'=>true],
            'input'=>['type'=>true,'name'=>true,'value'=>true,'checked'=>true,'disabled'=>true,'required'=>true,'placeholder'=>true,'min'=>true,'max'=>true,'step'=>true],
            'label'=>['for'=>true], 'details'=>['open'=>true], 'summary'=>[],
            'fieldset'=>['disabled'=>true], 'legend'=>[],
            'select'=>['name'=>true,'multiple'=>true,'required'=>true],
            'option'=>['value'=>true,'selected'=>true],
            'textarea'=>['name'=>true,'rows'=>true,'cols'=>true,'placeholder'=>true],
            'button'=>['type'=>true,'name'=>true,'value'=>true,'disabled'=>true]
        ] as $tag=>$attrs) $allowed[$tag]=array_merge($common,$attrs);
        // Drop style contents too, instead of displaying stripped CSS as text.
        $html=preg_replace('~<style\b[^>]*>.*?</style\s*>~is','',$html);
        return wp_kses($html,$allowed);
    }
    public static function document(string $html,string $css=''): string {
        $policy="default-src 'none'; img-src https: http: data:; media-src https: http:; style-src 'unsafe-inline'; font-src https: http: data:; script-src 'none'; object-src 'none'; base-uri 'none'; form-action https: http:";
        // A CSS closing tag must never escape the dedicated style element.
        $css=preg_replace('~</style~i','<\\/style',$css);
        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta http-equiv="Content-Security-Policy" content="'.esc_attr($policy).'"><style>html{overflow-wrap:anywhere}body{margin:8px}img,video,input,textarea,select{max-width:100%;box-sizing:border-box}</style><style>'.$css.'</style></head><body>'.$html.'</body></html>';
    }
    public static function frame(array $item): string {
        // Rendering must not depend on the visitor's editing capabilities.
        // The sandbox also protects against old/imported raw metadata.
        $html=is_string($item['value'] ?? null) ? $item['value'] : '';
        $css=is_string($item['htmlCss'] ?? null) ? $item['htmlCss'] : '';
        $height=min(2000,max(120,(int)($item['htmlHeight'] ?? 480)));
        return '<iframe class="sage-free-custom-html" title="'.esc_attr__('HTML personalizado','sageenglish-website-builder').'" sandbox="allow-forms" referrerpolicy="no-referrer" style="display:block;width:100%;max-width:100%;height:'.$height.'px;border:0" srcdoc="'.esc_attr(self::document($html,$css)).'"></iframe>';
    }
    public static function shortcode(string $code): string {
        // Registered WordPress callbacks are trusted plugin code, never PHP supplied by authors.
        // Guard recursive [sage_page] or third-party callbacks that render this page again.
        static $depth=0;
        if ($depth>=8) return '';
        ++$depth;
        try { return do_shortcode(wp_kses_post($code)); }
        finally { --$depth; }
    }
}
