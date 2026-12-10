<?php
defined('ABSPATH') || exit;

final class EWMO_Delivery {
    const OPTION = 'ewmo_delivery_ids';
    const PAUSE_OPTION = 'ewmo_delivery_paused';

    public static function paused(): bool {
        return (bool)get_option(self::PAUSE_OPTION, false);
    }

    public static function enabled(): array {
        $value = get_option(self::OPTION, array());
        return is_array($value) ? $value : array();
    }

    public static function set_enabled(int $id, bool $enable, string $profile = 'default') {
        if (!current_user_can('manage_options') || !current_user_can('edit_post', $id)) return new WP_Error('ewmo_permission', 'Permission denied.');
        $ids = self::enabled();
        if (!$enable) {
            unset($ids[$id]);
        } else {
            $m = get_post_meta($id, EWMO_Engine::META, true);
            $path = EWMO_Safety::source($id);
            if (!EWMO_Safety::eligible($id) || !EWMO_Safety::manifest($m) || !$path || !is_file($path) || hash_file('sha256', $path) !== ($m['source_hash'] ?? null)) return new WP_Error('ewmo_source', 'Generate fresh derivatives first.');
            if (count($ids) >= 100 && !isset($ids[$id])) return new WP_Error('ewmo_limit', 'Pilot limit reached.');
            $ids[$id] = array('fingerprint'=>$m['fingerprint'], 'mtime'=>filemtime($path), 'bytes'=>filesize($path), 'profile'=>$profile);
            if (!self::candidate($id, $ids[$id])) return new WP_Error('ewmo_derivatives', 'No valid delivery derivatives.');
        }
        update_option(self::OPTION, $ids, false);
        return self::enabled() === $ids ? true : new WP_Error('ewmo_save', 'Could not save delivery setting.');
    }

    private static function candidate(int $id, array $stamp): ?array {
        $m = get_post_meta($id, EWMO_Engine::META, true);
        $path = EWMO_Safety::source($id);
        $url = wp_get_attachment_url($id);
        $u = wp_get_upload_dir();
        if (!EWMO_Safety::eligible($id) || !EWMO_Safety::manifest($m) || !$url || !$path || !is_file($path) || !empty($u['error']) ||
            !in_array(get_post_mime_type($id), array('image/png','image/jpeg'), true) ||
            ($m['fingerprint'] ?? null) !== ($stamp['fingerprint'] ?? null) ||
            !preg_match('/^[a-f0-9]{64}$/D', $m['fingerprint'] ?? '') ||
            filemtime($path) !== ($stamp['mtime'] ?? null) || filesize($path) !== ($stamp['bytes'] ?? null)) return null;
        $base = realpath($u['basedir']);
        if (!$base) return null;
        $base = trailingslashit(wp_normalize_path($base));
        $srcset = array();
        foreach ($m['variants'] ?? array() as $v) {
            if (!is_array($v)) continue;
            $w = (int)($v['width'] ?? 0); $h = (int)($v['height'] ?? 0);
            if ($w < 1 || $h < 1) continue;
            $relative = 'ewmo/'.$id.'/'.$m['fingerprint'].'/webp/'.$w.'x'.$h.'.webp';
            if (($v['file'] ?? '') !== $relative || ($v['mime'] ?? '') !== 'image/webp') continue;
            $file = realpath($base.$relative);
            if (!$file || !EWMO_Safety::exact($base.$relative) || !is_file($file) || filesize($file) !== ($v['bytes'] ?? null) || !EWMO_Engine::public_mode($file)) continue;
            $srcset[$w] = trailingslashit($u['baseurl']).$relative.' '.$w.'w';
        }
        if (!$srcset) return null;
        ksort($srcset);
        $known = array($url => (int)$m['source_width']);
        $meta = wp_get_attachment_metadata($id);
        $registered = wp_get_registered_image_subsizes();
        foreach (array_slice(is_array($meta["sizes"] ?? null) ? $meta["sizes"] : array(),0,100,true) as $name => $size) {
            if (!is_array($size)) continue;
            $w = (int)($size['width'] ?? 0);
            $h = (int)($size['height'] ?? 0);
            $filename = $size['file'] ?? '';
            // Only registered, non-cropped derivatives of the same aspect ratio.
            if (!isset($registered[$name]) || !empty($registered[$name]['crop']) ||
                !$w || !$h || abs($h - $w * $m['source_height'] / $m['source_width']) > 1 ||
                !is_string($filename) || basename($filename) !== $filename) continue;
            $known[trailingslashit(dirname($url)).$filename] = $w;
        }
        return array('url'=>$url, 'srcset'=>implode(', ', $srcset), 'known'=>$known,
            'profile'=>$stamp['profile'] ?? 'default');
    }

    public static function start_document(): void {
        if (self::paused() || !self::enabled() || is_admin() || is_feed() ||
            is_embed() || is_trackback() || is_robots() || is_favicon() ||
            wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST) ||
            sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') return;
        ob_start(array(self::class, 'rewrite_document'), 2097152);
    }

    public static function rewrite_document(string $html, int $phase = PHP_OUTPUT_HANDLER_FINAL): string {
        static $partial = false;
        if (!($phase & PHP_OUTPUT_HANDLER_FINAL)) {
            $partial = true;
            return $html;
        }
        if ($partial || strlen($html) > 2097152 || http_response_code() >= 300 ||
            !preg_match('~^\s*(?:<!doctype\s+html\b[^>]*>\s*)?(?:<!--[\s\S]*?-->\s*)*<html\b~i', $html) ||
            !preg_match('~</html\s*>\s*$~i', $html)) return $html;
        foreach (headers_list() as $header) {
            if (stripos($header, 'Content-Length:') === 0 ||
                stripos($header, 'Content-Disposition:') === 0 ||
                stripos($header, 'Content-Encoding:') === 0 ||
                (stripos($header, 'Content-Type:') === 0 && !preg_match('~^Content-Type:\s*text/html(?:\s*;|\s*$)~i', $header))) return $html;
        }
        return self::rewrite($html);
    }

    public static function rewrite(string $html): string {
        if (strlen($html) > 2097152 || self::paused() || is_admin() || is_feed() || !str_contains(strtolower($html), '<img') || !class_exists('WP_HTML_Tag_Processor')) return $html;
        static $map = null;
        if ($map === null) {
            $map = array();
            foreach (array_slice(self::enabled(),0,100,true) as $id=>$stamp) {
                if (!is_array($stamp)) continue;
                $item = self::candidate((int)$id, $stamp);
                if (!$item) continue;
                foreach ($item['known'] as $known_url => $width) {
                    // Ambiguous URLs must not select the wrong attachment.
                    if (array_key_exists($known_url, $map)) $map[$known_url] = null;
                    else $map[$known_url] = $item;
                }
            }
        }
        if (!$map) return $html;
        // Skip existing pictures and raw-text elements; preserve the complete original img tag.
        $pattern = <<<'REGEX'
~<!--[\s\S]*?(?:-->|\z)|<(picture|script|style|textarea|noscript|template|title|svg|iframe|xmp|plaintext|noembed|noframes)\b(?:[^>"']|"[^"]*"|'[^']*')*>[\s\S]*?(?:</\1\s*>|\z)|<img\b(?:[^>"']|"[^"]*"|'[^']*')*>|<[^>\s](?:[^>"']|"[^"]*"|'[^']*')*>~i
REGEX;
        return preg_replace_callback($pattern, static function ($match) use ($map) {
            if (!empty($match[1]) || str_starts_with($match[0], '<!--')) return $match[0];
            $tag = new WP_HTML_Tag_Processor($match[0]);
            if (!$tag->next_tag('IMG')) return $match[0];
            $src = $tag->get_attribute('src');
            if (!is_string($src) || !isset($map[$src])) return $match[0];
            foreach (array('data-src','data-srcset','data-lazy-src','data-lazy-srcset') as $attribute) {
                if ($tag->get_attribute($attribute) !== null) return $match[0];
            }
            // Accept only known uncropped responsive fallback candidates.
            $fallback = $tag->get_attribute('srcset');
            if ($fallback) {
                if (!is_string($fallback)) return $match[0];
                foreach (explode(',', $fallback) as $part) {
                    if (!preg_match('/^\s*(\S+)\s+(\d+)w\s*$/D', $part, $candidate) ||
                        ($map[$src]['known'][$candidate[1]] ?? 0) !== (int)$candidate[2]) return $match[0];
                }
            }
            $sizes = $tag->get_attribute('sizes');
            if ($map[$src]['profile'] === 'half') $sizes = '(max-width: 782px) 100vw, (max-width: 1200px) 50vw, 600px';
            elseif (!is_string($sizes) || !$sizes) $sizes = '(max-width: '.$map[$src]['known'][$src].'px) 100vw, '.$map[$src]['known'][$src].'px';
            else $sizes = preg_replace('/^auto\s*,\s*/i', '', $sizes);
            return '<picture class="ewmo-picture" style="display:contents"><source type="image/webp" srcset="'.esc_attr($map[$src]['srcset']).'" sizes="'.esc_attr($sizes).'">'.$match[0].'</picture>';
        }, $html) ?? $html;
    }
}



