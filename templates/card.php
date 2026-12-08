<article class="coffee-card">
    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>

    <?php
    $terms = get_the_terms(get_the_ID(), 'neighborhood');
    if (!empty($terms) && !is_wp_error($terms)) {
        echo '<p><i class="ph ph-map-pin"></i> ' . esc_html($terms[0]->name) . '</p>';
    }
    ?>

    <p><i class="ph ph-wifi-high"></i>
        <?= get_post_meta(get_the_ID(), '_ocd_wifi', true) === '1' ? 'WiFi Available' : 'No WiFi'; ?>
    </p>

    <p><i class="ph ph-car-profile"></i>
        <?= get_post_meta(get_the_ID(), '_ocd_drive_thru', true) === '1' ? 'Drive-Thru' : 'No Drive-Thru'; ?>
    </p>

    <?php
    echo ocd_shop_website_html(get_the_ID());

    $directions_url = ocd_shop_directions_url(get_the_ID());
    if ($directions_url) {
        echo '<p><i class="ph ph-navigation-arrow"></i> <a href="' . esc_url($directions_url) . '" target="_blank" rel="noopener">Get Directions</a></p>';
    }

    // Grab distance for this card if available
    global $distance;
    $distance_miles = is_numeric($distance) ? round($distance, 1) : null;
    $distance_display = $distance_miles !== null ? " – {$distance_miles} miles away" : '';

    // Determine open/closed status
    $is_open = ocd_is_open_now(get_the_ID());

    echo $is_open
        ? "<span class='badge badge-open'>Open Now{$distance_display}</span>"
        : "<span class='badge badge-closed'>Closed{$distance_display}</span>";

    echo ocd_shop_hours_list_html(get_the_ID());
    ?>
</article>
