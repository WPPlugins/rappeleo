/* Sélecteur de couleur et aperçu du bouton. */
jQuery( function ( $ ) {
	var launch = $( '.rappeleo-launch' );
	$( '.rappeleo-color' ).wpColorPicker( {
		change: function ( event, ui ) {
			launch.css( 'background', ui.color.toString() );
		},
		clear: function () {
			launch.css( 'background', '#2147c9' );
		},
	} );
} );
