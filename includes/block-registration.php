<?php

// Registers custom Gutenberg blocks like map-filter

add_action('init', function () {
    register_block_type(OCD_PATH . 'blocks/map-filter', [
        'render_callback' => function ($attributes, $content, $block) {
            ocd_enqueue_map_filter_assets();

            return '
<div class="map-filter-wrapper">
    <div id="coffee-map" style="height: 400px; margin-bottom: 1.5rem;"></div>

    <form method="POST" class="coffee-filter-form" id="ocd-filters">
        <label>
            Neighborhood:
            <select name="neighborhood">
                <option value="">All</option>'
                . wp_get_neighborhood_options() .
                '</select>
        </label>
        <label>
            ZIP Code:
            <input type="text" name="zipcode" placeholder="e.g. 68102">
        </label>
        
        <label>
            Radius (miles):
            <select name="radius">
                <option value="">Any</option>
                <option value="1">1 mile</option>
                <option value="3">3 miles</option>
                <option value="5">5 miles</option>
                <option value="10">10 miles</option>
                <option value="25">25 miles</option>
            </select>
        </label>


        <div class="checkbox-group">
          <input type="checkbox" name="wifi" value="1" id="wifi" />
          <label for="wifi">WiFi Available</label>
        </div>

        <div class="checkbox-group">
          <input type="checkbox" name="drive_thru" value="1" id="drive_thru" />
          <label for="drive_thru">Drive-Thru</label>
        </div>

        <div class="checkbox-group">
          <input type="checkbox" name="open_now" value="1" id="open_now" />
          <label for="open_now">Open Now</label>
        </div>

        <button type="button" id="clear-filters">Clear</button>
    </form>

    <div id="ocd-results"></div>
</div>';

        }
    ]);
});

add_action('init', function () {
    register_block_type(OCD_PATH . 'blocks/shop-details', [
        'render_callback' => function ($attributes, $content, $block) {
            $post_id = isset($block->context['postId']) ? (int) $block->context['postId'] : get_the_ID();
            if (!$post_id || get_post_type($post_id) !== 'coffee_shop') {
                return '';
            }

            ocd_enqueue_icon_assets();

            ob_start();
            include OCD_PATH . 'templates/shop-details.php';
            return ob_get_clean();
        }
    ]);
});
