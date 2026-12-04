<?php
if (!defined('ABSPATH')) exit;

/** Parse saved static blocks only. Never execute blocks, shortcodes or remote requests. */
final class Sage_Gutenberg_Converter {
    private array $warnings=[];
    private int $visited=0;
    public function convert(string $content) {
        if (strlen($content)>1048576 || !class_exists('DOMDocument')) return new WP_Error('gutenberg_limits','Conteúdo maior que 1 MB ou extensão DOM indisponível.');
        $this->warnings=[];$this->visited=0;
        $items=$this->blocks(parse_blocks($content),0,0);
        if (is_wp_error($items)) return $items;
        return ['items'=>$items,'warnings'=>array_values(array_unique($this->warnings)),'visited'=>$this->visited];
    }
    private function warn(string $message): void { $this->warnings[]=$message; }
    private function blocks(array $blocks,int $depth,int $column_depth) {
        if ($depth>12) return new WP_Error('gutenberg_limits','Aninhamento maior que o limite seguro.');
        $out=[];
        foreach ($blocks as $block) {
            if (++$this->visited>500) return new WP_Error('gutenberg_limits','Mais de 500 blocos; divida a importação.');
            if (!is_array($block)) return new WP_Error('gutenberg_invalid','Bloco inválido.');
            $name=$block['blockName']??null;$attrs=is_array($block['attrs']??null)?$block['attrs']:[];
            $html=$this->html($block);if (is_wp_error($html)) return $html;
            if ($name===null && trim($html)==='') continue;
            if (in_array($name,['core/group','core/buttons'],true)) {
                if ($attrs) $this->warn($name.': agrupamento/layout do tema não é reproduzido integralmente; filhos mantêm a ordem.');
                $children=$this->blocks($block['innerBlocks']??[],$depth+1,$column_depth);if(is_wp_error($children))return $children;
                array_push($out,...$children);continue;
            }
            if ($name==='core/columns') {
                $cols=$block['innerBlocks']??[];
                if ($column_depth || count($cols)<2 || count($cols)>6) {$this->warn('core/columns: estrutura aninhada ou fora de 2–6 colunas não convertida.');continue;}
                $item=['type'=>'columns','value'=>'','columns'=>[]];$widths=[];
                foreach ($cols as $col) {
                    if (($col['blockName']??'')!=='core/column') return new WP_Error('gutenberg_invalid','Estrutura de colunas inconsistente.');
                    $children=$this->blocks($col['innerBlocks']??[],$depth+1,1);if(is_wp_error($children))return $children;
                    $item['columns'][]=$children;
                    $width=$col['attrs']['width']??'';
                    $widths[]=is_string($width)&&preg_match('/^([0-9]+(?:\.[0-9]+)?)%$/D',$width,$m)?(float)$m[1]:0;
                }
                if (min($widths)>=1 && abs(array_sum($widths)-100)<0.11) $item['columnWidths']=$widths;
                elseif (array_sum($widths)>0) $this->warn('core/columns: larguras incompletas; usadas larguras iguais.');
                $out[]=$this->styles($item,$attrs,null);continue;
            }
            if (!in_array($name,['core/heading','core/paragraph','core/image','core/button','core/list','core/quote','core/separator','core/spacer','core/preformatted','core/code'],true)) {
                $this->warn(($name?:'HTML clássico').': não suportado; preservado no original e snapshot, não incluído no rascunho Sage.');continue;
            }
            $dom=$this->dom($html);$xp=new DOMXPath($dom);$node=null;$item=null;
            if ($name==='core/heading') {
                $node=$xp->query('//h1|//h2|//h3|//h4|//h5|//h6')->item(0);
                if ($node) {
                    $item=['type'=>'heading','value'=>$this->text($node->textContent),'headingLevel'=>(int)substr($node->nodeName,1)];
                    if ($node->getElementsByTagName('*')->length) $this->warn('Título: texto e nível preservados; formatação/link interno deve ser revisado.');
                }
            } elseif ($name==='core/paragraph' || $name==='core/list') {
                $tag=$name==='core/list'?'//ul|//ol':'//p';$node=$xp->query($tag)->item(0);
                if ($node) $item=['type'=>'text','value'=>$this->rich($dom->saveHTML($node))];
            } elseif ($name==='core/image') {
                $node=$xp->query('//img')->item(0);
                if($node) {
                    $url=$this->url($node->getAttribute('src'),true);
                    if ($url!=='') {
                        $item=['type'=>'image','value'=>$url,'alt'=>$this->text($node->getAttribute('alt'))];
                        $caption=$xp->query('//figcaption')->item(0);if($caption)$item['imageCaption']=$this->text($caption->textContent);
                        $link=$xp->query('//a[.//img]')->item(0);if($link) {
                            $item['imageLink']=$this->url($link->getAttribute('href'),true);
                            if($link->getAttribute('target'))$this->warn('Imagem: target/rel do link não são suportados pelo widget; revisar.');
                        }
                        if ($node->hasAttribute('width') && ctype_digit($node->getAttribute('width'))) $this->warn('Imagem: dimensão fixa/srcset responsivo do Gutenberg não é reproduzido; URL, alt e legenda preservados.');
                    }
                }
            } elseif ($name==='core/button') {
                $node=$xp->query('//a')->item(0);
                if($node) $item=['type'=>'button','value'=>$this->text($node->textContent),'url'=>$this->url($node->getAttribute('href'),false),'newTab'=>$node->getAttribute('target')==='_blank','ariaLabel'=>$this->text($node->getAttribute('aria-label')),'linkRel'=>$this->rels($node->getAttribute('rel'))];
            } elseif ($name==='core/quote') {
                $node=$xp->query('//blockquote')->item(0);if($node)$item=['type'=>'text','value'=>$this->rich($dom->saveHTML($node))];
            } elseif ($name==='core/separator') $item=['type'=>'divider','value'=>''];
            elseif ($name==='core/spacer') {
                $height=$attrs['height']??'20px';$height=$this->px($height,120);
                if($height===null)$this->warn('Espaçador: altura não compatível; revisar o espaço convertido.');
                $item=['type'=>'spacer','value'=>'','height'=>$height??20];
            } else {
                $node=$xp->query('//pre')->item(0);if($node)$item=['type'=>'text','value'=>$this->rich($dom->saveHTML($node))];
            }
            if (!$item) {$this->warn($name.': HTML estático ausente ou incompatível; não convertido.');continue;}
            if (strlen($item['value']??'')>10000) {$this->warn($name.': texto maior que o limite do widget; bloco preservado somente no original/snapshot.');continue;}
            $out[]=$this->styles($item,$attrs,$node);
            if (count($out)>200) return new WP_Error('gutenberg_limits','Mais de 200 widgets no mesmo nível; divida a importação.');
        }
        return $out;
    }
    private function html(array $block,int $depth=0) {
        if ($depth>16) return new WP_Error('gutenberg_limits','Bloco estático muito aninhado.');
        $parts=$block['innerContent']??null;if(!is_array($parts))return is_string($block['innerHTML']??null)?$block['innerHTML']:'';
        $html='';$i=0;
        foreach($parts as $part) {
            if (is_string($part))$html.=$part;
            elseif($part===null && isset($block['innerBlocks'][$i])) {$child=$this->html($block['innerBlocks'][$i++],$depth+1);if(is_wp_error($child))return $child;$html.=$child;}
        }
        return $html;
    }
    private function dom(string $html): DOMDocument {
        $previous=libxml_use_internal_errors(true);
        try {$dom=new DOMDocument('1.0','UTF-8');$dom->loadHTML('<?xml encoding="UTF-8"?>'.$html,LIBXML_NONET|LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD);return $dom;}
        finally {libxml_clear_errors();libxml_use_internal_errors($previous);}
    }
    private function text(string $value): string {
        $clean=sanitize_text_field($value);if($clean!==$value)$this->warn('Texto normalizado pela política do widget; revisar espaços e caracteres especiais.');return $clean;
    }
    private function rich(string $html): string {
        $clean=wp_kses_post($html);
        if($clean!==$html)$this->warn('HTML/atributos fora da política segura foram removidos; revisar o texto convertido.');
        $dom=$this->dom($clean);
        // The root anchor is promoted to the Sage wrapper by styles(), once only.
        foreach($dom->childNodes as $root)if($root instanceof DOMElement){$root->removeAttribute('id');break;}
        foreach($dom->getElementsByTagName('a') as $link)if($link->getAttribute('target')==='_blank')$link->setAttribute('rel',trim($this->rels($link->getAttribute('rel')).' noopener noreferrer'));
        $normalized='';foreach($dom->childNodes as $child)if($child instanceof DOMElement)$normalized.=$dom->saveHTML($child);
        if($normalized!=='')$clean=$normalized;
        if(preg_match('/\[[\/]?[A-Za-z][^\]]*\]/',$clean)){$clean=str_replace(['[',']'],['&#91;','&#93;'],$clean);$this->warn('Shortcodes em texto foram preservados literalmente, sem execução.');}
        return $clean;
    }
    private function url(string $value,bool $media): string {
        if ($value!=='' && str_starts_with($value,'/') && !str_starts_with($value,'//')) $value=home_url($value);
        $safe=esc_url_raw($value,$media?['http','https']:['http','https','mailto','tel']);
        if($value!=='' && $safe==='')$this->warn('URL incompatível ou insegura removida.');return $safe;
    }
    private function rels(string $rel): string {return implode(' ',array_intersect(preg_split('/\s+/',strtolower($rel)),['noopener','noreferrer','nofollow','sponsored','ugc']));}
    private function px($value,int $max): ?int {
        if(is_int($value)||is_float($value))return $value>=0&&$value<=$max?(int)round($value):null;
        return is_string($value)&&preg_match('/^([0-9]+(?:\.[0-9]+)?)(?:px)?$/D',$value,$m)&&((float)$m[1])<=$max?(int)round((float)$m[1]):null;
    }
    private function styles(array $item,array $attrs,?DOMElement $node): array {
        $style=is_array($attrs['style']??null)?$attrs['style']:[];$css=[];
        if($node)foreach(explode(';',$node->getAttribute('style')) as $piece){$pair=explode(':',$piece,2);if(count($pair)===2)$css[trim($pair[0])]=trim($pair[1]);}
        foreach(['color'=>[$style['color']['text']??null,$css['color']??null],'background'=>[$style['color']['background']??null,$css['background-color']??null]] as $key=>$candidates) {
            foreach($candidates as $color)if(is_string($color)&&sanitize_hex_color($color)){$item[$key]=sanitize_hex_color($color);break;}
        }
        $size=$style['typography']['fontSize']??$css['font-size']??null;$px=$this->px($size,96);if($px!==null)$item['size']=$px;
        $align=$attrs['textAlign']??$attrs['align']??$css['text-align']??'';if(in_array($align,['left','center','right','justify'],true))$item['align']=$align;
        if(($style['typography']['fontWeight']??$css['font-weight']??'')==='700' || ($style['typography']['fontWeight']??$css['font-weight']??'')==='bold')$item['weight']='bold';
        if(($style['typography']['fontStyle']??$css['font-style']??'')==='italic')$item['italic']=true;
        $anchor=$attrs['anchor']??($node?$node->getAttribute('id'):'');if(is_string($anchor)&&preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,79}$/D',$anchor)) {
            if(in_array($item['type'],['heading','text','image','button'],true))$item['anchor']=$anchor;
            else $this->warn('Âncora de contêiner não suportada; revisar navegação interna.');
        }
        elseif(!empty($anchor))$this->warn('Âncora fora do formato suportado; preservada somente no original/snapshot.');
        if($node)foreach(['lang','dir'] as $key)if($node->hasAttribute($key))$item[$key]=$node->getAttribute($key);
        foreach(['textColor','backgroundColor','fontSize','className'] as $preset)if(!empty($attrs[$preset]))$this->warn('Presets/classes do tema não são portáveis; revisar cores, fontes e estilos na prévia.');
        if($style)$this->warn('Somente cor hexadecimal, tamanho px, alinhamento e tipografia simples compatíveis foram convertidos; revisar estilos avançados.');
        return $item;
    }
}
