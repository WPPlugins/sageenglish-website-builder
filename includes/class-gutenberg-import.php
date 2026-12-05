<?php
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/class-gutenberg-converter.php';

final class Sage_Gutenberg_Import {
    public const SNAPSHOT='_sage_gutenberg_snapshot_v1';
    public const SNAPSHOT_AUTH='_sage_gutenberg_snapshot_auth_v1';
    public const MARKER='<!-- wp:sage/builder /-->';
    public static function boot(): void {
        add_action('admin_menu',static function(): void {add_submenu_page('sage-page-builder','Importar do Gutenberg','Importar do Gutenberg','edit_pages','sage-import-gutenberg',[__CLASS__,'page']);});
        add_action('admin_post_sage_gutenberg_import',[__CLASS__,'handle_import']);
        add_action('admin_post_sage_gutenberg_restore',[__CLASS__,'handle_restore']);
        add_action('admin_post_sage_gutenberg_sql_diagnostic',[__CLASS__,'handle_diagnostic']);
        add_action('sage_gutenberg_request_gc',[__CLASS__,'cleanup'],10,1);
    }
    private static function builder() {
        foreach($GLOBALS['wp_filter']['admin_post_sage_builder_save']->callbacks??[] as $group)foreach($group as $entry){$cb=$entry['function'];if(is_array($cb)&&($cb[0]??null) instanceof Sage_Page_Builder_Free_Alpha)return $cb[0];}
        return null;
    }
    public static function source(int $id) {
        $post=get_post($id);
        if(!$post || $post->post_type!=='page' || !current_user_can('edit_pages') || !current_user_can('edit_post',$id))return new WP_Error('import_forbidden','Página ausente ou sem permissão.',['status'=>403]);
        if(metadata_exists('post',$id,Sage_Page_Builder_Free_Alpha::META))return new WP_Error('import_existing','A página já tem layout Sage; não será sobrescrita.',['status'=>409]);
        if(metadata_exists('post',$id,'_elementor_data') || get_post_meta($id,'_elementor_edit_mode',true))return new WP_Error('import_elementor','Páginas Elementor não são convertidas por este importador.');
        if(function_exists('wc_get_page_id'))foreach(['shop','cart','checkout','myaccount'] as $page)if(wc_get_page_id($page)===$id)return new WP_Error('import_commerce','Página operacional WooCommerce: importação bloqueada.');
        if(strlen($post->post_content)>1048576 || trim($post->post_content)==='')return new WP_Error('import_size','Selecione uma página com conteúdo Gutenberg de até 1 MB.');
        return $post;
    }
    public static function fingerprint($post): string {
        return hash('sha256',wp_json_encode([$post->ID,$post->post_content,$post->post_title,$post->post_excerpt,$post->post_modified_gmt]));
    }
    public static function preview(int $id) {
        $post=self::source($id);if(is_wp_error($post))return $post;
        $result=(new Sage_Gutenberg_Converter())->convert($post->post_content);if(is_wp_error($result))return $result;
        $builder=self::builder();if(!$builder)return new WP_Error('import_builder','Editor Sage indisponível.');
        $clean=$builder->normalize_gutenberg_layout($result['items']);if(is_wp_error($clean))return $clean;
        $result['items']=$clean;$result['hash']=self::fingerprint($post);$result['source_id']=$id;return $result;
    }
    private static function reserve(string $operation,int $id,string $hash,string $token) {
        if(!preg_match('/^[a-f0-9]{64}$/D',$token))return new WP_Error('import_token','Identificação de envio inválida.');
        $key='sage_gb_request_'.hash('sha256',$operation.'|'.get_current_user_id().'|'.$id.'|'.$hash.'|'.$token);
        $existing=get_option($key,false);
        if($existing!==false){$record=is_string($existing)?json_decode($existing,true):null;return is_array($record)&&($record['state']??'')==='complete'?(int)$record['target']:new WP_Error('import_busy','Envio já iniciado ou incompleto; revise a cópia antes de repetir.',['status'=>409]);}
        if(!add_option($key,wp_json_encode(['state'=>'started','created'=>time()]),'',false))return new WP_Error('import_busy','Envio em andamento.',['status'=>409]);
        wp_schedule_single_event(time()+7*DAY_IN_SECONDS,'sage_gutenberg_request_gc',[$key]);return $key;
    }
    public static function cleanup($key): void {
        if(!is_string($key)||!preg_match('/^sage_gb_request_[a-f0-9]{64}$/D',$key))return;
        $record=json_decode((string)get_option($key,''),true);if(is_array($record)&&is_int($record['created']??null)&&$record['created']<time()-6*DAY_IN_SECONDS)delete_option($key);
    }
    public static function import(int $id,string $hash,string $token,bool $confirmed,bool $accept_warnings=false) {
        $post=self::source($id);if(is_wp_error($post))return $post;
        if(!$confirmed)return new WP_Error('import_confirmation','Confirme explicitamente a criação do novo rascunho.');
        if(!hash_equals(self::fingerprint($post),$hash))return new WP_Error('import_conflict','A origem mudou. Refaça a prévia antes de importar.',['status'=>409]);
        $preview=self::preview($id);if(is_wp_error($preview))return $preview;
        if(!$preview['items'])return new WP_Error('import_empty','Nenhum bloco compatível; o original permanece intacto.');
        if($preview['warnings']&&!$accept_warnings)return new WP_Error('import_warnings','Leia e aceite os avisos antes de criar uma cópia parcial.');
        $reservation=self::reserve('import',$id,$hash,$token);if(is_wp_error($reservation)||is_int($reservation))return $reservation;
        $target=0;
        try {
            // A native Gutenberg draft exists first; no original post is updated.
            $target=wp_insert_post(wp_slash(['post_type'=>'page','post_status'=>'draft','post_author'=>get_current_user_id(),'post_title'=>$post->post_title.' — Sage (rascunho)','post_content'=>$post->post_content,'post_excerpt'=>$post->post_excerpt]),true);
            if(is_wp_error($target))return $target;
            $snapshot=wp_json_encode(['schema'=>1,'source_id'=>$id,'source_hash'=>$hash,'source_title'=>$post->post_title,'source_content'=>$post->post_content,'source_excerpt'=>$post->post_excerpt,'source_status'=>$post->post_status,'source_template'=>(string)get_post_meta($id,'_wp_page_template',true),'source_thumbnail'=>(int)get_post_thumbnail_id($id),'created_utc'=>gmdate('Y-m-d H:i:s'),'created_by'=>get_current_user_id(),'warnings'=>$preview['warnings']],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            if(!is_string($snapshot)||!add_post_meta($target,self::SNAPSHOT,wp_slash($snapshot),true)||get_post_meta($target,self::SNAPSHOT,true)!==$snapshot)return new WP_Error('import_snapshot','Snapshot não confirmado; cópia permanece Gutenberg.',['draft_id'=>$target]);
            $auth=hash_hmac('sha256',$target."\n".$snapshot,wp_salt('auth'));
            if(!add_post_meta($target,self::SNAPSHOT_AUTH,$auth,true)||get_post_meta($target,self::SNAPSHOT_AUTH,true)!==$auth)return new WP_Error('import_snapshot','Assinatura do snapshot não confirmada; original intacto.',['draft_id'=>$target]);
            if(!add_post_meta($target,Sage_Page_Builder_Free_Alpha::META,'[]',true))return new WP_Error('import_storage','Layout inicial não confirmado; original intacto.',['draft_id'=>$target]);
            $storage=new Sage_Builder_Layout_Storage();$row=$storage->read($target);
            $encoded=wp_json_encode($preview['items'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            if(is_wp_error($row)||!is_string($encoded))return new WP_Error('import_storage','Não foi possível preparar a cópia.',['draft_id'=>$target]);
            $saved=$storage->commit($target,$row,$encoded);if(is_wp_error($saved))return new WP_Error($saved->get_error_code(),$saved->get_error_message(),['draft_id'=>$target,'status'=>503]);
            clean_post_cache($id);$latest=get_post($id);
            if(!$latest||!hash_equals(self::fingerprint($latest),$hash))return new WP_Error('import_conflict','A origem mudou durante a operação; cópia não publicada, revisar snapshot.',['draft_id'=>$target,'status'=>409]);
            $copy=get_post($target);
            // Confirmed replacement applies ONLY to the newly created draft, with CAS and readback.
            $switched=self::switch_copy($target,(string)$copy->post_content,$encoded,$snapshot);
            if(is_wp_error($switched))return $switched;
            if($snapshot_data=json_decode($snapshot,true)) {
                if($snapshot_data['source_thumbnail'])set_post_thumbnail($target,$snapshot_data['source_thumbnail']);
                if($snapshot_data['source_template'])update_post_meta($target,'_wp_page_template',$snapshot_data['source_template']);
            }
            update_option($reservation,wp_json_encode(['state'=>'complete','target'=>$target,'created'=>time()]),false);return $target;
        } catch(Throwable $e) {return new WP_Error('import_failed','Importação não confirmada. Original intacto; revise a cópia/snapshot antes de repetir.',['draft_id'=>is_int($target)?$target:0,'status'=>503]);}
    }
    private static function switch_copy(int $id,string $expected,string $encoded,string $snapshot) {
        global $wpdb;$tx=new Sage_Experimental_Transaction_DB(DB_USER,DB_PASSWORD,DB_NAME,DB_HOST);$tx->suppress_errors(true);$ok=false;
        try {
            if($tx->query('START TRANSACTION')===false)return new WP_Error('import_sql','Transação da cópia indisponível.',['draft_id'=>$id,'status'=>503]);
            $engine=$tx->get_row($tx->prepare('SHOW TABLE STATUS WHERE Name=%s',$wpdb->posts),ARRAY_A);
            if(strtoupper($engine['Engine']??'')!=='INNODB')return new WP_Error('import_engine','A tabela de páginas precisa ser InnoDB. Cópia não publicada.',['draft_id'=>$id,'status'=>503]);
            $post=$tx->get_row($tx->prepare("SELECT post_content,post_status FROM `{$wpdb->posts}` WHERE ID=%d FOR UPDATE",$id),ARRAY_A);
            $snap=$tx->get_col($tx->prepare("SELECT meta_value FROM `{$wpdb->postmeta}` WHERE post_id=%d AND BINARY meta_key=%s FOR UPDATE",$id,self::SNAPSHOT));
            $layout=$tx->get_col($tx->prepare("SELECT meta_value FROM `{$wpdb->postmeta}` WHERE post_id=%d AND BINARY meta_key=%s FOR UPDATE",$id,Sage_Page_Builder_Free_Alpha::META));
            if(!$post||$post['post_status']!=='draft'||$post['post_content']!==$expected||$snap!==[$snapshot]||$layout!==[$encoded])return new WP_Error('import_conflict','Cópia ou snapshot mudou; nada publicado.',['draft_id'=>$id,'status'=>409]);
            if($tx->query($tx->prepare("UPDATE `{$wpdb->posts}` SET post_content=%s,post_modified=%s,post_modified_gmt=%s WHERE ID=%d AND post_status='draft' AND BINARY post_content=%s",self::MARKER,current_time('mysql'),current_time('mysql',true),$id,$expected))!==1)return new WP_Error('import_sql','Não foi possível confirmar o marcador da cópia.',['draft_id'=>$id,'status'=>503]);
            $ok=$tx->query('COMMIT')!==false;
        } finally {$tx->query('ROLLBACK');$tx->close();clean_post_cache($id);}
        $actual=get_post($id);
        if(!$ok||!$actual||$actual->post_content!==self::MARKER)return new WP_Error('import_readback','Recarregue e revise a cópia; confirmação incompleta.',['draft_id'=>$id,'status'=>503]);
        return true;
    }
    public static function restore(int $id,string $token,bool $confirmed) {
        if(!$confirmed||!current_user_can('edit_pages')||!current_user_can('edit_post',$id))return new WP_Error('restore_forbidden','Confirmação ou permissão ausente.',['status'=>403]);
        $raw=get_post_meta($id,self::SNAPSHOT,true);$snap=is_string($raw)?json_decode($raw,true):null;
        if(!is_array($snap)||($snap['schema']??null)!==1||!is_string($snap['source_content']??null)||!is_int($snap['source_id']??null))return new WP_Error('restore_snapshot','Snapshot ausente ou inválido.');
        $auth=get_post_meta($id,self::SNAPSHOT_AUTH,true);
        if(!is_string($auth)||!hash_equals(hash_hmac('sha256',$id."\n".$raw,wp_salt('auth')),$auth))return new WP_Error('restore_snapshot','Integridade do snapshot não confirmada; nenhuma restauração executada.');
        if(get_post($snap['source_id'])&&!current_user_can('edit_post',$snap['source_id']))return new WP_Error('restore_forbidden','Sem permissão atual para a origem.',['status'=>403]);
        $reservation=self::reserve('restore',$id,hash('sha256',$raw),$token);if(is_wp_error($reservation)||is_int($reservation))return $reservation;
        $new=wp_insert_post(wp_slash(['post_type'=>'page','post_status'=>'draft','post_author'=>get_current_user_id(),'post_title'=>$snap['source_title'].' — Gutenberg recuperado','post_content'=>$snap['source_content'],'post_excerpt'=>$snap['source_excerpt']]),true);
        if(is_wp_error($new))return $new;
        if(get_post($new)->post_content!==$snap['source_content'])return new WP_Error('restore_sanitized','WordPress alterou a cópia recuperada; snapshot original preservado para revisão.',['draft_id'=>$new]);
        if(!empty($snap['source_thumbnail']))set_post_thumbnail($new,(int)$snap['source_thumbnail']);
        if(!empty($snap['source_template']))update_post_meta($new,'_wp_page_template',$snap['source_template']);
        add_post_meta($new,'_sage_gutenberg_recovered_from',$id,true);
        update_option($reservation,wp_json_encode(['state'=>'complete','target'=>$new,'created'=>time()]),false);return $new;
    }
    /** filter_input reads the original request before WordPress adds magic quotes. */
    private static function posted_text(string $key): string {
        $value=filter_input(INPUT_POST,$key,FILTER_UNSAFE_RAW);
        return is_string($value)&&strlen($value)<=128?sanitize_text_field($value):'';
    }
    private static function posted_id(string $key): int {$v=self::posted_text($key);return preg_match('/^[1-9][0-9]{0,9}$/D',$v)?(int)$v:0;}

    private static function fail($error): void {
        $data=$error->get_error_data();$status=is_array($data)&&isset($data['status'])?(int)$data['status']:400;
        $message=$error->get_error_message();if(is_array($data)&&!empty($data['draft_id']))$message.=' Cópia de revisão #'.(int)$data['draft_id'].'.';
        wp_die(esc_html($message),'Importar do Gutenberg',['response'=>(int)$status,'back_link'=>true]);
    }
    public static function handle_import(): void {
        $id=self::posted_id('source_id');$hash=self::posted_text('source_hash');$token=self::posted_text('request_token');
        check_admin_referer('sage_gb_import_'.$id.'_'.$hash.'_'.$token);
        $result=self::import($id,$hash,$token,self::posted_text('confirm_import')==='yes',self::posted_text('accept_warnings')==='yes');if(is_wp_error($result))self::fail($result);
        wp_safe_redirect(admin_url('admin.php?page=sage-import-gutenberg&imported_id='.$result),303);exit;
    }
    public static function handle_restore(): void {
        $id=self::posted_id('imported_id');$token=self::posted_text('request_token');check_admin_referer('sage_gb_restore_'.$id.'_'.$token);
        $result=self::restore($id,$token,self::posted_text('confirm_restore')==='yes');if(is_wp_error($result))self::fail($result);
        wp_safe_redirect(admin_url('post.php?post='.(int)$result.'&action=edit'),303);exit;
    }
    public static function page(): void {
        if(!current_user_can('edit_pages'))return;
        echo '<div class="wrap"><h1>Importar do Gutenberg</h1><p>A importação cria um novo rascunho Sage. A página original não é substituída nem publicada automaticamente. Cancelar a prévia não grava dados.</p>';
        $imported=(int)filter_input(INPUT_GET,'imported_id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if($imported&&current_user_can('edit_post',$imported)&&get_post_meta($imported,self::SNAPSHOT,true)) {
            echo '<div class="notice notice-success inline"><p>Rascunho Sage criado. Revise antes de publicar.</p></div><p><a class="button button-primary" href="'.esc_url(admin_url('admin.php?page=sage-page-builder&edit='.$imported)).'">Editar rascunho no Sage</a></p>';
            $token=bin2hex(random_bytes(32));echo '<h2>Recuperação do snapshot</h2><p>Restaurar cria outro rascunho Gutenberg com o conteúdo original. O rascunho Sage e seu histórico permanecem intactos.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
            wp_nonce_field('sage_gb_restore_'.$imported.'_'.$token);echo '<input type="hidden" name="action" value="sage_gutenberg_restore"><input type="hidden" name="imported_id" value="'.esc_attr((string)$imported).'"><input type="hidden" name="request_token" value="'.esc_attr($token).'"><p><label><input type="checkbox" name="confirm_restore" value="yes" required>Confirmo criar a cópia Gutenberg recuperada.</label></p><button class="button">Restaurar cópia do snapshot</button></form>';
        }
        $id=(int)filter_input(INPUT_GET,'source_id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        echo '<h2>Selecionar página de origem</h2><form method="get"><input type="hidden" name="page" value="sage-import-gutenberg"><label>ID da página Gutenberg <input name="source_id" type="number" min="1" value="'.esc_attr((string)($id?:'')).'" required></label> <button class="button">Ver prévia</button></form>';
        if($id) {
            $preview=self::preview($id);
            if(is_wp_error($preview))echo '<p role="alert">'.esc_html($preview->get_error_message()).'</p>';
            else {
                echo '<h2>Prévia da conversão</h2><p>Confira a ordem, os links, a acessibilidade e os estilos. Recursos de tema e blocos dinâmicos podem não ser portáveis.</p>';
                foreach($preview['warnings'] as $warning)echo '<p role="alert">Aviso: '.esc_html($warning).'</p>';
                // The Free renderer validates each converted item and escapes its HTML output.
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentionally rendered, validated widget HTML.
                $builder=self::builder();echo '<div class="sage-import-preview" style="border:1px solid #ccd0d4;padding:20px;max-width:1000px">'.$builder->preview_gutenberg_layout($preview['items']).'</div>';
                if($preview['items']) {
                    $token=bin2hex(random_bytes(32));echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';wp_nonce_field('sage_gb_import_'.$id.'_'.$preview['hash'].'_'.$token);
                    foreach(['action'=>'sage_gutenberg_import','source_id'=>(string)$id,'source_hash'=>$preview['hash'],'request_token'=>$token] as $key=>$value)echo '<input type="hidden" name="'.esc_attr($key).'" value="'.esc_attr($value).'">';
                    echo '<p><label><input type="checkbox" name="confirm_import" value="yes" required>Confirmo criar um novo rascunho e usar o marcador Sage somente nessa cópia. O original ficará intacto.</label></p>';
                    if($preview['warnings'])echo '<p><label><input type="checkbox" name="accept_warnings" value="yes" required>Li os avisos e aceito a conversão parcial; blocos não suportados permanecem no original e snapshot.</label></p>';
                    echo '<button class="button button-primary">Importar do Gutenberg</button> <a class="button" href="'.esc_url(get_edit_post_link($id,'raw')).'">Cancelar e voltar ao Gutenberg</a></form>';
                }
            }
        }
        if(current_user_can('manage_options')) {echo '<hr><h2>Diagnóstico SQL separado</h2><p>Executa apenas SELECT 1 pela conexão protegida. Não salva páginas, não libera SQL reescrito e não registra conteúdo ou credenciais.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';wp_nonce_field('sage_gb_sql_diagnostic');echo '<input type="hidden" name="action" value="sage_gutenberg_sql_diagnostic"><button class="button">Diagnosticar proteção SQL</button></form>';}
        echo '</div>';
    }
    public static function sql_diagnostic() {
        if(!current_user_can('manage_options'))return new WP_Error('sql_forbidden','Sem permissão.',['status'=>403]);
        $callbacks=[];
        foreach($GLOBALS['wp_filter']['query']->callbacks??[] as $priority=>$group)foreach($group as $entry) {
            $cb=$entry['function'];$name=is_string($cb)?$cb:(is_array($cb)?(is_object($cb[0])?get_class($cb[0]):(string)$cb[0]).'::'.(string)$cb[1]:get_debug_type($cb));
            $file='';try{$reflection=is_array($cb)?new ReflectionMethod($cb[0],$cb[1]):new ReflectionFunction($cb);$file=basename((string)$reflection->getFileName()).':'.$reflection->getStartLine();}catch(Throwable $e){}
            $callbacks[]=['priority'=>(int)$priority,'callback'=>$name,'source'=>$file];
        }
        $tx=new Sage_Experimental_Transaction_DB(DB_USER,DB_PASSWORD,DB_NAME,DB_HOST);$tx->suppress_errors(true);
        try {$value=$tx->get_var('SELECT 1');$rejected=$tx->rejected_query();$details=$tx->rejection_diagnostic();}
        finally {$tx->close();}
        return ['probe'=>'SELECT 1','passed'=>(string)$value==='1'&&!$rejected,'sql_rejected'=>$rejected,'comparison'=>$details,'callbacks'=>$callbacks,'policy'=>'Proteção intacta. Divergência exige análise em cópia; nada foi liberado automaticamente.'];
    }
    public static function handle_diagnostic(): void {
        check_admin_referer('sage_gb_sql_diagnostic');$result=self::sql_diagnostic();if(is_wp_error($result))self::fail($result);
        wp_die('<pre>'.esc_html(wp_json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)).'</pre>','Diagnóstico SQL',['response'=>200,'back_link'=>true]);
    }
}
Sage_Gutenberg_Import::boot();
