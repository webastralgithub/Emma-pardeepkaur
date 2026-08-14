<?php
defined('ABSPATH') || exit;

function schools_custom_post_type()
{
    $labels = array(
        'name' => _x('Schools', 'Post Type General Name'),
        'singular_name' => _x('school', 'Post Type Singular Name'),
        'menu_name' => __('Schools'),
        'all_items' => __('All Schools'),
        'view_item' => __('View Schools'),
        'add_new_item' => __('Add New School'),
        'add_new' => __('Add New'),
        'edit_item' => __('Edit School'),
        'update_item' => __('Update School'),
        'search_items' => __('Search School'),
        'not_found' => __('Not Found'),
        'not_found_in_trash' => __('Not found in Trash'),
    );

    $args = array(
        'label' => __('schools'),
        'description' => __('Create Schools with classrooms'),
        'labels' => $labels,

        'supports' => array('title', 'editor', 'excerpt', 'author', 'thumbnail', 'comments', 'revisions', 'custom-fields'),

        'taxonomies' => array('classrooms'),

        'hierarchical' => false,
        'public' => true,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_nav_menus' => true,
        'show_in_admin_bar' => true,
        'menu_position' => 5,
        'can_export' => true,
        'has_archive' => true,
        'exclude_from_search' => false,
        'publicly_queryable' => true,
        'capability_type' => 'post',
        'show_in_rest' => true,
        'with_thumbnail' => true,

    );
    register_post_type('schools', $args);

    register_taxonomy('classrooms', array('schools'), array(
        'hierarchical' => true,
        'label' => 'Classrooms',
        'singular_label' => 'Category',
        'rewrite' => array('slug' => 'classrooms', 'with_front' => false)
    )
    );
}
add_action( 'init', 'schools_custom_post_type' );