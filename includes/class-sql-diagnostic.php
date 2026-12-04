<?php
if (!defined('ABSPATH')) exit;
/** Read-only, sanitized attribution. Classification never authorizes modified SQL. */
final class Sage_Builder_SQL_Diagnostic {
    public static function callbacks(): array {
        $rows=[];
        foreach($GLOBALS['wp_filter']['query']->callbacks??[] as $priority=>$group)foreach($group as $entry) {
            $cb=$entry['function'];$name=is_string($cb)?$cb:(is_array($cb)?(is_object($cb[0]??null)?get_class($cb[0]):(string)($cb[0]??'')).'::'.(string)($cb[1]??''):get_debug_type($cb));
            $source='';
            try {$ref=is_array($cb)?new ReflectionMethod($cb[0],$cb[1]):new ReflectionFunction($cb);$source=basename((string)$ref->getFileName()).':'.$ref->getStartLine();}catch(Throwable $e){}
            $rows[]=['priority'=>(int)$priority,'callback'=>substr($name,0,180),'source'=>substr($source,0,180)];
            if(count($rows)>=50)return $rows;
        }
        return $rows;
    }
    /**
     * Return the EXACT original SQL only if a hosting filter appended inert C-style
     * comments. Never run the filtered text and never normalize a changed statement.
     * Reject optimizer hints, MySQL executable comments and MariaDB executable comments.
     */
    public static function original_if_inert_comment_suffix($expected, $filtered): ?string {
        if (!is_string($expected) || !is_string($filtered) || $expected === '' || !str_starts_with($filtered, $expected)) return null;
        $suffix = substr($filtered, strlen($expected));
        if ($suffix === '' || strlen($suffix) > 4096 || strpos($suffix, '/*') === false) return null;
        // Only ASCII SQL whitespace outside comments. The entire suffix must parse.
        $safe = '~\A[ \t\r\n]*(?:/\*(?![!+]|[mM]!)(?:[^*]|\*(?!/))*\*/[ \t\r\n]*)+\z~sD';
        return preg_match($safe, $suffix) === 1 ? $expected : null;
    }

    public static function comparison($expected,$filtered): array {
        $kind='unknown';if(is_string($expected)&&preg_match('/^\s*([A-Z]+)/i',$expected,$m))$kind=strtoupper($m[1]);
        $difference='changed_statement';
        if(is_string($expected)&&is_string($filtered)&&str_starts_with($filtered,$expected)) {
            $suffix=substr($filtered,strlen($expected));
            if(strlen($suffix)<=4096&&preg_match('~\A\s*(?:/\*(?![!+])(?:[^*]|\*(?!/))*\*/\s*)+\z~sD',$suffix))$difference='trailing_plain_comment_candidate';
        }
        return ['statement_kind'=>$kind,'difference'=>$difference,'expected_sha256'=>is_string($expected)?hash('sha256',$expected):null,'filtered_sha256'=>is_string($filtered)?hash('sha256',$filtered):null,'expected_bytes'=>is_string($expected)?strlen($expected):0,'filtered_bytes'=>is_string($filtered)?strlen($filtered):0,'callbacks'=>self::callbacks(),'policy'=>'Rejected. Classification is evidence only, not permission to rewrite SQL.'];
    }
}
