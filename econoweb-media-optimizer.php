<?php
/**
 * Plugin Name: Econoweb Media Optimizer
 * Description: Local-first image optimization with responsive, backward-compatible delivery.
 * Version: 0.9.0
 * Author: Econoweb Designs
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Requires at least: 6.5
 * Requires PHP: 8.2
 * Text Domain: econoweb-media-optimizer
 */
defined('ABSPATH') || exit;
define('EWMO_VERSION', '0.9.0');
require_once __DIR__ . '/includes/class-capabilities.php';
require_once __DIR__ . '/includes/class-safety.php';
require_once __DIR__ . '/includes/class-engine.php';
require_once __DIR__ . '/includes/class-delivery.php';
require_once __DIR__ . '/includes/class-admin.php';
add_action('admin_menu', array('EWMO_Admin', 'register'));


add_action('template_redirect', array('EWMO_Delivery', 'start_document'), 100);
add_filter('the_content', array('EWMO_Delivery', 'rewrite'), 100);
// Classic featured images and block-theme featured images (including Query Loop).
add_filter('post_thumbnail_html', array('EWMO_Delivery', 'rewrite'), 100);
add_filter('render_block_core/post-featured-image', array('EWMO_Delivery', 'rewrite'), 100);
add_filter('render_block_core/image', array('EWMO_Delivery', 'rewrite'), 100);

require_once __DIR__ . '/includes/class-library.php';
EWMO_Library::register();

require_once __DIR__ . '/includes/class-inspector.php';
EWMO_Inspector::register();

require_once __DIR__ . '/includes/class-upload.php';
EWMO_Upload::register();

require_once __DIR__ . '/includes/class-storage.php';
add_action('deleted_post', array('EWMO_Storage', 'deleted'), 10, 2);



add_action('ewmo_cleanup_deleted', array('EWMO_Storage', 'retry'));

add_action('post_updated', array('EWMO_Storage', 'changed'), 10, 3);
add_action('ewmo_restricted_children', array('EWMO_Storage', 'restricted_children'), 10, 2);
add_action('edit_attachment', array('EWMO_Storage', 'attachment_changed'));

