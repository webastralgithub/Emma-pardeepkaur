<?php
/*
Template Name: Math And Movement Portal Template
*/

//get_header('mathandmovement');
if (file_exists(plugin_dir_path(__FILE__) . 'header-mathandmovement.php')) {
    include plugin_dir_path(__FILE__) . 'header-mathandmovement.php';
} else {
    get_header('mathandmovement'); // Fallback to the theme's default header
}
 
echo do_shortcode('[math-movement-learn-master]');

//get_footer('mathandmovement'); 

if (file_exists(plugin_dir_path(__FILE__) . 'footer-mathandmovement.php')) {
    include plugin_dir_path(__FILE__) . 'footer-mathandmovement.php';
} else {
    get_footer('mathandmovement'); // Fallback to the theme's default header
}



?>