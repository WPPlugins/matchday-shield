<?php
/**
 * Where people meet the plugin: a page under Tools, a box on the dashboard and a link in the plugin list.
 *
 * @package Matchday_Shield
 */

defined( 'ABSPATH' ) || exit;

const MATCHDAY_SHIELD_PAGE = 'matchday-shield';

/**
 * Adds the page under Tools.
 */
function matchday_shield_add_page() {
	add_management_page(
		__( 'Is your site blocked?', 'matchday-shield' ),
		'Matchday shield',
		'manage_options',
		MATCHDAY_SHIELD_PAGE,
		'matchday_shield_show_page'
	);
}
add_action( 'admin_menu', 'matchday_shield_add_page' );

/**
 * Adds the dashboard box. Like every other box, people can switch it off under Screen Options.
 */
function matchday_shield_add_box() {
	if ( current_user_can( 'manage_options' ) ) {
		wp_add_dashboard_widget( 'matchday_shield', __( 'Is your site blocked?', 'matchday-shield' ), 'matchday_shield_show_box' );
	}
}
add_action( 'wp_dashboard_setup', 'matchday_shield_add_box' );

/**
 * Our styles, only where they're used.
 *
 * @param string $screen The admin page's name.
 */
function matchday_shield_add_styles( $screen ) {
	if ( in_array( $screen, array( 'index.php', 'tools_page_' . MATCHDAY_SHIELD_PAGE ), true ) ) {
		wp_enqueue_style( 'matchday-shield', plugins_url( 'assets/admin.css', __DIR__ ), array(), MATCHDAY_SHIELD_VERSION );
	}
}
add_action( 'admin_enqueue_scripts', 'matchday_shield_add_styles' );

/**
 * A link to the page beside "Deactivate" in the plugin list.
 *
 * @param array $links The links already there.
 * @return array
 */
function matchday_shield_add_link( $links ) {
	if ( current_user_can( 'manage_options' ) ) {
		$link = sprintf( '<a href="%s">%s</a>', esc_url( matchday_shield_page_url() ), esc_html__( 'Check this site', 'matchday-shield' ) );
		array_unshift( $links, $link );
	}
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( dirname( __DIR__ ) . '/matchday-shield.php' ), 'matchday_shield_add_link' );

/**
 * Our page's address.
 *
 * @return string
 */
function matchday_shield_page_url() {
	return admin_url( 'tools.php?page=' . MATCHDAY_SHIELD_PAGE );
}

/**
 * The button's work: check, then show the page with the answer.
 */
function matchday_shield_run() {
	check_admin_referer( 'matchday_shield_check' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Only an administrator can check this site.', 'matchday-shield' ), '', array( 'response' => 403 ) );
	}
	if ( matchday_shield_site_is_public() ) {
		matchday_shield_check();
	}
	// Without the host: WordPress refuses to go back to an admin area at another address than the site's own.
	wp_safe_redirect( wp_make_link_relative( matchday_shield_page_url() ) . '#matchday-shield-answer' );
	exit;
}
add_action( 'admin_post_matchday_shield_check', 'matchday_shield_run' );

/**
 * The page under Tools.
 */
function matchday_shield_show_page() {
	$answer = matchday_shield_last_answer();
	echo '<div class="wrap matchday-shield"><h1>' . esc_html__( 'Is your site blocked?', 'matchday-shield' ) . '</h1>';
	echo '<div class="card">';
	matchday_shield_show_banner();
	if ( $answer ) {
		matchday_shield_show_answer( $answer );
	}
	matchday_shield_show_button( $answer );
	echo '</div></div>';
}

/**
 * The dashboard box: the last answer in short, or the button.
 */
function matchday_shield_show_box() {
	$answer = matchday_shield_last_answer();
	echo '<div class="matchday-shield">';
	if ( ! $answer ) {
		matchday_shield_show_why();
		matchday_shield_show_button( null );
	} else {
		matchday_shield_show_summary( $answer );
		matchday_shield_show_next( $answer );
		printf( '<p><a href="%s">%s</a></p>', esc_url( matchday_shield_page_url() ), esc_html__( 'See the details', 'matchday-shield' ) );
	}
	echo '</div>';
}

/**
 * Our crest, with why anyone would check beside it. The dashboard box is too small for the crest.
 */
function matchday_shield_show_banner() {
	printf( '<div class="matchday-shield-banner"><img src="%s" alt="Matchday shield" width="116" height="136">', esc_url( plugins_url( 'assets/crest.svg', __DIR__ ) ) );
	matchday_shield_show_why();
	echo '</div>';
}

/**
 * Why anyone would check.
 */
function matchday_shield_show_why() {
	echo '<p>' . esc_html__( 'During football matches, internet providers in Spain block addresses that many websites share. Sites that have nothing to do with football go offline too.', 'matchday-shield' ) . '</p>';
}

/**
 * The button, with what it sends right above it.
 *
 * @param array|null $answer The answer on show, if there is one.
 */
function matchday_shield_show_button( $answer ) {
	if ( ! matchday_shield_site_is_public() ) {
		echo '<p>' . esc_html__( 'This site isn’t on the public internet yet, so there’s nothing to check.', 'matchday-shield' ) . '</p>';
		return;
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="matchday_shield_check">';
	wp_nonce_field( 'matchday_shield_check' );
	printf(
		'<p class="description">%s <a href="%s" target="_blank" rel="noopener">%s<span class="screen-reader-text"> %s</span></a></p>',
		/* translators: %s: the site's address, such as example.com. */
		esc_html( sprintf( __( 'The check sends your site’s address (%s) and your language to matchdayshield.com. We don’t keep them.', 'matchday-shield' ), matchday_shield_site() ) ),
		esc_url( matchday_shield_link( 'privacy' ) ),
		esc_html__( 'Privacy', 'matchday-shield' ),
		esc_html__( '(opens in a new tab)', 'matchday-shield' )
	);
	printf(
		'<p class="matchday-shield-go"><button class="button%s">%s</button> %s</p></form>',
		// One main button at a time: after an answer, that's the one that helps.
		$answer ? '' : ' button-primary',
		esc_html( $answer ? __( 'Check again', 'matchday-shield' ) : __( 'Check this site', 'matchday-shield' ) ),
		/* translators: %s: a date and time. */
		$answer ? '<span class="description">' . esc_html( sprintf( __( 'Last checked: %s', 'matchday-shield' ), matchday_shield_time( $answer['checked'] ) ) ) . '</span>' : ''
	);
}
