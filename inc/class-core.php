<?php

namespace Advanced_Shipping_Cost;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Core
 */
class Core {

	/**
	 * Constructor
	 * 
	 * @since 1.0.0
	 */
	public function __construct() {
		global $wpdb;
		$wpdb->table_advanced_shipping_costs = $wpdb->prefix . 'advanced_shipping_costs';

		register_activation_hook(ADVANCED_SHIPPING_COST_PATH, array($this, 'activation'));

		if (is_multisite()) {
			add_action('admin_init', array($this, 'activation'));
		}

		$this->activation();
	}

	/**
	 * Fire after plugin activation
	 * 
	 * @since 1.0.0
	 */
	public function activation() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		maybe_create_table($wpdb->table_advanced_shipping_costs, "CREATE TABLE $wpdb->table_advanced_shipping_costs (
			`id` INT NOT NULL AUTO_INCREMENT, 
			`title` VARCHAR(160) NOT NULL, 
			`cost_layers` LONGTEXT NULL, 
			`meta_data` LONGTEXT NULL, 
			`updated_on` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			`created_on` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (`id`)
		);");
	}
}


new Core();


