<?php

/**
 * Fired during plugin deactivation
 *
 * @link       https://wooninjas.com/
 * @since      1.0.0
 *
 * @package    WN_LD_Quiz_Import_Export
 * @subpackage WN_LD_Quiz_Import_Export/includes
 */

/**
 * Fired during plugin deactivation.
 *
 * This class defines all code necessary to run during the plugin's deactivation.
 *
 * @since      1.0.0
 * @package    WN_LD_Quiz_Import_Export
 * @subpackage WN_LD_Quiz_Import_Export/includes
 * @author     WooNinjas <info@wooninjas.com>
 */
class WN_LD_Quiz_Import_Export_Deactivator {

	/**
	 * Short Description. (use period)
	 *
	 * Long Description.
	 *
	 * @since    1.0.0
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'wn_ld_qie_weekly_scheduled_events' );
		self::unschedule_hook( 'ld_qie_google_sheet_import' );
		self::unschedule_hook( 'ld_qie_google_docx_import' );
		self::unschedule_hook( 'ld_qie_google_docs_import' );
		self::unschedule_hook( 'ld_qie_ai_cleanup_files' );
	}

	/**
	 * Remove all events for a hook, including events with arguments.
	 *
	 * @param string $hook Cron hook name.
	 */
	private static function unschedule_hook( $hook ) {
		if ( function_exists( 'wp_unschedule_hook' ) ) {
			wp_unschedule_hook( $hook );
			return;
		}

		$crons = _get_cron_array();
		if ( ! is_array( $crons ) ) {
			return;
		}

		foreach ( $crons as $timestamp => $cron ) {
			if ( empty( $cron[ $hook ] ) ) {
				continue;
			}

			foreach ( $cron[ $hook ] as $event ) {
				$args = isset( $event['args'] ) ? $event['args'] : array();
				wp_unschedule_event( $timestamp, $hook, $args );
			}
		}
	}

}
