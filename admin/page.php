<?php
/**
 * Page Réglages > Rappeleo.
 *
 * @package Rappeleo
 * @var array $settings Réglages en cours.
 */

defined( 'ABSPATH' ) || exit;

// Où en est l'installation : rien de collé, en ligne, ou un problème à régler.
if ( '' === $settings['key'] ) {
	$etat  = 'vide';
	$titre = __( 'Not live yet', 'rappeleo' );
	$texte = __( 'Two steps and the assistant appears on your site.', 'rappeleo' );
} elseif ( 'ok' === $settings['status'] ) {
	$etat  = 'ok';
	$titre = __( 'Live on your site', 'rappeleo' );
	$texte = __( 'The assistant is answering your visitors. Callback requests and the Monday summary arrive by email.', 'rappeleo' );
} else {
	$etat  = 'alerte';
	$titre = __( 'Needs attention', 'rappeleo' );
	$texte = '' !== $settings['message'] ? $settings['message'] : __( 'Click “Save and go live” to check your key.', 'rappeleo' );
}
?>
<div class="wrap rappeleo">
	<h1 class="rappeleo-title">
		<img src="<?php echo esc_url( plugins_url( 'logo.svg', __FILE__ ) ); ?>" alt="Rappeleo" width="137" height="32">
	</h1>

	<div class="rappeleo-etat rappeleo-etat-<?php echo esc_attr( $etat ); ?>" role="status">
		<span class="rappeleo-etat-point" aria-hidden="true"></span>
		<div>
			<p class="rappeleo-etat-titre"><?php echo esc_html( $titre ); ?></p>
			<p><?php echo esc_html( $texte ); ?></p>
		</div>
	</div>

	<div class="rappeleo-grid">
		<form method="post" action="options.php" class="rappeleo-card">
			<?php settings_fields( 'rappeleo' ); ?>

			<div class="rappeleo-step">
				<span class="rappeleo-num" aria-hidden="true">1</span>
				<div>
					<label for="rappeleo-key" class="rappeleo-label"><?php esc_html_e( 'Paste your Rappeleo key', 'rappeleo' ); ?></label>
					<input type="text" id="rappeleo-key" name="<?php echo esc_attr( RAPPELEO_OPTION ); ?>[key]" value="<?php echo esc_attr( $settings['key'] ); ?>" class="rappeleo-input code" placeholder="pk_…" autocomplete="off" spellcheck="false" aria-describedby="rappeleo-key-help">
					<p id="rappeleo-key-help" class="rappeleo-help">
						<?php esc_html_e( 'It is in the email “Your Rappeleo trial is open”. You can paste the whole line of code: the plugin keeps only the key.', 'rappeleo' ); ?>
						<br>
						<?php
						printf(
							/* translators: %s: link to the free trial. */
							esc_html__( 'No account yet? %s', 'rappeleo' ),
							'<a href="https://rappeleo.fr/#essai" target="_blank" rel="noopener">' . esc_html__( 'Free 14-day trial, no card required', 'rappeleo' ) . '</a>'
						);
						?>
					</p>
				</div>
			</div>

			<div class="rappeleo-step">
				<span class="rappeleo-num" aria-hidden="true">2</span>
				<div>
					<label for="rappeleo-color" class="rappeleo-label"><?php esc_html_e( 'Choose the button color', 'rappeleo' ); ?></label>
					<input type="text" id="rappeleo-color" name="<?php echo esc_attr( RAPPELEO_OPTION ); ?>[color]" value="<?php echo esc_attr( $settings['color'] ); ?>" class="rappeleo-color" data-default-color="#2147c9">
					<p class="rappeleo-help"><?php esc_html_e( 'Use your site’s main color. The preview on the right updates live.', 'rappeleo' ); ?></p>
				</div>
			</div>

			<div class="rappeleo-actions">
				<?php submit_button( __( 'Save and go live', 'rappeleo' ), 'primary large', 'submit', false ); ?>
				<span class="rappeleo-help"><?php esc_html_e( 'We check the key right away.', 'rappeleo' ); ?></span>
			</div>
		</form>

		<aside class="rappeleo-aside">
			<p class="rappeleo-label"><?php esc_html_e( 'Preview on your site', 'rappeleo' ); ?></p>
			<div class="rappeleo-preview" aria-hidden="true">
				<span class="rappeleo-preview-bar"></span>
				<span class="rappeleo-preview-line"></span><span class="rappeleo-preview-line short"></span><span class="rappeleo-preview-line"></span>
				<span class="rappeleo-launch" style="background:<?php echo esc_attr( $settings['color'] ); ?>">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg>
					<?php esc_html_e( 'Any questions?', 'rappeleo' ); ?>
				</span>
			</div>

			<p class="rappeleo-label"><?php esc_html_e( 'Then you receive', 'rappeleo' ); ?></p>
			<ul class="rappeleo-ensuite">
				<li><strong><?php esc_html_e( 'Every callback request', 'rappeleo' ); ?></strong> <?php esc_html_e( 'by email, with the visitor’s question.', 'rappeleo' ); ?></li>
				<li><strong><?php esc_html_e( 'The Monday summary', 'rappeleo' ); ?></strong> <?php esc_html_e( ': what your visitors asked and what your pages are missing.', 'rappeleo' ); ?></li>
			</ul>
		</aside>
	</div>
</div>
