<?php
/** Optional Free card-style drawer. Built-in vector paths are original project assets. */
if (!defined('ABSPATH')) exit;

final class Sage_Free_Drawer_Cards {
    public static function icons() {
        return [
            'none' => '',
            'seedling' => 'M12 21V11M12 15C5 15 3 10 3 5c6 0 9 3 9 8M12 11c0-6 4-9 9-9 0 6-3 10-9 10',
            'book' => 'M12 6C8 3 4 3 2 4v15c4-1 7 0 10 2 3-2 6-3 10-2V4c-2-1-6-1-10 2zm0 0v15',
            'laptop' => 'M4 3h16v14H4zM2 21h20l-2-4H4z',
            'chart' => 'M3 21V16h3v5M10 21V9h3v12M17 21V3h3v18',
            'layers' => 'M2 7l10-5 10 5-10 5zM2 12l10 5 10-5M2 17l10 5 10-5',
            'medal' => 'M7 15l-2 7 7-3 7 3-2-7M12 2l3 2 4 1 1 4-1 4-4 2-3 2-3-2-4-2-1-4 1-4 4-1z',
            'trophy' => 'M7 2h10v7c0 4-2 6-5 6s-5-2-5-6zM7 4H2v4c0 3 2 4 6 4M17 4h5v4c0 3-2 4-6 4M12 15v6M7 22h10',
            'crown' => 'M2 5l5 5 5-8 5 8 5-5-3 15H5zM5 23h14',
            'home' => 'M2 11L12 2l10 9M5 10v12h14V10M9 22v-8h6v8',
            'star' => 'M12 2l3 6 7 1-5 5 1 8-6-4-6 4 1-8-5-5 7-1z',
            'arrow' => 'M3 12h18M14 5l7 7-7 7',
        ];
    }

    private static function text($item, $key, $default = '', $limit = 200) {
        $value = $item[$key] ?? $default;
        return is_scalar($value) ? sanitize_text_field(substr((string) $value, 0, $limit)) : $default;
    }

    private static function image($value) {
        if (!is_string($value) || strlen($value) > 2000 || preg_match('/[\\\\\x00-\x20\x7f]/', $value)) return '';
        if (!preg_match('~^https?://~i', $value)) return '';
        return esc_url_raw($value, ['http','https']);
    }

    public static function clean($entry, $item) {
        $entry['sidebarDesign'] = ($item['sidebarDesign'] ?? '') === 'cards' ? 'cards' : 'classic';
        $entry['sidebarSubtitle'] = self::text($item, 'sidebarSubtitle', '', 300);
        $icons = self::icons();
        $entry['sidebarHeaderIcon'] = array_key_exists(self::text($item, 'sidebarHeaderIcon', 'book', 30), $icons) ? self::text($item, 'sidebarHeaderIcon', 'book', 30) : 'book';
        foreach (['sidebarHeaderImage','sidebarLogoImage','sidebarFooterImage'] as $key) $entry[$key] = self::image($item[$key] ?? '');
        $raw_icons = $item['sidebarIcons'] ?? '';
        $raw_icons = is_string($raw_icons) ? substr($raw_icons,0,1000) : '';
        $entry['sidebarIcons'] = implode("\n", array_map(static function ($key) use ($icons) {
            $key = trim($key);
            return array_key_exists($key, $icons) ? $key : 'none';
        }, array_slice(preg_split('/\r\n|\r|\n/', $raw_icons),0,20)));
        // An absent icon list uses the built-in sequence. Explicit 'none' remains empty.
        if ($raw_icons === '') $entry['sidebarIcons'] = '';
        foreach (['sidebarOverlayOpacity'=>[65,0,100], 'sidebarCardRadius'=>[18,0,50], 'sidebarCardPadding'=>[18,8,40], 'sidebarCardGap'=>[12,0,40], 'sidebarHeaderPadding'=>[28,12,80], 'sidebarFooterHeight'=>[110,0,280]] as $key=>$range) {
            $value = $item[$key] ?? $range[0];
            $entry[$key] = min($range[2],max($range[1],is_numeric($value)?(int)$value:$range[0]));
        }
        foreach (self::palette() as $key=>$config) $entry[$key] = sanitize_hex_color(self::text($item,$key,'',20)) ?: $config[1];
        $shadow = self::text($item,'sidebarCardShadow','soft',20);
        $entry['sidebarCardShadow'] = in_array($shadow,['none','soft','medium'],true) ? $shadow : 'soft';
        // Card mode permits a wider drawer; classic widths retain their original limits.
        if ($entry['sidebarDesign'] === 'cards') {
            foreach (['sidebarBg'=>'#edf2f7','sidebarTitleColor'=>'#ffffff','sidebarTextColor'=>'#dbeafe','sidebarLinkColor'=>'#132235','sidebarLinkHover'=>'#2563eb'] as $key=>$default) {
                $alias = $key === 'sidebarBg' ? 'background' : (in_array($key,['sidebarTitleColor','sidebarTextColor'],true) ? 'color' : '');
                if (!isset($item[$key]) && ($alias === '' || !isset($item[$alias]))) $entry[$key] = $default;
            }
            $width = $item['sidebarWidth'] ?? 380;
            $entry['sidebarWidth'] = min(640,max(220,is_numeric($width)?(int)$width:380));
        }
        return $entry;
    }

    public static function palette() {
        return [
            'sidebarOverlayColor'=>['--sage-card-overlay','#102338'],
            'sidebarSubtitleColor'=>['--sage-card-subtitle','#dbeafe'],
            'sidebarDividerColor'=>['--sage-card-divider','#a8c6e8'],
            'sidebarCardBg'=>['--sage-card-bg','#ffffff'],
            'sidebarCardAccent'=>['--sage-card-accent','#0ea5e9'],
            'sidebarIconColor'=>['--sage-card-icon','#4386b5'],
            'sidebarArrowColor'=>['--sage-card-arrow','#64748b'],
            'sidebarCardHoverBg'=>['--sage-card-hover-bg','#eff6ff'],
            'sidebarFooterColor'=>['--sage-card-footer','#244b73'],
        ];
    }

    private static function icon($name, $class = '') {
        $icons = self::icons();
        if (!isset($icons[$name]) || $icons[$name] === '') return '';
        // Only literal paths from the allowlist above; no user SVG/HTML is accepted.
        return '<svg class="sage-drawer-svg ' . esc_attr($class) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="' . esc_attr($icons[$name]) . '"></path></svg>';
    }

    public static function item_icon($item, $index) {
        $default = ['seedling','book','laptop','chart','layers','medal','trophy','crown'];
        $icons = $item['sidebarIcons'] === '' ? [] : explode("\n", $item['sidebarIcons']);
        return $icons[$index] ?? ($default[$index] ?? 'book');
    }

    public static function markup($item) {
        // Caller has already sanitized every field through the shared drawer cleaner.
        $styles = ['--sage-drawer-width:'.$item['sidebarWidth'].'px'];
        $base = ['sidebarBg'=>'--sage-sb-bg','sidebarTitleColor'=>'--sage-sb-title','sidebarTextColor'=>'--sage-sb-text','sidebarLinkColor'=>'--sage-sb-link','sidebarLinkHover'=>'--sage-sb-hover','sidebarBorderColor'=>'--sage-sb-border','sidebarButtonBg'=>'--sage-drawer-button-bg','sidebarButtonText'=>'--sage-drawer-button-text'];
        foreach($base as $key=>$css)$styles[]=$css.':'.$item[$key];
        foreach(self::palette() as $key=>$config)$styles[]=$config[0].':'.$item[$key];
        foreach(['sidebarCardRadius'=>'--sage-card-radius','sidebarCardPadding'=>'--sage-card-padding','sidebarCardGap'=>'--sage-card-gap','sidebarHeaderPadding'=>'--sage-card-header-padding','sidebarFooterHeight'=>'--sage-card-footer-height'] as $key=>$css)$styles[]=$css.':'.$item[$key].'px';
        $styles[]='--sage-card-overlay-opacity:'.($item['sidebarOverlayOpacity']/100);
        $shadows=['none'=>'none','soft'=>'0 5px 20px rgba(15,35,58,.08)','medium'=>'0 8px 28px rgba(15,35,58,.18)'];
        $styles[]='--sage-card-shadow:'.$shadows[$item['sidebarCardShadow']];
        $title=$item['sidebarTitle']?:'Menu lateral'; $button=$item['sidebarButton']?:'Abrir menu';
        $id=wp_unique_id('sage-drawer-');
        $image=$item['sidebarHeaderImage']!==''?'<img class="sage-drawer-hero-image" src="'.esc_url($item['sidebarHeaderImage']).'" alt="" aria-hidden="true">':'';
        $logo=$item['sidebarLogoImage']!==''?'<img class="sage-drawer-hero-logo" src="'.esc_url($item['sidebarLogoImage']).'" alt="" aria-hidden="true">':self::icon($item['sidebarHeaderIcon'],'sage-drawer-hero-symbol');
        $links='';
        foreach(array_slice(preg_split('/\r\n|\r|\n/',$item['sidebarLinks']),0,20) as $index=>$line){
            $parts=explode('|',$line,2); if(count($parts)!==2)continue;
            $label=trim($parts[0]); $url=trim($parts[1]);
            if($label===''||preg_match('/[\\\\\x00-\x20\x7f]/',$url)||!preg_match('~^(https?://|/(?!/)|#)~i',$url))continue;
            $url=esc_url($url,['http','https']); if($url==='')continue;
            $links.='<a class="sage-drawer-card" href="'.$url.'"><span class="sage-drawer-card-icon">'.self::icon(self::item_icon($item,$index)).'</span><span class="sage-drawer-card-label">'.esc_html($label).'</span><span class="sage-drawer-card-arrow" aria-hidden="true">›</span></a>';
        }
        $wave='<svg class="sage-drawer-wave" viewBox="0 0 400 70" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path fill="currentColor" opacity=".55" d="M0 42C120 90 270-20 400 16V70H0Z"></path><path fill="currentColor" d="M0 58C160 100 255 2 400 35V70H0Z"></path></svg>';
        $footer=$item['sidebarFooterImage']!==''?'<img class="sage-drawer-footer-image" src="'.esc_url($item['sidebarFooterImage']).'" alt="" aria-hidden="true" loading="lazy">':$wave;
        return '<div class="sage-drawer-widget sage-drawer-cards sage-drawer-'.esc_attr($item['sidebarSide']).'" style="'.esc_attr(implode(';',$styles)).'">'.
            '<button type="button" class="sage-drawer-trigger" aria-controls="'.esc_attr($id).'" aria-haspopup="dialog" aria-expanded="false" aria-label="'.esc_attr($button).'" data-label-open="'.esc_attr($button).'" data-label-close="Fechar menu"><span aria-hidden="true">☰</span></button><div class="sage-drawer-overlay" hidden></div>'.
            '<aside id="'.esc_attr($id).'" class="sage-drawer-panel" role="dialog" aria-modal="true" aria-label="'.esc_attr($title).'" aria-hidden="true" tabindex="-1" inert>'.
            '<header class="sage-drawer-hero">'.$image.'<span class="sage-drawer-hero-overlay" aria-hidden="true"></span><button type="button" class="sage-drawer-close" aria-label="Fechar menu"><span aria-hidden="true">×</span></button><div class="sage-drawer-hero-content">'.$logo.'<h3>'.esc_html($title).'</h3>'.
            ($item['sidebarSubtitle']!==''?'<p class="sage-drawer-subtitle">'.esc_html($item['sidebarSubtitle']).'</p>':'').'<div class="sage-drawer-divider" aria-hidden="true"><span></span>'.self::icon('book').'<span></span></div>'.
            ($item['sidebarText']!==''?'<p class="sage-drawer-description">'.nl2br(esc_html($item['sidebarText'])).'</p>':'').'</div>'.$wave.'</header>'.
            '<nav class="sage-drawer-card-list" aria-label="Links da barra lateral">'.$links.'</nav><div class="sage-drawer-card-footer" aria-hidden="true">'.$footer.'</div></aside></div>';
    }
}
