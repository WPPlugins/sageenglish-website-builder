<?php
if (!defined('ABSPATH')) exit;

/** Site-wide opt-in presentation; no page data or provider schemas are rewritten. */
final class Sage_Global_Styles {
    const OPTION='sage_builder_global_styles_v1';
    const SELECTORS=['body'=>'','h1'=>'h1','h2'=>'h2','h3'=>'h3','h4'=>'h4','h5'=>'h5','h6'=>'h6','text'=>'.sage-builder-text,.sage-rich-text-preview','links'=>'a','buttons'=>'.sage-builder-button,.sage-preview-button','images'=>'img','containers'=>'.sage-builder-columns,.sage-preview-columns','forms'=>'input,select,textarea'];
    const FONTS=['inherit','system-ui, sans-serif','Arial, sans-serif','Georgia, serif','Verdana, sans-serif'];
    const SHADOWS=['none','0 2px 8px rgba(0,0,0,.12)','0 8px 24px rgba(0,0,0,.16)','0 16px 48px rgba(0,0,0,.2)'];
    public static function defaults(): array {
        $styles=['body'=>['fontFamily'=>'system-ui, sans-serif','fontSize'=>'16px','lineHeight'=>1.5,'color'=>'@text'],'links'=>['color'=>'@primary'],'buttons'=>['backgroundColor'=>'@primary','color'=>'@surface','borderRadius'=>'@medium','padding'=>'@medium']];
        foreach ([48,40,32,28,24,20] as $i=>$size) $styles['h'.($i+1)]=['fontSize'=>$size.'px','fontWeight'=>'700','lineHeight'=>1.2];
        return ['version'=>1,'colorCategories'=>[],'enabled'=>false,'colors'=>['primary'=>'#2563eb','secondary'=>'#7c3aed','text'=>'#1f2937','surface'=>'#ffffff'],'spacing'=>['small'=>'8px','medium'=>'16px','large'=>'32px'],'radii'=>['small'=>'4px','medium'=>'8px','large'=>'16px'],'gradients'=>['sunset'=>'linear-gradient(135deg, #2563eb, #7c3aed)'],'shadows'=>['soft'=>self::SHADOWS[1],'medium'=>self::SHADOWS[2]],'styles'=>$styles];
    }
    private static function map($value) { return $value instanceof stdClass?get_object_vars($value):$value; }
    private static function length($value): bool {
        if (!is_string($value)||strlen($value)>80) return false;
        if (preg_match('/^(\d+(?:\.\d+)?)(px|rem|em|vw|vh|%)$/D',$value,$m)) return (float)$m[1]<=4096;
        if (preg_match('/^clamp\((\d+(?:\.\d+)?(?:px|rem|em)), (\d+(?:\.\d+)?(?:vw|vh|px|rem|em)), (\d+(?:\.\d+)?(?:px|rem|em))\)$/D',$value,$m)) return self::length($m[1])&&self::length($m[2])&&self::length($m[3]);
        return false;
    }
    private static function gradient($value): bool {
        return is_string($value) && strlen($value)<=120 && preg_match('/^linear-gradient\((?:[0-9]|[1-9][0-9]|[12][0-9]{2}|3[0-5][0-9]|360)deg, #[a-f0-9]{6}, #[a-f0-9]{6}\)$/iD',$value);
    }
    public static function sanitize($input) {
        $input=self::map($input);
        if(is_array($input)&&!array_key_exists('colorCategories',$input))$input['colorCategories']=[];
        if(is_array($input)&&!array_key_exists('gradients',$input))$input['gradients']=[];
        if (!is_array($input)||array_diff(array_keys($input),['version','enabled','colors','spacing','radii','shadows','gradients','styles','colorCategories'])||count($input)!==9||($input['version']??null)!==1||!is_bool($input['enabled']??null)) return false;
        $out=['version'=>1,'enabled'=>$input['enabled']];
        foreach (['colors','spacing','radii','shadows','gradients'] as $category) {
            $values=self::map($input[$category]??null);
            if (!is_array($values)||count($values)>48) return false;
            $out[$category]=[];
            foreach ($values as $name=>$value) {
                if (!is_string($name)||!preg_match('/^[a-z][a-z0-9-]{0,39}$/D',$name)) return false;
                if ($category==='colors' ? !is_string($value)||!preg_match('/^#[a-f0-9]{6}$/iD',$value) : ($category==='gradients' ? !self::gradient($value) : ($category==='shadows' ? !in_array($value,self::SHADOWS,true) : !self::length($value)))) return false;
                $out[$category][$name]=$value;
            }
        }
        $categories=self::map($input['colorCategories']);
        if(!is_array($categories)||count($categories)>48)return false;
        $out['colorCategories']=[];
        foreach($categories as $token=>$category){if(!isset($out['colors'][$token])||!is_string($category)||!preg_match('/^[a-z][a-z0-9-]{0,39}$/D',$category))return false;$out['colorCategories'][$token]=$category;}
        $styles=self::map($input['styles']??null);
        if (!is_array($styles)||array_diff(array_keys($styles),array_keys(self::SELECTORS))) return false;
        $out['styles']=[];
        foreach ($styles as $name=>$rules) {
            $rules=self::map($rules);if (!is_array($rules)||count($rules)>16)return false;$clean=[];
            foreach ($rules as $key=>$value) {
                $category=$key==='backgroundImage'?'gradients':(in_array($key,['color','backgroundColor','borderColor'],true)?'colors':($key==='borderRadius'?'radii':($key==='boxShadow'?'shadows':'spacing')));
                if (in_array($key,['backgroundImage','color','backgroundColor','borderColor','borderRadius','boxShadow','padding','margin','gap','fontSize','borderWidth'],true)) {
                    if (is_string($value)&&str_starts_with($value,'@')) {if (!array_key_exists(substr($value,1),$out[$category])) return false;}
                    elseif ($category==='colors' ? !is_string($value)||!preg_match('/^#[a-f0-9]{6}$/iD',$value) : ($key==='backgroundImage' ? !self::gradient($value) : ($key==='boxShadow' ? !in_array($value,self::SHADOWS,true) : !self::length($value)))) return false;
                } elseif ($key==='fontFamily') { if (!in_array($value,self::FONTS,true)) return false;
                } elseif ($key==='fontWeight') {if (!in_array($value,['normal','bold','100','200','300','400','500','600','700','800','900'],true))return false;
                } elseif ($key==='lineHeight') {if ((!is_int($value)&&!is_float($value))||!is_finite((float)$value)||$value<0.5||$value>5)return false;
                } elseif ($key==='borderStyle') {if (!in_array($value,['none','solid','dashed','dotted','double'],true))return false;
                } elseif ($key==='textDecoration') {if (!in_array($value,['none','underline','line-through'],true))return false;
                } else return false;
                $clean[$key]=$value;
            }
            $out['styles'][$name]=$clean;
        }
        return $out;
    }
    public static function record(): array {
        $record=get_option(self::OPTION,null);
        if(is_array($record)&&isset($record['data'],$record['revision'])&&is_string($record['revision'])) {
            $clean=self::sanitize($record['data']);
            if($clean!==false){$record['data']=$clean;return $record;}
        }
        return ['data'=>self::defaults(),'revision'=>'','history'=>[]];
    }
    public static function css($data,string $scope=':is(.sage-builder-page,.sage-builder-content,.sage-canvas)'): string {
        $data=self::sanitize($data);if ($data===false||!$data['enabled'])return '';$vars=[];$css='';
        foreach (['colors'=>'color','spacing'=>'space','radii'=>'radius','shadows'=>'shadow','gradients'=>'gradient'] as $category=>$prefix) foreach ($data[$category] as $name=>$value)$vars[]='--sage-'.$prefix.'-'.$name.':'.$value;
        $css.=$scope.'{'.implode(';',$vars).'}';
        foreach ($data['styles'] as $name=>$rules) {
            $declarations=[];
            foreach ($rules as $key=>$value) {
                if (is_string($value)&&str_starts_with($value,'@')) {
                    $prefix=$key==='backgroundImage'?'gradient':(in_array($key,['color','backgroundColor','borderColor'],true)?'color':($key==='borderRadius'?'radius':($key==='boxShadow'?'shadow':'space')));
                    $value='var(--sage-'.$prefix.'-'.substr($value,1).')';
                }
                $declarations[]=strtolower(preg_replace('/[A-Z]/','-$0',$key)).':'.$value;
            }
            $selectors=[];
            foreach (explode(',',self::SELECTORS[$name]) as $selector)$selectors[]=$selector===''?$scope:$scope.' :is('.$selector.')';
            $css.=implode(',',$selectors).'{'.implode(';',$declarations).'}';
        }
        return $css;
    }
    public static function config(): array {
        $record=self::record();return ['data'=>$record['data'],'revision'=>$record['revision'],'defaults'=>self::defaults(),'fonts'=>self::FONTS,'shadows'=>self::SHADOWS,'canManage'=>current_user_can('manage_options'),'nonce'=>wp_create_nonce('sage_global_styles'),'ajax'=>admin_url('admin-ajax.php'),'css'=>self::css($record['data']),'history'=>array_values(array_filter($record['history']??[],static fn($data)=>self::sanitize($data)!==false))];
    }
    public static function save($data,string $expected) {
        $clean=self::sanitize($data);if($clean===false)return new WP_Error('invalid_styles','Estilos inválidos. Nada foi salvo.');
        $old=get_option(self::OPTION,null);$revision=is_array($old)?($old['revision']??''):'';
        if (!hash_equals($revision,$expected))return new WP_Error('styles_conflict','Os estilos mudaram em outra sessão. Reabra o gerenciador.');
        $history=is_array($old)?($old['history']??[]):[];
        if(is_array($old)&&isset($old['data']))array_unshift($history,$old['data']);
        $next=['data'=>$clean,'revision'=>hash('sha256',wp_json_encode($clean).wp_generate_uuid4()),'history'=>array_slice($history,0,10)];
        if($old===null){if(!add_option(self::OPTION,$next,'',false))return new WP_Error('styles_conflict','Alteração simultânea.');}
        else {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Prepared atomic compare-and-swap; option caches are invalidated immediately below.
            $updated=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND option_value=%s",maybe_serialize($next),self::OPTION,maybe_serialize($old)));
            if($updated!==1)return new WP_Error('styles_conflict','Alteração simultânea.');
            wp_cache_delete(self::OPTION,'options');wp_cache_delete('alloptions','options');
        }
        return $next;
    }
    public static function ajax_save(): void {
        if(!current_user_can('manage_options'))wp_send_json_error(['message'=>'Permissão insuficiente.'],403);
        check_ajax_referer('sage_global_styles','nonce');
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw JSON is bounded, decoded and strictly validated by sanitize() before use.
        $raw=isset($_POST['data'])&&is_string($_POST['data'])?wp_unslash($_POST['data']):'';
        $expected=isset($_POST['revision'])&&is_string($_POST['revision'])?sanitize_text_field(wp_unslash($_POST['revision'])):'';
        if(strlen($raw)>65536||strlen($expected)>64)wp_send_json_error(['message'=>'Dados excessivos.'],400);
        $result=self::save(json_decode($raw),$expected);
        if(is_wp_error($result))wp_send_json_error(['message'=>$result->get_error_message()],409);
        wp_send_json_success(['data'=>$result['data'],'revision'=>$result['revision'],'css'=>self::css($result['data']),'history'=>$result['history']]);
    }
    public static function ajax_preview(): void {
        if(!current_user_can('manage_options'))wp_send_json_error(['message'=>'Permissão insuficiente.'],403);
        check_ajax_referer('sage_global_styles','nonce');
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw JSON is bounded, decoded and strictly validated by sanitize() before use.
        $raw=isset($_POST['data'])&&is_string($_POST['data'])?wp_unslash($_POST['data']):'';
        $clean=strlen($raw)<=65536?self::sanitize(json_decode($raw)):false;
        if($clean===false)wp_send_json_error(['message'=>'Estilos inválidos. Confira unidades, tokens e valores.'],400);
        wp_send_json_success(['css'=>self::css($clean)]);
    }
    public static function enqueue(): void {
        $css=self::css(self::record()['data']);if($css==='')return;
        // Public layouts use sage-builder-page, including legacy and shortcode pages.
        // Keep base defaults before the opt-in global rules even on late renders.
        $base=dirname(__DIR__).'/assets/front.css';
        wp_register_style('sage-builder-front',plugins_url('assets/front.css',dirname(__DIR__).'/sage-page-builder.php'),[],filemtime($base));
        wp_register_style('sage-global-styles',false,['sage-builder-front'], '1');wp_enqueue_style('sage-global-styles');wp_add_inline_style('sage-global-styles',$css);
    }
}
add_action('wp_ajax_sage_global_styles_save',[Sage_Global_Styles::class,'ajax_save']);
add_action('wp_enqueue_scripts',[Sage_Global_Styles::class,'enqueue'],99);

add_action('wp_ajax_sage_global_styles_preview',[Sage_Global_Styles::class,'ajax_preview']);
