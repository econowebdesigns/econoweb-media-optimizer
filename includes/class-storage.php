<?php
defined('ABSPATH') || exit;
final class EWMO_Storage {
    // Only called after WordPress confirms permanent attachment deletion.
    public static function deleted(int $id, $post): void {
        if ($id < 1 || ($post->post_type ?? '') !== 'attachment') return;
        self::purge($id);
    }

    // Remove only generated files, never original WordPress media.
    public static function purge(int $id): bool {
        if ($id < 1) return false;
        $ids = EWMO_Delivery::enabled();
        if (isset($ids[$id])) {
            unset($ids[$id]);
            update_option(EWMO_Delivery::OPTION, $ids, false);
        }
        $u = wp_get_upload_dir();
        $base = realpath($u['basedir']);
        if (!$base || !empty($u['error'])) return false;
        $root = $base.'/ewmo';
        $dir = $root.'/'.$id;

        $lock = EWMO_Safety::lock($id);
        if (!$lock) {
            if (!wp_next_scheduled('ewmo_cleanup_deleted', array($id))) wp_schedule_single_event(time()+60,'ewmo_cleanup_deleted',array($id));
            return false;
        }
        $ok = true;
        try {
            if (!file_exists($dir) && !is_link($dir)) { delete_post_meta($id, EWMO_Engine::META); return true; }
            if (!self::safe_dir($root) || !self::safe_dir($dir)) return false;
            foreach (new DirectoryIterator($dir) as $generation) {
                if ($generation->isDot() || $generation->isLink() || !$generation->isDir() ||
                    !preg_match('/^[a-f0-9]{64}$/D', $generation->getFilename())) continue;
                $folder = $generation->getPathname();
                $webp = $folder.'/webp';
                if (!self::safe_dir($folder) || !self::safe_dir($webp)) { $ok=false; continue; }
                foreach (new DirectoryIterator($webp) as $file) {
                    if (!$file->isLink() && $file->isFile() &&
                        // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Delete only the exact validated generated path; wp_delete_file permits filters to redirect the path.
                        preg_match('/^\d+x\d+\.webp$/D', $file->getFilename()) && !@unlink($file->getPathname())) $ok=false;
                }
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Remove only empty local directories; never recursively remove unknown files.
                @rmdir($webp);
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Remove only empty local directories; never recursively remove unknown files.
                @rmdir($folder);
            }
            if ($ok) delete_post_meta($id, EWMO_Engine::META);
        } catch (Throwable $e) {
            $ok=false;
        } finally {
            if (self::safe_dir($dir)) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Delete only the exact validated generated path; wp_delete_file permits filters to redirect the path.
                $legacy = $dir."/.lock"; if (EWMO_Safety::exact($legacy)) @unlink($legacy);
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Remove only empty local directories; never recursively remove unknown files.
                @rmdir($dir);
            }
            EWMO_Safety::unlock($lock);
        }
        return $ok;
    }

    public static function retry(int $id): void {
        if (!get_post($id) || !EWMO_Safety::eligible($id)) self::purge($id);
    }

    public static function attachment_changed(int $id): void {
        if (!EWMO_Safety::eligible($id)) self::purge($id);
    }

    public static function changed(int $id, $after, $before): void {
        if ($after->post_type === 'attachment') {
            if (!EWMO_Safety::eligible($id)) self::purge($id);
            return;
        }
        if ($after->post_status === $before->post_status && $after->post_password === $before->post_password) return;
        if ($after->post_status === 'publish' && $after->post_password === '' && is_post_publicly_viewable($after)) return;
        self::restricted_children($id,0);
    }

    public static function restricted_children(int $parent, int $offset): void {
        $post = get_post($parent);
        if (!$post || ($post->post_status === 'publish' && $post->post_password === '' && is_post_publicly_viewable($post))) return;
        $ids = get_posts(array('post_type'=>'attachment','post_status'=>array('inherit','publish','private','draft','pending','trash'),'post_parent'=>$parent,'fields'=>'ids','numberposts'=>100,'offset'=>$offset,'orderby'=>'ID','order'=>'ASC'));
        foreach ($ids as $id) self::purge((int)$id);
        if (count($ids) === 100 && !wp_next_scheduled('ewmo_restricted_children',array($parent,$offset+100))) wp_schedule_single_event(time()+10,'ewmo_restricted_children',array($parent,$offset+100));
    }

    private static function safe_dir(string $path): bool {
        if (is_link($path) || !is_dir($path)) return false;
        $resolved = realpath($path);
        if (!$resolved) return false;
        $expected = wp_normalize_path($path);
        $actual = wp_normalize_path($resolved);
        return DIRECTORY_SEPARATOR === chr(92) ? strcasecmp($expected, $actual) === 0 : $expected === $actual;
    }
    public static function inspect(): array {
        $out = array('files'=>0,'bytes'=>0,'obsolete_files'=>0,'obsolete_bytes'=>0,'truncated'=>false);
        $u = wp_get_upload_dir();
        $root = realpath($u['basedir']);
        if (!$root || is_link($root.'/ewmo') || !is_dir($root.'/ewmo')) return $out;
        $enabled = EWMO_Delivery::enabled();
        $limit = 5000;
        $visited = 0; try { foreach (new DirectoryIterator($root.'/ewmo') as $attachment) {
            if (++$visited > 10000) { $out["truncated"]=true; return $out; }
            if ($attachment->isDot() || $attachment->isLink() || !$attachment->isDir() || !ctype_digit($attachment->getFilename())) continue;
            $id = (int)$attachment->getFilename();
            $m = get_post_meta($id, EWMO_Engine::META, true);
            $current = is_array($m) ? ($m['fingerprint'] ?? '') : '';
            $active = $enabled[$id]['fingerprint'] ?? '';
            foreach (new DirectoryIterator($attachment->getPathname()) as $generation) {
                if (++$visited > 10000) { $out["truncated"]=true; return $out; }
                if ($generation->isDot() || $generation->isLink() || !$generation->isDir() || !preg_match('/^[a-f0-9]{64}$/D',$generation->getFilename())) continue;
                $dir = $generation->getPathname().'/webp';
                if (is_link($dir) || !is_dir($dir)) continue;
                $obsolete = $generation->getFilename() !== $current && $generation->getFilename() !== $active;
                foreach (new DirectoryIterator($dir) as $file) {
                    if (++$visited > 10000) { $out["truncated"]=true; return $out; }
                    if ($file->isDot() || $file->isLink() || !$file->isFile() || !preg_match('/^\d+x\d+\.webp$/D',$file->getFilename())) continue;
                    if ($out['files'] >= $limit) { $out['truncated']=true; return $out; }
                    $bytes = $file->getSize();
                    $out['files']++; $out['bytes'] += $bytes;
                    if ($obsolete) { $out['obsolete_files']++; $out['obsolete_bytes'] += $bytes; }
                }
            }
        }
        } catch (Throwable $e) { $out["truncated"]=true; }
        return $out;
    }
}







