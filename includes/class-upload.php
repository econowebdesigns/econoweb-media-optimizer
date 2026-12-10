<?php
defined('ABSPATH') || exit;
final class EWMO_Upload {
    const OPTION = 'ewmo_auto_upload';
    private static array $new = array();

    public static function enabled(): bool {
        return (bool)get_option(self::OPTION, false);
    }
    public static function register(): void {
        add_action('add_attachment', array(__CLASS__, 'remember'));
        add_filter('wp_generate_attachment_metadata', array(__CLASS__, 'process'), 99, 3);
    }
    public static function remember(int $id): void {
        if (self::enabled() && current_user_can('manage_options') && current_user_can('edit_post', $id)) self::$new[$id] = true;
    }
    public static function process($metadata, int $id, string $context = 'create') {
        if ($context !== 'create' || empty(self::$new[$id]) || !self::enabled()) return $metadata;
        unset(self::$new[$id]);
        if (!in_array(get_post_mime_type($id), array('image/png','image/jpeg'), true)) return $metadata;
        // Never interrupt a normal upload or enable visitor delivery automatically.
        try { EWMO_Engine::optimize($id, 82, 1536); } catch (Throwable $e) { /* Manual optimization remains available. */ }
        return $metadata;
    }
}