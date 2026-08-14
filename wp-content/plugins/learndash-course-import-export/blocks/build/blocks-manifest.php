<?php
// This file is generated. Do not modify it manually.
return array(
	'ldcie_course_export' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'wooninjas/ldcie-course-export',
		'version' => '5.0.10',
		'title' => 'LearnDash Course DOCX Export',
		'category' => 'wooninjas',
		'icon' => 'editor-table',
		'description' => 'Import/Export LearnDash Courses, Lessons and Topics in Word (DOCX) file format.',
		'supports' => array(
			'html' => false
		),
		'attributes' => array(
			'courseId' => array(
				'type' => 'number',
				'default' => 0
			),
			'roles' => array(
				'type' => 'array',
				'items' => array(
					'type' => 'string'
				),
				'default' => array(
					
				)
			),
			'label' => array(
				'type' => 'string',
				'default' => 'Export Course (DOCX)'
			),
			'buttonClass' => array(
				'type' => 'string',
				'default' => 'ldcie-course-export-button'
			)
		),
		'textdomain' => 'learndash-course-import-export',
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-view.css',
		'viewScript' => 'file:./view.js'
	)
);
