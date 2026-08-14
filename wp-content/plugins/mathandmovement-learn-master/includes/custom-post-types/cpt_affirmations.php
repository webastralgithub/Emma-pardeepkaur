<?php
defined('ABSPATH') || exit;

function create_custom_affirmation_post_type() {
    $labels = array(
        'name' => __( 'Affirmation' ),
        'singular_name' => __( 'Affirmation' ),
        'menu_name' => __( 'Affirmation' ),
        'name_admin_bar' => __( 'Affirmation' ),
        'add_new' => __( 'Add Affirmation' ),
        'add_new_item' => __( 'Add New Affirmation' ),
        'new_item' => __( 'New Affirmation' ),
        'edit_item' => __( 'Edit Affirmation' ),
        'view_item' => __( 'View Affirmation' ),
        'all_items' => __( 'All Affirmations' ),
        'search_items' => __( 'Search Affirmation' ),
        'not_found' => __( 'No Affirmation found.' ),
        'not_found_in_trash' => __( 'No Affirmation found in Trash.' ),
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'has_archive' => true,
        'rewrite' => array('slug' => 'affirmations'),
        'supports' => array('title', 'editor', 'thumbnail', 'custom-fields',),
        'menu_icon' => 'dashicons-format-quote',
    );

    register_post_type( 'affirmation', $args );
}

add_action( 'init', 'create_custom_affirmation_post_type' );