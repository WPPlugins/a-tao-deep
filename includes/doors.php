<?php
/**
 * The doors A Tao Deep knows by name, and the plain words for each one.
 *
 * @package A_Tao_Deep
 */

defined( 'ABSPATH' ) || exit;

/**
 * Words shared by more than one door.
 *
 * @param string $key  Which words.
 * @param string $name Name of the service, for the words that name it.
 * @return string
 */
function a_tao_deep_words( $key, $name = '' ) {
	switch ( $key ) {
		case 'embed_what':
			/* translators: %s: name of a service, e.g. YouTube. */
			return sprintf( __( '%s is loaded into the page before the visitor has chosen to use it.', 'a-tao-deep' ), $name );
		case 'embed_close':
			return __( 'Load it only after a click: a plugin such as Embed Privacy does this gently.', 'a-tao-deep' );
		case 'cdn_what':
			/* translators: %s: name of a public file service, e.g. jsDelivr. */
			return sprintf( __( '%s hands out a common file, a script or a style, to your visitors’ browsers.', 'a-tao-deep' ), $name );
		case 'cdn_close':
			return __( 'Use the copy that comes with WordPress, or keep the file inside your theme or plugin.', 'a-tao-deep' );
		case 'font_close':
			return __( 'Keep the font files on your own site (many themes have an option for local fonts), or choose a system font.', 'a-tao-deep' );
		case 'measure_what':
			return __( 'This door exists to measure your visitors: of all the doors, it is the one that sees the most.', 'a-tao-deep' );
		case 'measure_close':
			return __( 'Ask yourself if you really need it. If you do, ask for consent first, or choose statistics that stay on your own site.', 'a-tao-deep' );
		case 'check_what':
			/* translators: %s: name of a service, e.g. hCaptcha. */
			return sprintf( __( '%s checks that the visitor is a person, from its own servers.', 'a-tao-deep' ), $name );
		case 'check_close':
			return __( 'Load it only on the pages that have a form.', 'a-tao-deep' );
		case 'pay_what':
			/* translators: %s: name of a payment service, e.g. Stripe. */
			return sprintf( __( '%s is needed to take payments. It is a door worth keeping, where people pay.', 'a-tao-deep' ), $name );
		case 'pay_close':
			return __( 'Keep it on the checkout pages; some shop plugins can load it only there.', 'a-tao-deep' );
	}
	return '';
}

/**
 * The known doors. The first match wins, so the narrower names come first.
 *
 * @return array[] Each door: match (host names), name, what, close.
 */
function a_tao_deep_known_doors() {
	static $doors = null;
	if ( null !== $doors ) {
		return $doors;
	}

	/*
	 * These are only host names, used to recognise a door and name it in plain words.
	 * Nothing is ever loaded from them: A Tao Deep makes no external requests.
	 */
	// phpcs:disable PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Host names to recognise, never loaded.
	$doors = array(
		array(
			'match' => array( 'fonts.googleapis.com', 'fonts.gstatic.com' ),
			'name'  => 'Google Fonts',
			'what'  => __( 'Your visitors’ browsers ask Google for the letters of your pages, and Google sees their IP address.', 'a-tao-deep' ),
			'close' => a_tao_deep_words( 'font_close' ),
		),
		array(
			'match' => array( 'use.typekit.net', 'p.typekit.net' ),
			'name'  => 'Adobe Fonts',
			'what'  => __( 'Your visitors’ browsers fetch the letters of your pages from Adobe.', 'a-tao-deep' ),
			'close' => a_tao_deep_words( 'font_close' ),
		),
		array(
			'match' => array( 'fonts.bunny.net' ),
			'name'  => 'Bunny Fonts',
			'what'  => __( 'A font service that says it keeps no logs, but it is still a door to another house.', 'a-tao-deep' ),
			'close' => a_tao_deep_words( 'font_close' ),
		),
		array(
			'match' => array( 'fontawesome.com' ),
			'name'  => 'Font Awesome',
			'what'  => __( 'The icons of your pages come from the servers of Font Awesome.', 'a-tao-deep' ),
			'close' => __( 'Keep the icon files inside your theme, or use icons drawn in SVG.', 'a-tao-deep' ),
		),
		array(
			'match' => array( 's.w.org' ),
			'name'  => __( 'WordPress emoji', 'a-tao-deep' ),
			'what'  => __( 'Only when a visitor’s device cannot draw an emoji by itself, the browser fetches its picture from WordPress.org.', 'a-tao-deep' ),
			'close' => __( 'Most devices never need it. A small snippet or plugin can turn off the emoji script of WordPress.', 'a-tao-deep' ),
		),
		array(
			'match' => array( 'gravatar.com' ),
			'name'  => 'Gravatar',
			'what'  => __( 'Each avatar beside a comment is fetched from Gravatar, which can learn who is reading which page.', 'a-tao-deep' ),
			'close' => __( 'Turn off “Show Avatars” in Settings › Discussion, or use a plugin that keeps avatars on your own site.', 'a-tao-deep' ),
		),
		array(
			'match' => array( 'wp.com', 'wordpress.com', 'jetpack.com' ),
			'name'  => 'Jetpack · WordPress.com',
			'what'  => __( 'Images, files or statistics served by WordPress.com through Jetpack.', 'a-tao-deep' ),
			'close' => __( 'Look in the settings of Jetpack: features such as the image CDN and Stats can be turned off one by one.', 'a-tao-deep' ),
		),
		array(
			'match' => array( 'api.wordpress.org', 'downloads.wordpress.org', 'wordpress.org', 'w.org' ),
			'name'  => 'WordPress.org',
			'what'  => __( 'Updates, translations and the news of the Dashboard: this door keeps your site healthy.', 'a-tao-deep' ),
			'close' => __( 'Best left open. Updates are part of looking after the garden.', 'a-tao-deep' ),
		),
		array(
			'match' => array( 'akismet.com' ),
			'name'  => 'Akismet',
			'what'  => __( 'Every new comment is sent to Akismet to be checked for spam, together with the IP address of its author.', 'a-tao-deep' ),
			'close' => __( 'Say so in your privacy policy. If comments are few, the moderation of WordPress itself may be enough.', 'a-tao-deep' ),
		),
		array(
			'match' => array( 'youtube.com', 'youtube-nocookie.com', 'ytimg.com', 'ggpht.com', 'googlevideo.com', 'youtu.be' ),
			'name'  => 'YouTube',
			'what'  => a_tao_deep_words( 'embed_what', 'YouTube' ),
			'close' => a_tao_deep_words( 'embed_close' ),
		),
		array(
			'match' => array( 'vimeo.com', 'vimeocdn.com' ),
			'name'  => 'Vimeo',
			'what'  => a_tao_deep_words( 'embed_what', 'Vimeo' ),
			'close' => a_tao_deep_words( 'embed_close' ),
		),
		array(
			'match' => array( 'spotify.com', 'scdn.co' ),
			'name'  => 'Spotify',
			'what'  => a_tao_deep_words( 'embed_what', 'Spotify' ),
			'close' => a_tao_deep_words( 'embed_close' ),
		),
		array(
			'match' => array( 'soundcloud.com', 'sndcdn.com' ),
			'name'  => 'SoundCloud',
			'what'  => a_tao_deep_words( 'embed_what', 'SoundCloud' ),
			'close' => a_tao_deep_words( 'embed_close' ),
		),
		array(
			'match' => array( 'twitter.com', 'twimg.com', 'x.com' ),
			'name'  => 'X (Twitter)',
			'what'  => a_tao_deep_words( 'embed_what', 'X' ),
			'close' => a_tao_deep_words( 'embed_close' ),
		),
		array(
			'match' => array( 'instagram.com', 'cdninstagram.com' ),
			'name'  => 'Instagram',
			'what'  => a_tao_deep_words( 'embed_what', 'Instagram' ),
			'close' => a_tao_deep_words( 'embed_close' ),
		),
		array(
			'match' => array( 'maps.googleapis.com', 'maps.gstatic.com' ),
			'name'  => 'Google Maps',
			'what'  => a_tao_deep_words( 'embed_what', 'Google Maps' ),
			'close' => a_tao_deep_words( 'embed_close' ),
		),
		array(
			'match' => array( 'facebook.net', 'facebook.com', 'fbcdn.net' ),
			'name'  => 'Facebook (Meta)',
			'what'  => __( 'Meta can recognise your visitors while they read, even if they never click.', 'a-tao-deep' ),
			'close' => __( 'If you don’t need it, remove the pixel or the social widget; otherwise ask for consent first.', 'a-tao-deep' ),
		),
		array(
			'match' => array( 'googletagmanager.com', 'google-analytics.com', 'analytics.google.com', 'doubleclick.net' ),
			'name'  => 'Google Analytics · Tag Manager',
			'what'  => a_tao_deep_words( 'measure_what' ),
			'close' => a_tao_deep_words( 'measure_close' ),
		),
		array(
			'match' => array( 'static.cloudflareinsights.com' ),
			'name'  => 'Cloudflare Web Analytics',
			'what'  => a_tao_deep_words( 'measure_what' ),
			'close' => a_tao_deep_words( 'measure_close' ),
		),
		array(
			'match' => array( 'challenges.cloudflare.com' ),
			'name'  => 'Cloudflare Turnstile',
			'what'  => a_tao_deep_words( 'check_what', 'Cloudflare Turnstile' ),
			'close' => a_tao_deep_words( 'check_close' ),
		),
		array(
			'match' => array( 'hcaptcha.com' ),
			'name'  => 'hCaptcha',
			'what'  => a_tao_deep_words( 'check_what', 'hCaptcha' ),
			'close' => a_tao_deep_words( 'check_close' ),
		),
		array(
			'match' => array( 'cdnjs.cloudflare.com' ),
			'name'  => 'cdnjs',
			'what'  => a_tao_deep_words( 'cdn_what', 'cdnjs' ),
			'close' => a_tao_deep_words( 'cdn_close' ),
		),
		array(
			'match' => array( 'cdn.jsdelivr.net' ),
			'name'  => 'jsDelivr',
			'what'  => a_tao_deep_words( 'cdn_what', 'jsDelivr' ),
			'close' => a_tao_deep_words( 'cdn_close' ),
		),
		array(
			'match' => array( 'unpkg.com' ),
			'name'  => 'unpkg',
			'what'  => a_tao_deep_words( 'cdn_what', 'unpkg' ),
			'close' => a_tao_deep_words( 'cdn_close' ),
		),
		array(
			'match' => array( 'code.jquery.com' ),
			'name'  => 'jQuery CDN',
			'what'  => a_tao_deep_words( 'cdn_what', 'jQuery CDN' ),
			'close' => a_tao_deep_words( 'cdn_close' ),
		),
		array(
			'match' => array( 'ajax.googleapis.com' ),
			'name'  => 'Google Hosted Libraries',
			'what'  => a_tao_deep_words( 'cdn_what', 'Google Hosted Libraries' ),
			'close' => a_tao_deep_words( 'cdn_close' ),
		),
		array(
			'match' => array( 'bootstrapcdn.com' ),
			'name'  => 'BootstrapCDN',
			'what'  => a_tao_deep_words( 'cdn_what', 'BootstrapCDN' ),
			'close' => a_tao_deep_words( 'cdn_close' ),
		),
		array(
			'match' => array( 'google.com', 'gstatic.com', 'recaptcha.net' ),
			'name'  => 'Google',
			'what'  => __( 'Often reCAPTCHA or a map: the page calls Google, and Google sees the visitor.', 'a-tao-deep' ),
			'close' => __( 'If it is reCAPTCHA, load it only on the pages with a form; if it is a map, load it after a click.', 'a-tao-deep' ),
		),
		array(
			'match' => array( 'stripe.com', 'stripe.network' ),
			'name'  => 'Stripe',
			'what'  => a_tao_deep_words( 'pay_what', 'Stripe' ),
			'close' => a_tao_deep_words( 'pay_close' ),
		),
		array(
			'match' => array( 'paypal.com', 'paypalobjects.com' ),
			'name'  => 'PayPal',
			'what'  => a_tao_deep_words( 'pay_what', 'PayPal' ),
			'close' => a_tao_deep_words( 'pay_close' ),
		),
		array(
			'match' => array( 'github.com', 'githubusercontent.com' ),
			'name'  => 'GitHub',
			'what'  => __( 'Often a plugin or theme looking for its updates outside WordPress.org.', 'a-tao-deep' ),
			'close' => __( 'Usually harmless. If you don’t recognise it, look at the plugin or theme named beside it.', 'a-tao-deep' ),
		),
	);
	// phpcs:enable PluginCheck.CodeAnalysis.Offloading.OffloadedContent

	/**
	 * Filters the doors A Tao Deep knows by name.
	 *
	 * @param array[] $doors Each door: match (host names), name, what, close.
	 */
	$doors = (array) apply_filters( 'a_tao_deep_known_doors', $doors );

	return $doors;
}

/**
 * Finds the known door for a host, if there is one.
 *
 * @param string $host Host name, lower case.
 * @return array|null
 */
function a_tao_deep_find_door( $host ) {
	foreach ( a_tao_deep_known_doors() as $door ) {
		foreach ( (array) $door['match'] as $match ) {
			if ( $host === $match || substr( $host, -strlen( '.' . $match ) ) === '.' . $match ) {
				return $door;
			}
		}
	}
	return null;
}

/**
 * Plain words for a door nobody named: what goes out, and how to close it.
 *
 * @param string   $side  'page' or 'server'.
 * @param string[] $kinds Kinds seen at this door.
 * @return array { what, close }
 */
function a_tao_deep_plain_words( $side, $kinds = array() ) {
	if ( 'server' === $side ) {
		return array(
			'what'  => __( 'Your site, not your visitors, called this address. What it sent depends on the plugin or theme beside it.', 'a-tao-deep' ),
			'close' => __( 'If you don’t need the feature behind it, turn it off or deactivate the plugin.', 'a-tao-deep' ),
		);
	}

	$what = __( 'Each visitor’s browser contacts this address, which can see their IP address and which page they are reading.', 'a-tao-deep' );

	if ( array( 'mention' ) === array_values( $kinds ) ) {
		return array(
			'what'  => __( 'This address is named inside a script of the page: it is probably called while the page runs.', 'a-tao-deep' ),
			'close' => __( 'Find out which plugin or theme adds the script, and whether you still need it.', 'a-tao-deep' ),
		);
	}

	if ( array( 'hint' ) === array_values( $kinds ) ) {
		return array(
			'what'  => __( 'Only an early handshake: the browser greets this address in advance, in case the page needs it.', 'a-tao-deep' ),
			'close' => __( 'If nothing on the page uses this address, the hint can simply be removed.', 'a-tao-deep' ),
		);
	}

	if ( in_array( 'frame', $kinds, true ) || in_array( 'media', $kinds, true ) ) {
		return array(
			'what'  => $what,
			'close' => a_tao_deep_words( 'embed_close' ),
		);
	}

	if ( in_array( 'font', $kinds, true ) ) {
		return array(
			'what'  => $what,
			'close' => a_tao_deep_words( 'font_close' ),
		);
	}

	if ( in_array( 'script', $kinds, true ) || in_array( 'style', $kinds, true ) ) {
		return array(
			'what'  => $what,
			'close' => a_tao_deep_words( 'cdn_close' ),
		);
	}

	return array(
		'what'  => $what,
		'close' => __( 'Upload the image to your Media Library, so that it comes from your own garden.', 'a-tao-deep' ),
	);
}
