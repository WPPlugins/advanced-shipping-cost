<?php

namespace Advanced_Shipping_Cost;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Shipping Method
 */
class Advanced_Shipping_Cost_Method extends \WC_Shipping_Method {

	/**
	 * Constructor
	 * 
	 * @since 1.0.0
	 * @return void
	 */

	public function __construct($instance_id = 0) {
		parent::__construct($instance_id);

		$this->id = 'advanced_shipping_cost';
		$this->enabled = 'yes';
		$this->method_title = esc_html__('Advanced WooCommerce Shipping', 'advanced-shipping-cost');
		$this->method_description = esc_html__('Calculate shipping based on cart weight, volume, and quantity.', 'advanced-shipping-cost');
		$this->supports = array('shipping-zones', 'instance-settings', 'instance-settings-modal');
		$this->instance_form_fields = $this->get_settings();
		$this->title = $this->get_option('name', 'Advanced WooCommerce Shipping');
		$this->tax_status = $this->get_option('tax_status');
	}

	/**
	 * Get the settings options of shipping method
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function get_settings() {
		global $wpdb;

		$group_options[''] = esc_html__('Choose a group', 'advanced-shipping-cost');

		$groups = $wpdb->get_results("SELECT * FROM $wpdb->table_advanced_shipping_costs"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ($groups as $item) {
			$group_options[$item->id] = $item->title;
		}

		$settings = array(
			'name' => array(
				'title'       => __('Method title', 'advanced-shipping-cost'),
				'type'        => 'text',
				'default'     => __('Advanced WooCommerce Shipping', 'advanced-shipping-cost'),
			),

			'tax_status' => array(
				'title'   => __('Tax status', 'advanced-shipping-cost'),
				'type'    => 'select',
				'default' => 'taxable',
				'class'   => 'wc-enhanced-select',
				'options' => array(
					'taxable' => __('Taxable', 'advanced-shipping-cost'),
					'none'    => __('None', 'advanced-shipping-cost'),
				),
			),

			'shipping_cost_group' => array(
				'default' => '',
				'title'   => __('Shipping cost group', 'advanced-shipping-cost'),
				'type'    => 'select',
				'options' => $group_options
			),
		);

		return $settings;
	}

	/**
	 * Check if this shipping method availble for this cart
	 * 
	 * @since 1.0.0
	 * @return boolean
	 */
	public function is_available($package) {
		if (!parent::is_available($package)) {
			return false;
		}

		return Shipping_Cost_Group::get($this->get_option('shipping_cost_group'))->exists();
	}

	/**
	 * Calculate the shipping cost
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function calculate_shipping($package = array()) {
		$shipping_cost_group = Shipping_Cost_Group::get($this->get_option('shipping_cost_group'));

		$shipping_cost = $shipping_cost_group->get_shipping_cost();
		if (false === $shipping_cost) {
			return;
		}

		if ($shipping_cost <= 0) {
			if ('hide_shipping_rate' === $shipping_cost_group->shipping_rate_visibility) {
				return;
			}

			if ('apply_minimum_cost' === $shipping_cost_group->shipping_rate_visibility) {
				$shipping_cost = trim($shipping_cost_group->min_shipping_cost);
				if (strlen($shipping_cost) == 0) {
					return;
				}
			}
		}

		$this->add_rate(array(
			'package' => $package,
			'label' => $this->title,
			'id' => $this->get_rate_id(),
			'cost' => $shipping_cost,
		));
	}
}
