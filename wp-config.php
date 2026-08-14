<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'live_mathmovement' );

/** Database username */
define( 'DB_USER', 'live_mathmovement' );

/** Database password */
define( 'DB_PASSWORD', 'KrtApIE?[RdXLT8u' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define('AUTH_KEY',         'JNv7bwDBYqf887ZSs0UVamYEQLvG5ge9j6YP2NcbK06SEQ7LmukaUVi3aziHvClj');
define('SECURE_AUTH_KEY',  's5kEeMnkVnEJzRCkzojmYdXj6uaFiE3t3hJKDNkZMNMhwE6ObpBfD0gO4kwHopmT');
define('LOGGED_IN_KEY',    'JTMDiNZ5I5DalhYtYydn3ZMogmqXWhrQ1H18M8LtjTHTtFXnODlE5zUaKuOjG9h8');
define('NONCE_KEY',        'SoAO6eFfG46xihJeIErR7zNbBhY5x7tRTekZaooG4qSsEjTVW6nBb5lkyIH4JUct');
define('AUTH_SALT',        'yIuaMTmT2Hl4B6dt1IBjvj00SzXf3ORna1Usgu5pgikjS6DyMHumvkE7XZogxLk4');
define('SECURE_AUTH_SALT', 'tEIdlG95UXFpasNSFqTqOyDpa2ZGrAOkSC6EtyaF3z49VioUvZNTtXngLBuQa3pZ');
define('LOGGED_IN_SALT',   'mVtbmIfwoYksCsqmtTx3EtaaPYWVoQv1KG8w5tSQQ9abgQWnHUq5Qcc0HvHkgHZH');
define('NONCE_SALT',       'eCWYRW4osIFhhImlCyezRemAJrMCvMtxh13R88mQVPPdOlxUTv15QbkggMZCdE9K');

/**
 * Other customizations.
 */
define('WP_TEMP_DIR',dirname(__FILE__).'/wp-content/uploads');

define('ENCRYPTION_KEY', '1f6104c14b88897ce033895cf717d5c5'); // Store securely in wp-config.php


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'flnb_';

if ( ! defined( 'WP_DEBUG' ) ) {

   define( 'WP_DEBUG', false );

   define('WP_DEBUG_DISPLAY', false);

   define('WP_DEBUG_LOG', false);

}

// define( 'LEARNDASH_LMS_COURSE_STEPS_LOAD_BATCH_SIZE', 25 );
// define( 'LEARNDASH_OBJECT_CACHE_ENABLED', false );

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */


/* Add any custom values between this line and the "stop editing" line. */

/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
