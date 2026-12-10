<?php
defined('ABSPATH') || exit;

final class EWMO_Library {
    public static function register(): void {
        add_filter('manage_media_columns', array(__CLASS__, 'columns'));
        add_action('manage_media_custom_column', array(__CLASS__, 'column'), 10, 2);
        add_filter('attachment_fields_to_edit', array(__CLASS__, 'fields'), 10, 2);
        add_action('admin_enqueue_scripts', array(__CLASS__, 'assets'));
        add_action('wp_ajax_ewmo_library', array(__CLASS__, 'ajax'));
        add_filter('bulk_actions-upload', array(__CLASS__, 'bulk_menu'));
        add_filter('handle_bulk_actions-upload', array(__CLASS__, 'bulk_handle'), 10, 3);
        add_action('admin_notices', array(__CLASS__, 'notice'));
    }

    private static function allowed(int $id): bool {
        return current_user_can('manage_options') && current_user_can('edit_post', $id) && get_post_type($id) === 'attachment';
    }

    public static function columns(array $columns): array {
        if (current_user_can('manage_options')) $columns['ewmo'] = 'Image optimization';
        return $columns;
    }

    public static function column(string $column, int $id): void {
        if ($column === 'ewmo' && self::allowed($id)) { 
            // Panel performs contextual escaping on every dynamic value.
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo self::panel($id);
        }
    }

    public static function fields(array $fields, WP_Post $post): array {
        if (self::allowed($post->ID) && wp_attachment_is_image($post->ID)) {
            $fields['ewmo_controls'] = array('label'=>'Image optimization', 'input'=>'html', 'html'=>self::panel($post->ID));
        }
        return $fields;
    }

    public static function panel(int $id): string {
        $mime = get_post_mime_type($id);
        if (!in_array($mime, array('image/png','image/jpeg'), true)) return '<span>Not eligible (PNG/JPEG only)</span>';
        if (!EWMO_Safety::eligible($id)) return '<div class="ewmo-control" data-id="'.esc_attr($id).'"><span>Not eligible for public optimization.</span><p><button type="button" class="button ewmo-purge">Remove generated copies</button></p><p class="ewmo-message" role="status" aria-live="polite"></p></div>';
        $m = get_post_meta($id, EWMO_Engine::META, true);
        $ready = EWMO_Safety::manifest($m) && !empty($m['variants']);
        $stamp = EWMO_Delivery::enabled()[$id] ?? null;
        $enabled = $ready && is_array($stamp) && ($stamp['fingerprint'] ?? '') === ($m['fingerprint'] ?? '');
        $quality = $ready ? (int)$m['quality'] : 82;
        ob_start();
        ?>
        <div class="ewmo-control" data-id="<?php echo esc_attr($id); ?>">
            <p><strong><?php echo $ready ? 'Optimized' : 'Not optimized'; ?></strong></p>
            <?php if ($ready):
                $variants = $m['variants'];
                $largest = end($variants);
                $saving = 100 * (1 - $largest['bytes'] / $m['source_bytes']);
            ?>
            <p><?php echo esc_html(size_format($m['source_bytes'], 2).' original / '.size_format($largest['bytes'], 2).' WebP ('.$largest['width'].' px)'); ?><br><strong><?php echo esc_html(number_format_i18n($saving, 1)); ?>% smaller</strong></p>
            <?php endif; ?>
            <label>Quality <select class="ewmo-quality" aria-label="WebP quality">
                <?php foreach (array(70,82,90,$quality) as $q): if (isset($seen[$q])) continue; $seen[$q]=true; ?>
                <option value="<?php echo esc_attr($q); ?>" <?php selected($q,$quality); ?>><?php echo esc_html($q); ?>%</option>
                <?php endforeach; ?>
            </select></label>
            <button type="button" class="button ewmo-generate"><?php echo $ready ? 'Regenerate WebP' : 'Optimize image'; ?></button>
            <p><label><input type="checkbox" class="ewmo-enable" <?php checked($enabled); disabled(!$ready); ?>> Use optimized image</label></p>
            <p><label>Layout <select class="ewmo-profile" <?php disabled(!$ready); ?>><option value="default">Full width</option><option value="half" <?php selected($stamp['profile'] ?? '', 'half'); ?>>Half width</option></select></label></p>
            <p><button type="button" class="button ewmo-purge">Remove generated copies</button></p>
            <small>Original retained. Eligible page content only.</small>
            <p class="ewmo-message" role="status" aria-live="polite"></p>
        </div>
        <?php
        return ob_get_clean();
    }

    public static function assets(string $hook): void {
        if (!current_user_can('manage_options') || !in_array($hook, array('upload.php','post.php','post-new.php','media.php'), true)) return;
        wp_enqueue_script('ewmo-library', plugins_url('../assets/library.js', __FILE__), array('jquery'), EWMO_VERSION, true);
        wp_localize_script('ewmo-library', 'ewmoLibrary', array('url'=>admin_url('admin-ajax.php'), 'nonce'=>wp_create_nonce('ewmo_library')));
        wp_register_style('ewmo-library', false, array(), EWMO_VERSION);
        wp_enqueue_style('ewmo-library');
        wp_add_inline_style('ewmo-library', '.column-ewmo{width:240px}.ewmo-control p{margin:5px 0}.ewmo-control .ewmo-message{overflow-wrap:anywhere}.ewmo-control select{max-width:100%}.ewmo-control button{margin:3px 0}');
    }

    public static function ajax(): void {
        check_ajax_referer('ewmo_library', 'nonce');
        foreach (array("id","operation","quality","enabled","profile") as $field) if (isset($_POST[$field]) && !is_string($_POST[$field])) wp_send_json_error(array("message"=>"Invalid input."),400);
        $id = absint(sanitize_text_field(wp_unslash($_POST['id'] ?? '0')));
        if (!self::allowed($id)) wp_send_json_error(array('message'=>'Permission denied.'),403);
        $operation = sanitize_key(wp_unslash($_POST['operation'] ?? ''));
        if ($operation === 'generate') {
            $result = EWMO_Engine::optimize($id, (int)sanitize_text_field(wp_unslash($_POST['quality'] ?? '82')), 1536);
        } elseif ($operation === 'purge') {
            $result = EWMO_Storage::purge($id) ? true : new WP_Error('ewmo_cleanup','Cleanup incomplete. Retry after other media operations finish.');
        } elseif ($operation === 'delivery') {
            $result = EWMO_Delivery::set_enabled($id, sanitize_key(wp_unslash($_POST['enabled'] ?? '')) === '1', sanitize_key(wp_unslash($_POST['profile'] ?? '')) === 'half' ? 'half' : 'default');
        } else {
            wp_send_json_error(array('message'=>'Invalid operation.'),400);
        }
        if (is_wp_error($result)) wp_send_json_error(array('message'=>$result->get_error_message(), 'html'=>self::panel($id)),400);
        wp_send_json_success(array('html'=>self::panel($id), 'message'=>$operation === 'generate' ? 'WebP generated. Review delivery checkbox.' : ($operation === 'purge' ? 'Generated copies removed. Purge page and CDN caches.' : 'Delivery setting saved. Clear page cache if applicable.')));
    }

    public static function bulk_menu(array $actions): array {
        if (current_user_can('manage_options')) $actions['ewmo_optimize'] = 'Optimize selected images (WebP)';
        return $actions;
    }

    public static function bulk_handle(string $url, string $action, array $ids): string {
        if ($action !== 'ewmo_optimize' || !current_user_can('manage_options')) return $url;
        $ids = array_unique(array_map('absint',$ids));
        $ok = 0; $errors = array();
        // Bound synchronous workload; never silently process a partial selection.
        if (count($ids) > 3) {
            $errors[] = 'Select at most 3 images per batch for safe processing.';
        } else {
            foreach ($ids as $id) {
                if (!self::allowed($id)) { $errors[] = "Attachment $id: permission denied."; continue; }
                $result = EWMO_Engine::optimize($id, 82, 1536);
                if (is_wp_error($result)) $errors[] = "Attachment $id: ".$result->get_error_message();
                else $ok++;
            }
        }
        set_transient('ewmo_bulk_'.get_current_user_id(), array('ok'=>$ok,'errors'=>$errors), 120);
        return add_query_arg('ewmo_bulk', '1', $url);
    }

    public static function notice(): void {
        // Read-only notice; the transient is scoped to the current administrator.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!isset($_GET['ewmo_bulk']) || !current_user_can('manage_options')) return;
        $key = 'ewmo_bulk_'.get_current_user_id();
        $result = get_transient($key);
        if (!is_array($result)) return;
        delete_transient($key);
        echo '<div class="notice notice-info"><p>'.esc_html($result['ok'].' images optimized. Delivery remains opt-in.').'</p>';
        foreach ($result['errors'] as $error) echo '<p>'.esc_html($error).'</p>';
        echo '</div>';
    }
}




