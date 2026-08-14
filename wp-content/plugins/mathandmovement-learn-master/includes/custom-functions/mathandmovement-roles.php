<?php

add_action('init', 'mathandmovement_create_custom_roles');
function mathandmovement_create_custom_roles() {
    if (!get_role('student')) {
        add_role('student', 'Student', [
            'read' => true,
        ]);
    }

    if (!get_role('educator')) {
        add_role('educator', 'Educator', [
            'read' => true,
        ]);
    }


    // if (!get_role('principal')) {
    //     add_role('principal', 'Principal', [
    //         'read' => true,
    //     ]);
    // }

    add_action('wp_loaded', 'mathandmovement_restrict_backend_access');
}

function mathandmovement_restrict_backend_access() {
    $student_role = get_role('student');
    if ($student_role) {
        $student_role->remove_cap('edit_posts');
        $student_role->remove_cap('delete_posts');
        $student_role->remove_cap('publish_posts');
        $student_role->remove_cap('upload_files');
        $student_role->remove_cap('edit_pages');
        $student_role->remove_cap('edit_others_posts');
        $student_role->remove_cap('delete_others_posts');
        $student_role->remove_cap('manage_categories');
        $student_role->remove_cap('manage_options');
        $student_role->remove_cap('edit_theme_options');
    }

    $educator_role = get_role('educator');
    if ($educator_role) {
        $educator_role->remove_cap('upload_files');
        $educator_role->remove_cap('edit_pages');
        $educator_role->remove_cap('edit_others_posts');
        $educator_role->remove_cap('delete_others_posts');
        $educator_role->remove_cap('manage_categories');
        $educator_role->remove_cap('manage_options');
        $educator_role->remove_cap('edit_theme_options');
    }


    // $principal_role = get_role('principal');
    // if ($principal_role) {
    //     $principal_role->remove_cap('upload_files');
    //     $principal_role->remove_cap('edit_pages');
    //     $principal_role->remove_cap('edit_others_posts');
    //     $principal_role->remove_cap('delete_others_posts');
    //     $principal_role->remove_cap('manage_categories');
    //     $principal_role->remove_cap('manage_options');
    //     $principal_role->remove_cap('edit_theme_options');
    // }


    if (!current_user_can('administrator')) {
        add_filter('show_admin_bar', '__return_false');
    }
}
