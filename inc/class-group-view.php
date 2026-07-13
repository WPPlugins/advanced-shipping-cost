<?php

namespace Advanced_Shipping_Cost;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Shipping Cost Group View Class
 */
final class Group_View {

	/**
	 * Hold the current instance of plugin
	 * 
	 * @since 1.0.0
	 * @var Group_View
	 */
	private static $instance = null;

	/**
	 * Get instance of current class
	 * 
	 * @since 1.0.0
	 * @return Group_View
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
		add_filter('advanced_shipping_cost/group_settings', array($this, 'add_group_settings'));
	}

	/**
	 * Add shipping cost group settings
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function add_group_settings($options) {
		$options['shipping_cost_layer_calculation'] = array(
			'priority' => 5,
			'callback' => array($this, 'shipping_cost_layer_calculation'),
		);

		$options['shipping_rate_visibility'] = array(
			'priority' => 10,
			'callback' => array($this, 'shipping_rate_visibility'),
		);

		$options['shipping_rate_visibility_min_cost'] = array(
			'priority' => 10.1,
			'callback' => array($this, 'shipping_rate_visibility_min_cost'),
		);

		return $options;
	}

	/**
	 * Shipping price visibility setting
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function shipping_rate_visibility() { ?>
		<tr>
			<th style="vertical-align: top;">
				<?php esc_html_e('Shipping Price Visibility', 'advanced-shipping-cost') ?>
				<div class="field-note">
					<?php esc_html_e('Choose how this shipping rate should be handled when the returned cost is 0.', 'advanced-shipping-cost') ?>
				</div>
			</th>
			<td>
				<div class="advanced-shipping-cost-option-group">
					<label>
						<input type="radio" v-model="shipping_rate_visibility" value="hide_shipping_rate">
						<?php esc_html_e('Hide this shipping rate', 'advanced-shipping-cost') ?>
					</label>

					<label>
						<input type="radio" v-model="shipping_rate_visibility" value="apply_minimum_cost">
						<?php esc_html_e('Apply minimum shipping cost', 'advanced-shipping-cost') ?>
					</label>
				</div>

			</td>
		</tr>
	<?php
	}

	/**
	 * Shipping price visibility for minimum shipping cost
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function shipping_rate_visibility_min_cost() { ?>
		<tr v-if="shipping_rate_visibility == 'apply_minimum_cost'">
			<th>
				<?php esc_html_e('Minimum shipping cost', 'advanced-shipping-cost') ?>
				<div class="field-note">
					<?php esc_html_e('Apply minimum shipping cost when the returned cost is 0.', 'advanced-shipping-cost') ?>
				</div>
			</th>
			<td>
				<input class="full-width" type="number" v-model="min_shipping_cost" min="0">
			</td>
		</tr>
	<?php
	}

	/**
	 * Calculation setings of shipping cost layer
	 * 
	 * @since 1.1.0
	 * @return void
	 */
	public function shipping_cost_layer_calculation() { ?>
		<tr>
			<th style="vertical-align: top;">
				<?php esc_html_e('Shipping Cost Layer Calculation', 'advanced-shipping-cost') ?>
				<div class="field-note">
					<?php esc_html_e('Choose how the final shipping cost is calculated when multiple shipping cost layers apply.', 'advanced-shipping-cost') ?>
				</div>
			</th>
			<td>
				<div class="advanced-shipping-cost-option-group">
					<label>
						<input type="radio" v-model="shipping_cost_layer_calculation" value="sum-all-shipping-cost">
						<?php esc_html_e('Sum All Shipping Cost Layers', 'advanced-shipping-cost') ?>
					</label>

					<label>
						<input type="radio" v-model="shipping_cost_layer_calculation" value="highest-shipping-cost">
						<?php esc_html_e('Apply the Highest Shipping Cost', 'advanced-shipping-cost') ?>
					</label>

					<label>
						<input type="radio" v-model="shipping_cost_layer_calculation" value="lowest-shipping-cost">
						<?php esc_html_e('Apply the Lowest Shipping Cost', 'advanced-shipping-cost') ?>
					</label>
				</div>

				<div class="field-note">
					<?php esc_html_e('When multiple shipping cost layers apply, choose whether to sum all costs or use only the highest or lowest shipping cost.', 'advanced-shipping-cost') ?>
				</div>

			</td>
		</tr>
	<?php
	}
}

Group_View::get_instance();
