=== LearnDash Quiz Import/Export ===
Contributors: wooninjas
Tags: import, export, migrate, quiz, question
Requires at least: 6.6
Requires PHP: 7.4
Tested up to: 7.0
Stable tag: 5.2.1
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Import/Export LearnDash quizzes in Microsoft Excel file formats (XLS/XLSX).

== Description ==

Import/Export LearnDash quizzes easily in Microsoft Excel file formats (XLS/XLSX). This plugin can also be used to copy/migrate quizzes from your existing LearnDash site to another LearnDash site.

**Prerequisites:**

* WordPress
* LearnDash LMS

**Features:**

* Import quizzes, questions and answers in bulk
* Apply existing quiz settings to your newly imported quiz(zes)
* Option to discard/delete old questions from the quiz before adding new questions to it
* Add existing unassigned questions to newly imported quiz

**Filter/Action Hooks:**

* ld_qie_before_quiz_import ( called, before importing the quiz )
* ld_qie_after_quiz_import ( called, after importing the quiz )

== Installation ==

Before installation please make sure you have latest version of LearnDash installed.

1. Upload the plugin files to the `/wp-content/plugins/` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress

== Screenshots ==

1. assets/import.png
2. assets/import-settings.png

== Changelog ==

## 5.2.1 =
- **New** - Added support for LearnDash Student Quiz Builder Multi Question Category tagging and automatic category creation directly from DOCX answer files.
- **New** - Added category tagging support for both DOCX import and export feature.
- **New** - Now, the [SC] label is no longer required for Single Choice quizzes.
- **Fix** - Improved DOCX error reporting to identify and clearly indicate formatting errors when an import fails.

## 5.2.0 =
- **New** - Added AI Document Import support for automatically generating LearnDash quizzes from uploaded documents.
- **New** - Added ChatGPT/OpenAI and Google Gemini as AI provider options.
- **New** - Added support for PDF, DOCX, TXT, CSV, XLS, XLSX, JPG, JPEG, and PNG source files.
- **New** - Added secure API key storage, masked API key previews, and configurable AI model selection.
- **New** - Added mandatory quiz and question review before generating or importing a quiz.
- **New** - Added XLS and XLSX template generation for AI-extracted quizzes.
- **New** - Added one-click quiz generation and import using the existing spreadsheet importer.
- **New** - Added question inclusion, exclusion, validation, pagination, and manual question creation controls.
- **New** - Added rich-text formatting support for quiz materials, question text, correct-answer messages, incorrect-answer messages, and hints.
- **New** - Added support for Single Choice, Multiple Choice, Free Choice, Sorting, Matrix Sorting, Fill in the Blank, Assessment, and Essay/Open Answer questions.
- **New** - Added AI Document Import support for Advanced Quizzes question types, including Jumbled Sentence, Drag & Fill, Swipe Questions, Calculated Formula, and Audio Questions.
- **New** - Added type-specific answer sections with options to add, delete, and reorder answers.
- **New** - Added Course, Lesson/Topic, and Certificate association using a valid post ID or unique exact title.
- **Fix** - Added validation for nonexistent IDs, incorrect post types, nonexistent titles, and duplicate Course, Lesson/Topic, and Certificate titles.
- **Fix** - Fixed question type dropdowns to display readable question type labels instead of internal values.
- **Fix** - Fixed Materials field to display the WordPress formatting editor.
- **Fix** - Fixed Add Media functionality in the AI Document Import rich-text editors.
- **Fix** - Fixed question text being incorrectly reported as missing immediately after document analysis.
- **Fix** - Fixed the AI Document Import loading state when an AI response could not be rendered.
- **Fix** - Fixed Fill in the Blank questions adding duplicate answer markup after the question text.
- **Fix** - Fixed Assessment questions importing as text inputs instead of selectable assessment options.
- **Fix** - Fixed Drag & Fill questions by generating the required placeholders and answer groups from the source document.
- **Fix** - Fixed Swipe Questions losing their Right/Left answer values during review.
- **Fix** - Fixed Swipe Question validation and added a separate Right/True control for every statement.
- **Fix** - Fixed correct-answer and incorrect-answer messages not being exported for every question.
- **Fix** - Fixed the “Message same text” column to export yes when enabled and remain empty when disabled.
- **Fix** - Fixed rich-text formatting being removed from question text, quiz materials, correct-answer messages, incorrect-answer messages, and hints during template generation and import.
- **Fix** - Removed the additional_question_settings column from AI-generated XLS and XLSX templates.
- **Fix** - Removed unnecessary Add New Answer controls from Essay/Open Answer and Audio Questions.
- **Fix** - Removed JSON and DOCX generation options from AI Document Import; generated templates are now limited to XLS and XLSX.

## 5.1.1 =
- **Fix** - Corrected Matrix Sorting question export in both question and answer files.
- **Fix** - Resolved Sorting Choice question export to include all options correctly and removed incorrect [IA] shortcode from exported answer files.
- **Fix** - Improved Fill in the Blanks question export logic to correctly handle single and multiple blank answers in the exported answer file.
- **Fix** - Enhanced Fill in the Blanks import functionality to ensure exported questions are imported accurately.
- **Fix** - Corrected Free Choice question import to preserve each answer on a separate line without inserting unnecessary <br> tags.
- **Fix** - Resolved import validation issues for Matrix Sorting and Single Choice (Granular) questions exported in DOC format.
- **Fix** - Corrected Granular Multiple Choice question export to prevent incorrect [IA] shortcode generation for valid answer options.
- **Fix** - Removed unnecessary [IA] shortcode from Granular Sorting Choice question exports in the answer file.
- **Fix** - Removed unnecessary [IA] shortcode from Granular Matrix Sorting question exports in the answer file.
- **Fix** - Corrected Granular Fill in the Blanks question export to generate the proper answer file format.
- **Fix** - Corrected Granular Sorting Choice question export to ensure all answer options are exported correctly without unnecessary [IA] shortcodes.

## 5.1.0 =
- **New** - Added Google DOCX Import support to automatically import courses from Google DOCX Directly.
- **New** - Added Copy template to Google DOCX button on Import DOCX page.
- **New** - Added compatibility with "Update duplicate questions" option to update existing questions for both manual DOCX import and Google Docx Import.

## 5.0.10 =
- **New** - Added frontend DOCX export support using wordpress block or shortcode provided in the general settings page.

## 5.0.9 =
- **Fix** - Change the link for the google doc.

## 5.0.8 =
- **Fix** - Improved spreadsheet import performance by loading only the required worksheet and header rows during validation.
- **Fix** - Reduced memory usage during quiz imports by clearing PhpSpreadsheet data after each import step.

## 5.0.7 =
- **Fix** - Resolved admin UI styling issues across the quiz import/export screens.
- **Fix** - Fixed Excel and Google Sheet imports so TRUE values correctly enable the "Same text for correct- and incorrect-message?" option.
- **Fix** - Prevented Copy to Clipboard button styles from changing on click, focus, or hover in the site health and debug log tabs.
- **Fix** - Fixed the Debug Log download button so the log file is created when missing before download.
- **Fix** - Corrected advanced quiz XLS/XLSX export column mapping and matching import handling.
- **Fix** - Fixed multi-question category imports so selecting a child category no longer marks its parent categories on the question.

## 5.0.6 =
- **Fix** - Improved Licensing Module.

## 5.0.5 =
- **Fix** - Improved dashicon alignment inside admin buttons.

## 5.0.4 =
- **Fix** - Addressed security vulnerabilities and improved overall plugin security.

## 5.0.3 = 
- **Fix** - Fixed an issue in DOCX import where quiz questions appeared in a random order.

## 5.0.2 =
- **Fix** - Fixed support for nested styling in docx import and export.

## 5.0.1 =
- **New** - Added support for text formatting, including bold, italic, underline, strikethrough, text color, highlight (background color), font size, superscript, subscript, hyperlinks with styling, and list formatting for both DOCX import and DOCX export feature.

## 5.0.0 =
- **New* - Implemented Feature to import quizzes in a single click From EzQuizzes.
- **New** - Added the new EzQuizzes Integration tab.

## 4.0.7 =
- **Fix** - Fixed smart image handling to correctly capture and process images during DOCX import.

## 4.0.6 =
- **Fix** - DOCX export now preserves original image dimensions instead of using fixed size.
- **Fix** - Addressed security vulnerabilities and improved overall plugin security.

## 4.0.5 =
- **Fix** - Fixed "Access is denied" error on Windows when exporting DOCX files by setting proper temporary directory.
- **Fix** - Added automatic creation of exporter directory if it doesn't exist to prevent file save errors.
- **Fix** - Improved error handling for image processing in DOCX exports to prevent fatal errors when images fail to load.

## 4.0.4 = 
* New: Added Google Sheet integration allowing automatic data imports at scheduled intervals.
* Fix: Resolved an issue where quiz settings and categories/tags were not being updated.

## 4.0.3 = 
* New: Added separate Yes/No “Allow HTML” toggles for Sort Elements and Criterion.
* Fix: Fixed an issue where LaTeX not importing or rendering correctly in questions and answers.

## 4.0.2 = 
* Fix : Minor fatal Error
* Fix : MathMl is not exporting as Latex.

## 4.0.1 = 
* Fix: Q1 and Q6 not updating in Simple DOCX question and answer files.
* Fix: Videos in Q1 and Q2 (Simple DOCX) showing as links instead of embedded on frontend.
* Fix: Q12 not getting marked as correct in Granular quiz.
* Fix: “Multi Question Category” and “Lesson or Topic” columns not exporting properly in Normal Quiz.
* Fix: Resolved compatibility issue with HTML tags used for formatting questions during import.

= 4.0.0 =
* New: Added a feature to import and export quiz questions & answers directly from docx with images, equations, links etc.

= 3.8.10 =
* Fix: Fixed an issue preventing proper validation of Excel files before import.

= 3.8.9 =
* Fix: Fixed an issue where quiz settings were not being saved correctly.

= 3.8.8 =
* New: Added HTML support for both "Correct" and "Incorrect" message text fields in LearnDash quiz questions.

= 3.8.7  =
* Fix: Fixed compatibility issues with LearnDash Quiz Builder.

= 3.8.6  =
* Fix: Fixed error during quiz import for full course support.

= 3.8.5  =
* Fix: Increased execution time for large quiz datasets.

= 3.8.4  =
* Fix: Fixed the issue with jumbled sentence questions after importing quizzes with "randomize options" enabled.
* Fix: Fixed the export format of XLSX not wokring.

= 3.8.3  =
* Fix: Import stuck after 1st quiz due to cache.
* Fix: Fixed the Jumbled sentence questions multiple question values missing.

## 3.8.2 =
* Fix: Fixed pagination ui issue

## 3.8.1 =
* Fix: Added php spreadsheet library v1.18.0 for backward compatibility.

= 3.8.0 =
* Fix: Updated php spreadsheet library to 1.29.6.
* Fix: Removed depreciated function get_page_by_title.

= 3.7.21 =
* Fix: Jumbled sentence questions issue with learnDash advance quizzes.

= 3.7.20 =
* Fix: Drag & Fill multiple option values.

= 3.7.19 =
* New: Support for decimal points.

= 3.7.18 =
* New: Support for Quizzes made with Elementor Page Builder.
* New: Support for MathML Questions.
* Fix: Assign Certificate percentage is zero.

= 3.7.17 =
* Fix: HTML tags support for message with answers.

= 3.7.16 =
* Fix: iframe support for message with answers.

= 3.7.15 =
* Fix: Advanced Quizzes export “sub question text”.
* Fix: Advanced Quizzes “Drag & fill” answer sequence.
* Fix: Advanced Quizzes template.

= 3.7.14 =
* Fix - Quiz passing percentage is zero.
* Fix - Duplicate question option.
* Fix - LearnDash multi category quiz import hierarchy.

= 3.7.13 =
* New - Added support for the blank option field for jumbled question type.

= 3.7.12 =
* Fix - Made addon compatible with LearnDash Advance Quizzes.
* Fix - Added support for Advance Quizzes question types.
* Fix - Updated LearnDash Advance Quizzes import/export template.
* Fix - License deactivation issue.
* Fix - Graded essay points issue on import.

= 3.7.11 =
* Fix - Quiz settings issues on import.
* Fix - Plugin settings and import UI/UX issues.

= 3.7.10 =
* Fix - The license request time issue that can affect website speed.

= 3.7.9 =
* Fix - Removing course section headings when importing a quiz
* Fix - Quiz and Course linking

= 3.7.8 =
* Fix - Quiz settings issues

= 3.7.7 =
* Fix - Multi level question categories duplication and selection issues on import
* Fix - Minor issues
* New - Quiz settings support for import
* New - Added support for WP categories and tags

= 3.7.6 =
* Fix - Multi level question categories issues
* Fix - Multi question category XLS/XLSX template

= 3.7.5 =
* New - Added support for multi question category import/export in xls/xlsx format

= 3.7.4 =
* Fix - Minor issues
* New - Added support for quizzes import/export in json format

= 3.7.3 =
* Fix - Minor issues

= 3.7.2 =
* New - LearnDash quiz feature "Show points in box" support added in import/export
* New - LearnDash quiz feature "Different points - modus 2" support added in import/export
* New - Download sample quiz import buttons added in quiz import tab
* Fix - Minor issues 

= 3.7.1 =
* Fix - "Different points for each answer" value does not apply on imported questions
* Fix - Free choice correct answer column
* Fix - Matrix Sorting question answer columns
* Fix - Set sorting and matrix sorting questions correct answer to blank

= 3.7 =
* Fix: Improved code structure, and cleanup
* Fix: Licensing error issues
* Fix: Optimize plugin updater
* Fix: Remove unnecessary blank option selected in all select2 fields

= 3.6.11 =
* Fix: Generating corrupt export file on PHP 8
* Fix: Fatal error if LearnDash not activated
* Fix: Export button
* Fix: CSS issues

= 3.6.10 =
* New: Debug log
* Fix: LearnDash Advanced Quizzes question negative points and time limit settings does not get imported
* Fix: Unassigned questions does not get assigned to selected quiz
* Fix: Typos and Notices

= 3.6.9 =
* Fix: Sample quiz settings not applying on imported quizzes
* Fix: Pagination on import quiz listing page

= 3.6.8 =
* New: Setting option to enable/disable question update feature
* Fix: Import of boolean answers to their respective strings
* Fix: Missing pro quiz error on quiz listing page, after updating any existing quiz
* Fix: Change question title characters limit to 100
* Fix: Import failed if questions has same titles
* Fix: Answer html option is disabled after import, even if answer contains short-codes
* Fix: Sample "Standard Template.xls" file
* Fix: Missing associated course/lesson/topic/certificate ids in exported file
* Fix: Include memory and timeout limits
* Fix: Quiz association was not working properly when shared steps option is enabled

= 3.6.7 =
* Fix: Quiz passing percentage/certificate percentage was importing incorrect
* Fix: Sample Template's quiz titles
* Fix: Remove static methods from export class
* Fix: Skip invalid quiz sheets

= 3.6.6 =
* Fix: Remove existing question from database and quiz option was not working properly
* Fix: Added some missing columns in sample files
* Fix: Compatibility issues with WordPress version 5.6
* Fix: Unable to load JS files on import page if site language is set to other than English
* Fix: Other localized texts
* Fix: Export file Content-Type parameter based on XLS/XLSX file type
* Fix: Change export certificate percentage value to integer if blank

= 3.6.5 =
* New: Added support to update questions data (question content, answers, points etc) by re-importing same quiz but with modified questions data
* Fix: Answer's correct messages were applying on incorrect messages also
* Fix: Update missing features to documentation
* Fix: Update sample XLS/XLSX files for LearnDash and Advanced Quizzes add-ons

= 3.6.4 =
* New: Added support for XLSX file format
* New: Added support to import multiple quizzes
* New: Added support to customize basic quiz settings while import
* New: Added support to delete old/existing questions from quiz and database
* New: Added support to import single question to multiple quizzes (if shared questions is enabled)
* Fix: File validation issues

= 3.5 =
* New: Added option to apply settings from existing quiz
* Fix: Quiz question does not get imported if question title is too long
* New: Improve import and settings UI

= 3.4.1 =
* New: Added support to import/export "LearnDash Advance Quizzes" question types
* New: Added support to import/export "LearnDash Advance Quizzes" question settings negative points and time limit
* Fix: Import process breaks when shared course steps option is enabled
* Fix: Free choice has extra empty answer attached to it after import
* Fix: General fixes to shared question import screen

= 3.3 =
* New: Replace textarea with wp editor for quiz material field
* Fix: Fixed related course and lesson/topic enrollment issue when shared course steps option is enabled

= 3.2 =
* New: Added option to share existing question with imported quiz
* New: Made the import ajax compatible
* Fix: Made the add-on compatible with Latest version of LearnDash and WordPress

= 3.1 =
* Fix: Made the add-on compatible with Rename WPProQuiz DB Tables
* Fix: Fixed the question category title format issue

= 3.0 =
* Fix: Fixed question sorting issue on import

= 2.9 =
* Fix: Fixed PHP compatibility issues
* Fix: Fixed special character issue while exporting the quiz
* Fix: Revamp LearnDash plugin dependency logic
* Fix: Fixed essay answer duplication issue on quiz builder

= 2.8 =
* Fix: Fixed PHP 7.0 or greater compatibility issue
* Fix: Fixed total points calculation issue
* Fix: Fixed empty column issue for matrix sort types questions

= 2.7 =
* Fix: Allowed 0 value as answer

= 2.6 =
* Fix: Allowed empty quiz content
* New: Display result after each submitted answer issue

= 2.5 =
* New: Made the add-on compatible with LearnDash version 3.0.5.1
* New: Added option to associate course/lesson/topic

= 2.4 =
* Fix: Fixed matrix sorting issue with Latex text
* Fix: Renamed auto loader library class name to avoid conflicts

= 2.3 =
* New: Added option to import/export images with Correct/incorrect answer messages
* New: Added option to import/export images with hint messages
* New: Moved import upload folder to WP uploads folder
* Fix: Fixed quiz random ordering issue
* Fix: Made the add-on compatible with LearnDash 2.6.4

= 2.2 =
* Fix: Fixed backslash issue with latex text

= 2.1 =
* New: Added support of images with latex text
* New: Added new column in the sheet for quiz title

= 2.0 =
* Fix: Questions ordering issue on importing

= 1.9 =
* New: Added option to select quiz title from Excel file name or excel sheet name
* Fix: Export file sheet name character limitation issue

= 1.8 =
* New: Made the add-on compatible with LearnDash latest version (2.6.3)
* New: Added a new tab named status where the user can see how many quizzes have been imported/exported.
* New: Added a new tab named plugins options where existing questions can be kept or discarded.
* New: Added tab to add custom field for form that renders before/after the quizzes (New in LearnDash)
* New: The name of the sheet will be taken as the quiz title upon importing. Previously file name was being added as quiz title.
* New: Added support to add single/double quotes in quiz title.
* New: Added option to display images on quiz questions along with the text.
* Fix: On Matrix sorting, if answer type is set as html, then it will be applied to both fields i.e element and criterion.
* Fix: You can display your answers with images and texts by setting the value as html for the column.
* Fix: If there is not any category selected for questions then it renders errors on exporting the quiz

= 1.7 =
* Fix: true/false question importing issue
* Fix: Answer Type text/html issue for single, multiple and sort_answer question types
* Fix: overriding trash quizzes issue while importing

= 1.6 =
* New: Improve license system integrated to the addon.
* New: You can now deactivate your license from LD Quiz Import - License Settings screen
* Remove: Email field from activation screen

= 1.5 =
* Fix: Image display issue on frontend
* Fix: Import form redirection issue

= 1.4 =
* Fix: Quiz title conflict with other post type title on import

= 1.3 =
* Fix: Column’s title spelling issue on export

= 1.2 =
* New: Removed answer type image value from import excel file. From now you can add answer type html in the excel file if you want to add html answer to the questions.
* New: To add image as an answer, set answer type to html and add [image_complete_url] to the answer column.
* Fix: Warning issue on export
* Fix: Header already sent issue on export
* Fix: Empty answer column issue for matrix_sorting type question on export
* Fix: Quiz description default value issue on import

= 1.1 =
* Fix: Quiz questions override issue
* Fix: Default quiz option issue on import / export

= 1.0 =
* Initial
