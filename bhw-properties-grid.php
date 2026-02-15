<?php
/**
 * Plugin Name: BHW Properties Grid
 * Description: Registers a Property CPT and provides a [properties_grid] shortcode with AJAX "Load More" tiles.
 * Version: 1.1.0
 * Author: Birdhouse Web Design
 * License: GPLv2 or later
 * Text Domain: bhw-properties-grid
 */

if (!defined('ABSPATH')) {
    exit;
}

define('BHW_PG_VERSION', '1.1.0');
define('BHW_PG_PLUGIN_FILE', __FILE__);
define('BHW_PG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BHW_PG_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once BHW_PG_PLUGIN_DIR . 'includes/class-bhw-properties-grid.php';

register_activation_hook(__FILE__, array('BHW_Properties_Grid', 'activate'));
register_deactivation_hook(__FILE__, array('BHW_Properties_Grid', 'deactivate'));

add_action('plugins_loaded', function () {
    BHW_Properties_Grid::instance();
});
