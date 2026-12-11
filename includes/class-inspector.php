<?php
defined('ABSPATH') || exit;

final class EWMO_Inspector {
    private const FLAG = 'ewmo_inspect';
    private const NONCE = 'ewmo_inspect_view';

    public static function register(): void {
        add_action('init', array(__CLASS__, 'mark_uncacheable'), 0);
        add_action('template_redirect', array(__CLASS__, 'cache_guard'), 0);
        add_action('admin_bar_menu', array(__CLASS__, 'toolbar'), 100);
        add_action('wp_enqueue_scripts', array(__CLASS__, 'assets'));
    }

    private static function allowed(): bool {
        return !is_admin() && !is_feed() && !is_preview() && is_user_logged_in()
            && current_user_can('manage_options') && is_admin_bar_showing()
            && !(defined('REST_REQUEST') && REST_REQUEST);
    }

    private static function active(): bool {
        return self::allowed() && isset($_GET[self::FLAG]) && is_string($_GET[self::FLAG])
            && (bool)wp_verify_nonce(sanitize_text_field(wp_unslash($_GET[self::FLAG])), self::NONCE);
    }

    public static function mark_uncacheable(): void {
        if (!self::active()) return;
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Established cache-plugin interoperability constant; renaming would break cache exclusion.
        if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    }

    public static function cache_guard(): void {
        if (!self::active()) return;
        nocache_headers();
        if (!headers_sent()) {
            header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0', true);
            header('Referrer-Policy: no-referrer', true);
        }
    }

    public static function toolbar(WP_Admin_Bar $bar): void {
        if (!self::allowed()) return;
        $active = self::active();
        $url = remove_query_arg(self::FLAG);
        if (!$active) $url = add_query_arg(self::FLAG, wp_create_nonce(self::NONCE), $url);
        $bar->add_node(array('id'=>'ewmo-inspector', 'title'=>$active ? 'Stop inspecting images' : 'Inspect images',
            'href'=>esc_url($url), 'meta'=>array('title'=>$active ? 'Turn off image diagnostics' : 'Show read-only image delivery diagnostics')));
    }

    public static function assets(): void {
        if (!self::active()) return;
        $uploads = wp_get_upload_dir();
        if (!empty($uploads['error'])) return;
        wp_enqueue_style('ewmo-inspector', plugins_url('../assets/inspector.css', __FILE__), array(), EWMO_VERSION);
        wp_enqueue_script('ewmo-inspector', plugins_url('../assets/inspector.js', __FILE__), array(), EWMO_VERSION, true);
        $stats = array();
        foreach (array_slice(EWMO_Delivery::enabled(), 0, 100, true) as $id => $stamp) {
            if (!current_user_can('edit_post', (int)$id)) continue;
            $m = get_post_meta((int)$id, EWMO_Engine::META, true);
            if (!EWMO_Safety::eligible((int)$id) || !EWMO_Safety::manifest($m) || !is_array($stamp) || ($m['fingerprint'] ?? '') !== ($stamp['fingerprint'] ?? '') ||
                !preg_match('/^[a-f0-9]{64}$/D', $m['fingerprint'] ?? '') || empty($m['source_bytes'])) continue;
            foreach ($m['variants'] ?? array() as $variant) {
                $w = (int)($variant['width'] ?? 0); $h = (int)($variant['height'] ?? 0);
                $bytes = (int)($variant['bytes'] ?? 0);
                if ($w < 1 || $h < 1 || $bytes < 1) continue;
                $key = $id.'/'.$m['fingerprint'].'/webp/'.$w.'x'.$h.'.webp';
                $stats[$key] = array('bytes'=>$bytes, 'original'=>(int)$m['source_bytes']);
            }
        }
        wp_localize_script('ewmo-inspector', 'ewmoInspector', array('base'=>trailingslashit($uploads['baseurl']).'ewmo/', 'stats'=>$stats));
    }
}

