<?php
/**
 * Plugin Name: Jenish Search Tracker
 * Plugin URI: https://wordpress.org/plugins/jenish-search-tracker/
 * Description: Tracks anonymous website search activity for analytics purposes.
 * Version: 1.0.1
 * Author: Jenish Kotiya
 * Author URI: https://profiles.wordpress.org/jenish1234/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: jenish-search-tracker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin Constants (Prefixed)
 */
define( 'JST_VERSION', '1.0.1' );
define( 'JST_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'JST_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Activation Hook
 */
require_once JST_PLUGIN_PATH . 'includes/class-jst-database.php';
register_activation_hook( __FILE__, array( 'JST_Database', 'create_table' ) );

/**
 * Load Core Plugin Files
 */
require_once JST_PLUGIN_PATH . 'includes/class-jst-tracker.php';
require_once JST_PLUGIN_PATH . 'includes/class-jst-admin.php';


function jst_enqueue_assets($hook) {

    if ($hook !== 'toplevel_page_jst-search-tracker') {
        return;
    }
    wp_enqueue_style( 'jst-style', plugin_dir_url(__FILE__) . 'assets/css/style.css');

    wp_enqueue_script( 'jst-live-search', plugin_dir_url(__FILE__) . 'assets/js/live-search.js');
    wp_localize_script('jst-live-search', 'jst_ajax', array(

        'ajax_url' => admin_url('admin-ajax.php')

    ));
}

add_action('admin_enqueue_scripts', 'jst_enqueue_assets');


add_action('wp_ajax_live_search', 'jst_live_search');

function jst_live_search() {
    global $wpdb;

    $keyword = sanitize_text_field($_POST['keyword']);
    $table = $wpdb->prefix . 'jst_visitor_logs';

    $results = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT 
                visitor_id,
                ip_address,
                country,
                region,
                city,
                COUNT(*) AS visit_count,
                MIN(visited_at) AS first_visit,
                MAX(visited_at) AS last_visit
            FROM {$table}
            WHERE 
                visitor_id LIKE %s OR
                ip_address LIKE %s OR
                country LIKE %s OR
                region LIKE %s OR
                city LIKE %s
            GROUP BY visitor_id
            ORDER BY last_visit DESC",
            "%$keyword%",
            "%$keyword%",
            "%$keyword%",
            "%$keyword%",
            "%$keyword%"
        )
    );

    if ($results) {
        foreach ($results as $row) {
            echo '<tr>
                <td>'.esc_html($row->visitor_id).'</td>
                <td>'.esc_html($row->ip_address).'</td>
                <td>'.esc_html($row->visit_count).'</td>
                <td>'.esc_html($row->country ?: '-').'</td>
                <td>'.esc_html($row->region ?: '-').'</td>
                <td>'.esc_html($row->city ?: '-').'</td>
                <td>'.esc_html($row->first_visit).'</td>
                <td>'.esc_html($row->last_visit).'</td>
            </tr>';
        }
    } else {
        echo '<tr><td colspan="8">No results found</td></tr>';
    }

    wp_die();
}