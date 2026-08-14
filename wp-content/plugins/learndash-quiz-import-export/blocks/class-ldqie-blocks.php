<?php
namespace LDQIE\Blocks;
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
if (!class_exists('\LDQIE\Blocks\LearnDash_Quiz_Import_Export')) {
	class LearnDash_Quiz_Import_Export {
		/**
		 * Initialize the class and set its properties.
		 *
		 * @since    1.0.0
		 */
		public function __construct() {
			add_filter( 'block_categories_all', [ $this, 'register_block_category' ], 10, 2 );
			add_action( 'init', [ $this, 'create_block_ldqie_block_init' ] );
			add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_block_editor_assets' ] );
		}

		/**
		 * Register the custom block category used by the plugin blocks.
		 *
		 * @param array $categories Existing block categories.
		 * @param WP_Post|null $post Current post object.
		 * @return array
		 */
		public function register_block_category( $categories, $post = null ) {
			$wooninjas_category = array(
				'slug'  => 'wooninjas',
				'title' => __( 'WooNinjas', 'wn-ld-quiz-import-export' ),
				'icon'  => null,
			);

			// Place the custom category at the top of the block inserter.
			array_unshift( $categories, $wooninjas_category );

			return $categories;
		}

		/**
		 * Registers the block(s) metadata and block type(s).
		 *
		 * It prefers a source registration from `src/ld_quiz_docx_export` when no build manifest is available.
		 *
		 * @see https://developer.wordpress.org/reference/functions/register_block_type/
		 */
		public function create_block_ldqie_block_init() {
			$build_block_dir = __DIR__ . '/build/ld_quiz_docx_export';

			if ( file_exists( $build_block_dir . '/block.json' ) ) {
				register_block_type(
					$build_block_dir,
					array(
						'render_callback' => array( $this, 'ld_quiz_docx_export_render_callback' ),
					)
				);

				return;
			}

			$source_block_dir = __DIR__ . '/src/ld_quiz_docx_export';
			if ( file_exists( $source_block_dir . '/block.json' ) ) {
				register_block_type(
					$source_block_dir,
					array(
						'render_callback' => array( $this, 'ld_quiz_docx_export_render_callback' ),
					)
				);
			}
		}

		public function enqueue_block_editor_assets() {
			$roles_data = array();
			if ( function_exists( 'wp_roles' ) ) {
				$all_roles = wp_roles()->roles;
			} else {
				global $wp_roles;
				$all_roles = isset( $wp_roles->roles ) ? $wp_roles->roles : array();
			}

			if ( ! empty( $all_roles ) ) {
				foreach ( $all_roles as $role_key => $role_details ) {
					$roles_data[] = array(
						'value' => $role_key,
						'label' => translate_user_role( $role_details['name'] ),
					);
				}
			}

			wp_add_inline_script(
				'wp-blocks',
				'window.wnLdQieRoles = ' . wp_json_encode( $roles_data ) . ';',
				'before'
			);
		}

		public function ld_quiz_docx_export_render_callback( $attributes, $content = '', $block = null ) {
			$attributes = wp_parse_args(
				$attributes,
				array(
					'quizId'      => 0,
					'roles'       => '',
					'label'       => __( 'Export Quiz (DOCX)', 'wn-ld-quiz-import-export' ),
					'buttonClass' => 'button button-primary ld-qie-docx-export-button',
				)
			);

			$quiz_id = $attributes['quizId'] ? absint( $attributes['quizId'] ) : get_queried_object_id();
			if ( ! $quiz_id || 'sfwd-quiz' !== get_post_type( $quiz_id ) ) {
				$quiz_id = get_the_ID();
			}

			if ( ! $quiz_id || 'sfwd-quiz' !== get_post_type( $quiz_id ) ) {
				return '';
			}

			$roles_array = array();
			if ( is_array( $attributes['roles'] ) ) {
				$roles_array = $attributes['roles'];
			} elseif ( is_string( $attributes['roles'] ) ) {
				$roles_array = explode( ',', $attributes['roles'] );
			}
			$roles_array = array_filter( array_map( 'sanitize_key', array_map( 'trim', $roles_array ) ) );
			if ( ! $this->current_user_can_frontend_export( $roles_array ) ) {
				return '';
			}

			$roles_string = implode( ',', $roles_array );
			$download_url = add_query_arg(
				array(
					'action'  => 'ld_qie_frontend_docx_export',
					'quiz_id' => $quiz_id,
					'roles'   => $roles_string,
				),
				admin_url( 'admin-post.php' )
			);

			$download_url = wp_nonce_url(
				$download_url,
				'ld_qie_frontend_docx_export_' . $quiz_id . '_' . $roles_string,
				'ld_qie_nonce'
			);

			$attributes['downloadUrl'] = $download_url;

			return sprintf(
				'<div class="wp-block-wooninjas-ld-quiz-docx-export" data-ldqie-attributes="%s"></div>',
				esc_attr( wp_json_encode( $attributes ) )
			);
		}

		private function current_user_can_frontend_export( $allowed_roles ) {
			if ( ! is_user_logged_in() ) {
				return false;
			}

			$user = wp_get_current_user();
			if ( is_super_admin( $user->ID ) || in_array( 'administrator', (array) $user->roles, true ) ) {
				return true;
			}

			if( empty( array_filter( $allowed_roles ) ) ) {
				return true; // If no roles are specified, allow all logged-in users to export.
			}

			return (bool) array_intersect( (array) $user->roles, $allowed_roles );
		}
	}
}

new LearnDash_Quiz_Import_Export;
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter