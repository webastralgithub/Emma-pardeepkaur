<?php
defined('ABSPATH') || exit;

function enqueue_scripts() { 
    $dir_path = MATHANDMOVEMENT_DIR_PATH.'assets/js/';

    if (!wp_script_is('mathandmovement-slick-slider', 'registered')) {
        wp_enqueue_script('mathandmovement-slick-slider', "https://cdn.jsdelivr.net/jquery.slick/1.5.0/slick.min.js", array('jquery'), time(), false);
    }

    if (!wp_script_is('mathandmovement', 'registered')) {
        wp_enqueue_script('mathandmovement', $dir_path . 'teacher-and-student-management-system-admin.js', array('jquery'), time(), false);
    }

    if (!wp_script_is('mathandmovement-public', 'registered')) {
        wp_enqueue_script('mathandmovement-public', $dir_path . 'teacher-and-student-management-system-public.js', array('jquery'), time(), false);
    }
    
    if (!wp_script_is('mathandmovement-custom-public', 'registered')) {
        wp_enqueue_script('mathandmovement-custom-public', $dir_path . 'script-public.js', array('jquery'), time(), false);
    }
    
    if (!wp_script_is('mathandmovement-custom-public-chartjs-new', 'registered')) {
        wp_enqueue_script('mathandmovement-custom-public-chartjs-new', "https://cdn.jsdelivr.net/npm/chart.js");
    }
 
    if (!wp_script_is('mathandmovement-custom-public-datepicker', 'registered')) {
        wp_enqueue_script('mathandmovement-custom-public-datepicker', "https://cdn.jsdelivr.net/npm/flatpickr");
    }

    if (!wp_script_is('mathandmovement-custom-public-bootstrap-v5', 'registered')) {
        wp_enqueue_script('mathandmovement-custom-public-bootstrap-v5', "https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js");
    }

    if (!wp_script_is('jquery-print-script', 'registered')) {
        wp_enqueue_script('jquery-print-script', "https://cdnjs.cloudflare.com/ajax/libs/jQuery.print/1.3.3/jQuery.print.min.js");
    }

    if (!wp_script_is('jquery-datepicker-script', 'registered')) {
        wp_enqueue_script('jquery-datepicker-script', "https://cdnjs.cloudflare.com/ajax/libs/jquery-datetimepicker/2.5.20/jquery.datetimepicker.full.min.js");
    }

    wp_add_inline_script('jquery', 'var mathandmovementAjaxScript = ' . json_encode(['ajax_url' => admin_url('admin-ajax.php')]) . ';', 'before');

    $results = mathandmovement_get_all_schools();

    wp_add_inline_script('jquery', 'var preloadedSearchResults = ' . json_encode($results) . ';', 'before');
}

add_action('wp_enqueue_scripts', 'enqueue_scripts');
