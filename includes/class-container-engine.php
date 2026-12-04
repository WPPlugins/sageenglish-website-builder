<?php
if (!defined('ABSPATH')) exit;

/** Optional cell presentation. Content and provider authorization remain independent. */
final class Sage_Container_Engine {
    const LENGTHS = ['width','height','minWidth','maxWidth','minHeight','maxHeight','flexBasis','paddingTop','paddingRight','paddingBottom','paddingLeft','marginTop','marginRight','marginBottom','marginLeft'];
    public static function sanitize($cells, int $count) {
        if (!is_array($cells) || !array_is_list($cells) || count($cells) !== $count || $count > 12) return false;
        $out=[];
        foreach ($cells as $cell) {
            if ($cell instanceof stdClass) $cell=get_object_vars($cell);
            if (!is_array($cell) || array_diff(array_keys($cell), Sage_Responsive_Engine::DEVICES)) return false;
            $entry=[];
            foreach ($cell as $device=>$settings) {
                if ($settings instanceof stdClass) $settings=get_object_vars($settings);
                if (!is_array($settings) || count($settings)>32) return false;
                $clean=[];
                foreach ($settings as $key=>$value) {
                    if (in_array($key,self::LENGTHS,true)) {
                        $mapped=$key==='flexBasis'?'flexItemBasis':$key;
                        if (Sage_Responsive_Engine::sanitize(['desktop'=>[$mapped=>$value]])===false) return false;
                    } elseif (in_array($key,['columnSpan','rowSpan','columnStart','rowStart'],true)) {
                        if ($value!=='auto' && (!is_int($value)||$value<1||$value>12)) return false;
                    } elseif ($key==='order') {
                        if (!is_int($value)||abs($value)>1000) return false;
                    } elseif (in_array($key,['flexGrow','flexShrink'],true)) {
                        if ((!is_int($value)&&!is_float($value))||!is_finite((float)$value)||$value<0||$value>100) return false;
                    } elseif ($key==='alignSelf') {
                        if (!in_array($value,['auto','stretch','start','end','flex-start','flex-end','center','baseline'],true)) return false;
                    } elseif ($key==='justifySelf') {
                        if (!in_array($value,['auto','stretch','start','end','center'],true)) return false;
                    } else return false;
                    $clean[$key]=$value;
                }
                $entry[$device]=$clean ?: (object)[];
            }
            $out[]=$entry ?: (object)[];
        }
        return $out;
    }
    public static function declarations($settings): string {
        $css=[];
        foreach ($settings as $key=>$value) {
            if (in_array($key,['columnSpan','rowSpan'],true)) {
                $property=$key==='columnSpan'?'grid-column-end':'grid-row-end';
                $css[]=$property.':'.($value==='auto'?'auto':'span '.$value).'!important';
            } else {
                $property=['columnStart'=>'grid-column-start','rowStart'=>'grid-row-start'][$key]??strtolower(preg_replace('/[A-Z]/','-$0',$key));
                $css[]=$property.':'.$value.'!important';
            }
        }
        return implode(';',$css);
    }
    public static function render(array $item,string $html): string {
        if (!isset($item['sageCells']) || !is_array($item['columns']??null) || !in_array($item['type']??'', ['columns','grid'],true)) return $html;
        $cells=self::sanitize($item['sageCells'],count($item['columns']??[]));
        if ($cells===false) return $html;
        static $sequence=0; $id='sage-cell-scope-'.(++$sequence);$css='';
        $bp=$item['sageResponsive']['breakpoints']??['tablet'=>1024,'mobile'=>767];
        foreach (Sage_Responsive_Engine::DEVICES as $device) {
            $part='';
            foreach ($cells as $i=>$cell) {
                $cell=(array)$cell;$rules=self::declarations($cell[$device]??[]);
                if ($rules!=='') $part.=str_repeat('.'.$id,10).'>.sage-builder-column:nth-child('.($i+1).'){'.$rules.'}';
            }
            if ($part!=='') $css.=$device==='desktop'?$part:'@media(max-width:'.(int)$bp[$device].'px){'.$part.'}';
        }
        $html=preg_replace('/class="sage-builder-columns/', 'class="'.$id.' sage-builder-columns',$html,1);
        return ($css!==''?'<style>'.$css.'</style>':'').$html;
    }
}
