<?php
/**
 * Plugin Name:       Matchday shield
 * Plugin URI:        https://matchdayshield.com/
 * Description:       Check whether the football blocks in Spain take your site offline.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Simple & Pretty
 * Author URI:        https://simpleandpretty.co/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       matchday-shield
 * Domain Path:       /languages
 *
 * Nothing here runs on the public site, and nothing is sent until someone presses the button.
 *
 * @package Matchday_Shield
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_admin() ) {
	return;
}

define( 'MATCHDAY_SHIELD_VERSION', '1.0.0' );
// Where the check is asked. Define it in wp-config.php to try the plugin against a test copy of the website.
defined( 'MATCHDAY_SHIELD_URL' ) || define( 'MATCHDAY_SHIELD_URL', 'https://matchdayshield.com' );

require __DIR__ . '/includes/language.php';
require __DIR__ . '/includes/check.php';
require __DIR__ . '/includes/answer.php';
require __DIR__ . '/includes/pages.php';
