<?php 
function my_acf_options_page() {
    if (function_exists('acf_add_options_page')) {
        $parent = 'portal-faqs';

        acf_add_options_sub_page(array(
            'page_title' => 'ACF Options',
            'menu_title' => 'ACF Options',
            'parent_slug' => $parent,
            'capability' => 'manage_options',
            'post_id' => 'options',
        ));
    }
}

add_action('acf/init', 'my_acf_options_page');

if (function_exists('acf_add_local_field_group')) {

    $field_group_key = 'group_66fe79b242b3c';

    
    $field_group_args = array(
        'key' => $field_group_key,
        'title' => 'Lesson Attributes',
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'sfwd-lessons',
                ),
            ),
        ),
    );

    acf_add_local_field_group($field_group_args);

    
    $field_args = array(
        'key' => 'field_supplies_needed',
        'label' => 'Supplies Needed',
        'name' => 'supplies_needed',
        'type' => 'text',
        'parent' => $field_group_key,
    );

    acf_add_local_field($field_args);

    $field_args = array(
        'key' => 'field_time_needed',
        'label' => 'Time Needed',
        'name' => 'time_needed',
        'type' => 'text',
        'parent' => $field_group_key,
    );

    acf_add_local_field($field_args);

    $field_args = array(
        'key' => 'field_lesson_standard',
        'label' => 'Lesson Standard',
        'name' => 'lesson_standard',
        'type' => 'text',
        'parent' => $field_group_key,
    );

    acf_add_local_field($field_args);


    // WORKSHEET ATTRIBUTES 
    $worksheet_field_key = 'group_66fe79ef1e84c';

    $fields = array(

        array(
            'key' => 'field_worksheet_title',
            'label' => 'Worksheet Title',
            'name' => 'worksheet_title',
        ),

        array(
            'key' => 'field_worksheet_description',
            'label' => 'Worksheet Description',
            'name' => 'worksheet_description',
        ),
    );


    foreach($fields as $field){

        $field_args = array(
            'key' => $field['key'],
            'label' => $field['label'],
            'name' => $field['name'],
            'type' => 'text',
            'parent' => $worksheet_field_key,
        );

        acf_add_local_field($field_args);

    }

}
