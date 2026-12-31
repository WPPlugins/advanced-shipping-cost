<?php

namespace Advanced_Shipping_Cost;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Main class plugin
 */
final class Main {

	/**
	 * Hold the current instance of plugin
	 * 
	 * @since 1.0.0
	 * @var Main
	 */
	private static $instance = null;

	/**
	 * Get instance of current class
	 * 
	 * @since 1.0.0
	 * @return Main
	 */
	public static function get_instance() {
		if (is_null(self::$instance)) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		require_once ADVANCED_SHIPPING_COST_PATH . 'inc/class-utils.php';
		require_once ADVANCED_SHIPPING_COST_PATH . 'inc/class-core.php';
		require_once ADVANCED_SHIPPING_COST_PATH . 'inc/class-admin.php';
		require_once ADVANCED_SHIPPING_COST_PATH . 'inc/class-group-view.php';
		require_once ADVANCED_SHIPPING_COST_PATH . 'inc/class-cost-group.php';
		
		if (!class_exists('\Codiepress\Suggested_Plugin')) {
			require_once ADVANCED_SHIPPING_COST_PATH . 'inc/class-suggested-plugin.php';
		}

		$this->init();
	}

	/**
	 * Class initization
	 * 
	 * @since 1.0.0
	 * @return void
	 */

	public function init() {
		Admin::get_instance();
		add_filter('plugin_action_links', array($this, 'add_plugin_links'), 10, 2);
		add_filter('woocommerce_shipping_methods', array($this, 'add_shipping_method'));
	}

	/**
	 * Add add get pro link in plugin links
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function add_plugin_links($actions, $plugin_file) {
		if (ADVANCED_SHIPPING_COST_BASENAME == $plugin_file) {
			$setting_page_url = menu_page_url('advanced-shipping-cost', false);

			$new_links[] = sprintf('<a href="%s">%s</a>', $setting_page_url, __('Shipping Cost Groups', 'advanced-shipping-cost'));
			if (!file_exists(WP_PLUGIN_DIR . '/advanced-shipping-cost-pro/advanced-shipping-cost-pro.php')) {
				$new_links[] = sprintf('<a href="https://codiepress.com/plugins/advanced-shipping-cost-pro/?utm_campaign=advanced+shipping+cost&utm_source=plugins&utm_medium=get+pro" target="_blank">%s</a>', __('Get Pro', 'advanced-shipping-cost'));
			}

			$actions = array_merge($new_links, $actions);
		}

		return $actions;
	}

	/**
	 * Register the shipping method to WooCommerce.
	 * 
	 * @since 1.0.0
	 * @param array $methods List of shipping methods.
	 * @return array List of modified shipping methods.
	 */
	public function add_shipping_method($methods) {
		require_once ADVANCED_SHIPPING_COST_PATH . 'inc/class-shipping-method.php';
		$methods['advanced_shipping_cost'] = Advanced_Shipping_Cost_Method::class;
		return $methods;
	}
}

Main::get_instance();
