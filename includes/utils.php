<?php

// Opening range for one day as [open, close] in minutes after midnight, or null when closed.
// "Same hours" (e.g. "07:00 - 18:00") applies to every day and wins over the per-day fields.
function ocd_hours_range($post_id, $day) {
    $same = get_post_meta($post_id, '_ocd_hours_same', true);
    if ($same && preg_match('/(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})/', $same, $m)) {
        return [(int) $m[1] * 60 + (int) $m[2], (int) $m[3] * 60 + (int) $m[4]];
    }

    $open  = ocd_time_to_minutes(get_post_meta($post_id, "_ocd_hours_{$day}_open", true));
    $close = ocd_time_to_minutes(get_post_meta($post_id, "_ocd_hours_{$day}_close", true));

    return ($open !== null && $close !== null) ? [$open, $close] : null;
}

// "HH:MM" (or "H:MM", optional seconds) to minutes after midnight, or null.
function ocd_time_to_minutes($time) {
    if (!is_string($time) || !preg_match('/^\s*(\d{1,2}):(\d{2})/', $time, $m)) {
        return null;
    }
    return (int) $m[1] * 60 + (int) $m[2];
}

// Pure check: is a shop with today's and yesterday's ranges open at $minutes after midnight?
// A range whose close is earlier than its open runs past midnight into the next day.
// A range whose open equals its close (e.g. 00:00 - 00:00) is open all day.
function ocd_is_open_at($today, $yesterday, $minutes) {
    if ($today) {
        [$open, $close] = $today;
        if ($open === $close) {
            return true;
        }
        if ($open < $close && $minutes >= $open && $minutes < $close) {
            return true;
        }
        if ($close < $open && $minutes >= $open) {
            return true;
        }
    }

    if ($yesterday) {
        [$open, $close] = $yesterday;
        if ($close < $open && $minutes < $close) {
            return true;
        }
    }

    return false;
}

// Reusable helper to check if a shop is open right now (site timezone).
function ocd_is_open_now($post_id) {
    $now       = current_time('timestamp');
    $today     = strtolower(gmdate('l', $now));
    $yesterday = strtolower(gmdate('l', $now - DAY_IN_SECONDS));
    $minutes   = (int) gmdate('G', $now) * 60 + (int) gmdate('i', $now);

    return ocd_is_open_at(
        ocd_hours_range($post_id, $today),
        ocd_hours_range($post_id, $yesterday),
        $minutes
    );
}

// Website line shared by the shop card and the shop details block, or '' when there is no usable URL.
function ocd_shop_website_html($post_id) {
    $website = get_post_meta($post_id, '_ocd_website', true);
    $website_host = $website ? wp_parse_url($website, PHP_URL_HOST) : '';
    if (!$website_host) {
        return '';
    }
    return '<p><i class="ph ph-globe"></i> <a href="' . esc_url($website) . '" target="_blank" rel="noopener">' . esc_html($website_host) . '</a></p>';
}

// Google Maps directions URL for a shop, or '' when it has no coordinates.
function ocd_shop_directions_url($post_id) {
    $lat = get_post_meta($post_id, '_ocd_latitude', true);
    $lng = get_post_meta($post_id, '_ocd_longitude', true);
    if (!$lat || !$lng) {
        return '';
    }
    $title = urlencode(get_the_title($post_id));
    return "https://www.google.com/maps/dir/?api=1&destination={$lat},{$lng}&destination_place_id={$title}";
}

// Weekly hours list, today highlighted. Same source as the Open Now badge, so "same every day" hours show too.
function ocd_shop_hours_list_html($post_id) {
    $html = '<ul class="opening-hours">';
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $today = strtolower(current_time('l'));
    foreach ($days as $d) {
        $slug = strtolower($d);
        $range = ocd_hours_range($post_id, $slug);

        if (!$range) {
            $time_str = '<span class="closed">Closed</span>';
        } elseif ($range[0] === $range[1]) {
            $time_str = 'Open 24 hours';
        } else {
            $time_str = gmdate('g:i A', $range[0] * 60) . ' – ' . gmdate('g:i A', $range[1] * 60);
        }

        $highlight = $slug === $today ? 'today' : '';
        $html .= "<li class='{$highlight}'><i class='ph ph-clock'></i> <strong>{$d}:</strong> {$time_str}</li>";
    }
    return $html . '</ul>';
}

// Get dropdown options for neighborhood filter
function wp_get_neighborhood_options() {
    $terms = get_terms(['taxonomy' => 'neighborhood', 'hide_empty' => false]);
    $options = '';

    foreach ($terms as $term) {
        $options .= '<option value="' . esc_attr($term->slug) . '">' . esc_html($term->name) . '</option>';
    }

    return $options;
}
