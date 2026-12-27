<?php

function ocd_register_neighborhood_taxonomy() {
    register_taxonomy('neighborhood', ['coffee_shop'], [
        'labels' => [
            'name' => 'Neighborhoods',
            'singular_name' => 'Neighborhood',
            'menu_name' => 'Neighborhoods',
        ],
        'public' => true,
        'show_ui' => false,
        'show_in_rest' => true,
        'show_admin_column' => true,
        'hierarchical' => true,
        'rewrite' => ['slug' => 'neighborhood'],
    ]);
}
add_action('init', 'ocd_register_neighborhood_taxonomy');
