<?php
if (!defined('ABSPATH')) exit;
/** Optional semantics, backwards compatible: existing heading defaults to h2. */
final class Sage_Gutenberg_Widget_Attrs {
    public static function clean(array $entry,array $raw): array {
        if(!in_array($entry['type'],['heading','text','button','image'],true))return $entry;
        if($entry['type']==='heading'&&isset($raw['headingLevel']))$entry['headingLevel']=is_numeric($raw['headingLevel'])?min(6,max(1,(int)$raw['headingLevel'])):2;
        foreach(['anchor'=>'/^[A-Za-z][A-Za-z0-9_-]{0,79}$/D','lang'=>'/^[A-Za-z]{2,8}(?:-[A-Za-z0-9]{1,8})*$/D','dir'=>'/^(?:ltr|rtl|auto)$/D'] as $key=>$pattern)if(is_string($raw[$key]??null)&&preg_match($pattern,$raw[$key]))$entry[$key]=$raw[$key];
        if($entry['type']==='button') {
            if(is_string($raw['ariaLabel']??null))$entry['ariaLabel']=sanitize_text_field(substr($raw['ariaLabel'],0,300));
            if(is_string($raw['linkRel']??null))$entry['linkRel']=implode(' ',array_intersect(preg_split('/\s+/',strtolower($raw['linkRel'])),['noopener','noreferrer','nofollow','sponsored','ugc']));
        }
        return $entry;
    }
    public static function html(array $item): string {
        $clean=self::clean(['type'=>$item['type']??''],$item);$html='';
        foreach(['anchor'=>'id','lang'=>'lang','dir'=>'dir','ariaLabel'=>'aria-label'] as $key=>$attr)if(!empty($clean[$key]))$html.=' '.$attr.'="'.esc_attr($clean[$key]).'"';
        return $html;
    }
    public static function button_rel(array $item): string {
        $clean=self::clean(['type'=>'button'],$item);$rels=preg_split('/\s+/',trim($clean['linkRel']??''),-1,PREG_SPLIT_NO_EMPTY);
        if(!empty($item['newTab']))$rels=array_merge($rels,['noopener','noreferrer']);
        return $rels?' rel="'.esc_attr(implode(' ',array_unique($rels))).'"':'';
    }
}
