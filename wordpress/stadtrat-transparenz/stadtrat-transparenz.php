<?php
/**
 * Plugin Name: Stadtrat-Transparenz
 * Description: Transparenzplattform für kommunale Mandate: Anträge, Ausschüsse, Termine, Budget, Berichte und öffentliche RSS-Feeds.
 * Version: 2.0.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Lukas Küffner
 * Text Domain: stadtrat-transparenz
 */
defined('ABSPATH') || exit;
define('STP_DIR', plugin_dir_path(__FILE__));
define('STP_URL', plugin_dir_url(__FILE__));
define('STP_VERSION', '2.0.0');
require_once STP_DIR . 'includes/model.php';
require_once STP_DIR . 'includes/budget-sync.php';
require_once STP_DIR . 'includes/admin.php';
require_once STP_DIR . 'includes/import.php';
require_once STP_DIR . 'includes/public.php';
require_once STP_DIR . 'includes/pages.php';
require_once STP_DIR . 'includes/editorial.php';
require_once STP_DIR . 'includes/rss.php';
require_once STP_DIR . 'includes/launch.php';
require_once STP_DIR . 'includes/legal-181.php';
require_once STP_DIR . 'includes/legal-182.php';
require_once STP_DIR . 'includes/seo.php';
require_once STP_DIR . 'includes/launch-drafts.php';
require_once STP_DIR . 'includes/design-200.php';

add_action('init', 'stp_register_types');
add_action('init', 'stp_maybe_update_budget_claim');
add_action('init', 'stp_register_editorial_taxonomies');
add_action('init', 'stp_register_shortcodes');
add_filter('do_shortcode_tag', 'stp_ag_budget_copy', 99, 2);
add_action('init', 'stp_register_feeds');
add_action('admin_init', 'stp_maybe_update_feed_rewrites');
add_action('admin_init', 'stp_launch_maybe_migrate_address');
add_action('admin_init', 'stp_launch_maybe_migrate_legal_181');
add_action('admin_init', 'stp_launch_maybe_migrate_job');
add_action('admin_init', 'stp_launch_maybe_migrate_legal_182');
add_action('admin_init', 'stp_maybe_migrate_mandate_identity');
add_action('wp_head', 'stp_feed_discovery');
add_action('wp_head', 'stp_seo_head', 5);
add_filter('pre_get_document_title','stp_seo_document_title', 20);
add_action('admin_menu', 'stp_admin_menu');
add_action('add_meta_boxes', 'stp_metaboxes');
add_action('save_post', 'stp_save_meta', 10, 2);
add_action('admin_post_stp_setup', 'stp_setup_action');
add_action('admin_post_stp_sync', 'stp_sync_action');
add_action('admin_post_stp_pages', 'stp_pages_action');
add_action('admin_post_stp_budget', 'stp_budget_action');
add_action('admin_post_stp_launch', 'stp_launch_admin_action');
add_action('template_redirect', 'stp_launch_privacy_defaults');
add_action('transition_post_status', 'stp_launch_privacy_published', 10, 3);
add_filter('wp_insert_post_data', 'stp_launch_publish_guard', 10, 2);
add_filter('rest_pre_insert_page', 'stp_launch_rest_guard', 10, 2);
add_filter('wp_resource_hints', 'stp_launch_resource_hints', 10, 2);
add_filter('render_block_core/group', 'stp_profile_full_portrait', 10, 2);
add_filter('render_block_core/group', 'stp_profile_identity_text', 11, 2);
add_filter('render_block_core/group', 'stp_design_personal_hero', 12, 2);
add_filter('render_block_core/embed', 'stp_launch_external_embed', 10, 2);
add_action('stp_refresh_sources', 'stp_refresh_sources');
add_action('rest_api_init', 'stp_rest_routes');
add_action('wp_enqueue_scripts', 'stp_assets');
add_filter('the_content', 'stp_single_content', 20);
add_filter('the_content', 'stp_portal_page_links', 30);
add_filter('theme_page_templates', 'stp_page_templates');
add_filter('template_include', 'stp_template_include');
register_activation_hook(__FILE__, function () {
    stp_register_types();
    stp_200_register();
    stp_register_editorial_taxonomies();
    stp_register_feeds();
    flush_rewrite_rules(false);
    update_option('stp_rss_rewrite_version', '1', false);
    if (!wp_next_scheduled('stp_refresh_sources')) {
        wp_schedule_event(time() + 300, 'hourly', 'stp_refresh_sources');
    }
});
register_deactivation_hook(__FILE__, function () {
    wp_clear_scheduled_hook('stp_refresh_sources');
    delete_option('stp_rss_rewrite_version');
    delete_option('rewrite_rules');
});
