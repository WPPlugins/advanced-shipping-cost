<?php

namespace Advanced_Shipping_Cost;

if (!defined('ABSPATH')) {
	exit;
}

?>

<table class="table-advanced-shipping-cost-form table-cost-layer-item">
	<thead class="shipping-cost-layer-heading">
		<tr class="cost-layer-sortable-handler">
			<th colspan="2">
				<div class="heading-row">
					<span class="dashicons dashicons-menu-alt"></span>
					<div>{{title}}</div>

					<div class="empty-space-holder" @click="toggle_cost_layer()"></div>

					<div class="cost-layer-actions">
						<a class="dashicons dashicons-arrow-up-alt2" href="#" @click.prevent="toggle_cost_layer()" v-if="!collapse"></a>
						<a class="dashicons dashicons-arrow-down-alt2" href="#" @click.prevent="toggle_cost_layer()" v-if="collapse"></a>
						<a class="dashicons dashicons-admin-page" href="#" @click.prevent="duplicate_cost_layer()"></a>
						<a class="dashicons dashicons-trash" href="#" @click.prevent="delete_cost_layer()"></a>
					</div>
				</div>
			</th>
		</tr>
	</thead>

	<tbody v-if="!collapse">
		<tr>
			<th><?php esc_html_e('Title', 'advanced-shipping-cost') ?></th>
			<td><input type="text" class="full-width" v-model="title"></td>
		</tr>

		<tr>
			<th><?php esc_html_e('Disable layer', 'advanced-shipping-cost') ?></th>
			<td>
				<label>
					<input type="checkbox" v-model="disabled">
					<?php esc_html_e('Exclude this cost layer from calculation', 'advanced-shipping-cost') ?>
				</label>
			</td>
		</tr>

		<tr>
			<th><?php esc_html_e('Based on', 'advanced-shipping-cost') ?></th>
			<td class="based-on-row">
				<select v-model="based_on">
					<option value="weight"><?php esc_html_e('Weight', 'advanced-shipping-cost') ?></option>
					<option value="volume"><?php esc_html_e('Volume', 'advanced-shipping-cost') ?></option>
					<option value="quantity"><?php esc_html_e('Quantity', 'advanced-shipping-cost') ?></option>
				</select>

				<?php $calculate_in_options = Utils::get_calculate_in_options(); ?>

				<select v-model="calculate_in">
					<option value=""><?php esc_html_e('In cart', 'advanced-shipping-cost'); ?></option>
					<?php foreach ($calculate_in_options as $option) : ?>
						<option value="<?php echo esc_attr($option->value) ?>">
							<?php printf(
								/* translators: %s for taxonomy label */
								esc_html__('In %s', 'advanced-shipping-cost'),
								esc_html(strtolower($option->label))
							) ?>
						</option>
					<?php endforeach; ?>
				</select>


				<?php foreach ($calculate_in_options as $option) :
					$data_map_values = array(
						'model' => $option->model,
						'data_type' => $option->value,
						'data_store' => $option->data_store,
					); ?>

					<template v-if="calculate_in == '<?php echo esc_attr($option->value) ?>'">
						<span class="advanced-shipping-cost-loading-indicator" v-if="data_store_loading"></span>
						<select v-else v-model="<?php echo esc_attr($option->model) ?>" ref="select2_ajax" data-select2-map="<?php echo esc_attr(wp_json_encode($data_map_values)) ?>" multiple data-placeholder="<?php echo esc_html($option->label); ?>">
							<option v-for="term in get_store_data('<?php echo esc_attr($option->data_store) ?>')" :value="term.id">{{term.name}}</option>
						</select>
					</template>
				<?php endforeach; ?>
			</td>
		</tr>

		<tr>
			<th>
				<?php esc_html_e('Cost Variation Mode', 'advanced-shipping-cost') ?>
				<div class="field-note">
					<?php esc_html_e('Control how multiple matched cost variations are calculated.', 'advanced-shipping-cost') ?>
				</div>
			</th>
			<td>
				<select v-model="cost_variation_mode">
					<option value=""><?php esc_html_e('Apply best variation only', 'advanced-shipping-cost') ?></option>
					<option value="sum_all"><?php esc_html_e('Combine all variations', 'advanced-shipping-cost') ?></option>
				</select>

				<div class="field-note">
					<template v-if="!cost_variation_mode?.length">
						<?php esc_html_e('If set to "Apply best matched variation only", only the best matched cost variation will be applied.', 'advanced-shipping-cost') ?>
					</template>

					<template v-if="'sum_all' == cost_variation_mode">
						<?php esc_html_e('If set to Apply All Matched Variations, all matching variations based on {{based_on_title}} will be added together.', 'advanced-shipping-cost') ?>
					</template>
				</div>
			</td>
		</tr>

		<tr>
			<th style="vertical-align: top;">
				<?php esc_html_e('Cost variations', 'advanced-shipping-cost') ?>
				<div class="field-note">
					<?php esc_html_e('Only the highest matching cost variation will apply based on the {{based_on_title}} in the {{calculate_in_title}}. For example, if {{based_on_title}} in the {{calculate_in_title}} 21{{measurement_unit}}, the variation set for 20{{measurement_unit}} will be used.', 'advanced-shipping-cost') ?>
				</div>
			</th>
			<td>
				<div class="cost-layer-variation-item-container" v-sortable="{options: {handle: '.variation-sortable-handler'}}" @end="onOrderChange">
					<fieldset class="cost-layer-variation-item" v-for="(variation, index) in variations" :key="variation.id">
						<div class="cost-layer-variation-tools">
							<span class="variation-sortable-handler dashicons dashicons-menu-alt"></span>
							<a @click.prevent="delete_cost_variation(index)" class="btn-delete btn-delete-cost-layer-variation dashicons dashicons-trash"></a>
						</div>

						<div class="cost-layer-variation-value" v-if="!cost_variation_mode || !cost_variation_mode.length">
							<?php
							printf(
								/* translators: %s for input */
								esc_html__('If the {{based_on_title}} is above %s{{measurement_unit}}, apply only this cost variation.', 'advanced-shipping-cost'),
								'<input type="number" v-model="variation.value" :placeholder="get_price_format">'
							) ?>
						</div>

						<div class="cost-layer-variation-value" v-if="'sum_all' == cost_variation_mode">
							<?php
							printf(
								/* translators: %s for input */
								esc_html__('If the {{based_on_title}} is above %s{{measurement_unit}}, include this cost variation in the total calculated shipping cost.', 'advanced-shipping-cost'),
								'<input type="number" v-model="variation.value" :placeholder="get_price_format">'
							) ?>
						</div>

						<div class="field-row">
							<?php esc_html_e('Calculation type', 'advanced-shipping-cost') ?>
							<select v-model="variation.calculate_on">
								<option value="flat_rate"><?php esc_html_e('Flat rate', 'advanced-shipping-cost') ?></option>
								<option value="cost_ranges"><?php esc_html_e('Cost ranges', 'advanced-shipping-cost') ?></option>
								<option value="cost_per_unit"><?php esc_html_e('Cost per {{calculate_on_measurement_unit}}', 'advanced-shipping-cost') ?></option>
							</select>

							<input v-if="variation.calculate_on == 'flat_rate'" type="number" v-model="variation.flat_rate" placeholder="0.00">
							<input v-if="variation.calculate_on == 'cost_per_unit'" type="number" v-model="variation.cost_per_unit" placeholder="0.00">
						</div>

						<cost-ranges
							:items="variation.cost_ranges"
							v-if="variation.calculate_on == 'cost_ranges'"
							:unit-label="calculate_on_measurement_unit"></cost-ranges>
					</fieldset>
				</div>

				<button class="button button-icon button-large" @click.prevent="add_cost_variation()">
					<span class="dashicons dashicons-lock" v-if="variations.length >= 2 && !this.$root.has_ability"></span>
					<span class="dashicons dashicons-plus-alt" v-else></span>
					<?php esc_html_e('Add a new variation', 'advanced-shipping-cost') ?>
				</button>
			</td>
		</tr>

	</tbody>
</table>