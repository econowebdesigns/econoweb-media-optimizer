<?php
defined('ABSPATH') || exit;

final class EWMO_Capabilities {
    public static function inspect(): array {
        $result = array();
        foreach (array('image/jpeg', 'image/png', 'image/webp', 'image/avif') as $mime) {
            $result[$mime] = array(
                'gd' => wp_image_editor_supports(array('mime_type' => $mime, 'methods' => array('save'))) &&
                    class_exists('WP_Image_Editor_GD') && WP_Image_Editor_GD::test() && WP_Image_Editor_GD::supports_mime_type($mime),
                'imagick' => class_exists('WP_Image_Editor_Imagick') && WP_Image_Editor_Imagick::test() && WP_Image_Editor_Imagick::supports_mime_type($mime),
            );
        }
        return $result;
    }
}
