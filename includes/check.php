<?php
/**
 * Asks matchdayshield.com whether this site is blocked, and remembers the answer for a while.
 *
 * @package Matchday_Shield
 */

defined( 'ABSPATH' ) || exit;

const MATCHDAY_SHIELD_ANSWER = 'matchday_shield_answer';

/**
 * This site's name, without www or a port.
 *
 * @return string
 */
function matchday_shield_site() {
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return preg_replace( '/^www\./', '', $host );
}

/**
 * Whether other people could open this site at all. A copy on someone's own computer has no address to check.
 *
 * @return bool
 */
function matchday_shield_site_is_public() {
	$host = matchday_shield_site();
	return 'local' !== wp_get_environment_type()
		&& strpos( $host, '.' )
		&& ! filter_var( trim( $host, '[]' ), FILTER_VALIDATE_IP )
		&& ! preg_match( '/\.(local|localhost|test|example|invalid|internal)$/', $host );
}

/**
 * Runs the check. Only ever called by the button.
 *
 * @return array The answer, also when it's that the check failed.
 */
function matchday_shield_check() {
	$response = wp_safe_remote_post(
		MATCHDAY_SHIELD_URL . '/wordpress/check',
		array(
			'timeout'    => 20,
			// WordPress would otherwise add this site's full address to every request.
			'user-agent' => 'Matchday shield for WordPress/' . MATCHDAY_SHIELD_VERSION,
			'headers'    => array( 'Content-Type' => 'application/json' ),
			'body'       => wp_json_encode(
				array(
					'site' => matchday_shield_site(),
					'lang' => matchday_shield_language(),
				)
			),
		)
	);
	$status   = wp_remote_retrieve_response_code( $response );
	$answer   = 200 === $status ? matchday_shield_clean( json_decode( wp_remote_retrieve_body( $response ), true ) ) : null;
	if ( ! $answer ) {
		$answer = array( 'state' => 429 === $status ? 'busy' : 'fail' );
	}
	$answer['site']     = matchday_shield_site();
	$answer['language'] = matchday_shield_language();
	$answer['checked']  = time();
	set_transient( MATCHDAY_SHIELD_ANSWER, $answer, matchday_shield_keep_for( $answer['state'] ) );
	return $answer;
}

/**
 * How long an answer is worth showing. A block can end, and a failure can be over, within minutes.
 *
 * @param string $state The answer's state.
 * @return int Seconds.
 */
function matchday_shield_keep_for( $state ) {
	if ( in_array( $state, array( 'busy', 'fail', 'stale', 'nosite' ), true ) ) {
		return 5 * MINUTE_IN_SECONDS;
	}
	return 'now' === $state ? 15 * MINUTE_IN_SECONDS : 6 * HOUR_IN_SECONDS;
}

/**
 * The last answer, if it's still worth showing, about this site and in this person's language.
 *
 * @return array|null
 */
function matchday_shield_last_answer() {
	$answer = get_transient( MATCHDAY_SHIELD_ANSWER );
	$fits   = is_array( $answer ) && matchday_shield_site() === $answer['site'] && matchday_shield_language() === $answer['language'];
	return $fits ? $answer : null;
}

/**
 * Keeps only what we know how to show, as plain text and numbers, whatever the server sent.
 *
 * @param mixed $sent The server's answer.
 * @return array|null Null when it isn't one.
 */
function matchday_shield_clean( $sent ) {
	if ( ! is_array( $sent ) || empty( $sent['heading'] ) || empty( $sent['state'] ) ) {
		return null;
	}
	$answer = array(
		'state'   => sanitize_key( matchday_shield_text( $sent, 'state' ) ),
		'heading' => matchday_shield_text( $sent, 'heading' ),
		'text'    => matchday_shield_text( $sent, 'text' ),
		'stats'   => array_map( 'matchday_shield_clean_stat', matchday_shield_list( $sent, 'stats', 4 ) ),
	);
	if ( isset( $sent['days'] ) && is_array( $sent['days'] ) ) {
		$answer['days'] = matchday_shield_clean_days( $sent['days'] );
	}
	if ( isset( $sent['next']['at'] ) && is_numeric( $sent['next']['at'] ) ) {
		$answer['next'] = array(
			'label' => matchday_shield_text( $sent['next'], 'label' ),
			'match' => matchday_shield_text( $sent['next'], 'match' ),
			'at'    => (int) $sent['next']['at'],
		);
	}
	return $answer;
}

/**
 * One number and what it counts.
 *
 * @param mixed $stat As sent.
 * @return array
 */
function matchday_shield_clean_stat( $stat ) {
	return array(
		'value' => matchday_shield_text( $stat, 'value' ),
		'label' => matchday_shield_text( $stat, 'label' ),
	);
}

/**
 * The strip of days: one mark each, and what the marks mean.
 *
 * @param array $days As sent.
 * @return array
 */
function matchday_shield_clean_days( $days ) {
	$known = array( 'b', 'w', 's' );
	$key   = array();
	foreach ( matchday_shield_list( $days, 'key', 3 ) as $entry ) {
		$mark = matchday_shield_text( $entry, 'mark' );
		if ( in_array( $mark, $known, true ) ) {
			$key[ $mark ] = matchday_shield_text( $entry, 'label' );
		}
	}
	$marks = array();
	foreach ( matchday_shield_list( $days, 'marks', 31 ) as $mark ) {
		$marks[] = in_array( $mark, $known, true ) ? $mark : '';
	}
	return array(
		'title' => matchday_shield_text( $days, 'title' ),
		'from'  => matchday_shield_text( $days, 'from' ),
		'to'    => matchday_shield_text( $days, 'to' ),
		'marks' => $marks,
		'key'   => $key,
	);
}

/**
 * One text from what was sent, without any HTML.
 *
 * @param mixed  $from As sent.
 * @param string $name Which text.
 * @return string
 */
function matchday_shield_text( $from, $name ) {
	return is_array( $from ) && isset( $from[ $name ] ) && is_string( $from[ $name ] ) ? sanitize_text_field( $from[ $name ] ) : '';
}

/**
 * One list from what was sent.
 *
 * @param array  $from As sent.
 * @param string $name Which list.
 * @param int    $most How many entries to keep.
 * @return array
 */
function matchday_shield_list( $from, $name, $most ) {
	return isset( $from[ $name ] ) && is_array( $from[ $name ] ) ? array_slice( array_values( $from[ $name ] ), 0, $most ) : array();
}
