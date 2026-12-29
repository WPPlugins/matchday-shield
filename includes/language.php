<?php
/**
 * Our website's nine languages, and which one this person reads.
 *
 * @package Matchday_Shield
 */

defined( 'ABSPATH' ) || exit;

// The website's language => the name of its file in languages/.
const MATCHDAY_SHIELD_LANGUAGES = array(
	'en' => '',
	'es' => 'es_ES',
	'ca' => 'ca',
	'eu' => 'eu',
	'gl' => 'gl_ES',
	'fr' => 'fr_FR',
	'de' => 'de_DE',
	'it' => 'it_IT',
	'pt' => 'pt_PT',
);

/**
 * The website's language nearest to the person's own: Mexican Spanish gets Spanish, and one we don't have gets English.
 *
 * @return string Two letters.
 */
function matchday_shield_language() {
	$language = substr( determine_locale(), 0, 2 );
	return isset( MATCHDAY_SHIELD_LANGUAGES[ $language ] ) ? $language : 'en';
}

/**
 * WordPress only looks for a file that matches the language exactly, and before 6.8 not in our own folder. This loads the nearest one
 * we have, so es_MX and de_DE_formal get theirs too.
 */
function matchday_shield_load_nearest_language() {
	$locale = MATCHDAY_SHIELD_LANGUAGES[ matchday_shield_language() ];
	if ( $locale ) {
		load_textdomain( 'matchday-shield', dirname( __DIR__ ) . "/languages/matchday-shield-$locale.mo" );
	}
}
add_action( 'init', 'matchday_shield_load_nearest_language' );

/**
 * A page on our website, in the person's language.
 *
 * @param string $path What comes after the language, such as "privacy".
 * @return string
 */
function matchday_shield_link( $path = '' ) {
	$language = matchday_shield_language();
	return MATCHDAY_SHIELD_URL . ( 'en' === $language ? '/' : "/$language/" ) . $path;
}
