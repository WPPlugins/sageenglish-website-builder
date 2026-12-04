<?php
if (!defined('ABSPATH')) exit;

/** Optional presentation metadata. Never changes a provider's content schema. */
final class Sage_Responsive_Engine {
    const DEVICES = ['desktop','tablet','mobile'];
    const LENGTHS = ['gridCellRadius','gridCellBorderWidth','flexColumnRadius','flexColumnBorderWidth','contentFlexPaddingTop','contentFlexPaddingRight','contentFlexPaddingBottom','contentFlexPaddingLeft','gridTrackRowSize','gridTrackColumnSize','gridCellWidth','gridCellHeight','flexColumnWidth','flexColumnHeight','contentFlexWidth','contentFlexHeight','gridCellPaddingTop','gridCellPaddingRight','gridCellPaddingBottom','gridCellPaddingLeft','gridCellMaxHeight','gridCellMinWidth','gridCellMaxWidth','flexColumnMinWidth','flexColumnMaxWidth','flexColumnMinHeight','flexColumnMaxHeight','flexColumnBasis','contentFlexMaxHeight','contentFlexMinWidth','contentFlexMaxWidth','gridCellPadding','gridCellMinHeight','contentFlexMinHeight','outerFlexColumnGap','outerFlexRowGap','contentFlexColumnGap','contentFlexRowGap','width','height','minWidth','maxWidth','minHeight','maxHeight','marginTop','marginRight','marginBottom','marginLeft','paddingTop','paddingRight','paddingBottom','paddingLeft','fontSize','letterSpacing','gap','contentFlexBasis','flexItemBasis','gridRowGap','gridColumnGap'];
    public static function sanitize($input) {
        if ($input instanceof stdClass) $input = get_object_vars($input);
        if (!is_array($input) || count($input)>5) return false;
        $out=[];
        foreach ($input as $key=>$value) {
            if ($value instanceof stdClass) $value=get_object_vars($value);
            if ($key==='breakpoints') {
                if (!is_array($value) || array_diff(array_keys($value), ['tablet','mobile'])) return false;
                $tablet=$value['tablet']??1024; $mobile=$value['mobile']??767;
                if (!is_int($tablet)||!is_int($mobile)||$mobile<320||$tablet>2400||$tablet<481||$mobile>=$tablet) return false;
                $out[$key]=['tablet'=>$tablet,'mobile'=>$mobile]; continue;
            }
            if (!in_array($key,self::DEVICES,true)||!is_array($value)||count($value)>192) return false;
            $clean=[];
            foreach ($value as $name=>$v) {
                if (in_array($name,self::LENGTHS,true)) {
                    if (!is_string($v)||strlen($v)>24) return false;
                    $negative=str_starts_with($name,'margin')||$name==='letterSpacing';
                    if ($v==='auto' && in_array($name,['width','height','minWidth','maxWidth','minHeight','maxHeight','marginTop','marginRight','marginBottom','marginLeft','contentFlexBasis','flexItemBasis','flexColumnBasis'],true)) { $clean[$name]=$v; continue; }
                    if (!preg_match('/^(-?(?:\d+(?:\.\d+)?|\.\d+))(px|%|em|rem|vw|vh)$/D',$v,$m)||abs((float)$m[1])>4096||(!$negative&&(float)$m[1]<0)) return false;
                } elseif (in_array($name,['contentFlexGrow','contentFlexShrink','flexItemGrow','flexItemShrink','flexColumnGrow','flexColumnShrink'],true)) {
                    if ((!is_int($v)&&!is_float($v))||!is_finite((float)$v)||$v<0||$v>100) return false;
                } elseif ($name==='flexItemAlign') { if (!in_array($v,['auto','stretch','flex-start','center','flex-end','baseline'],true)) return false;
                } elseif ($name==='lineHeight') {
                    if ((!is_int($v)&&!is_float($v))||!is_finite((float)$v)||$v<0.5||$v>5) return false;
                } elseif ($name==='fontWeight') {
                    if (!in_array($v,['normal','bold','100','200','300','400','500','600','700','800','900'],true)) return false;
                } elseif ($name==='fontFamily') {
                    if (!in_array($v,['inherit','Arial, sans-serif','Georgia, serif','Verdana, sans-serif','system-ui, sans-serif'],true)) return false;
                } elseif ($name==='fontStyle') {
                    if (!in_array($v,['normal','italic'],true)) return false;
                } elseif ($name==='order') {
                    if (!is_int($v)||abs($v)>1000) return false;
                } elseif ($name==='columns') {
                    if (!is_int($v)||$v<1||$v>12) return false;
                } elseif ($name==='hidden') { if (!is_bool($v)) return false;
                } elseif ($name==='textAlign') { if (!in_array($v,['left','center','right','justify'],true)) return false;
                } elseif ($name==='alignItems') { if (!in_array($v,['start','center','end','stretch'],true)) return false;
                } elseif (in_array($name,['flexDirection','contentFlexDirection'],true)) { if (!in_array($v,['row','column','row-reverse','column-reverse'],true)) return false;
                } elseif (in_array($name,['flexWrap','contentFlexWrap'],true)) { if (!in_array($v,['nowrap','wrap','wrap-reverse'],true)) return false;
                } elseif (in_array($name,['justifyContent','contentFlexJustify'],true)) { if (!in_array($v,['flex-start','center','flex-end','space-between','space-around','space-evenly'],true)) return false;
                } elseif ($name==='contentFlexAlign') { if (!in_array($v,['stretch','flex-start','center','flex-end'],true)) return false;
                } elseif ($name==='gridJustifyItems') { if (!in_array($v,['start','center','end','stretch'],true)) return false;
                } elseif ($name==='gridAutoFlow') { if (!in_array($v,['row','column','row dense','column dense'],true)) return false;
                } elseif ($name==='gridAlignContent') { if (!in_array($v,['start','center','end','stretch','space-between','space-around','space-evenly'],true)) return false;
                } elseif ($name==='gridJustifyContent') { if (!in_array($v,['start','center','end','stretch','space-between','space-around','space-evenly'],true)) return false;
                } elseif ($name==='flexAlignContent') { if (!in_array($v,['stretch','flex-start','center','flex-end','space-between','space-around','space-evenly'],true)) return false;
                } elseif ($name==='contentFlexAlignContent') { if (!in_array($v,['stretch','flex-start','center','flex-end','space-between','space-around','space-evenly'],true)) return false;
                } elseif ($name==='gridAutoRows') { if (!in_array($v,['auto','min-content','max-content','1fr','minmax(0,1fr)'],true)) return false;
                } elseif ($name==='gridAutoColumns') { if (!in_array($v,['auto','min-content','max-content','1fr','minmax(0,1fr)'],true)) return false;
                } elseif ($name==='gridRows') { if (!is_int($v)||$v<1||$v>12) return false;
                } elseif ($name==='gridAlignItems') { if (!in_array($v,['start','center','end','stretch','baseline'],true)) return false;
                } elseif ($name==='outerFlexAlign') { if (!in_array($v,['stretch','flex-start','center','flex-end','baseline'],true)) return false;
                } elseif ($name==='gridCellAlignSelf') { if (!in_array($v,['auto','start','end','center','stretch','baseline'],true)) return false;
                } elseif ($name==='gridCellJustifySelf') { if (!in_array($v,['auto','start','end','center','stretch'],true)) return false;
                } elseif ($name==='gridCellOverflow') { if (!in_array($v,['visible','hidden','auto','clip'],true)) return false;
                } elseif ($name==='flexColumnAlignSelf') { if (!in_array($v,['auto','stretch','flex-start','center','flex-end','baseline'],true)) return false;
                } elseif ($name==='flexColumnOverflow') { if (!in_array($v,['visible','hidden','auto','clip'],true)) return false;
                } elseif ($name==='contentFlexOverflow') { if (!in_array($v,['visible','hidden','auto','clip'],true)) return false;
                } elseif ($name==='gridOverflow') { if (!in_array($v,['visible','hidden','auto','clip'],true)) return false;
                } elseif ($name==='outerFlexOverflow') { if (!in_array($v,['visible','hidden','auto','clip'],true)) return false;
                } elseif ($name==='gridCellBorderStyle') { if (!in_array($v,['none', 'solid', 'dashed', 'dotted', 'double'],true)) return false;
                } elseif ($name==='gridCellBoxSizing') { if (!in_array($v,['border-box', 'content-box'],true)) return false;
                } elseif ($name==='gridCellOverflowX') { if (!in_array($v,['visible', 'hidden', 'auto', 'scroll', 'clip'],true)) return false;
                } elseif ($name==='gridCellOverflowY') { if (!in_array($v,['visible', 'hidden', 'auto', 'scroll', 'clip'],true)) return false;
                } elseif ($name==='gridCellWordBreak') { if (!in_array($v,['normal', 'break-all', 'keep-all'],true)) return false;
                } elseif ($name==='gridCellOverflowWrap') { if (!in_array($v,['normal', 'break-word', 'anywhere'],true)) return false;
                } elseif ($name==='flexColumnBorderStyle') { if (!in_array($v,['none', 'solid', 'dashed', 'dotted', 'double'],true)) return false;
                } elseif ($name==='flexColumnBoxSizing') { if (!in_array($v,['border-box', 'content-box'],true)) return false;
                } elseif ($name==='flexColumnOverflowX') { if (!in_array($v,['visible', 'hidden', 'auto', 'scroll', 'clip'],true)) return false;
                } elseif ($name==='flexColumnOverflowY') { if (!in_array($v,['visible', 'hidden', 'auto', 'scroll', 'clip'],true)) return false;
                } elseif ($name==='flexColumnWordBreak') { if (!in_array($v,['normal', 'break-all', 'keep-all'],true)) return false;
                } elseif ($name==='flexColumnOverflowWrap') { if (!in_array($v,['normal', 'break-word', 'anywhere'],true)) return false;
                } elseif ($name==='contentFlexBoxSizing') { if (!in_array($v,['border-box', 'content-box'],true)) return false;
                } elseif ($name==='contentFlexOverflowX') { if (!in_array($v,['visible', 'hidden', 'auto', 'scroll', 'clip'],true)) return false;
                } elseif ($name==='contentFlexOverflowY') { if (!in_array($v,['visible', 'hidden', 'auto', 'scroll', 'clip'],true)) return false;
                } elseif ($name==='contentFlexWordBreak') { if (!in_array($v,['normal', 'break-all', 'keep-all'],true)) return false;
                } elseif ($name==='contentFlexOverflowWrap') { if (!in_array($v,['normal', 'break-word', 'anywhere'],true)) return false;
                } elseif ($name==='gridCellBackgroundColor') { if (!is_string($v)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$v)) return false;
                } elseif ($name==='gridCellBorderColor') { if (!is_string($v)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$v)) return false;
                } elseif ($name==='gridCellTextColor') { if (!is_string($v)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$v)) return false;
                } elseif ($name==='gridCellTextAlign') { if (!in_array($v,['start', 'end', 'left', 'right', 'center', 'justify'],true)) return false;
                } elseif ($name==='gridCellWhiteSpace') { if (!in_array($v,['normal', 'nowrap', 'pre', 'pre-wrap', 'pre-line', 'break-spaces'],true)) return false;
                } elseif ($name==='gridCellTextTransform') { if (!in_array($v,['none', 'uppercase', 'lowercase', 'capitalize'],true)) return false;
                } elseif ($name==='gridCellTextDecoration') { if (!in_array($v,['none', 'underline', 'overline', 'line-through'],true)) return false;
                } elseif ($name==='gridCellAspectRatio') { if (!in_array($v,['auto', '1 / 1', '4 / 3', '3 / 2', '16 / 9', '9 / 16', '2 / 1'],true)) return false;
                } elseif ($name==='flexColumnBackgroundColor') { if (!is_string($v)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$v)) return false;
                } elseif ($name==='flexColumnBorderColor') { if (!is_string($v)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$v)) return false;
                } elseif ($name==='flexColumnTextColor') { if (!is_string($v)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$v)) return false;
                } elseif ($name==='flexColumnTextAlign') { if (!in_array($v,['start', 'end', 'left', 'right', 'center', 'justify'],true)) return false;
                } elseif ($name==='flexColumnWhiteSpace') { if (!in_array($v,['normal', 'nowrap', 'pre', 'pre-wrap', 'pre-line', 'break-spaces'],true)) return false;
                } elseif ($name==='flexColumnTextTransform') { if (!in_array($v,['none', 'uppercase', 'lowercase', 'capitalize'],true)) return false;
                } elseif ($name==='flexColumnTextDecoration') { if (!in_array($v,['none', 'underline', 'overline', 'line-through'],true)) return false;
                } elseif ($name==='flexColumnAspectRatio') { if (!in_array($v,['auto', '1 / 1', '4 / 3', '3 / 2', '16 / 9', '9 / 16', '2 / 1'],true)) return false;
                } elseif ($name==='contentFlexBackgroundColor') { if (!is_string($v)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$v)) return false;
                } elseif ($name==='contentFlexBorderColor') { if (!is_string($v)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$v)) return false;
                } elseif ($name==='contentFlexTextColor') { if (!is_string($v)||!preg_match('/^#[0-9a-fA-F]{6}$/D',$v)) return false;
                } elseif ($name==='contentFlexTextAlign') { if (!in_array($v,['start', 'end', 'left', 'right', 'center', 'justify'],true)) return false;
                } elseif ($name==='contentFlexWhiteSpace') { if (!in_array($v,['normal', 'nowrap', 'pre', 'pre-wrap', 'pre-line', 'break-spaces'],true)) return false;
                } elseif ($name==='contentFlexTextTransform') { if (!in_array($v,['none', 'uppercase', 'lowercase', 'capitalize'],true)) return false;
                } elseif ($name==='contentFlexTextDecoration') { if (!in_array($v,['none', 'underline', 'overline', 'line-through'],true)) return false;
                } elseif ($name==='contentFlexAspectRatio') { if (!in_array($v,['auto', '1 / 1', '4 / 3', '3 / 2', '16 / 9', '9 / 16', '2 / 1'],true)) return false;
                } elseif ($name==='gridCellIsolation') { if (!in_array($v,['auto', 'isolate'],true)) return false;
                } elseif ($name==='objectFit') { if (!in_array($v,['contain','cover','fill','scale-down','none'],true)) return false;
                } else return false;
                $clean[$name]=$v;
            }
            $out[$key]=$clean ?: (object)[];
        }
        return $out;
    }
    public static function strip($item) {
        if (is_array($item)) unset($item['sageResponsive']);
        elseif ($item instanceof stdClass) { $item=clone $item; unset($item->sageResponsive); }
        return $item;
    }
    public static function css(array $data,string $selector): string {
        $css=''; $bp=$data['breakpoints']??['tablet'=>1024,'mobile'=>767];
        foreach (self::DEVICES as $device) {
            $v=$data[$device]??[]; $rules=[]; $type=[]; $inner=[]; $media=[]; $flex=[]; $contentFlex=[]; $contentSizing=[]; $grid=[]; $gridCells=[]; $flexCells=[];
            foreach ($v as $name=>$value) {
                $prop=strtolower(preg_replace('/[A-Z]/','-$0',$name));
                if ($name==='hidden') $rules[]='display:'.($value?'none':'block').'!important';
                elseif ($name==='columns') $inner[]='grid-template-columns:repeat('.$value.',minmax(0,1fr))!important';
                elseif (in_array($name,['gridRowGap','gridColumnGap','gridJustifyItems'],true)) $grid[]=['gridRowGap'=>'row-gap','gridColumnGap'=>'column-gap','gridJustifyItems'=>'justify-items'][$name].':'.$value.'!important';
                elseif ($name==='gridAutoFlow') $grid[]='grid-auto-flow:'.$value.'!important';
                elseif ($name==='gridAlignContent') $grid[]='align-content:'.$value.'!important';
                elseif ($name==='gridJustifyContent') $grid[]='justify-content:'.$value.'!important';
                elseif ($name==='flexAlignContent') $flex[]='align-content:'.$value.'!important';
                elseif ($name==='contentFlexAlignContent') $contentFlex[]='align-content:'.$value.'!important';
                elseif ($name==='contentFlexRowGap') $contentFlex[]='row-gap:'.$value.'!important';
                elseif ($name==='contentFlexColumnGap') $contentFlex[]='column-gap:'.$value.'!important';
                elseif ($name==='gridAutoRows') { $grid[]='grid-auto-rows:'.$value.'!important'; }
                elseif ($name==='gridAutoColumns') { $grid[]='grid-auto-columns:'.$value.'!important'; }
                elseif ($name==='gridRows') { $grid[]='grid-template-rows:'.'repeat('.$value.',minmax(0,1fr))'.'!important'; }
                elseif ($name==='gridAlignItems') { $grid[]='align-items:'.$value.'!important'; }
                elseif ($name==='outerFlexRowGap') { $flex[]='row-gap:'.$value.'!important'; }
                elseif ($name==='outerFlexColumnGap') { $flex[]='column-gap:'.$value.'!important'; $flex[]='--sage-columns-gap:'.$value.'!important'; }
                elseif ($name==='outerFlexAlign') { $flex[]='align-items:'.$value.'!important'; }
                elseif ($name==='contentFlexMinHeight') { $contentFlex[]='min-height:'.$value.'!important'; }
                elseif ($name==='gridCellMinHeight') { $gridCells[]='min-height:'.$value.'!important'; }
                elseif ($name==='gridCellPadding') { $gridCells[]='padding:'.$value.'!important'; }
                elseif ($name==='gridCellWidth') $gridCells[]='width:'.$value.'!important';
                elseif ($name==='gridCellHeight') $gridCells[]='height:'.$value.'!important';
                elseif ($name==='flexColumnWidth') $flexCells[]='width:'.$value.'!important';
                elseif ($name==='flexColumnHeight') $flexCells[]='height:'.$value.'!important';
                elseif ($name==='contentFlexWidth') $contentFlex[]='width:'.$value.'!important';
                elseif ($name==='contentFlexHeight') $contentFlex[]='height:'.$value.'!important';
                elseif ($name==='gridTrackRowSize') { /* emitted after preset rules */ }
                elseif ($name==='gridTrackColumnSize') { /* emitted after preset rules */ }
                elseif ($name==='gridCellPaddingTop') $gridCells[]='padding-top:'.$value.'!important';
                elseif ($name==='gridCellPaddingRight') $gridCells[]='padding-right:'.$value.'!important';
                elseif ($name==='gridCellPaddingBottom') $gridCells[]='padding-bottom:'.$value.'!important';
                elseif ($name==='gridCellPaddingLeft') $gridCells[]='padding-left:'.$value.'!important';
                elseif ($name==='gridCellMaxHeight') $gridCells[]='max-height:'.$value.'!important';
                elseif ($name==='gridCellMinWidth') $gridCells[]='min-width:'.$value.'!important';
                elseif ($name==='gridCellMaxWidth') $gridCells[]='max-width:'.$value.'!important';
                elseif ($name==='gridCellAlignSelf') $gridCells[]='align-self:'.$value.'!important';
                elseif ($name==='gridCellJustifySelf') $gridCells[]='justify-self:'.$value.'!important';
                elseif ($name==='gridCellOverflow') $gridCells[]='overflow:'.$value.'!important';
                elseif ($name==='flexColumnMinWidth') $flexCells[]='min-width:'.$value.'!important';
                elseif ($name==='flexColumnMaxWidth') $flexCells[]='max-width:'.$value.'!important';
                elseif ($name==='flexColumnMinHeight') $flexCells[]='min-height:'.$value.'!important';
                elseif ($name==='flexColumnMaxHeight') $flexCells[]='max-height:'.$value.'!important';
                elseif ($name==='flexColumnGrow') $flexCells[]='flex-grow:'.$value.'!important';
                elseif ($name==='flexColumnShrink') $flexCells[]='flex-shrink:'.$value.'!important';
                elseif ($name==='flexColumnBasis') $flexCells[]='flex-basis:'.$value.'!important';
                elseif ($name==='flexColumnAlignSelf') $flexCells[]='align-self:'.$value.'!important';
                elseif ($name==='flexColumnOverflow') $flexCells[]='overflow:'.$value.'!important';
                elseif ($name==='contentFlexMaxHeight') $contentFlex[]='max-height:'.$value.'!important';
                elseif ($name==='contentFlexMinWidth') $contentFlex[]='min-width:'.$value.'!important';
                elseif ($name==='contentFlexMaxWidth') $contentFlex[]='max-width:'.$value.'!important';
                elseif ($name==='contentFlexOverflow') $contentFlex[]='overflow:'.$value.'!important';
                elseif ($name==='gridOverflow') $grid[]='overflow:'.$value.'!important';
                elseif ($name==='outerFlexOverflow') $flex[]='overflow:'.$value.'!important';
                elseif ($name==='gridCellRadius') $gridCells[]='border-radius:'.$value.'!important';
                elseif ($name==='gridCellBorderWidth') $gridCells[]='border-width:'.$value.'!important';
                elseif ($name==='gridCellBorderStyle') $gridCells[]='border-style:'.$value.'!important';
                elseif ($name==='gridCellBoxSizing') $gridCells[]='box-sizing:'.$value.'!important';
                elseif ($name==='gridCellOverflowX') $gridCells[]='overflow-x:'.$value.'!important';
                elseif ($name==='gridCellOverflowY') $gridCells[]='overflow-y:'.$value.'!important';
                elseif ($name==='gridCellWordBreak') $gridCells[]='word-break:'.$value.'!important';
                elseif ($name==='gridCellOverflowWrap') $gridCells[]='overflow-wrap:'.$value.'!important';
                elseif ($name==='flexColumnRadius') $flexCells[]='border-radius:'.$value.'!important';
                elseif ($name==='flexColumnBorderWidth') $flexCells[]='border-width:'.$value.'!important';
                elseif ($name==='flexColumnBorderStyle') $flexCells[]='border-style:'.$value.'!important';
                elseif ($name==='flexColumnBoxSizing') $flexCells[]='box-sizing:'.$value.'!important';
                elseif ($name==='flexColumnOverflowX') $flexCells[]='overflow-x:'.$value.'!important';
                elseif ($name==='flexColumnOverflowY') $flexCells[]='overflow-y:'.$value.'!important';
                elseif ($name==='flexColumnWordBreak') $flexCells[]='word-break:'.$value.'!important';
                elseif ($name==='flexColumnOverflowWrap') $flexCells[]='overflow-wrap:'.$value.'!important';
                elseif ($name==='contentFlexPaddingTop') $contentFlex[]='padding-top:'.$value.'!important';
                elseif ($name==='contentFlexPaddingRight') $contentFlex[]='padding-right:'.$value.'!important';
                elseif ($name==='contentFlexPaddingBottom') $contentFlex[]='padding-bottom:'.$value.'!important';
                elseif ($name==='contentFlexPaddingLeft') $contentFlex[]='padding-left:'.$value.'!important';
                elseif ($name==='contentFlexBoxSizing') $contentFlex[]='box-sizing:'.$value.'!important';
                elseif ($name==='contentFlexOverflowX') $contentFlex[]='overflow-x:'.$value.'!important';
                elseif ($name==='contentFlexOverflowY') $contentFlex[]='overflow-y:'.$value.'!important';
                elseif ($name==='contentFlexWordBreak') $contentFlex[]='word-break:'.$value.'!important';
                elseif ($name==='contentFlexOverflowWrap') $contentFlex[]='overflow-wrap:'.$value.'!important';
                elseif ($name==='gridCellBackgroundColor') $gridCells[]='background-color:'.$value.'!important';
                elseif ($name==='gridCellBorderColor') $gridCells[]='border-color:'.$value.'!important';
                elseif ($name==='gridCellTextColor') $gridCells[]='color:'.$value.'!important';
                elseif ($name==='gridCellTextAlign') $gridCells[]='text-align:'.$value.'!important';
                elseif ($name==='gridCellWhiteSpace') $gridCells[]='white-space:'.$value.'!important';
                elseif ($name==='gridCellTextTransform') $gridCells[]='text-transform:'.$value.'!important';
                elseif ($name==='gridCellTextDecoration') $gridCells[]='text-decoration-line:'.$value.'!important';
                elseif ($name==='gridCellAspectRatio') $gridCells[]='aspect-ratio:'.$value.'!important';
                elseif ($name==='flexColumnBackgroundColor') $flexCells[]='background-color:'.$value.'!important';
                elseif ($name==='flexColumnBorderColor') $flexCells[]='border-color:'.$value.'!important';
                elseif ($name==='flexColumnTextColor') $flexCells[]='color:'.$value.'!important';
                elseif ($name==='flexColumnTextAlign') $flexCells[]='text-align:'.$value.'!important';
                elseif ($name==='flexColumnWhiteSpace') $flexCells[]='white-space:'.$value.'!important';
                elseif ($name==='flexColumnTextTransform') $flexCells[]='text-transform:'.$value.'!important';
                elseif ($name==='flexColumnTextDecoration') $flexCells[]='text-decoration-line:'.$value.'!important';
                elseif ($name==='flexColumnAspectRatio') $flexCells[]='aspect-ratio:'.$value.'!important';
                elseif ($name==='contentFlexBackgroundColor') $contentFlex[]='background-color:'.$value.'!important';
                elseif ($name==='contentFlexBorderColor') $contentFlex[]='border-color:'.$value.'!important';
                elseif ($name==='contentFlexTextColor') $contentFlex[]='color:'.$value.'!important';
                elseif ($name==='contentFlexTextAlign') $contentFlex[]='text-align:'.$value.'!important';
                elseif ($name==='contentFlexWhiteSpace') $contentFlex[]='white-space:'.$value.'!important';
                elseif ($name==='contentFlexTextTransform') $contentFlex[]='text-transform:'.$value.'!important';
                elseif ($name==='contentFlexTextDecoration') $contentFlex[]='text-decoration-line:'.$value.'!important';
                elseif ($name==='contentFlexAspectRatio') $contentFlex[]='aspect-ratio:'.$value.'!important';
                elseif ($name==='gridCellIsolation') $gridCells[]='isolation:'.$value.'!important';
                elseif ($name==='objectFit') $media[]='object-fit:'.$value.'!important';
                elseif (in_array($name,['fontSize','lineHeight','letterSpacing','textAlign','fontWeight','fontFamily','fontStyle'],true)) $type[]=$prop.':'.$value.'!important';
                elseif (in_array($name,['flexDirection','flexWrap','justifyContent'],true)) $flex[]=$prop.':'.$value.'!important';
                elseif (in_array($name,['flexItemGrow','flexItemShrink','flexItemBasis','flexItemAlign'],true)) $rules[]=['flexItemGrow'=>'flex-grow','flexItemShrink'=>'flex-shrink','flexItemBasis'=>'flex-basis','flexItemAlign'=>'align-self'][$name].':'.$value.'!important';
                elseif (in_array($name,['contentFlexGrow','contentFlexShrink','contentFlexBasis'],true)) $contentSizing[]=['contentFlexGrow'=>'flex-grow','contentFlexShrink'=>'flex-shrink','contentFlexBasis'=>'flex-basis'][$name].':'.$value.'!important';
                elseif (in_array($name,['contentFlexDirection','contentFlexWrap','contentFlexJustify','contentFlexAlign'],true)) $contentFlex[]=['contentFlexDirection'=>'flex-direction','contentFlexWrap'=>'flex-wrap','contentFlexJustify'=>'justify-content','contentFlexAlign'=>'align-items'][$name].':'.$value.'!important';
                elseif ($name==='alignItems'||$name==='gap') { $inner[]=$prop.':'.$value.'!important'; if ($name==='gap') $flex[]='--sage-columns-gap:'.$value.'!important'; }
                else $rules[]=$prop.':'.$value.'!important';
                if (in_array($name,['width','height','minHeight','maxHeight'],true)) $inner[]=$prop.':'.($name==='width'?'100%':$value).'!important';
            }
            if (isset($v['gridTrackRowSize'])) $grid[]='grid-auto-rows:'.$v['gridTrackRowSize'].'!important';
            if (isset($v['gridTrackColumnSize'])) $grid[]='grid-auto-columns:'.$v['gridTrackColumnSize'].'!important';
            $part=($rules?$selector.'{'.implode(';',$rules).'}':'');
            if ($type) $part.=$selector.','.$selector.' :where(h1,h2,h3,h4,h5,h6,p,span,a,li,blockquote,div,label,button,td,th):not(:where('.$selector.' .sage-r,'.$selector.' .sage-r *)){'.implode(';',$type).'}';
            if ($inner) $part.=$selector.'>.sage-r-body>:not(style),'.$selector.'>.sage-r-body>.sage-builder-columns,'.$selector.'>.sage-r-body>.sage-builder-grid{'.implode(';',$inner).'}';
            if ($grid) $part.=$selector.'>.sage-r-body>.sage-builder-columns:not(.sage-container-flex){'.implode(';',$grid).'}';
            if ($gridCells) $part.=$selector.'>.sage-r-body>.sage-builder-columns:not(.sage-container-flex)>.sage-builder-column{'.implode(';',$gridCells).'}';
            if ($flex) $part.=$selector.'>.sage-r-body>.sage-container-flex{'.implode(';',$flex).'}';
            if ($contentFlex) $part.=$selector.'>.sage-r-body>.sage-content-flex>.sage-builder-column{'.implode(';',$contentFlex).'}';
            if ($contentSizing) $part.=$selector.' > :where(.sage-r-body) > :where(.sage-content-flex) > :where(.sage-builder-column) > :where(:not(style))'.'{'.implode(';',$contentSizing).'}';
            if (isset($v['flexDirection'])) {
                $vertical=in_array($v['flexDirection'],['column','column-reverse'],true);
                $part.=$selector.'>.sage-r-body>.sage-container-flex>.sage-builder-column{flex:'.($vertical?'0 1 auto':'0 1 calc((100% - var(--sage-columns-gap,20px) * (var(--sage-container-columns,2) - 1)) * var(--sage-column-share,.5))').'!important}';
            }
            if ($flexCells) $part.=$selector.'>.sage-r-body>.sage-container-flex>.sage-builder-column{'.implode(';',$flexCells).'}';
            if ($media) $part.=$selector.' :where(img,video){'.implode(';',$media).'}';
            foreach (['height','minHeight','maxHeight'] as $dimension) if (isset($v[$dimension])) $part.=$selector.'>.sage-r-body>figure img{'.strtolower(preg_replace('/[A-Z]/','-$0',$dimension)).':'.$v[$dimension].'!important}';
            $css.=$device==='desktop'?$part:'@media(max-width:'.$bp[$device].'px){'.$part.'}';
        }
        return $css;
    }
    public static function wrap($item,string $html): string {
        if (!isset($item['sageResponsive'])) return $html;
        $data=self::sanitize($item['sageResponsive']);
        if ($data===false||!$data) return $html;
        static $sequence=0; $id='sage-r-'.(++$sequence);
        return '<style>'.self::css($data,'.sage-r.'.$id.'.sage-r.sage-r').'</style><div class="sage-r '.$id.'"><div class="sage-r-body">'.$html.'</div></div>';
    }
}
