<?php
// This file is generated. Do not modify it manually.
return array(
	'ld_quiz_docx_export' => array(
		'$schema' => 'https://schemas.wp.org/trunk/block.json',
		'apiVersion' => 3,
		'name' => 'wooninjas/ld-quiz-docx-export',
		'version' => '5.0.10',
		'title' => 'LearnDash Quiz DOCX Export',
		'category' => 'wooninjas',
		'icon' => 'editor-table',
		'description' => 'Easily Import/Export LearnDash quizzes (with questions and answers) in Microsoft Word (DOCX) files format. LearnDash Advanced Quizzes questions are also supported.',
		'supports' => array(
			'html' => false
		),
		'attributes' => array(
			'quizId' => array(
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
				'default' => 'Export Quiz (DOCX)'
			),
			'buttonClass' => array(
				'type' => 'string',
				'default' => 'button button-primary ld-qie-docx-export-button'
			)
		),
		'textdomain' => 'wn-ld-quiz-import-export',
		'editorScript' => 'file:./index.js',
		'editorStyle' => 'file:./index.css',
		'style' => 'file:./style-view.css',
		'viewScript' => 'file:./view.js'
	)
);
