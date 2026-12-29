<?php
/**
 * Deleting the plugin deletes the one thing it stores: the last answer.
 *
 * @package Matchday_Shield
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_transient( 'matchday_shield_answer' );
