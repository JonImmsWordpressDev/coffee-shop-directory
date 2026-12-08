<?php
// Registers the plugin's block templates from the files in block-templates/.
// A copy saved in the Site Editor still takes precedence over the file;
// "Clear customizations" on that template brings the file version back.

add_action('init', function () {
    // register_block_template() arrived in WordPress 6.7.
    if (!function_exists('register_block_template')) {
        return;
    }

    $templates = [
        'archive-coffee_shop' => [
            'title'       => 'Coffee shop archive',
            'description' => 'Lists coffee shops.',
        ],
        'single-coffee_shop' => [
            'title'       => 'Single coffee shop',
            'description' => 'Displays a single coffee shop.',
        ],
    ];

    foreach ($templates as $slug => $args) {
        $file = OCD_PATH . "block-templates/{$slug}.html";
        if (!is_readable($file)) {
            continue;
        }
        register_block_template('ocd//' . $slug, $args + [
            'content' => file_get_contents($file),
        ]);
    }
});
