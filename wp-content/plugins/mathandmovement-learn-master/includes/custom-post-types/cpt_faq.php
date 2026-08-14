<?php 
defined('ABSPATH') || exit;

function create_custom_faq_post_type() {
    $labels = array(
        'name' => __( 'Faqs' ),
        'singular_name' => __( 'Faq' ),
        'menu_name' => __( 'Faqs' ),
        'name_admin_bar' => __( 'Faq' ),
        'add_new' => __( 'Add Faq' ),
        'add_new_item' => __( 'Add New Faq' ),
        'new_item' => __( 'New Faq' ),
        'edit_item' => __( 'Edit Faq' ),
        'view_item' => __( 'View Faq' ),
        'all_items' => __( 'All Faq' ),
        'search_items' => __( 'Search Faq' ),
        'not_found' => __( 'No Faq found.' ),
        'not_found_in_trash' => __( 'No Faq found in Trash.' ),
    );

    $args = array(
        'labels' => $labels,
        'public' => true,
        'has_archive' => true,
        'rewrite' => array('slug' => 'faqs'),
        'supports' => array('title', 'editor', 'thumbnail', 'custom-fields',),
        'menu_icon' => 'dashicons-tag',
    );

    register_post_type( 'faq', $args );
}

add_action( 'init', 'create_custom_faq_post_type' );

function create_faq_post_taxonomy() {
    $labels = array(
        'name' => _x( 'Categories', 'taxonomy general name' ),
        'singular_name' => _x( 'Category', 'taxonomy singular name' ),
        'search_items' =>  __( 'Search Categories' ),
        'all_items' => __( 'All Categories' ),
        'parent_item' => __( 'Parent Category' ),
        'parent_item_colon' => __( 'Parent Category:' ),
        'edit_item' => __( 'Edit Category' ),
        'update_item' => __( 'Update Category' ),
        'add_new_item' => __( 'Add New Category' ),
        'new_item_name' => __( 'New Category Name' ),
        'menu_name' => __( 'Categories' ),
    );

    $args = array(
        'hierarchical' => true,
        'labels' => $labels,
        'show_ui' => true,
        'show_admin_column' => true,
        'query_var' => true,
        'rewrite' => array( 'slug' => 'faq-category' ),
    );

    register_taxonomy( 'faq-category', array( 'faq' ), $args );
}

add_action( 'init', 'create_faq_post_taxonomy' );