<?php

namespace Advanced_Shipping_Cost\Admin;

use Advanced_Shipping_Cost\Shipping_Cost_Group;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Shipping Cost Group List
 */
final class Shipping_Cost_Group_List {

	/**
	 * Constructor.
	 * 
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action('init', array($this, 'handle_delete'));
		add_action('init', array($this, 'handle_clone'));
		add_action('init', array($this, 'process_bulk_delete_action'));
		add_filter('set-screen-option', array(__CLASS__, 'set_screen'), 20, 3);
	}

	/**
	 * Handle delete of shipping rule item
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_delete() {
		if (!isset($_GET['id']) || !isset($_GET['delete'])) {
			return;
		}

		$shipping_cost_group_id = absint($_GET['id']);
		if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['delete'])), '_nonce_delete_advanced_shipping_cost_group_' .  $shipping_cost_group_id)) {
			return;
		}

		global $wpdb;
		$wpdb->delete($wpdb->table_advanced_shipping_costs, array('id' => $shipping_cost_group_id)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		wp_safe_redirect(remove_query_arg(array('id', 'delete'))); //phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}

	/**
	 * Close shipping rule
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_clone() {
		if (!isset($_GET['id']) || !isset($_GET['clone'])) {
			return;
		}

		$shipping_cost_group_id = absint($_GET['id']);
		if (!wp_verify_nonce( sanitize_text_field(wp_unslash($_GET['clone'])), '_nonce_clone_advanced_shipping_cost_group_' .  $shipping_cost_group_id)) {
			return;
		}

		$shipping_cost_group = Shipping_Cost_Group::get($shipping_cost_group_id);
		$shipping_cost_group->title = $shipping_cost_group->title . ' - ' . esc_html__('copy', 'advanced-shipping-cost');
		$shipping_cost_group->created_on = gmdate('Y-m-d H:i:s');
		$shipping_cost_group->save(array('id' => 0));

		wp_safe_redirect(remove_query_arg(array('id', 'clone'))); //phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		exit;
	}

	/**
	 * Set screen option $value.
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public static function set_screen($status, $option, $value) {
		return $value;
	}

	/**
	 * Handle bulk delete action
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function process_bulk_delete_action() {
		if (wp_doing_ajax() || empty($_POST['shipping-cost-groups']) || !is_array($_POST['shipping-cost-groups'])) {
			return;
		}

		if (empty($_POST['_wpnonce']) || empty($_POST['action'])) {
			return;
		}

		$action = 'bulk-advanced_shipping_cost_groups_table';
		if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), $action)) {
			return;
		}

		if ('bulk-delete' !== sanitize_text_field(wp_unslash($_POST['action']))) {
			return;
		}

		global $wpdb;

		$shipping_cost_groups = array_map('absint', $_POST['shipping-cost-groups']);
		foreach ($shipping_cost_groups as $group_id) {
			$wpdb->delete($wpdb->table_advanced_shipping_costs, array('id' => $group_id)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
	}

	/**
	 * Add options for screen setting.
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function screen_option() {
		add_screen_option('per_page', [
			'label' => __('Group Per Page', 'advanced-shipping-cost'),
			'default' => 15,
			'option' => 'shipping_cost_group_per_page'
		]);
	}
}
