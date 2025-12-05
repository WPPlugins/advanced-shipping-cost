<?php

/**
 * Plugin Name: Advanced WooCommerce Shipping
 * Plugin URI: https://wordpress.org/plugins/advanced-shipping-cost/
 * Description: Flexible and complex shipping cost solution for WooCommerce. Calculate rates by weight, volume, or quantity with easy-to-define rules.
 * Version: 1.0.0
 * Author: Codiepress
 * Author URI: https://codiepress.com/plugins/advanced-shipping-cost-pro/
 * Text Domain: advanced-shipping-cost
 * 
 * Requires Plugins: woocommerce
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * 
 * License: GPLv3 or later
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 */

if (!defined('ABSPATH')) {
	exit;
}

define('ADVANCED_SHIPPING_COST_FILE', __FILE__);
define('ADVANCED_SHIPPING_COST_VERSION', '1.0.0');
define('ADVANCED_SHIPPING_COST_BASENAME', plugin_basename(__FILE__));
define('ADVANCED_SHIPPING_COST_URI', trailingslashit(plugins_url('/', __FILE__)));
define('ADVANCED_SHIPPING_COST_PATH', trailingslashit(plugin_dir_path(__FILE__)));

/**
 * Check PHP version. Show notice if version of PHP less than our 7.4.3 
 * 
 * @since 1.0.0
 * @return void
 */
function advanced_shipping_cost_php_missing_notice() {
	$notice = sprintf(
		/* translators: 1 for plugin name, 2 for PHP */
		esc_html__('%1$s need %2$s version 7.4.3 or greater.', 'advanced-shipping-cost'),
		'<strong>Cart Based Shipping Cost</strong>',
		'<strong>PHP</strong>'
	);

	printf('<div class="notice notice-warning"><p>%1$s</p></div>', wp_kses_post($notice));
}

if (version_compare(PHP_VERSION, '7.4.3', '<')) {
	return add_action('admin_notices', 'advanced_shipping_cost_php_missing_notice');
}

require_once ADVANCED_SHIPPING_COST_PATH . 'vendor/autoload.php';
require_once ADVANCED_SHIPPING_COST_PATH . 'inc/class-main.php';



/**
 * Initialize the plugin tracker
 *
 * @return void
 */
function appsero_init_tracker_advanced_shipping_cost() {

    if ( ! class_exists( 'Appsero\Client' ) ) {
      require_once __DIR__ . '/appsero/src/Client.php';
    }

    $client = new Appsero\Client( 'f116f237-7d79-46bc-8226-772b3ad3bfba', 'Advanced WooCommerce Shipping - Flexible Shipping Cost by Weight, Volume &amp; Quantity - Codiepress', __FILE__ );

    // Active insights
    $client->insights()->init();

}

appsero_init_tracker_advanced_shipping_cost();
