<?php
/**
 * Plugin Name:       Rappeleo
 * Plugin URI:        https://rappeleo.fr
 * Description:       Adds the Rappeleo AI assistant to your site without touching code: it answers visitors from your own pages and offers them a callback.
 * Version:           1.2.1
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Rappeleo
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rappeleo
 *
 * @package Rappeleo
 */

defined( 'ABSPATH' ) || exit;

define( 'RAPPELEO_VERSION', '1.2.1' );
define( 'RAPPELEO_OPTION', 'rappeleo_settings' );
// Adresse de l'API, modifiable dans wp-config.php pour un environnement de test.
if ( ! defined( 'RAPPELEO_API_URL' ) ) {
	define( 'RAPPELEO_API_URL', 'https://api.rappeleo.fr' );
}

/**
 * Réglages enregistrés, complétés par les valeurs par défaut.
 *
 * @return array{key: string, color: string, status: string, message: string}
 */
function rappeleo_settings() {
	$saved = get_option( RAPPELEO_OPTION, array() );
	return wp_parse_args(
		is_array( $saved ) ? $saved : array(),
		array(
			'key'     => '',
			'color'   => '#2147c9',
			'status'  => '', // « ok » quand la dernière vérification de la clé a réussi.
			'message' => '', // Sinon, ce qu'il faut corriger.
		)
	);
}

/*
 * Site public : charge le widget quand une clé est enregistrée.
 */

add_action( 'wp_enqueue_scripts', 'rappeleo_enqueue_widget' );
function rappeleo_enqueue_widget() {
	$settings = rappeleo_settings();
	if ( '' === $settings['key'] ) {
		return;
	}
	wp_enqueue_script( 'rappeleo-widget', RAPPELEO_API_URL . '/widget.js', array(), null, array( 'strategy' => 'defer', 'in_footer' => true ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- version servie par l'API.

	// Couleur des boutons : variable CSS lue par le widget.
	wp_register_style( 'rappeleo-widget', false, array(), RAPPELEO_VERSION );
	wp_enqueue_style( 'rappeleo-widget' );
	wp_add_inline_style( 'rappeleo-widget', 'rappeleo-assistant{--rappeleo-accent:' . sanitize_hex_color( $settings['color'] ) . '}' );
}

// Le widget lit sa clé dans l'attribut data-key de sa balise <script>.
add_filter( 'script_loader_tag', 'rappeleo_script_key', 10, 2 );
function rappeleo_script_key( $tag, $handle ) {
	if ( 'rappeleo-widget' !== $handle ) {
		return $tag;
	}
	$key = rappeleo_settings()['key'];
	return str_replace( ' src=', ' data-key="' . esc_attr( $key ) . '" src=', $tag );
}

/*
 * Administration : Réglages > Rappeleo.
 */

add_action( 'admin_menu', 'rappeleo_admin_menu' );
function rappeleo_admin_menu() {
	$hook = add_options_page( 'Rappeleo', 'Rappeleo', 'manage_options', 'rappeleo', 'rappeleo_render_page' );
	add_action( 'admin_print_styles-' . $hook, 'rappeleo_admin_assets' );
}

function rappeleo_admin_assets() {
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_style( 'rappeleo-admin', plugins_url( 'admin/admin.css', __FILE__ ), array(), RAPPELEO_VERSION );
	wp_enqueue_script( 'rappeleo-admin', plugins_url( 'admin/admin.js', __FILE__ ), array( 'wp-color-picker' ), RAPPELEO_VERSION, true );
}

add_action( 'admin_init', 'rappeleo_register_settings' );
function rappeleo_register_settings() {
	register_setting(
		'rappeleo',
		RAPPELEO_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'rappeleo_sanitize',
			'default'           => array(),
		)
	);
}

/**
 * Nettoie les réglages puis vérifie la clé auprès de Rappeleo.
 *
 * @param mixed $input Valeurs du formulaire.
 * @return array
 */
function rappeleo_sanitize( $input ) {
	// WordPress peut appeler ce filtre deux fois au premier enregistrement : une seule vérification.
	static $done = array();
	$input = is_array( $input ) ? $input : array();
	$memo  = md5( wp_json_encode( $input ) );
	if ( isset( $done[ $memo ] ) ) {
		return $done[ $memo ];
	}
	$saisie = isset( $input['key'] ) ? trim( wp_unslash( $input['key'] ) ) : '';
	$color  = isset( $input['color'] ) ? sanitize_hex_color( $input['color'] ) : '';
	$before = rappeleo_settings();
	$check  = array(
		'ok'      => false,
		'message' => '',
	);

	// On accepte la clé seule ou la ligne de code entière reçue par e-mail : on garde la clé.
	if ( '' === $saisie ) {
		$key = '';
	} elseif ( preg_match( '/pk_[A-Za-z0-9_-]{20,64}/', $saisie, $m ) ) {
		$key   = $m[0];
		$check = rappeleo_check_key( $key );
		add_settings_error( RAPPELEO_OPTION, 'check', $check['message'], $check['ok'] ? 'success' : 'warning' );
	} else {
		add_settings_error( RAPPELEO_OPTION, 'format', __( 'We could not find a key in what you pasted. It starts with “pk_” and is in the email “Your Rappeleo trial is open”.', 'rappeleo' ) );
		$key   = $before['key'];
		$check = array(
			'ok'      => 'ok' === $before['status'],
			'message' => $before['message'],
		);
	}

	$done[ $memo ] = array(
		'key'     => $key,
		'color'   => $color ? $color : '#2147c9',
		'status'  => $check['ok'] ? 'ok' : '',
		'message' => $check['ok'] ? '' : $check['message'],
	);
	return $done[ $memo ];
}

/**
 * Demande à l'API la configuration du widget, comme le ferait un visiteur du site.
 *
 * @param string $key Clé publique.
 * @return array{ok: bool, message: string}
 */
function rappeleo_check_key( $key ) {
	$home   = wp_parse_url( home_url() );
	$origin = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
	$res    = wp_remote_get(
		RAPPELEO_API_URL . '/v1/widget/' . rawurlencode( $key ) . '/config',
		array(
			'timeout' => 8,
			'headers' => array( 'Origin' => $origin ),
		)
	);
	if ( is_wp_error( $res ) ) {
		return array(
			'ok'      => false,
			'message' => __( 'Settings saved, but Rappeleo could not be reached to check the key. Please try again in a moment.', 'rappeleo' ),
		);
	}
	$code = wp_remote_retrieve_response_code( $res );
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 === $code ) {
		return array(
			'ok'      => true,
			/* translators: %s: assistant name. */
			'message' => sprintf( __( 'You are live: “%s” now answers your site’s visitors.', 'rappeleo' ), isset( $body['assistant_name'] ) ? $body['assistant_name'] : 'Assistant' ),
		);
	}
	if ( 403 === $code ) {
		return array(
			'ok'      => false,
			/* translators: %s: site domain. */
			'message' => sprintf( __( 'Key saved, but the domain %s is not allowed for this key. Add it in your Rappeleo account.', 'rappeleo' ), $origin ),
		);
	}
	if ( 404 === $code ) {
		return array(
			'ok'      => false,
			'message' => __( 'Key saved, but Rappeleo does not recognize it. Check that you copied the whole key.', 'rappeleo' ),
		);
	}
	return array(
		'ok'      => false,
		'message' => __( 'Key saved, but the assistant is not answering right now (trial ended or subscription inactive?).', 'rappeleo' ),
	);
}

function rappeleo_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = rappeleo_settings();
	require __DIR__ . '/admin/page.php';
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'rappeleo_action_links' );
function rappeleo_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=rappeleo' ) ) . '">' . esc_html__( 'Settings', 'rappeleo' ) . '</a>' );
	return $links;
}
