# LearnDash Quiz Import/Export

Import/Export LearnDash quizzes into Microsoft Excel file format (XLS/XLSX).

## Description

Import/Export LearnDash quizzes into Microsoft Excel file format (XLS/XLSX).

**Prerequisites**

- WordPress
- LearnDash LMS

**Features**

- Import multiple quizzes by creating multiple sheets, one quiz per sheet
- Apply settings from any existing quiz to imported quiz(zes)
- Option to discard old questions if quiz with the same title already exists, and add new questions from Excel file.
- Option to delete old questions from database on discard.
- Add existing questions to imported quiz
- Easy to use wizard type interface with quiz import progress details

**Action/Filter Hooks:**
- ld_qie_setting_quiz_post_id   ( Filter: To change setting quiz post ID )
- ld_qie_question_data          ( Filter: To change question data before save )
- ld_qie_before_quiz_import     ( Action: called, before quiz save ) 
- ld_qie_after_quiz_import      ( Action: called, after quiz save )
- ld_qie_before_question_import ( Action: called, before question save )
- ld_qie_after_question_import  ( Action: called, after question save )

## Installation

Please make sure you have the latest version of LearnDash LMS installed and activated before installing this plugin.

1. Upload the plugin files to the `/wp-content/plugins/` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress

## Changelog

[See all version changelogs](CHANGELOG.md)