<?php
defined('ABSPATH') || exit;

function enqueue_styles() { 
    $dir_path = MATHANDMOVEMENT_DIR_PATH.'assets/css/';

    if (!wp_style_is('mathandmovement-admin-css', 'registered')) {
        wp_enqueue_style('mathandmovement-admin-css', $dir_path . 'teacher-and-student-management-system-admin.css', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-public-css', 'registered')) {
        wp_enqueue_style('mathandmovement-public-css', $dir_path . 'teacher-and-student-management-system-public.css', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-custom', 'registered')) {
        wp_enqueue_style('mathandmovement-custom', $dir_path . 'custom.css', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-circular-bar', 'registered')) {
        wp_enqueue_style('mathandmovement-circular-bar', $dir_path . 'css-circular-prog-bar.css', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-jquery-ui-datepicker-style', 'registered')) {
        wp_enqueue_style('mathandmovement-jquery-ui-datepicker-style', 'https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-bootstrap_version5_style', 'registered')) {
        wp_enqueue_style('mathandmovement-bootstrap_version5_style', 'https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-fonts_google_apis', 'registered')) {
        wp_enqueue_style('mathandmovement-fonts_google_apis', 'https://fonts.googleapis.com', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-gstatic', 'registered')) {
        wp_enqueue_style('mathandmovement-gstatic', 'https://fonts.gstatic.com', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-google_font_family_lato', 'registered')) {
        wp_enqueue_style('mathandmovement-google_font_family_lato', 'https://fonts.googleapis.com/css2?family=Lato:ital,wght@0,300;0,400;0,700;0,900;1,300;1,400;1,700&display=swap', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-google_font_family_material_icons', 'registered')) {
        wp_enqueue_style('mathandmovement-google_font_family_material_icons', 'https://fonts.googleapis.com/icon?family=Material+Icons', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-google_font_family_material_symbols_rounded', 'registered')) {
        wp_enqueue_style('mathandmovement-google_font_family_material_symbols_rounded', 'https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-google_font_family_material_symbols_rounded_2nd', 'registered')) {
        wp_enqueue_style('mathandmovement-google_font_family_material_symbols_rounded_2nd', 'https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@48,400,0,0', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-slick-slider', 'registered')) {
        wp_enqueue_style('mathandmovement-slick-slider', 'https://cdn.jsdelivr.net/jquery.slick/1.5.0/slick.css', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-slick-slider-css', 'registered')) {
        wp_enqueue_style('mathandmovement-slick-slider-css', 'https://cdn.jsdelivr.net/jquery.slick/1.5.0/slick-theme.css', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-font-awsome-css', 'registered')) {
        wp_enqueue_style('mathandmovement-font-awsome-css', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css', array(), time(), 'all');
    }

    if (!wp_style_is('mathandmovement-datetimepicker-css', 'registered')) {
        wp_enqueue_style('mathandmovement-datetimepicker-css', 'https://cdnjs.cloudflare.com/ajax/libs/jquery-datetimepicker/2.5.20/jquery.datetimepicker.min.css', array(), time(), 'all');
    }
}

add_action('wp_enqueue_scripts', 'enqueue_styles');
