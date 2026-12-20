<?php
/**
 * Leaves no trace: removes what A Tao Deep kept.
 *
 * @package A_Tao_Deep
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'a_tao_deep_look' );
delete_option( 'a_tao_deep_calls' );
delete_option( 'a_tao_deep_since' );
