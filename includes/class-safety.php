<?php
defined('ABSPATH') || exit;
final class EWMO_Safety {
    public static function exact(string $path, bool $directory = false): bool {
        $real = realpath($path);
        if (!$real || is_link($path) || ($directory ? !is_dir($path) : !is_file($path))) return false;
        $a = wp_normalize_path($path); $b = wp_normalize_path($real);
        return DIRECTORY_SEPARATOR === chr(92) ? strcasecmp($a,$b) === 0 : $a === $b;
    }
    public static function source(int $id): ?string {
        $u = wp_get_upload_dir();
        $base = realpath($u['basedir']);
        $path = get_attached_file($id, true);
        if (!$base || !empty($u['error']) || !is_string($path) || !self::exact($path)) return null;
        $prefix = rtrim(wp_normalize_path($base),'/').'/';
        $normalized = wp_normalize_path($path);
        if (DIRECTORY_SEPARATOR === chr(92)) { $prefix=strtolower($prefix); $normalized=strtolower($normalized); }
        if (!str_starts_with($normalized,$prefix) || str_starts_with($normalized,$prefix.'ewmo/')) return null;
        $size = filesize($path);
        return $size > 0 && $size <= 16*1024*1024 && @file_get_contents($path,false,null,0,1) !== false ? $path : null;
    }
    public static function eligible(int $id): bool {
        $post = get_post($id);
        if (!$post || $post->post_type !== 'attachment' || !in_array($post->post_status,['inherit','publish'],true) || $post->post_password !== '') return false;
        if ($post->post_parent) {
            $parent = get_post($post->post_parent);
            if (!$parent || $parent->post_status !== 'publish' || $parent->post_password !== '' || !is_post_publicly_viewable($parent)) return false;
        }
        if (!self::source($id)) return false;
        // Integration hook is veto-only; protected media systems must explicitly deny their media.
        return (bool)apply_filters('ewmo_public_media_allowed', true, $id);
    }
    public static function manifest($m): bool {
        if (!is_array($m) || !is_array($m["variants"] ?? null) || count($m["variants"]) > 8) return false;
        foreach ($m["variants"] as $v) if (!is_array($v) || !is_int($v["width"] ?? null) || $v["width"] < 1 || !is_int($v["height"] ?? null) || $v["height"] < 1 || !is_int($v["bytes"] ?? null) || $v["bytes"] < 1) return false;
        return is_array($m) && is_string($m['fingerprint'] ?? null) && preg_match('/^[a-f0-9]{64}$/D',$m['fingerprint']) &&
            is_string($m['source_hash'] ?? null) && preg_match('/^[a-f0-9]{64}$/D',$m['source_hash']) &&
            is_int($m['source_width'] ?? null) && $m['source_width'] > 0 &&
            is_int($m['source_height'] ?? null) && $m['source_height'] > 0 &&
            $m['source_width']*$m['source_height'] <= 12000000 &&
            is_int($m['source_bytes'] ?? null) && $m['source_bytes'] > 0 &&
            is_array($m['variants'] ?? null) && count($m['variants']) <= 8;
    }
    // Persistent striped locks avoid unlink/recreate races; at most 64 attachment locks.
    public static function lock(int $id) {
        $u = wp_get_upload_dir(); $base = realpath($u['basedir']);
        if (!$base || !empty($u['error'])) return false;
        foreach ([$base.'/ewmo', $base.'/ewmo/.locks'] as $dir) {
            if (is_link($dir) || (!is_dir($dir) && !wp_mkdir_p($dir)) || !self::exact($dir,true)) return false;
        }
        $path = $base.'/ewmo/.locks/'.($id % 64).'.lock';
        if (is_link($path) || (file_exists($path) && !self::exact($path))) return false;
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Persistent local file handle is required for flock across concurrent requests.
        $lock = @fopen($path,'c');
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Release native local flock handle on every exit path.
        if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) { if ($lock) fclose($lock); return false; }
        return $lock;
    }
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Release native local flock handle on every exit path.
    public static function unlock($lock): void { flock($lock,LOCK_UN); fclose($lock); }
}


