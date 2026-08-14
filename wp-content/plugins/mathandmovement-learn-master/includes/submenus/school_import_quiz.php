<?php 
defined('ABSPATH') || exit;
function custom_import_quiz_functionality()
{
    add_submenu_page(
        "edit.php?post_type=schools",
        "Import Quiz",
        "Import Quiz",
        "manage_options",
        "import-quiz",
        "import_quiz",
    );

    function import_quiz(){
        require_once plugin_dir_path(__FILE__) . '../custom-functions/import_quiz.php';
    }
}
add_action( 'admin_menu', 'custom_import_quiz_functionality' );