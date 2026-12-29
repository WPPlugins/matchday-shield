<?php
/**
 * Draws an answer: the same parts as the card on matchdayshield.com, in WordPress's own style.
 *
 * @package Matchday_Shield
 */

defined( 'ABSPATH' ) || exit;

/**
 * The whole answer, for our own page.
 *
 * @param array $answer From matchday_shield_check().
 */
function matchday_shield_show_answer( $answer ) {
	matchday_shield_show_summary( $answer );
	if ( ! empty( $answer['stats'] ) ) {
		echo '<dl class="matchday-shield-stats">';
		foreach ( $answer['stats'] as $stat ) {
			printf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html( $stat['label'] ), esc_html( $stat['value'] ) );
		}
		echo '</dl>';
	}
	if ( ! empty( $answer['days']['marks'] ) ) {
		matchday_shield_show_days( $answer['days'] );
	}
	matchday_shield_show_next( $answer );
	matchday_shield_show_offer( $answer );
}

/**
 * The heading and the line under it.
 *
 * @param array $answer From matchday_shield_check().
 */
function matchday_shield_show_summary( $answer ) {
	$icons = array(
		'now'      => 'blocked',
		'recent'   => 'blocked',
		'clear'    => 'off',
		'shielded' => 'on',
	);
	$icon  = $icons[ $answer['state'] ] ?? 'unknown';
	if ( 'busy' === $answer['state'] ) {
		$answer['text'] = __( 'Too many checks came from your hosting provider at once. Wait a minute and try again.', 'matchday-shield' );
	}
	if ( 'fail' === $answer['state'] && empty( $answer['text'] ) ) {
		$answer['text'] = __( 'The check didn’t go through. Try again in a few minutes.', 'matchday-shield' );
	}
	printf(
		'<h2 id="matchday-shield-answer" class="matchday-shield-heading" tabindex="-1"><img src="%1$s" alt="" width="28" height="33"><span>%2$s</span></h2><p>%3$s</p>',
		esc_url( plugins_url( "assets/icon-$icon.svg", __DIR__ ) ),
		/* translators: %s: the site's address, such as example.com. */
		esc_html( empty( $answer['heading'] ) ? sprintf( __( 'We couldn’t check %s', 'matchday-shield' ), $answer['site'] ) : $answer['heading'] ),
		esc_html( $answer['text'] )
	);
}

/**
 * The last 30 days. The marks are only for the eye, so screen readers get the count of each instead.
 *
 * @param array $days From matchday_shield_clean_days().
 */
function matchday_shield_show_days( $days ) {
	$count = array_count_values( $days['marks'] );
	$said  = array();
	foreach ( $days['key'] as $mark => $label ) {
		$said[] = "$label: " . ( $count[ $mark ] ?? 0 );
	}
	printf(
		'<p class="matchday-shield-title">%s</p><div class="matchday-shield-days" role="img" aria-label="%s">',
		esc_html( $days['title'] ),
		esc_attr( $days['title'] . '. ' . implode( ', ', $said ) )
	);
	foreach ( $days['marks'] as $mark ) {
		printf( '<i class="mark-%s"></i>', esc_attr( $mark ? $mark : 'none' ) );
	}
	printf( '</div><p class="matchday-shield-ends" aria-hidden="true"><span>%s</span><span>%s</span></p>', esc_html( $days['from'] ), esc_html( $days['to'] ) );
	if ( $days['key'] ) {
		echo '<ul class="matchday-shield-key">';
		foreach ( $days['key'] as $mark => $label ) {
			printf( '<li><i class="mark-%s"></i>%s</li>', esc_attr( $mark ), esc_html( $label ) );
		}
		echo '</ul>';
	}
}

/**
 * The next match that is likely to bring a block, in the site's own time zone.
 *
 * @param array $answer From matchday_shield_check().
 */
function matchday_shield_show_next( $answer ) {
	if ( empty( $answer['next'] ) || $answer['next']['at'] < time() ) {
		return;
	}
	// A city, or the hours from UTC when the site hasn't set one.
	$zone = str_replace( '_', ' ', preg_replace( '/^(?=[+-])/', 'UTC', wp_timezone_string() ) );
	printf(
		'<p><strong>%s</strong> %s, %s (%s)</p>',
		esc_html( $answer['next']['label'] ),
		esc_html( $answer['next']['match'] ),
		esc_html( matchday_shield_time( $answer['next']['at'] ) ),
		esc_html( $zone )
	);
}

/**
 * A date and time the way this site writes them.
 *
 * @param int $at Seconds.
 * @return string
 */
function matchday_shield_time( $at ) {
	return wp_date( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), $at );
}

/**
 * The one link to what we sell: help for a blocked site, or a free email for one that isn't.
 *
 * @param array $answer From matchday_shield_check().
 */
function matchday_shield_show_offer( $answer ) {
	$blocked = in_array( $answer['state'], array( 'now', 'recent' ), true );
	if ( ! $blocked && 'clear' !== $answer['state'] ) {
		return;
	}
	printf(
		'<p class="matchday-shield-offer">%s</p><p><a class="button button-primary" href="%s" target="_blank" rel="noopener">%s<span class="screen-reader-text"> %s</span></a></p>',
		esc_html( $blocked ? __( 'Matchday shield keeps your site online during the blocks.', 'matchday-shield' ) : __( 'We can email you if a block reaches your site. It’s free.', 'matchday-shield' ) ),
		esc_url( matchday_shield_link( '?site=' . rawurlencode( $answer['site'] ) . '#check' ) ),
		esc_html( $blocked ? __( 'Get Matchday shield', 'matchday-shield' ) : __( 'Email me if it gets blocked', 'matchday-shield' ) ),
		esc_html__( '(opens in a new tab)', 'matchday-shield' )
	);
}
