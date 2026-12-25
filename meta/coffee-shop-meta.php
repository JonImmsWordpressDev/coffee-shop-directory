<?php
add_action('init', function () {
    $fields = [
        '_ocd_address',
        '_ocd_neighborhood',
        '_ocd_wifi',
        '_ocd_drive_thru',
        '_ocd_latitude',
        '_ocd_longitude',
        '_ocd_website',
        '_ocd_hours_same',
        '_ocd_hours_monday',
        '_ocd_hours_tuesday',
        '_ocd_hours_wednesday',
        '_ocd_hours_thursday',
        '_ocd_hours_friday',
        '_ocd_hours_saturday',
        '_ocd_hours_sunday',
    ];

    foreach ($fields as $field) {
        $args = [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => [
                'schema' => [
                    'type' => 'string',
                    'default' => '',
                ],
            ],
            'auth_callback' => function () {
                return current_user_can('edit_posts');
            },
        ];
        if ($field === '_ocd_website') {
            $args['sanitize_callback'] = 'esc_url_raw';
        }
        register_post_meta('coffee_shop', $field, $args);
    }

    // Register proper time fields
    $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    foreach ($days as $day) {
        register_post_meta('coffee_shop', "_ocd_hours_{$day}_open", [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function () {
                return current_user_can('edit_posts');
            },
        ]);
        register_post_meta('coffee_shop', "_ocd_hours_{$day}_close", [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function () {
                return current_user_can('edit_posts');
            },
        ]);
    }
});
add_action('rest_api_init', function () {
    register_rest_field('coffee_shop', 'is_open_now', [
        'get_callback' => function ($post_arr) {
            return (bool) apply_filters('ocd_is_open_now', ocd_is_open_now($post_arr['id']), $post_arr['id']);
        },
        'schema' => [
            'type' => 'boolean',
            'description' => 'Whether the coffee shop is currently open',
            'context' => ['view', 'edit'],
        ],
    ]);
});

// Keep the neighborhood term in step with the editor's Neighborhood picker, which saves _ocd_neighborhood.
// Cards, the detail page and the filter all read the term.
function ocd_sync_neighborhood_term($meta_id, $post_id, $meta_key, $meta_value) {
    if ($meta_key !== '_ocd_neighborhood' || get_post_type($post_id) !== 'coffee_shop') {
        return;
    }

    $slug = is_string($meta_value) ? trim($meta_value) : '';
    if ($slug === '') {
        wp_set_object_terms($post_id, [], 'neighborhood');
        return;
    }

    // The import scripts write the meta before they create the term, then assign it themselves.
    $term = get_term_by('slug', $slug, 'neighborhood');
    if ($term) {
        wp_set_object_terms($post_id, [(int) $term->term_id], 'neighborhood');
    }
}
add_action('added_post_meta', 'ocd_sync_neighborhood_term', 10, 4);
add_action('updated_post_meta', 'ocd_sync_neighborhood_term', 10, 4);
