<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://wordpress.org/documentation/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'ncbba_voting' );

/** Database username */
define( 'DB_USER', 'ncbba_voting' );

/** Database password */
define( 'DB_PASSWORD', 'ncbba_voting' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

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
define( 'AUTH_KEY',         '<({24n5rd!;R%D;Gd]%0z8p0X1mBkC&2+KBWS[n5kgi%VQRk]Eh|WE<;A+*!71`T' );
define( 'SECURE_AUTH_KEY',  'NB#i!8`smUT(@k83A@6B`!P~@.U;jZQC)[:p`jk+j]Sq#5(12QbP1~K`tD}hpY<o' );
define( 'LOGGED_IN_KEY',    'k#7N;o?~o; WC$<sB(]`tRyOW3$NW6y=H;nuMq>{ko#ZIop 0#TegM8g<j!T|6!;' );
define( 'NONCE_KEY',        'rG:!0jx#J ]cxA{OxBl$0R_fz4p8PXToH~rQ<{a!Z{$YiC[{lwqhNfD]s:HfuylL' );
define( 'AUTH_SALT',        '<AmRp{v>TwJ|up@Bs}f%Ke8L@(^nM9>^$$Aia)$n h:B.< Wb1=j|#*?9*vSK/&j' );
define( 'SECURE_AUTH_SALT', ' sV;UU+EmM7>?(um:x6xVQe7m 9*<&fDKIWcww)56}b@ZAhVMDU;N3EaW?+2|hwQ' );
define( 'LOGGED_IN_SALT',   'uT[1k9l^w?j@eclPV&kmiRB`1f:oww *BFs9rROM2#3`G{LR?$! S?;mU}%|p&$O' );
define( 'NONCE_SALT',       'vs7SIsZu?Wh(;apQ-N&B&Z{,ai+o5wo8]okxW8kwJ#I^{K6D:~1Q-Z9VohtC,HSD' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';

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
 * @link https://wordpress.org/documentation/article/debugging-in-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
