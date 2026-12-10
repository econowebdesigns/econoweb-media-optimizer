<?php
defined('ABSPATH') || exit;

final class EWMO_Admin {
    public static function register(): void {
        add_media_page(
            __('Media Optimizer', 'econoweb-media-optimizer'),
            __('Media Optimizer', 'econoweb-media-optimizer'),
            'manage_options',
            'ewmo-overview',
            array(__CLASS__, 'render')
        );
    }

    public static function render(): void {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'econoweb-media-optimizer'), '', array('response' => 403));
        }
        $saved = false;
        if (isset($_POST['ewmo_save_settings'])) {
            check_admin_referer('ewmo_settings');
            update_option(EWMO_Delivery::PAUSE_OPTION, isset($_POST['ewmo_pause']) ? 1 : 0, false);
            update_option(EWMO_Upload::OPTION, isset($_POST['ewmo_auto']) ? 1 : 0, false);
            $saved = true;
        }
        $query = new WP_Query(array(
            'post_type' => 'attachment',
            'post_status' => 'inherit',
            'post_mime_type' => 'image',
            'posts_per_page' => 1,
            'fields' => 'ids',
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ));
        $capabilities = EWMO_Capabilities::inspect();
        $storage = EWMO_Storage::inspect();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Econoweb Media Optimizer', 'econoweb-media-optimizer'); ?></h1>
            <p><?php /* translators: %s is the plugin version. */ echo esc_html(sprintf(__('Version %s - Image optimization and delivery overview.', 'econoweb-media-optimizer'), EWMO_VERSION)); ?></p>
            <h2><?php esc_html_e('Media overview', 'econoweb-media-optimizer'); ?></h2>
            <p><?php /* translators: %d is the number of image attachments. */ echo esc_html(sprintf(__('Registered image attachments: %d', 'econoweb-media-optimizer'), $query->found_posts)); ?></p>
            <p><?php echo esc_html(sprintf('Attachments configured for optimized delivery: %d', count(EWMO_Delivery::enabled()))); ?></p>
            <h2><?php esc_html_e('Server image editor support', 'econoweb-media-optimizer'); ?></h2>
            <table class="widefat striped" style="max-width:640px">
                <thead><tr><th scope="col"><?php esc_html_e('Format', 'econoweb-media-optimizer'); ?></th><th scope="col">GD</th><th scope="col">Imagick</th></tr></thead>
                <tbody>
                <?php foreach ($capabilities as $mime => $editors) : ?>
                    <tr><th scope="row"><?php echo esc_html($mime); ?></th>
                    <?php foreach ($editors as $supported) : ?>
                        <td><?php echo esc_html($supported ? __('Supported', 'econoweb-media-optimizer') : __('Unavailable', 'econoweb-media-optimizer')); ?></td>
                    <?php endforeach; ?></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <h2>Optimized storage</h2>
            <p><?php echo esc_html(sprintf('%d WebP files, %s total%s', $storage['files'], size_format($storage['bytes'],2), $storage['truncated'] ? ' (scan limited)' : '')); ?></p>
            <p><?php echo esc_html(sprintf('Cleanup candidates: %d files (%s).', $storage['obsolete_files'], size_format($storage['obsolete_bytes'],2))); ?> Old generations may still be referenced by cached pages; old generations are retained until the attachment is permanently deleted.</p>
            <h2>Global settings</h2>
            <div class="notice notice-warning inline"><p>Public media only: generated WebP files are publicly readable. Do not optimize confidential or access-controlled media. When WordPress detects a privacy change, generated copies are removed; verify cleanup and purge caches. For third-party restrictions, use Remove generated copies. Membership and media protection plugins require compatibility review.</p></div>
            <?php if ($saved): ?><div class="notice notice-success inline"><p>Settings saved. Clear any page caches after delivery changes.</p></div><?php endif; ?>
            <p><strong>Delivery status:</strong> <?php echo EWMO_Delivery::paused() ? 'Paused globally' : 'Individual settings active'; ?></p>
            <form method="post">
                <?php wp_nonce_field('ewmo_settings'); ?>
                <p><label><input type="checkbox" name="ewmo_pause" value="1" <?php checked(EWMO_Delivery::paused()); ?>> Pause optimized delivery on the entire website</label><br>Original delivery resumes without losing individual preferences or generated files.</p>
                <p><label><input type="checkbox" name="ewmo_auto" value="1" <?php checked(EWMO_Upload::enabled()); ?>> Automatically optimize new PNG/JPEG uploads by administrators</label><br>Uses quality 82 and maximum width 1536. Delivery remains opt-in; unsupported images are skipped.</p>
                <?php submit_button('Save settings', 'primary', 'ewmo_save_settings'); ?>
            </form>
            <h2>Manage images</h2>
            <p>Optimize images and control WebP delivery directly in the Media Library. Original files are preserved.</p>
            <p><a class="button button-primary" href="<?php echo esc_url(admin_url('upload.php?mode=list')); ?>">Open Media Library</a></p>
            <p>In list view, use the Image optimization column or select up to three images and choose Optimize selected images (WebP). In grid view, open an image to access its optimization controls.</p>
            <p>Check Use optimized image to enable delivery; uncheck it to restore the original. Clear page caches after changing delivery.</p>
            <h2>Verify image delivery</h2>
            <p>Visit a front-end page while logged in as an administrator and select Inspect images in the WordPress toolbar. The inspector reports the image actually loaded by your browser.</p>
        </div>
        <?php
    }
}





