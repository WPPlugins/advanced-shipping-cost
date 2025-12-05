<?php

namespace Advanced_Shipping_Cost;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Admin class of the plugin
 */
final class Admin {

	/**
	 * Hold the current instance of plugin
	 * 
	 * @since 1.0.0
	 * @var Admin
	 */
	private static $instance = null;

	/**
	 * Get instance of current class
	 * 
	 * @since 1.0.0
	 * @return Admin
	 */
	public static function get_instance() {
		if (is_null(self::$instance)) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Cost group List
	 * 
	 * @var object
	 * @since 1.0.0
	 */
	public $shipping_cost_group_list = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->include_files();
		$this->hooks();
	}

	/**
	 * Include files for admin
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function include_files() {
		require_once ADVANCED_SHIPPING_COST_PATH . 'inc/admin/class-cost-group-list.php';
		require_once ADVANCED_SHIPPING_COST_PATH . 'inc/admin/class-cost-group-table.php';
	}

	/**
	 * Include files for admin
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function hooks() {
		$this->shipping_cost_group_list = new Admin\Shipping_Cost_Group_List();

		add_action('init', array($this, 'restricted_edit'));
		add_action('admin_menu', array($this, 'admin_menu'));
		add_action('admin_footer', array($this, 'add_components'));
		add_action('admin_enqueue_scripts', array($this, 'register_scripts'), 1);
		add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'), 100);
		add_action('wp_ajax_advanced_shipping_cost/save_shipping_cost_group', array($this, 'save_shipping_cost_group'));
		add_action('wp_ajax_advanced_shipping_cost/get_select2_data', array($this, 'get_select2_data'));
	}

	/**
	 * Save shipping cost group
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function save_shipping_cost_group() {
		if (!isset($_POST['id'])  || !isset($_POST['nonce']) || !isset($_POST['data'])) {
			return;
		}

		if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), '_nonce_edit_advanced_shipping_cost_item')) {
			wp_send_json_error(array('message' => esc_html__('Security missing', 'advanced-shipping-cost')));
		}

		$shipping_cost_group_data = json_decode(sanitize_text_field(wp_unslash($_POST['data'])), true);
		if (!is_array($shipping_cost_group_data)) {
			wp_send_json_error(array('message' => esc_html__('Invalid data.', 'advanced-shipping-cost')));
		}

		$shipping_cost_group = Shipping_Cost_Group::get(sanitize_text_field(wp_unslash($_POST['id'])));
		foreach ($shipping_cost_group_data as $key => $value) {
			$shipping_cost_group->{$key} = $value;
		}

		$shipping_cost_group->save();

		wp_send_json_success(array(
			'id' => $shipping_cost_group->get_id(),
			'new' => $shipping_cost_group->is_new(),
		));
	}

	/**
	 * Get select2 data
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function get_select2_data() {
		check_ajax_referer('_nonce_advanced_shipping_cost_select2_data', 'security');
		if (empty($_POST['data_type'])) {
			wp_send_json_error();
		}

		$data_type_group = explode(':', sanitize_text_field(wp_unslash($_POST['data_type'])));
		if (empty($data_type_group[1])) {
			wp_send_json_error();
		}

		$search_args = array('hide_empty' => false, 'taxonomy' => $data_type_group[1]);
		if (!empty($_POST['term'])) {
			$search_args['search'] = sanitize_text_field(wp_unslash($_POST['term']));
		}

		if (isset($_POST['ids']) && is_array($_POST['ids'])) {
			$search_args['include'] = array_map('absint', $_POST['ids']);
		}

		$results = array_map(fn($term) => array('id' => $term->term_id, 'name' => $term->name), get_terms($search_args));
		wp_send_json_success($results);
	}

	/**
	 * Restricted edit of invalid shipping cost group item
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function restricted_edit() {
		if (!Utils::is_group_edit_screen() || !isset($_GET['id'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$group_item_id = absint(sanitize_text_field(wp_unslash($_GET['id']))); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if (0 === $group_item_id) {
			return;
		}

		$shipping_cost_group = Shipping_Cost_Group::get($group_item_id);
		if (!$shipping_cost_group->exists()) {
			wp_die(esc_html__('Invalid shipping cost group item', 'advanced-shipping-cost'));
		}
	}

	/**
	 * Add app components
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function add_components() {
		if (!Utils::is_group_edit_screen()) {
			return;
		}

		echo '<template id="advanced-shipping-cost-layer-component">';
		include_once ADVANCED_SHIPPING_COST_PATH . '/inc/admin/component-cost-layer.php';
		echo '</template>';

		echo '<template id="advanced-shipping-cost-ranges-component">';
		include_once ADVANCED_SHIPPING_COST_PATH . '/inc/admin/component-cost-ranges.php';
		echo '</template>';
	}

	/**
	 * Add menu pages
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function admin_menu() {
		add_menu_page(
			esc_html__('Advanced shipping costs', 'advanced-shipping-cost'),
			esc_html__('Advanced Costs', 'advanced-shipping-cost'),
			'manage_options',
			'advanced-shipping-cost',
			array($this, 'shipping_cost_groups_screen'),
			"data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHNoYXBlLXJlbmRlcmluZz0iZ2VvbWV0cmljUHJlY2lzaW9uIiB0ZXh0LXJlbmRlcmluZz0iZ2VvbWV0cmljUHJlY2lzaW9uIiBpbWFnZS1yZW5kZXJpbmc9Im9wdGltaXplUXVhbGl0eSIgZmlsbC1ydWxlPSJldmVub2RkIiBjbGlwLXJ1bGU9ImV2ZW5vZGQiIHZpZXdCb3g9IjAgMCA1MTIgMzQwLjg4Ij48cGF0aCBmaWxsPSIjMUExOTFDIiBkPSJtMzU5LjIyIDgzLjcxLTQwLjEzLS4yN1YyOS4yNWMwLTguMDctMy4yNy0xNS4zNi04LjYtMjAuNjVDMzA1LjIgMy4yNyAyOTcuOTEgMCAyODkuODQgMEgyOS4yNkMyMC4zNyAwIDEyLjM4IDQuMDIgNyAxMC4zMy0uNjIgMTkuMjguMDEgMjcuOTQuMDEgMzguMzJWMjYzLjJjMCAxNS45MSAxMy4xMiAzMC4wMSAyOS4yNSAzMC4wMWg0Ny43N2M0LjQgMCA3LjkzLTMuNTQgNy45My03Ljkzcy0zLjUzLTcuOTItNy45My03Ljkydi4wNEgyOS4yMWMtNy40NiAwLTEzLjM1LTYuOTUtMTMuMzUtMTQuMlYzOC4wOWMwLTYuOTYtMS4zNS0xMy4wNiA0LjAxLTE4LjM1YTEzLjMyIDEzLjMyIDAgMCAxIDkuMzktMy44OGgyNjAuNThjMy42OCAwIDcuMDQgMS41MiA5LjQ2IDMuOTQgMi40MSAyLjQyIDMuOTQgNS43NyAzLjk0IDkuNDVWMjc3LjRoLTYyLjkyYy00LjM5IDAtNy45MyAzLjU0LTcuOTMgNy45M3MzLjU0IDcuOTIgNy45MyA3LjkyaDcwLjg0YzQuMzkgMCA3LjkzLTMuNTMgNy45My03Ljkydi05LjAxaDMyLjAzYzMuNjItODIuNDkgMTIyLjA4LTkzLjg3IDEzNC4xMyAwaDI2LjAyYzYuNy04MC40My0zMy4wMi0xMTEuNjktOTMuNDMtMTE4Ljc2LTQuMzQtMTguODgtMTIuNjMtMzYuNC0yMS45OS01My43Mi0xMS4xMy0yMC41OS0xMy43My0xOS43Ni0zNi42My0yMC4xM3pNMTU5LjQ4IDQzLjY5YzYuMTggMCAxMi4yMy43IDE4LjAzIDIuMDIgNS45NyAxLjM1IDExLjcgMy4zNyAxNy4wOSA1Ljk2LjU4LjI4LjgzLjk5LjU1IDEuNTctLjA5LjE5LS4yMi4zNC0uMzguNDVsLTYuMTQgNC45NC01Ljc2IDQuNzljLS4zMy4yOC0uNzcuMzQtMS4xNS4yLTMuNS0xLjI3LTcuMTYtMi4yNS0xMC45Mi0yLjkxLTMuNjYtLjY0LTcuNDUtLjk4LTExLjMxLS45OC0xNy4zMiAwLTMzLjc3IDYuODEtNDYuMDEgMTkuMDYtMTIuMjYgMTIuMjctMTkuMDcgMjguNjgtMTkuMDcgNDYuMDIgMCAyNi4zOCAxNS45MyA1MC4xMSA0MC4xOSA2MC4xNSAzMy4yOCAxMy43OSA3MS40Mi0yLjM0IDg1LjA0LTM1LjI2YTY0Ljk2IDY0Ljk2IDAgMCAwIDQuOTMtMjQuODljMC00LjIyLS40LTguMzYtMS4yMS0xMi41LS4wNi0uMzYuMDQtLjcyLjI1LS45OGw1LjItNi42OCA1LjM2LTYuNjlhMS4xNyAxLjE3IDAgMCAxIDIuMDEuMzZjMi45NSA4LjUyIDQuNDMgMTcuNDggNC40MyAyNi40OSAwIDEwLjk4LTIuMTkgMjEuNDYtNi4xNSAzMS4wMS0xNi45OCA0MS4wMi02NC41IDYxLjE0LTEwNS45OCA0My45Ni0zMC4xNC0xMi40Ny01MC4xMi00MS45Ny01MC4xMi03NC45NyAwLTIxLjU3IDguNTEtNDIuMTEgMjMuNzYtNTcuMzYgMTUuMjUtMTUuMjUgMzUuNzktMjMuNzYgNTcuMzYtMjMuNzZ6bS0xLjgzIDE4OS43OWMtMjkuNjUgMC01My43IDI0LjA1LTUzLjcgNTMuNyAwIDI5LjY1IDI0LjA1IDUzLjcgNTMuNyA1My43IDI5LjY1IDAgNTMuNjktMjQuMDUgNTMuNjktNTMuNy0uMDQtMjkuNjUtMjQuMDQtNTMuNy01My42OS01My43em0wIDMzLjA2Yy0xMS4zNyAwLTIwLjY1IDkuMjItMjAuNjUgMjAuNjQgMCAxMS4zOCA5LjIzIDIwLjY1IDIwLjY1IDIwLjY1IDExLjM3IDAgMjAuNjUtOS4yMyAyMC42NS0yMC42NS0uMDUtMTEuNDItOS4yOC0yMC42NC0yMC42NS0yMC42NHptMjYwLjM3LTQwLjk2Yy0yOS42NCAwLTUzLjY5IDI0LjA1LTUzLjY5IDUzLjcgMCAyOS42NSAyNC4wNSA1My43IDUzLjY5IDUzLjcgMjkuNjUgMCA1My43LTI0LjA1IDUzLjctNTMuNyAwLTI5LjY1LTI0LjA1LTUzLjctNTMuNy01My43em0tMjAuNjQgNTMuN2MwIDExLjM4IDkuMjIgMjAuNjUgMjAuNjQgMjAuNjVzMjAuNjUtOS4yMyAyMC42NS0yMC42NWMwLTExLjQyLTkuMjMtMjAuNjQtMjAuNjUtMjAuNjQtMTEuMzkgMC0yMC42NCA5LjI0LTIwLjY0IDIwLjY0em0tMzQuMzEtMTcyLjY1LTI0LjE5LS40NXY1MS40N2g1MS4yNGMtNi4zMi0xOC4zNi0xNS42Ny0zNS4xOS0yNy4wNS01MS4wMnoiLz48cGF0aCBmaWxsPSIjMTBBNjRBIiBmaWxsLXJ1bGU9Im5vbnplcm8iIGQ9Im0xMjIuNTUgMTEyLjc2IDE4LjE0LS4yNCAxLjM1LjM1YzMuNjYgMi4xMSA3LjExIDQuNTIgMTAuMzMgNy4yNiAyLjMzIDEuOTYgNC41NSA0LjExIDYuNjYgNi40NCA2LjUxLTEwLjQ4IDEzLjQ0LTIwLjA5IDIwLjc3LTI4LjkzIDguMDItOS42OSAxNi41NC0xOC40OCAyNS40OC0yNi41bDEuNzctLjY5aDE5Ljc5bC0zLjk5IDQuNDRjLTEyLjI3IDEzLjYzLTIzLjM5IDI3LjcxLTMzLjQ1IDQyLjI0YTQxMS42NjQgNDExLjY2NCAwIDAgMC0yNy4wNSA0NWwtMi40OSA0LjgtMi4yOC00Ljg5Yy00LjIyLTkuMDYtOS4yNy0xNy4zNy0xNS4zLTI0LjgtNi4wMi03LjQzLTEzLjA0LTE0LjAyLTIxLjIxLTE5LjYzbDEuNDgtNC44NXoiLz48L3N2Zz4=",
			55
		);

		$shipping_cost_group_menu = add_submenu_page(
			'advanced-shipping-cost',
			esc_html__('All shipping cost groups', 'advanced-shipping-cost'),
			esc_html__('Cost groups', 'advanced-shipping-cost'),
			'manage_options',
			'advanced-shipping-cost',
			array($this, 'shipping_cost_groups_screen'),
		);

		if (!isset($_GET['id'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			add_action("load-$shipping_cost_group_menu", array($this->shipping_cost_group_list, 'screen_option'));
		}

		add_submenu_page(
			'advanced-shipping-cost',
			esc_html__('Edit cost group', 'advanced-shipping-cost'),
			esc_html__('Add cost group', 'advanced-shipping-cost'),
			'manage_options',
			'advanced-shipping-cost-edit',
			array($this, 'shipping_cost_group_edit_screen')
		);
	}

	/**
	 * Register and scripts
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function register_scripts() {
		if (defined('CODIEPRESS_DEVELOPMENT')) {
			wp_register_script('advanced-shipping-cost-vue', ADVANCED_SHIPPING_COST_URI . 'assets/vue.js', [], '3.5.14', true);
		} else {
			wp_register_script('advanced-shipping-cost-vue', ADVANCED_SHIPPING_COST_URI . 'assets/vue.min.js', [], '3.5.14', true);
		}

		wp_register_script('advanced-shipping-cost-sortable', ADVANCED_SHIPPING_COST_URI . 'assets/sortable.min.js', [], '1.15.6', true);
		wp_register_script('advanced-shipping-cost-vue-sortable', ADVANCED_SHIPPING_COST_URI . 'assets/vue-sortable.js', ['advanced-shipping-cost-vue', 'advanced-shipping-cost-sortable'], '1.0.7', true);
	}

	/**
	 * Enqueue script on backend
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_scripts() {
		if (!Utils::is_group_edit_screen()) {
			return;
		}

		wp_register_style('advanced-shipping-cost-select2', ADVANCED_SHIPPING_COST_URI . 'assets/select2.min.css');
		wp_enqueue_style('advanced-shipping-cost', ADVANCED_SHIPPING_COST_URI . 'assets/admin.min.css', ['advanced-shipping-cost-select2'], ADVANCED_SHIPPING_COST_VERSION);

		do_action('advanced_shipping_cost/admin_enqueue_scripts');

		wp_enqueue_script('advanced-shipping-cost', ADVANCED_SHIPPING_COST_URI . 'assets/admin.min.js', ['jquery', 'advanced-shipping-cost-vue-sortable', 'select2'], ADVANCED_SHIPPING_COST_VERSION, true);

		$admin_object = array(
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce_select2_data' => wp_create_nonce('_nonce_advanced_shipping_cost_select2_data'),
		);

		$admin_object['shipping_cost_layer_helper_models'] = array('data_store_loading' => false);
		$admin_object['measurement_units'] = array(
			'weight' => get_option('woocommerce_weight_unit'),
			'volume' => get_option('woocommerce_dimension_unit'),
		);

		foreach (Utils::get_calculate_in_options() as $option) {
			$admin_object['shipping_cost_layer_models'][$option->model] = array();
			$admin_object['shipping_cost_layer_helper_models'][$option->data_store] = array();
			$admin_object['shipping_cost_layer_helper_models']['calculate_in_titles'][$option->value] = strtolower($option->label);
		}

		wp_localize_script('advanced-shipping-cost', 'advanced_shipping_cost_admin', $admin_object);
	}

	/**
	 * Admin screen of plugin
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function shipping_cost_groups_screen() {
		$shipping_cost_groups_table = new Admin\Shipping_Cost_Group_Table();
		$shipping_cost_groups_table->prepare_items();

		echo '<div class="wrap wrap-advanced-shipping-cost">';
		echo '<h1 class="wp-heading-inline">' . esc_html__('Shipping Cost Groups', 'advanced-shipping-cost') . '</h1>';
		echo '<a href="' . esc_url(menu_page_url('advanced-shipping-cost-edit', false)) . '" class="page-title-action">' . esc_html__('Add new group', 'advanced-shipping-cost') . '</a>';
		echo '<hr class="wp-header-end">';

		echo '<form method="post">';
		$shipping_cost_groups_table->display();
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Shipping cost group edit screen
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function shipping_cost_group_edit_screen() {
		$shipping_cost_item_id = 0;
		if (isset($_GET['id']) && absint($_GET['id']) > 0) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$shipping_cost_item_id = sanitize_text_field(wp_unslash($_GET['id'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		$shipping_cost_group = Shipping_Cost_Group::get($shipping_cost_item_id);
		$settings_options = (array) apply_filters('advanced_shipping_cost/group_settings', array());
		$settings_options = array_map(fn($item) => wp_parse_args($item, array(
			'label' => '',
			'priority' => 10,
			'label_description' => '',
		)), $settings_options);
		usort($settings_options, fn($a, $b) => $a['priority'] <=> $b['priority']); ?>

		<div class="wrap wrap-advanced-shipping-cost">
			<?php
			if ($shipping_cost_group->exists()) {
				echo '<h1 class="wp-heading-inline">' . esc_html__('Edit Shipping Cost Group', 'advanced-shipping-cost') . '</h1>';
				echo '<a href="' . esc_url(menu_page_url('advanced-shipping-cost-edit', false)) . '" class="page-title-action">' . esc_html__('Add new shipping cost group', 'advanced-shipping-cost') . '</a>';
			} else {
				echo '<h1 class="wp-heading-inline">' . esc_html__('Add Shipping Cost Group', 'advanced-shipping-cost') . '</h1>';
			} ?>

			<hr class="wp-header-end">
			<form id="form-advanced-shipping-cost-item" class="form-advanced-shipping-cost" method="post" data-nonce="<?php echo esc_attr(wp_create_nonce('_nonce_edit_advanced_shipping_cost_item')) ?>" data-settings="<?php echo esc_attr(wp_json_encode($shipping_cost_group->get_admin_app_object())) ?>">
				<input type="text" v-model="title" class="shipping-cost-group-title" placeholder="<?php esc_html_e('Shipping cost group title', 'advanced-shipping-cost') ?>">

				<table class="table-advanced-shipping-cost-form table-advanced-shipping-cost-settings-form">
					<thead>
						<tr>
							<th colspan="2"><?php esc_html_e('Shipping Cost Group Settings', 'advanced-shipping-cost'); ?></th>
						</tr>
					</thead>

					<tbody>
						<?php
						foreach ($settings_options as $settings_option) {
							if (isset($settings_option['callback']) && is_array($settings_option['callback'])) {
								call_user_func_array($settings_option['callback'], array($settings_option, $shipping_cost_group));
							}
						} ?>
					</tbody>
				</table>

				<div class="cost-layers-container" v-sortable="{options: {handle: '.cost-layer-sortable-handler'}}" @end="onOrderChange">
					<shipping-cost-layer v-for="(cost_layer, layer_index) in cost_layers" :layer-no="layer_index" :cost-layer="cost_layer" :key="cost_layer.id"></shipping-cost-layer>
				</div>

				<button class="button button-add-new-cost-layer-large" @click.prevent="add_cost_layer()">
					<span class="dashicons dashicons-lock" v-if="cost_layers.length >= 2 && !has_ability"></span>
					<?php esc_html_e('Add New Shipping Cost Layer', 'advanced-shipping-cost'); ?>
				</button>

				<div class="form-footer">
					<button class="button button-primary button-save-shipping-cost-group" @click.prevent="save_shipping_cost_group()" :disabled="saving">
						<?php esc_html_e('Save Shipping Cost Group', 'advanced-shipping-cost'); ?>
						<span v-if="saving" class="advanced-shipping-cost-loading-indicator"></span>
					</button>
				</div>

				<div :class="{'toast-box': true, shown: show_toast_message}" :data-type="toast_message_type" v-html="toast_message"></div>

				<div class="advanced-shipping-cost-modal" v-if="premium_modal !== null">
					<div class="modal-body">
						<span class="btn-close-modal" @click="close_premium_modal()"></span>
						<h2>🚀 Unlock More Power with the Pro Version!</h2>

						<template v-if="premium_modal == 'cost-layer'">
							<p class="large-text">You're currently using the Free Version, <br> which allows you to add up to 2 Shippig Cost layers only.</p>
							<p>To add more shipping cost layers and unlock the full power of flexible, <br> you'll need to <strong>upgrade to the Pro version</strong>.</p>
						</template>

						<template v-if="premium_modal == 'cost-layer-variation'">
							<p class="large-text">You're currently using the Free Version, <br> which allows you to add up to 2 Shipping Cost Variations only.</p>
							<p>To add more shipping cost variations and unlock the full power of flexible, <br> you'll need to <strong>upgrade to the Pro version</strong>.</p>
						</template>

						<template v-if="premium_modal == 'cost-layer-variation-range'">
							<p class="large-text">You're currently using the Free Version, <br> which allows you to add up to 3 Shipping Cost Ranges only.</p>
							<p>To add more shipping cost ranges and unlock the full power of flexible, <br> you'll need to <strong>upgrade to the Pro version</strong>.</p>
						</template>

						<h3 class="feature-list-heading">Why Upgrade to Pro?</h3>
						<ul class="pro-features-list">
							<li><strong>Unlock Unlimited Limits</strong> No more restrictions — add unlimited shipping cost layers, variations, and ranges.</li>
							<li><strong>Design Advanced Shipping Structures</strong> Support flexible pricing strategies based on weight, volume, or quantity.</li>
							<li><strong>Great for Growing Stores</strong> Build complex, scalable shipping rules as your store expands.</li>
							<li><strong>Use Powerful Filters</strong> Apply pricing rules to specific shipping classes, taxonomies, and more.</li>
						</ul>

						<div class="modal-footer">
							<a target="_blank" class="btn-get-pro" href="https://codiepress.com/plugins/advanced-shipping-cost-pro/?utm_campaign=advanced+shipping+cost&utm_source=shipping+cost+edit&utm_medium=modal"><?php esc_html_e('Buy Pro Version', 'advanced-shipping-cost') ?></a>
						</div>
					</div>
				</div>

			</form>
		</div>
<?php
	}
}
