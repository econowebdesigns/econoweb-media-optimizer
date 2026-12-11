<?php
defined('ABSPATH') || exit;

final class EWMO_Engine {
    const META = '_ewmo_manifest_v1';
    const WIDTHS = array(320,480,768,1024,1280,1536,1920);

    private static function fail(string $message): WP_Error {
        return new WP_Error('ewmo_conversion', $message);
    }

    private static function contained(string $path, string $base): bool {
        $path = wp_normalize_path($path);
        $base = rtrim(wp_normalize_path($base), '/') . '/';
        if (DIRECTORY_SEPARATOR === chr(92)) {
            $path = strtolower($path);
            $base = strtolower($base);
        }
        return str_starts_with($path, $base);
    }

    public static function public_mode(string $file): bool {
        if (DIRECTORY_SEPARATOR === chr(92)) return true;
        clearstatcache(true, $file);
        $mode = @fileperms($file);
        return $mode !== false && ($mode & 0777) === 0644;
    }

    private static function ensure_public_mode(string $file): void {
        if (DIRECTORY_SEPARATOR === chr(92)) return;
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Verified local permission mode; remote filesystem backends cannot guarantee the same local inode.
        if (!self::public_mode($file)) @chmod($file, 0644);
        if (!self::public_mode($file)) throw new RuntimeException('Public WebP permissions could not be verified (expected 0644). Delivery must remain disabled.');
    }

    public static function optimize(int $id, int $quality = 82, int $max_width = 1536) {
        if (!current_user_can('manage_options') || !current_user_can('edit_post', $id)) return self::fail('Permission denied.');
        if ($quality < 60 || $quality > 95 || $max_width < 320 || $max_width > 1920) return self::fail('Invalid quality or width.');
        if (!function_exists('imagewebp') || !function_exists('imagecreatefromwebp') || !function_exists('gd_info') || empty(gd_info()['WebP Support'])) return self::fail('GD WebP encoding or decoding is unavailable.');
        if (get_post_type($id) !== 'attachment') return self::fail('Not an attachment.');
        if (!EWMO_Safety::eligible($id)) return self::fail("Only eligible public media can be optimized.");
        $mime = get_post_mime_type($id);
        if (!in_array($mime, array('image/png','image/jpeg'), true)) return self::fail('Phase 3 supports static PNG and JPEG sources only.');
        $uploads = wp_get_upload_dir();
        $base = realpath($uploads['basedir']);
        $original = EWMO_Safety::source($id);
        $source = is_string($original) ? realpath($original) : false;
        if (!$base || !$source || !self::contained($source,$base) || !is_file($source) || is_link($original)) return self::fail('Source is not a readable local upload.');
        $bytes = filesize($source);
        if (!$bytes || $bytes > 16*1024*1024) return self::fail('Source exceeds the 16 MiB safety limit or is empty.');
        $info = @getimagesize($source);
        if (!$info || $info['mime'] !== $mime || $info[0]*$info[1] > 12000000) return self::fail('Invalid image or exceeds 12 megapixels.');
        $memory = wp_convert_hr_to_bytes(ini_get('memory_limit'));
        $estimate = $info[0]*$info[1]*16 + 32*1024*1024;
        if ($memory > 0 && memory_get_usage(true) + $estimate > $memory) return self::fail('Insufficient PHP memory for safe processing.');
        if ($mime === 'image/png') {
            $data = file_get_contents($source);
            if ($data === false || strpos($data,'acTL') !== false) return self::fail('Animated or unreadable PNG skipped.');
            unset($data);
        }
        if ($mime === 'image/jpeg') {
            if (!function_exists('exif_read_data')) return self::fail('EXIF support required for JPEG orientation safety.');
            $exif = @exif_read_data($source);
            if (!empty($exif['Orientation']) && (int)$exif['Orientation'] !== 1) return self::fail('Non-normal EXIF orientation skipped in this release.');
        }
        $hash = hash_file('sha256',$source);
        if (!$hash) return self::fail('Cannot fingerprint source.');
        $fingerprint = hash('sha256', $hash . '|webp|gd|' . $quality . '|' . $max_width . '|v1');
        $relative = 'ewmo/' . $id . '/' . $fingerprint . '/webp';
        $dir = $base . '/' . $relative;
        $lock = EWMO_Safety::lock($id);
        if (!$lock) return self::fail("Another media operation is running.");
        $created = array();
        $temp = null;
        try {
            // Bypass potentially stale post cache after obtaining the attachment lock.
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared existence check must bypass stale object caches during concurrent attachment deletion.
            if ($wpdb->get_var($wpdb->prepare("SELECT post_type FROM {$wpdb->posts} WHERE ID = %d", $id)) !== 'attachment') throw new RuntimeException('Attachment was deleted.');
            if (!EWMO_Safety::eligible($id)) throw new RuntimeException("Media is no longer eligible.");
            $current = $base;
            foreach (explode("/", $relative) as $part) {
                $current .= "/".$part;
                if (is_link($current) || (!is_dir($current) && !wp_mkdir_p($current)) || !EWMO_Safety::exact($current,true)) throw new RuntimeException("Unsafe derivative directory.");
            }
            $image = $mime === 'image/png' ? @imagecreatefrompng($source) : @imagecreatefromjpeg($source);
            if (!$image) throw new RuntimeException('Decode failed.');
            $limit = min($info[0], $max_width);
            $widths = array_values(array_filter(self::WIDTHS, fn($w) => $w <= $limit));
            $widths[] = $limit;
            $widths = array_unique($widths);
            sort($widths);
            $variants = array();
            foreach ($widths as $width) {
                $height = max(1,(int)round($info[1]*$width/$info[0]));
                $canvas = imagecreatetruecolor($width,$height);
                if (!$canvas) throw new RuntimeException('Allocation failed.');
                imagealphablending($canvas,false);
                imagesavealpha($canvas,true);
                imagefill($canvas,0,0,imagecolorallocatealpha($canvas,0,0,0,127));
                if (!imagecopyresampled($canvas,$image,0,0,0,0,$width,$height,$info[0],$info[1])) throw new RuntimeException('Resize failed.');
                $name = $width . 'x' . $height . '.webp';
                $file = $dir . '/' . $name;
                if (is_link($file)) throw new RuntimeException('Unsafe output path.');
                if (!file_exists($file)) {
                    $temp = tempnam($dir,'ewmo-');
                    if (!$temp || dirname(realpath($temp)) !== realpath($dir)) throw new RuntimeException('Cannot stage output.');
                    if (!@imagewebp($canvas,$temp,$quality)) throw new RuntimeException('WebP encode failed.');
                    $probe = @getimagesize($temp);
                    if (!$probe || $probe['mime'] !== 'image/webp' || $probe[0] !== $width || $probe[1] !== $height || !@imagecreatefromwebp($temp)) throw new RuntimeException('WebP validation failed.');
                    // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Delete only the exact validated generated path; wp_delete_file permits filters to redirect the path.
                    if (filesize($temp) >= $bytes * 0.95) { unlink($temp); $temp=null; continue; }
                    // tempnam creates private files on Unix; public image derivatives must be readable by the web server.
                    self::ensure_public_mode($temp);
                    // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic same-directory publish is required; filesystem move can fall back to copy and delete.
                    if (!rename($temp,$file)) throw new RuntimeException('Cannot publish derivative.');
                    $temp=null;
                    $created[]=$file;
                }
                $probe = @getimagesize($file);
                if (!$probe || $probe['mime'] !== 'image/webp' || $probe[0] !== $width || $probe[1] !== $height || !@imagecreatefromwebp($file)) throw new RuntimeException('Existing derivative invalid.');
                // Repair permissions on valid derivatives created by earlier versions.
                self::ensure_public_mode($file);
                $size = filesize($file);
                if ($size >= $bytes * 0.95) continue;
                $variants[] = array('file'=>$relative.'/'.$name,'width'=>$width,'height'=>$height,'bytes'=>$size,'mime'=>'image/webp');
            }
            if (!$variants) throw new RuntimeException('No useful size savings.');
            if (hash_file('sha256',$source) !== $hash) throw new RuntimeException('Source changed during processing.');
            $manifest = array('version'=>1,'source_hash'=>$hash,'fingerprint'=>$fingerprint,'source_bytes'=>$bytes,'source_width'=>$info[0],'source_height'=>$info[1],'quality'=>$quality,'max_width'=>$max_width,'variants'=>$variants,'delivery_enabled'=>false);
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared existence check must bypass stale object caches during concurrent attachment deletion.
            if (!EWMO_Safety::eligible($id) || $wpdb->get_var($wpdb->prepare("SELECT post_type FROM {$wpdb->posts} WHERE ID = %d", $id)) !== "attachment") throw new RuntimeException("Attachment changed or was deleted.");
            $old = get_post_meta($id,self::META,true);
            if ($old !== $manifest && !update_post_meta($id,self::META,$manifest)) throw new RuntimeException('Could not save manifest.');
            return $manifest;
        } catch (Throwable $e) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Delete only the exact validated generated path; wp_delete_file permits filters to redirect the path.
            foreach ($created as $file) { if (is_file($file) && !is_link($file)) @unlink($file); }
            return self::fail($e instanceof RuntimeException ? $e->getMessage() : 'Image processing failed.');
        } finally {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Delete only the exact validated generated path; wp_delete_file permits filters to redirect the path.
            if ($temp && is_file($temp)) @unlink($temp);
            flock($lock,LOCK_UN);
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Release native local flock handle on every exit path.
            fclose($lock);
        }
    }
}




