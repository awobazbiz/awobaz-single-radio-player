<?php
/**
 * Uninstall cleanup for AWOBAZ Single Radio Player.
 *
 * @package AWOBAZ_Single_Radio_Player
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

delete_option( 'asrp_settings' );
