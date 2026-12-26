<?php
/**
 * Custom post types. Slugs match the live site so URLs do not change.
 * abdullah fayyaz
 */
if (!defined('ABSPATH')) { exit; }

add_action('init', function () {
    register_post_type('locations', [
        'labels' => [
            'name' => 'Locations', 'singular_name' => 'Location', 'add_new_item' => 'Add new location',
            'edit_item' => 'Edit location', 'all_items' => 'All locations', 'menu_name' => 'Locations',
        ],
        'public' => true, 'has_archive' => false, 'show_in_rest' => true,
        'rewrite' => ['slug' => 'locations', 'with_front' => false],
        'menu_icon' => 'dashicons-location-alt', 'menu_position' => 21,
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'revisions'],
    ]);
    register_post_type('case_study', [
        'labels' => [
            'name' => 'Case studies', 'singular_name' => 'Case study', 'add_new_item' => 'Add new case study',
            'edit_item' => 'Edit case study', 'all_items' => 'All case studies', 'menu_name' => 'Case studies',
        ],
        'public' => true, 'has_archive' => false, 'show_in_rest' => true,
        'rewrite' => ['slug' => 'case_study', 'with_front' => false],
        'menu_icon' => 'dashicons-portfolio', 'menu_position' => 22,
        'supports' => ['title', 'editor', 'thumbnail', 'excerpt', 'revisions'],
    ]);
    // Enquiries are stored privately as a backup next to the CRM hand-off.
    register_post_type('cf_enquiry', [
        'labels' => ['name' => 'Enquiries', 'singular_name' => 'Enquiry', 'menu_name' => 'Enquiries'],
        'public' => false, 'show_ui' => true, 'show_in_menu' => 'cf-settings',
        'capability_type' => 'post', 'capabilities' => ['create_posts' => 'do_not_allow'], 'map_meta_cap' => true,
        'supports' => ['title'],
    ]);
});

/** Pages: excerpt box for short card summaries. */
add_action('init', function () {
    add_post_type_support('page', 'excerpt');
    add_post_type_support('page', 'thumbnail');
});
