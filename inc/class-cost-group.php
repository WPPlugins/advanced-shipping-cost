<?php

namespace Advanced_Shipping_Cost;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

/**
 * Shipping Cost Group Class
 */
class Shipping_Cost_Group {

	/**
	 * Get cache key
	 * 
	 * @since 1.0.0
	 * @return string
	 */
	public static function get_cache_key($id) {
		return sprintf('advanced_shipping_cost_group_%d', $id);
	}

	/**
	 * Get price item from ID
	 * 
	 * @return Shipping_Cost_Group
	 */
	public static function get($id) {
		$shipping_cost_group = wp_cache_get(self::get_cache_key($id));
		if (is_a($shipping_cost_group, self::class)) {
			return $shipping_cost_group;
		}

		global $wpdb;
		$price_item = $wpdb->get_row($wpdb->prepare("SELECT * FROM $wpdb->table_advanced_shipping_costs WHERE id = %d", $id), ARRAY_A); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

		$shipping_cost_group = new self($price_item);
		wp_cache_set(self::get_cache_key($id), $shipping_cost_group);
		return $shipping_cost_group;
	}

	/**
	 * ID of current item
	 * 
	 * @var int
	 */
	private $id = 0;

	/**
	 * Title of the shipping price item
	 * 
	 * @var string
	 */
	public $title = '';

	/**
	 * Holder all cost layers
	 * 
	 * @var array
	 */
	public $cost_layers = [];

	/**
	 * Meta data
	 * 
	 * @var array
	 */
	public $meta_data = [];

	/**
	 * Update time of price item
	 * 
	 * @var stirng
	 */
	public $updated_on = '';

	/**
	 * Created time of price item
	 * 
	 * @var stirng
	 */
	public $created_on = '';

	/**
	 * Constructor
	 * 
	 * @param array $data
	 * @since 1.0.0
	 */
	public function __construct($data = []) {
		$this->created_on = gmdate('Y-m-d H:i:s');
		if (is_object($data)) {
			$data = (array) $data;
		}

		if (!is_array($data)) {
			return;
		}

		foreach ($data as $key => $value) {
			$this->{$key} = $value;
		}

		$this->id = absint($this->id);

		if (isset($data['cost_layers'])) {
			$this->cost_layers = Utils::json_string_to_array($data['cost_layers']);
		}

		if (isset($data['meta_data'])) {
			$this->meta_data = Utils::json_string_to_array($data['meta_data']);
		}

		if (empty($this->shipping_cost_layer_calculation)) {
			$this->shipping_cost_layer_calculation = 'sum-all-shipping-cost';
		}
	}

	/**
	 * isset magic method
	 * 
	 * @since 1.0.0
	 * @param string $key
	 * @param boolean
	 */
	public function __isset($key) {
		return isset($this->meta_data[$key]);
	}

	/**
	 * Set magic method
	 * 
	 * @since 1.0.0
	 * @param string $key
	 * @param mixed $value
	 */
	public function __set($key, $value) {
		$this->meta_data[$key] = $value;
	}

	/**
	 * Get magic method
	 * 
	 * @since 1.0.0
	 * @param string $key
	 * @return mixed
	 */
	public function __get($key) {
		return isset($this->meta_data[$key]) ? $this->meta_data[$key] : null;
	}

	/**
	 * Get the current price item ID
	 * 
	 * @since 1.0.0
	 * @return int
	 */
	public function get_id() {
		$new_id = absint($this->new_id);
		if ($new_id > 0) {
			return $new_id;
		}

		return absint($this->id);
	}

	/**
	 * Check if current item is new
	 * 
	 * @since 1.0.0
	 * @return boolean
	 */
	public function is_new() {
		return absint($this->id) == 0;
	}

	/**
	 * Check if current item exists in database
	 * 
	 * @since 1.0.0
	 * @return boolean
	 */
	public function exists() {
		return absint($this->get_id()) > 0;
	}

	/**
	 * Save the quote data
	 * 
	 * @since 1.0.0
	 * @return integer
	 */
	public function save($data = array()) {
		global $wpdb;
		$this->updated_on = gmdate('Y-m-d H:i:s');

		if (is_array($data)) {
			foreach ($data as $key => $value) {
				$this->{$key} = $value;
			}
		}

		$data = get_object_vars($this);
		$data['meta_data'] = wp_json_encode($this->meta_data, JSON_UNESCAPED_UNICODE);
		$data['cost_layers'] = wp_json_encode($this->cost_layers, JSON_UNESCAPED_UNICODE);

		$wpdb->replace($wpdb->table_advanced_shipping_costs, $data); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if (!$this->exists()) {
			$this->new_id = $wpdb->insert_id;
		}

		wp_cache_delete(self::get_cache_key($this->get_id()));
		return $wpdb->insert_id;
	}

	/**
	 * Get attached shipping rates
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function get_attached_shipping_rates() {
		$zones = \WC_Shipping_Zones::get_zones();
		$rest_world_zone = new \WC_Shipping_Zone(0);

		$zones[] = array(
			'zone_name' => esc_html__('Rest World', 'advanced-shipping-cost'),
			'shipping_methods' => $rest_world_zone->get_shipping_methods(false, 'admin')
		);

		$shipping_methods = array();
		foreach ($zones as $zone) {
			foreach ($zone['shipping_methods'] as $shipping_method) {
				if ('advanced_shipping_cost' == $shipping_method->id) {
					if ($this->get_id() == $shipping_method->get_option('shipping_cost_group')) {
						$shipping_methods[$zone['zone_name']][] = $shipping_method;
					}
				}
			}
		}

		return $shipping_methods;
	}

	/**
	 * Get admin object for vuejs app
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function get_admin_app_object() {
		return array_merge($this->meta_data, array(
			'id' => $this->get_id(),
			'title' => $this->title,
			'cost_layers' => $this->cost_layers,
		));
	}

	/**
	 * Get value from cost ranges
	 * 
	 * @since 1.0.0
	 * @return float
	 */
	public function get_cost_ranges_prices($cost_ranges, $value_calculate_with = 0) {
		$cost_ranges = array_map(function ($range) {
			$range = array_map('trim', wp_parse_args($range, array('upto' => '', 'cost' => '')));
			if (strlen($range['upto']) === 0) {
				$range['upto'] = 999999999999;
			}

			$range['cost'] = floatval($range['cost']);

			return $range;
		}, $cost_ranges);

		usort($cost_ranges, fn($a, $b) => $a['upto'] <=> $b['upto']);

		$remaining = $value_calculate_with;
		$prev_upto = 0;

		$cart_prices = array();
		foreach ($cost_ranges as $item) {
			$range_end = $item['upto'];

			$range_value = floatval(min($remaining, $range_end - $prev_upto));
			if ($range_value <= 0) {
				break;
			}

			$cart_prices[] = $range_value * $item['cost'];
			$remaining -= $range_value;

			$prev_upto = $range_end;
			if ($remaining <= 0) {
				break;
			}
		}

		return array_sum($cart_prices);
	}

	/**
	 * Get shipping cost
	 * 
	 * @since 1.0.0
	 * @return float
	 */
	public function get_shipping_cost() {
		$layer_prices = array();

		$cost_layers = $this->cost_layers;
		if (!is_array($cost_layers) || count($cost_layers) == 0) {
			return false;
		}

		foreach ($cost_layers as $layer_key => $shipping_cost_layer) {
			if (empty($shipping_cost_layer['based_on']) || (isset($shipping_cost_layer['disabled']) && true === $shipping_cost_layer['disabled'])) {
				continue;
			}

			if (empty($shipping_cost_layer['calculate_in'])) {
				$shipping_cost_layer['calculate_in'] = 'cart';
			}

			$calculate_in_group = explode(':', $shipping_cost_layer['calculate_in']);
			if (empty($calculate_in_group[0])) {
				continue;
			}

			$cart_items_args = array();
			if ('cart' === $calculate_in_group[0]) {
				$cart_items_args = array('type' => 'cart');
			}

			foreach (Utils::get_calculate_in_options() as $option) {
				if ($shipping_cost_layer['calculate_in'] !== $option->value) {
					continue;
				}

				if ('taxonomy' == $calculate_in_group[0]) {
					if (isset($calculate_in_group[1])) {
						$cart_items_args = array('type' => 'taxonomy', 'taxonomy' => $calculate_in_group[1]);
						if (isset($shipping_cost_layer[$option->model]) && is_array($shipping_cost_layer[$option->model])) {
							$cart_items_args['allow_in'] = $shipping_cost_layer[$option->model];
						}
					}
				}
			}

			$cart_items = Utils::get_cart_items_data($cart_items_args);

			$calculate_based_on = $shipping_cost_layer['based_on'];

			$value_calculate_with = 0;
			foreach ($cart_items as $cart_item_key => $cart_item) {
				if ('weight' === $calculate_based_on) {
					$value_calculate_with += $cart_item['weight'];
				}

				if ('volume' === $calculate_based_on) {
					$value_calculate_with += $cart_item['volume'];
				}

				if ('quantity' === $calculate_based_on) {
					$value_calculate_with += $cart_item['quantity'];
				}
			}

			if ($value_calculate_with <= 0) {
				continue;
			}

			$variations = $shipping_cost_layer['variations'];
			if (!is_array($variations)) {
				$variations = array();
			}

			$variations = array_filter($variations, function ($item) {
				if (empty($item['calculate_on'])) {
					$item['calculate_on'] = 'cost_ranges';
				}

				if ('cost_ranges' === $item['calculate_on']) {
					return isset($item['cost_ranges']) && count($item['cost_ranges']) > 0;
				}

				if ('flat_rate' === $item['calculate_on']) {
					return isset($item['flat_rate']) && floatval($item['flat_rate']) > 0;
				}

				if ('cost_per_unit' === $item['calculate_on']) {
					return isset($item['cost_per_unit']) && floatval($item['cost_per_unit']) > 0;
				}

				return false;
			});

			if (count($variations) == 0) {
				continue;
			}

			$variations = array_map(function ($variation) {
				if (empty($variation['value'])) {
					$variation['value'] = 0;
				}

				$variation['start_value'] = $variation['value'];

				return $variation;
			}, $variations);

			usort($variations, fn($a, $b) => $a['value'] <=> $b['value']);

			$variations = array_filter($variations, fn($item) => $value_calculate_with > $item['value']);
			if (count($variations) == 0) {
				continue;
			}

			foreach ($variations as $variation_index => $variation_item) {
				if ($variation_index > 0) {
					$variations[$variation_index - 1]['end_value'] = $variation_item['value'];
				}
			}

			if (count($variations) > 0) {
				$last_item_index = count($variations) - 1;
				$variations[$variation_index]['end_value'] = $value_calculate_with;
			}

			if (empty($shipping_cost_layer['cost_variation_mode'])) {
				$last_varition_item = array_merge(end($variations), array('start_value' => 0, 'end_value' => $value_calculate_with));
				$variations = array($last_varition_item);
			}

			foreach ($variations as $variation_item) {
				$unit_size = $variation_item['end_value'] - $variation_item['start_value'];

				if ('flat_rate' === $variation_item['calculate_on']) {
					$layer_prices[] = floatval($variation_item['flat_rate']);
				}

				if ('cost_per_unit' === $variation_item['calculate_on']) {
					$layer_prices[] = floatval($variation_item['cost_per_unit']) * $unit_size;
				}

				if ('cost_ranges' === $variation_item['calculate_on']) {
					$layer_prices[] = $this->get_cost_ranges_prices($variation_item['cost_ranges'], $unit_size);
				}
			}
		}

		if ('highest-shipping-cost' === $this->shipping_cost_layer_calculation) {
			return max($layer_prices);
		}

		if ('lowest-shipping-cost' === $this->shipping_cost_layer_calculation) {
			return min($layer_prices);
		}

		return floatval(array_sum($layer_prices));
	}
}
