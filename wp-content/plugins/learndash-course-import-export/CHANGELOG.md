# Changelog

## 1.5.7
- New: Added "Export All Courses" to export all courses in xlsx file.
- Fix: Corrected category and tag retrieval during course exports by using the appropriate WordPress taxonomies.
- Fix: Preserved hierarchical taxonomy paths and decoded HTML entities in exported term names.

## 1.5.6
- New: Added Google Docs Compatibility to import courses from Google Docs directly without manualy import and export.
- New: Added a button to make a copy of Google Docs tamplate to your google docs.

## 1.5.5
- New: Added frontend DOCX export support using wordpress block or shortcode provided in the general settings page.

## 1.5.4
- Fix: Change the link for the google doc.


## 1.5.3
- Fix: Improved Licensing Module.

## 1.5.2
- New: Added DOCX course export options for single and bulk course exports.
- New: Added DOCX import support with a dedicated admin import tab and DOCX file validation.
- New: Added compatibility with Blocks editor in DOCX file export/import.

## 1.5.1
- Fix: Preserved decoded HTML entities in imported course, lesson, and topic titles.
- Fix: Improved existing content lookup by normalizing title comparisons and falling back to slug matching.

## 1.5.0
- New: Added JSON course export options for single and bulk course exports.
- New: Added JSON import support with a dedicated admin import tab and JSON file validation.
- Fix: Improved duplicate import handling for existing course content and relationships.

## 1.4.14
- Fix: Set duplicate imports to update existing courses by default, including activation-time settings backfill.

## 1.4.13
- Fix: Updated admin default tab behavior for non-admin users to open the import tab.
- Fix: Fixed featured image import flow by reusing existing images when enabled and removing debug logging.

## 1.4.12
- Fix: Addressed security vulnerabilities and improved overall plugin security.

## 1.4.11
- New: Added Google Sheet integration allowing automatic data imports at scheduled intervals.
- Fix: Resolved an issue where course settings were not being updated.

## 1.4.10
- Fix: Fixed an issue preventing proper validation of Excel files before import.

## 1.4.9
- Fix: Fixed the learndash lesson and topic linking issue.

## 1.4.8
- Fix: Fixed the learndash course sorting issue.

## 1.4.7
- Fix: Fixed duplicating images in media library.

## 1.4.6

- New: Minor Ui Changes.

## 1.4.5

- Fix: Added php spreadsheet library v1.18.0 for backward compatibility.

## 1.4.4

- Fix: Updated php spreadsheet library to v1.29.6.
- Fix: Removed depreciated function get_page_by_title.
- New: Search existing featured image in database on import.

## 1.4.3

- New: Course import export with beaver builder addon support.

## 1.4.2

- Fix: Export Import courses with special characters in names.

## 1.4.1

- Fix: Shared course steps attachment on course import.

## 1.4.0

- New: Course import export with elementor addon support.

## 1.3.5
-Fix: Title issues due to special characters

## 1.3.4
-Fix: Update php spreadsheet library 1.18.0

## 1.3.3

-Fix - Update existing course status

## 1.3.2

-Fix - Course import when shared course steps enabled.
-Fix - Export all lessons.

## 1.3.1

-Fix - Duplicate images upon import.

## 1.3.0
-Fix - Addressed issues with plugin logging settings.
-New - Added button to clear logs under logs tab.

## 1.2.9
-New - Added support for additional LearnDash course fields during import/export.
-New - Improved the plugin's user interface to enhance the overall user experience.
-New - Implemented a logging system to track activities performed with the addon.
-Fix - Resolved issues related to the association of lessons and topics during the import process.
-Fix - Addressed minor problems and warnings within the plugin.
-Fix - Updated the Excel template used by the plugin.
-Fix - Enhanced the codebase and optimized its performance.

## 1.2.8
-New - Update duplicate lessons/topics option is added in plugin settings.
-Fix - Plugin documentation link updated.
-Fix - Recurring courses values on import/export.
-Fix - Issues with exporting data into wrong column.
-Fix - Change format of prerequisite courses from course ID to course names on import/export.
-Fix - Resolved lesson and topics association issue when shared course steps option is enabled.

## 1.2.7
-Fix - Compatibility issue with PHP version 8.
-Fix - Resolved lesson and topics association issue when shared course steps option is enabled.

## 1.2.6
-Fix - Resolved topics association issue with course and lesson on import.
-Fix - Added plugin settings description.

## 1.2.5
-Fix - Course and Quiz linking.
-Fix - Resolved import/export problems related to shared course steps.
-Fix - Improved the user interface and experience of the plugin settings page.
-Fix - Upgraded the Excel template used in the plugin.

## 1.2.4
-Fix - Course duplication issue.
-Fix - Issues with categories and tags.
-Fix - Editor / Author learndash menu setup.
-New - Added setting for publish course on import.

## 1.2.3
-New - Import/Export tags for courses / lessons / topics.
-Fix - UI Improvements.

## 1.2.2
-New - Added settings for minimum role to import courses.

## 1.2.1
-New - Added support for shared course steps in Import/Export.

## 1.2.0
-New - Import/Export category and featured image for courses / lessons / topics.

## 1.1.1
-Fix - Courses, Lessons and Topics order of list after import.

## 1.1.0
-New - Import/Export course, lesson and topic settings.

## 1.0.2
-Fix - Export button UI on course listing page

## 1.0.1
-Fix - License issue
-Fix - Minor issues

## 1.0.0
-Initial release
