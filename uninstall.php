<?php
/**
 * Suppression de l'extension : efface ses réglages.
 *
 * @package Rappeleo
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'rappeleo_settings' );
