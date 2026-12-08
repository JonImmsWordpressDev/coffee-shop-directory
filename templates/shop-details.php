<?php
/**
 * Details for one coffee shop, used by the ocd/shop-details block.
 * Expects $post_id. Uses the same helpers as templates/card.php.
 */

$address = get_post_meta($post_id, '_ocd_address', true);
$terms = get_the_terms($post_id, 'neighborhood');
$directions_url = ocd_shop_directions_url($post_id);
?>
<section class="coffee-shop-details">
    <?php if ($address) : ?>
        <p><i class="ph ph-house-line"></i> <?php echo esc_html($address); ?></p>
    <?php endif; ?>

    <?php if (!empty($terms) && !is_wp_error($terms)) : ?>
        <p><i class="ph ph-map-pin"></i> <?php echo esc_html($terms[0]->name); ?></p>
    <?php endif; ?>

    <p><i class="ph ph-wifi-high"></i>
        <?= get_post_meta($post_id, '_ocd_wifi', true) === '1' ? 'WiFi Available' : 'No WiFi'; ?>
    </p>

    <p><i class="ph ph-car-profile"></i>
        <?= get_post_meta($post_id, '_ocd_drive_thru', true) === '1' ? 'Drive-Thru' : 'No Drive-Thru'; ?>
    </p>

    <?php echo ocd_shop_website_html($post_id); ?>

    <?php if ($directions_url) : ?>
        <p><i class="ph ph-navigation-arrow"></i> <a href="<?php echo esc_url($directions_url); ?>" target="_blank" rel="noopener">Get Directions</a></p>
    <?php endif; ?>

    <?php
    echo ocd_is_open_now($post_id)
        ? "<span class='badge badge-open'>Open Now</span>"
        : "<span class='badge badge-closed'>Closed</span>";

    echo ocd_shop_hours_list_html($post_id);
    ?>
</section>
