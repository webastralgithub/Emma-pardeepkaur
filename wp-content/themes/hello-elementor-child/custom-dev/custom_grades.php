<?php

function register_grades_taxonomy()
{
    $labels = array(
        'name' => 'Grades',
        'singular_name' => 'Grade',
        'search_items' => 'Search Grades',
        'all_items' => 'All Grades',
        'edit_item' => 'Edit Grade',
        'update_item' => 'Update Grade',
        'add_new_item' => 'Add New Grade',
        'new_item_name' => 'New Grade Name',
        'menu_name' => 'Grades',
    );

    $args = array(
        'hierarchical' => true,
        'labels' => $labels,
        'show_ui' => true,
        'show_admin_column' => true,
        'public' => true,
        'show_in_rest' => true,
        'rewrite' => array('slug' => 'grades'),
    );

    register_taxonomy('grades', array('schools'), $args);
}
// add_action('init', 'register_grades_taxonomy');







// adding custom meta attribute in the 
// to update custom_course_grade_level

function add_custom_course_metabox()
{
    add_meta_box(
        'ld_custom_dropdown',
        'Grade Level Dropdown',
        'render_custom_course_metabox',
        'sfwd-courses', // LearnDash Course post type
        'advanced',
        'high'
    );
}
add_action('add_meta_boxes', 'add_custom_course_metabox');

function render_custom_course_metabox($post)
{
    $value = get_post_meta($post->ID, '_ld_custom_dropdown', true);

    // getting the table data

    global $wpdb;

    $query = $wpdb->prepare("SELECT grade_name FROM {$wpdb->prefix}grades_shown");
    $results = $wpdb->get_results($query);
    $options = [];

    if ($results) {
        foreach ($results as $row) {
            $grade = strtolower($row->grade_name);
            $options[$grade] = $grade;
        }
    }

    echo '<select name="ld_custom_dropdown" style="width:50%;">';
    foreach ($options as $key => $label) {
        echo '<option value="' . esc_attr($key) . '"' . selected($value, $key, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';
}


function save_ld_custom_dropdown($post_id) {

    // print_r($post_id);
    // die();

    if (isset($_POST['ld_custom_dropdown'])) {
        update_post_meta($post_id, 'custom_course_grade_level', sanitize_text_field($_POST['ld_custom_dropdown']));
    }
}
add_action('save_post_sfwd-courses', 'save_ld_custom_dropdown');


function save_ld_acf_custom_dropdown($post_id) {
    if (get_post_type($post_id) !== 'sfwd-courses') {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (isset($_POST['ld_custom_dropdown'])) {
        $grade_value = sanitize_text_field($_POST['ld_custom_dropdown']);

        update_field('custom_course_grade_level', $grade_value, $post_id);
    }
}
// add_action('acf/save_post', 'save_ld_acf_custom_dropdown', 20);



// adding menu page for grades 

add_action('admin_menu', 'flnb_register_grades_admin_page');

function flnb_register_grades_admin_page() {
    add_menu_page(
        'Grades Manager',            
        'Grades',                   
        'manage_options',              
        'flnb-grades',             
        'flnb_render_grades_page',     
        'dashicons-welcome-learn-more',
        6                              
    );
}

// create the admin page for grades

function flnb_render_grades_page() {
    global $wpdb;
    $table = 'flnb_grades_shown';

    // Handle Add or Update
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['flnb_nonce']) && wp_verify_nonce($_POST['flnb_nonce'], 'flnb_add_grade')) {
        $grade_name = sanitize_text_field($_POST['grade_name']);
        $edit_id = isset($_POST['edit_id']) ? intval($_POST['edit_id']) : 0;

        if (!empty($grade_name)) {
            if ($edit_id > 0) {
                $wpdb->update($table, ['grade_name' => $grade_name], ['id' => $edit_id]);
                echo '<div class="notice notice-success is-dismissible"><p>Grade updated successfully.</p></div>';
            } else {
                $wpdb->insert($table, ['grade_name' => $grade_name], ['%s']);
                echo '<div class="notice notice-success is-dismissible"><p>Grade added successfully.</p></div>';
            }
        } else {
            echo '<div class="notice notice-error"><p>Please enter a grade name.</p></div>';
        }
    }

    // Handle Delete
    if (isset($_POST['delete_grade_id']) && check_admin_referer('flnb_delete_grade')) {
        $id = intval($_POST['delete_grade_id']);
        $wpdb->delete($table, ['id' => $id]);
        echo '<div class="notice notice-success is-dismissible"><p>Grade deleted successfully.</p></div>';
    }

    $grades = $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC");
    ?>

    <div class="wrap">
        <h1>Manage Grades</h1>

        <!-- Button to open Add modal -->
        <button id="flnb-add-grade-btn" class="button button-primary">Add New Grade</button>

        <hr>

        <!-- Grade Table -->
        <h2>Existing Grades</h2>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Grade Name</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($grades): ?>
                    <?php foreach ($grades as $grade): ?>
                        <tr>
                            <td><?php echo esc_html($grade->id); ?></td>
                            <td><?php echo esc_html($grade->grade_name); ?></td>
                            <td>
                                <button class="button button-small flnb-edit-btn" data-id="<?php echo $grade->id; ?>" data-name="<?php echo esc_attr($grade->grade_name); ?>">Edit</button>
                                <button class="button button-small flnb-delete-btn" data-id="<?php echo $grade->id; ?>">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3">No grades found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>


    <!-- Backdrop -->
<div id="flnb-backdrop" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999;"></div>

    <!-- Add/Edit Modal -->
    <div id="flnb-modal" style="display:none;">
        <form method="post">
            <?php wp_nonce_field('flnb_add_grade', 'flnb_nonce'); ?>
            <input type="hidden" name="edit_id" id="flnb_edit_id" value="">
            <p><strong>Grade Name</strong></p>
            <input type="text" name="grade_name" id="flnb_grade_name" class="regular-text" required>
            <br><br>
            <input type="submit" class="button button-primary" id="flnb_submit_btn" value="Add Grade">
            <button type="button" class="button flnb-cancel-modal">Cancel</button>
        </form>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="flnb-delete-modal" style="display:none;">
        <form method="post">
            <?php wp_nonce_field('flnb_delete_grade'); ?>
            <input type="hidden" name="delete_grade_id" id="flnb_delete_grade_id">
            <p>Are you sure you want to delete this grade permanently?</p>
            <input type="submit" class="button button-danger" value="Yes, Delete">
            <button type="button" class="button flnb-cancel-modal">Cancel</button>
        </form>
    </div>

   <script>
jQuery(document).ready(function($) {

    function openModal($modal) {
        $('#flnb-backdrop').fadeIn();
        $modal.css({
            'position': 'fixed',
            'top': '45%',
            'left': '50%',
            'transform': 'translateX(-50%)',
            'background': '#fff',
            'padding': '20px',
            'z-index': '10000',
            'min-width': '300px',
            'box-shadow': '0 0 10px rgba(0,0,0,0.3)'
        }).fadeIn();
    }

    function closeModal() {
        $('#flnb-backdrop, #flnb-modal, #flnb-delete-modal').fadeOut();
        $('#flnb_edit_id').val('');
        $('#flnb_grade_name').val('');
        $('#flnb_submit_btn').val('Add Grade');
    }

    // Add Grade
    $('#flnb-add-grade-btn').on('click', function() {
        openModal($('#flnb-modal'));
    });

    // Edit Grade
    $('.flnb-edit-btn').on('click', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        $('#flnb_edit_id').val(id);
        $('#flnb_grade_name').val(name);
        $('#flnb_submit_btn').val('Update Grade');
        openModal($('#flnb-modal'));
    });

    // Delete Grade
    $('.flnb-delete-btn').on('click', function() {
        const id = $(this).data('id');
        $('#flnb_delete_grade_id').val(id);
        openModal($('#flnb-delete-modal'));
    });

    // Cancel Buttons
    $('.flnb-cancel-modal').on('click', function(e) {
        e.preventDefault();
        closeModal();
    });

    // Optional: close when clicking outside modal
    $('#flnb-backdrop').on('click', function() {
        closeModal();
    });
});
</script>

    <?php
}
?>