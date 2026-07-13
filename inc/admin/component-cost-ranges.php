<?php

namespace Advanced_Shipping_Cost;

if (!defined('ABSPATH')) {
	exit;
} ?>

<table class="table-cost-layer-price-ranges" v-if="items?.length > 0">
	<thead>
		<tr>
			<th></th>
			<th><?php esc_html_e('Above', 'advanced-shipping-cost') ?></th>
			<th>
				<?php esc_html_e('Up to', 'advanced-shipping-cost');
				Utils::get_tooltip(
					esc_html__('Enter cost ranges based on {{get_based_on_title}}. Each range applies a different cost depending on the total {{get_based_on_title}} in the {{calculate_in_title}}. Example: 0 - 5 = $1.45, 6 - 10 = $1.23, 11 - max = $0.95.', 'advanced-shipping-cost'),
					array('style' => 'margin-inline-end: -7px;')
				) ?>
			</th>
			<th><?php esc_html_e('Cost per {{unitLabel}}', 'advanced-shipping-cost') ?></th>
			<th></th>
		</tr>
	</thead>
	<tbody class="cost-ranges-container" v-sortable="{options: {handle: '.column-range-sortable'}}" @end="onOrderChange">
		<tr v-for="(range_item, index) in cost_ranges" :key="range_item.id">
			<td class="column-range-sortable"><span class="range-sortable-handler dashicons dashicons-menu-alt"></span></td>
			<td><input :value="get_cost_range_over_value(index)" type="number" disabled></td>
			<td><input v-model="range_item.upto" type="number" placeholder="<?php esc_html_e('max', 'advanced-shipping-cost') ?>" :title="get_max_title_value"></td>
			<td><input v-model="range_item.cost" class="cost" type="number" placeholder="0.00"></td>
			<td><span class="btn-delete dashicons dashicons-remove" @click="delete_cost_range(index)"></span></td>
		</tr>
	</tbody>
</table>

<button class="button button-icon" @click.prevent="add_cost_range()">
	<span class="dashicons dashicons-lock" v-if="cost_ranges.length >= 3 && !this.$root.has_ability"></span>
	<span class="dashicons dashicons-plus-alt" v-else></span>
	<?php esc_html_e('Add cost range', 'advanced-shipping-cost') ?>
</button>