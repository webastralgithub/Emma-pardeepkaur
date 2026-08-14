<?php
defined('ABSPATH') || exit;
function enqueue_admin_scripts()
{ 

	wp_add_inline_script('jquery', 'var mathandmovementAjaxScript = ' . json_encode(['ajax_url' => admin_url('admin-ajax.php')]) . ';', 'before');
	
    //$dir_path = plugin_dir_path(__FILE__) . '/assets/js/';
    $dir_path = MATHANDMOVEMENT_DIR_PATH . '/assets/js/';
    
    wp_enqueue_script('mathandmovement-portal-custom', $dir_path . 'script.js', array('jquery'), time(), false);
    
}
add_action('admin_enqueue_scripts', 'enqueue_admin_scripts');