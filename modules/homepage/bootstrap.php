<?php
/**
 * Platform content for the Faast homepage.
 *
 * @package Sports_Player_Platform
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-spp-homepage.php';
require_once __DIR__ . '/class-spp-coach-directory.php';

SPP_Coach_Directory::register();
require_once __DIR__ . '/class-spp-tournaments.php';
SPP_Tournaments::register();

add_action( 'init', array( SPP_Homepage::class, 'register_content' ) );
add_action( 'wp_loaded', array( SPP_Homepage::class, 'register_rewrites' ) );
add_action( 'add_meta_boxes_spp_event', array( SPP_Homepage::class, 'add_event_settings' ) );
add_action( 'save_post_spp_event', array( SPP_Homepage::class, 'save_event_settings' ) );
add_action( 'admin_notices', array( SPP_Homepage::class, 'event_notice' ) );
add_action( 'pre_get_posts', array( SPP_Homepage::class, 'filter_event_archive' ) );
add_filter( 'the_content', array( SPP_Homepage::class, 'event_details' ) );
