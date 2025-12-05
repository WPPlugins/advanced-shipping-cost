<?php

namespace Advanced_Shipping_Cost\Admin;

use Advanced_Shipping_Cost\Shipping_Cost_Group;

if (!defined('ABSPATH')) {
	exit;
}

if (!class_exists('WP_List_Table')) {
	require_once(ABSPATH . 'wp-admin/includes/class-wp-list-table.php');
}

/**
 * WP List table of Shipping Cost Groups
 */
class Shipping_Cost_Group_Table extends \WP_List_Table {
	/**
	 * Entry per page
	 * 
	 * @since 1.0.0
	 */
	public $per_page = 15;

	/**
	 * Constructor.
	 * 
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->per_page = $this->get_items_per_page('shipping_cost_group_per_page', 15);
		parent::__construct(array('singular' => 'advanced_shipping_cost_group_table', 'plural' => 'advanced_shipping_cost_groups_table', 'ajax' => false));
	}

	/**
	 * Prepare the items for the table to process
	 * 
	 * @since 1.0.0
	 */
	public function prepare_items() {
		$this->_column_headers = array($this->get_columns());

		global $wpdb;

		$page_number = $this->get_pagenum();
		$offset = absint($page_number - 1) * $this->per_page;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$shipping_cost_groups = $wpdb->get_results($wpdb->prepare(
			"SELECT * FROM $wpdb->table_advanced_shipping_costs ORDER BY id DESC LIMIT %d, %d",
			$offset,
			$this->per_page
		));

		$this->items = array_map(fn($item) => new Shipping_Cost_Group($item), $shipping_cost_groups);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_group = $wpdb->get_var("SELECT count(*) FROM $wpdb->table_advanced_shipping_costs");

		$this->set_pagination_args(array(
			'per_page'    => $this->per_page,
			'total_items' => $total_group,
		));
	}

	/**
	 * Set bulk action for table
	 * 
	 * @since 1.0.0
	 */
	public function get_bulk_actions() {
		$actions = [
			'bulk-delete' => __('Delete', 'advanced-shipping-cost'),
		];

		return $actions;
	}

	/**
	 * Get all available column of table
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function get_columns() {
		return [
			'cb' => '<input type="checkbox" />',
			'title' => __('Title', 'advanced-shipping-cost'),
			'attached_shipping' => __('Attached Shipping', 'advanced-shipping-cost'),
			'updated_on' => __('Last Update', 'advanced-shipping-cost'),
			'created_on' => __('Created Date', 'advanced-shipping-cost'),
		];
	}

	/**
	 * Define what data to show on each column of the table
	 * 
	 * @param  String $column_name - Current column name
	 * @since 1.0.0
	 */
	public function column_default($shipping_cost_group, $column_name) {
	}

	/**
	 * Checkbox column 
	 * 
	 * @since 1.0.0
	 */
	public function column_cb($shipping_cost_group) {
		$zone_rates = $shipping_cost_group->get_attached_shipping_rates();

		$disabled = '';
		if (count($zone_rates) > 0) {
			$disabled = 'disabled="disabled"';
		}

		return sprintf('<input type="checkbox" name="shipping-cost-groups[]" value="%d" %s />', $shipping_cost_group->get_id(), $disabled);
	}

	/**
	 * Title column 
	 * 
	 * @since 1.0.0
	 */
	public function column_title($shipping_cost_group) {
		$edit_url = add_query_arg('id', $shipping_cost_group->get_id(), menu_page_url('advanced-shipping-cost-edit', false));
		printf('<strong><a class="row-title" href="%s">%s</a></strong>', esc_url($edit_url), esc_html($shipping_cost_group->title));

		$menu_page = menu_page_url('advanced-shipping-cost', false);
		$delete_url = add_query_arg(array('id' => $shipping_cost_group->get_id(), 'delete' => wp_create_nonce('_nonce_delete_advanced_shipping_cost_group_' . $shipping_cost_group->get_id())), $menu_page);

		$row_actions[] = sprintf('<a href="%s">%s</a>', esc_url($edit_url), __('Edit', 'advanced-shipping-cost'));

		$clone_url = add_query_arg(array('id' => $shipping_cost_group->get_id(), 'clone' => wp_create_nonce('_nonce_clone_advanced_shipping_cost_group_' . $shipping_cost_group->get_id())), $menu_page);
		$row_actions[] = sprintf('<a href="%s">%s</a>', esc_url($clone_url), __('Clone', 'advanced-shipping-cost'));

		$zone_rates = $shipping_cost_group->get_attached_shipping_rates();
		$delete_button_class = '';
		if (count($zone_rates) > 0) {
			$delete_button_class = 'delete-restricted';
		}

		$row_actions[] = sprintf('<a href="%s" class="delete-group %s">%s</a>', esc_url($delete_url), $delete_button_class, __('Delete', 'advanced-shipping-cost'));

		echo '<div class="row-actions">' . wp_kses_post(implode(' | ', $row_actions)) . '</div>';
	}

	/**
	 * Show attached shipping rates
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function column_attached_shipping($shipping_cost_group) {
		$shipping_rates = $shipping_cost_group->get_attached_shipping_rates();

		echo '<div class="advanced-shipping-cost-attached-rates">';
		foreach ($shipping_rates as $zone_name => $shipping_methods) {
			echo '<h4>' . esc_html($zone_name) . '</h4>';
			echo '<ul class="shipping-rates">';
			foreach ($shipping_methods as $shipping_method) {
				echo '<li>' . esc_html($shipping_method->get_option('name')) . '</li>';
			}
			echo '</ul>';
		}
		echo '</div>';
	}

	/**
	 * Update on column 
	 * 
	 * @since 1.0.0
	 */
	public function column_updated_on($shipping_cost_group) {
		$created_timestamp = strtotime(wp_date('Y-m-d H:i:s', strtotime($shipping_cost_group->updated_on)));

		$readable_diff_time = strtotime(wp_date('Y-m-d H:i:s', strtotime('-3days')));
		if ($created_timestamp > $readable_diff_time) {
			echo wp_kses_post(human_time_diff($created_timestamp, current_time('timestamp')) . ' ago<br>');
		}

		printf(
			'%s at %s',
			esc_html(gmdate(get_option('date_format'), $created_timestamp)),
			esc_html(gmdate(get_option('time_format'), $created_timestamp))
		);
	}

	/**
	 * Create on column 
	 * 
	 * @since 1.0.0
	 */
	public function column_created_on($shipping_cost_group) {
		$created_timestamp = strtotime(wp_date('Y-m-d H:i:s', strtotime($shipping_cost_group->created_on)));

		$readable_diff_time = strtotime(wp_date('Y-m-d H:i:s', strtotime('-3days')));
		if ($created_timestamp > $readable_diff_time) {
			echo wp_kses_post(human_time_diff($created_timestamp, current_time('timestamp')) . ' ago<br>');
		}

		printf(
			'%s at %s',
			esc_html(gmdate(get_option('date_format'), $created_timestamp)),
			esc_html(gmdate(get_option('time_format'), $created_timestamp))
		);
	}
}
