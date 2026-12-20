<?php
/**
 * In the page: look at a page of the site as a visitor sees it, and list
 * what the browser would fetch from other houses.
 *
 * The page is asked from the site itself (a loopback, as Site Health does),
 * so nothing leaves the garden while Deep looks.
 *
 * @package A_Tao_Deep
 */

defined( 'ABSPATH' ) || exit;

/**
 * The host names of the site itself (with and without www).
 *
 * @return string[]
 */
function a_tao_deep_own_hosts() {
	$hosts = array( 'localhost', '127.0.0.1', '[::1]' );
	foreach ( array( home_url(), site_url() ) as $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( '' === $host ) {
			continue;
		}
		$hosts[] = $host;
		$hosts[] = ( 0 === strpos( $host, 'www.' ) ) ? substr( $host, 4 ) : 'www.' . $host;
	}
	return array_values( array_unique( $hosts ) );
}

/**
 * Returns the outside host of a URL, or an empty string if the URL stays home.
 *
 * @param string $url URL as written in the page.
 * @return string
 */
function a_tao_deep_outside_host( $url ) {
	$url = trim( html_entity_decode( (string) $url, ENT_QUOTES ) );
	if ( 0 === strpos( $url, '//' ) ) {
		$url = 'https:' . $url;
	}
	if ( ! preg_match( '#^https?://#i', $url ) ) {
		return '';
	}
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	if ( '' === $host || in_array( $host, a_tao_deep_own_hosts(), true ) ) {
		return '';
	}
	return $host;
}

/**
 * Short form of a URL to show as an example: no query, no fragment.
 *
 * @param string $url URL.
 * @return string
 */
function a_tao_deep_short_url( $url ) {
	$url = trim( html_entity_decode( (string) $url, ENT_QUOTES ) );
	if ( 0 === strpos( $url, '//' ) ) {
		$url = 'https:' . $url;
	}
	$url = preg_replace( '/[?#].*$/', '', $url );
	if ( strlen( $url ) > 90 ) {
		$url = substr( $url, 0, 87 ) . '…';
	}
	return $url;
}

/**
 * Notes one door found while looking.
 *
 * @param array  $doors Doors found so far (by reference).
 * @param string $url   URL in the page.
 * @param string $kind  font, style, script, image, frame, media, hint or mention.
 * @param string $where Label of the page where it was seen.
 */
function a_tao_deep_note_door( &$doors, $url, $kind, $where ) {
	$host = a_tao_deep_outside_host( $url );
	if ( '' === $host ) {
		return;
	}
	if ( ! isset( $doors[ $host ] ) ) {
		$doors[ $host ] = array(
			'kinds'   => array(),
			'where'   => array(),
			'samples' => array(),
		);
	}
	$doors[ $host ]['kinds'][ $kind ]  = true;
	$doors[ $host ]['where'][ $where ] = true;

	$short = a_tao_deep_short_url( $url );
	$path  = (string) wp_parse_url( $short, PHP_URL_PATH );
	if ( 'mention' !== $kind && '' !== trim( $path, '/' ) && count( $doors[ $host ]['samples'] ) < 3 && ! in_array( $short, $doors[ $host ]['samples'], true ) ) {
		$doors[ $host ]['samples'][] = $short;
	}
}

/**
 * Reads the attributes of an HTML tag.
 *
 * @param string $attributes The inside of the tag, after its name.
 * @return array Lower case names => values.
 */
function a_tao_deep_attributes( $attributes ) {
	$found = array();
	if ( preg_match_all( '/([a-zA-Z_:][-a-zA-Z0-9_:.]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))/', $attributes, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $match ) {
			$value                            = isset( $match[4] ) && '' !== $match[4] ? $match[4] : ( isset( $match[3] ) && '' !== $match[3] ? $match[3] : $match[2] );
			$found[ strtolower( $match[1] ) ] = $value;
		}
	}
	return $found;
}

/**
 * Kind of a file reached from CSS, by its extension.
 *
 * @param string $url URL.
 * @return string
 */
function a_tao_deep_css_kind( $url ) {
	$path = strtolower( (string) wp_parse_url( a_tao_deep_short_url( $url ), PHP_URL_PATH ) );
	if ( preg_match( '/\.(woff2?|ttf|otf|eot)$/', $path ) ) {
		return 'font';
	}
	if ( preg_match( '/\.(png|jpe?g|gif|webp|avif|svg|ico)$/', $path ) ) {
		return 'image';
	}
	return 'style';
}

/**
 * Finds the doors inside CSS: url() and @import.
 *
 * @param array  $doors Doors found so far (by reference).
 * @param string $css   CSS text.
 * @param string $where Label of the page.
 */
function a_tao_deep_read_css( &$doors, $css, $where ) {
	if ( preg_match_all( '/@import\s+(?:url\(\s*)?["\']?([^"\')\s;]+)/i', $css, $matches ) ) {
		foreach ( $matches[1] as $url ) {
			a_tao_deep_note_door( $doors, $url, 'style', $where );
		}
	}
	if ( preg_match_all( '/url\(\s*["\']?([^"\')]+)["\']?\s*\)/i', $css, $matches ) ) {
		foreach ( $matches[1] as $url ) {
			a_tao_deep_note_door( $doors, $url, a_tao_deep_css_kind( $url ), $where );
		}
	}
}

/**
 * Finds the doors in the HTML of a page.
 *
 * @param string $html  HTML of the page.
 * @param string $where Label of the page.
 * @param array  $doors Doors found so far (by reference).
 * @return string[] Stylesheets of the site itself, to read as well.
 */
function a_tao_deep_read_html( $html, $where, &$doors ) {
	$own_styles = array();

	// Tags whose files the browser fetches on its own.
	if ( preg_match_all( '/<(script|link|img|iframe|frame|video|audio|source|track|embed|object|input)\b([^>]*)>/i', $html, $tags, PREG_SET_ORDER ) ) {
		foreach ( $tags as $tag ) {
			$name = strtolower( $tag[1] );
			$attr = a_tao_deep_attributes( $tag[2] );

			switch ( $name ) {
				case 'script':
					if ( ! empty( $attr['src'] ) ) {
						a_tao_deep_note_door( $doors, $attr['src'], 'script', $where );
					}
					break;

				case 'link':
					if ( empty( $attr['href'] ) ) {
						break;
					}
					$rel = preg_split( '/\s+/', strtolower( isset( $attr['rel'] ) ? $attr['rel'] : '' ) );
					if ( in_array( 'stylesheet', $rel, true ) ) {
						a_tao_deep_note_door( $doors, $attr['href'], 'style', $where );
						if ( '' === a_tao_deep_outside_host( $attr['href'] ) ) {
							$own_styles[] = $attr['href'];
						}
					} elseif ( array_intersect( array( 'preload', 'prefetch', 'modulepreload' ), $rel ) ) {
						$as   = strtolower( isset( $attr['as'] ) ? $attr['as'] : '' );
						$map  = array(
							'font'   => 'font',
							'style'  => 'style',
							'script' => 'script',
							'image'  => 'image',
						);
						$kind = isset( $map[ $as ] ) ? $map[ $as ] : ( in_array( 'modulepreload', $rel, true ) ? 'script' : 'hint' );
						a_tao_deep_note_door( $doors, $attr['href'], $kind, $where );
					} elseif ( array_intersect( array( 'preconnect', 'dns-prefetch' ), $rel ) ) {
						a_tao_deep_note_door( $doors, $attr['href'], 'hint', $where );
					} elseif ( array_intersect( array( 'icon', 'apple-touch-icon', 'mask-icon' ), $rel ) ) {
						a_tao_deep_note_door( $doors, $attr['href'], 'image', $where );
					}
					break;

				case 'img':
				case 'input':
					if ( 'input' === $name && ( ! isset( $attr['type'] ) || 'image' !== strtolower( $attr['type'] ) ) ) {
						break;
					}
					foreach ( array( 'src', 'data-src' ) as $key ) {
						if ( ! empty( $attr[ $key ] ) ) {
							a_tao_deep_note_door( $doors, $attr[ $key ], 'image', $where );
						}
					}
					foreach ( array( 'srcset', 'data-srcset' ) as $key ) {
						if ( ! empty( $attr[ $key ] ) ) {
							foreach ( explode( ',', $attr[ $key ] ) as $candidate ) {
								$parts = preg_split( '/\s+/', trim( $candidate ) );
								a_tao_deep_note_door( $doors, $parts[0], 'image', $where );
							}
						}
					}
					break;

				case 'iframe':
				case 'frame':
				case 'embed':
					foreach ( array( 'src', 'data-src' ) as $key ) {
						if ( ! empty( $attr[ $key ] ) ) {
							a_tao_deep_note_door( $doors, $attr[ $key ], 'frame', $where );
						}
					}
					break;

				case 'object':
					if ( ! empty( $attr['data'] ) ) {
						a_tao_deep_note_door( $doors, $attr['data'], 'frame', $where );
					}
					break;

				default: // video, audio, source, track.
					if ( ! empty( $attr['src'] ) ) {
						a_tao_deep_note_door( $doors, $attr['src'], 'media', $where );
					}
					if ( ! empty( $attr['poster'] ) ) {
						a_tao_deep_note_door( $doors, $attr['poster'], 'image', $where );
					}
					if ( ! empty( $attr['srcset'] ) ) {
						foreach ( explode( ',', $attr['srcset'] ) as $candidate ) {
							$parts = preg_split( '/\s+/', trim( $candidate ) );
							a_tao_deep_note_door( $doors, $parts[0], 'image', $where );
						}
					}
			}
		}
	}

	// Styles written in the page.
	if ( preg_match_all( '#<style\b[^>]*>(.*?)</style>#is', $html, $blocks ) ) {
		foreach ( $blocks[1] as $css ) {
			a_tao_deep_read_css( $doors, $css, $where );
		}
	}
	if ( preg_match_all( '/\sstyle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $html, $inline ) ) {
		foreach ( $inline[0] as $i => $unused ) {
			a_tao_deep_read_css( $doors, $inline[1][ $i ] . $inline[2][ $i ], $where );
		}
	}

	// Scripts written in the page: only the houses Deep knows by name, to avoid noise.
	if ( preg_match_all( '#<script\b([^>]*)>(.*?)</script>#is', $html, $scripts, PREG_SET_ORDER ) ) {
		foreach ( $scripts as $script ) {
			$attr = a_tao_deep_attributes( $script[1] );
			if ( ! empty( $attr['src'] ) || '' === trim( $script[2] ) ) {
				continue;
			}
			$code = str_replace( '\\/', '/', $script[2] );
			if ( preg_match_all( '#(?:https?:)?//([a-z0-9][a-z0-9.-]*\.[a-z]{2,})#i', $code, $found ) ) {
				foreach ( array_unique( $found[1] ) as $host ) {
					$host = strtolower( $host );
					if ( null !== a_tao_deep_find_door( $host ) ) {
						a_tao_deep_note_door( $doors, 'https://' . $host . '/', 'mention', $where );
					}
				}
			}
		}
	}

	return $own_styles;
}

/**
 * Asks the site for one of its own pages, as a visitor would.
 *
 * Only addresses of this site are requested. Redirects are never followed
 * automatically: a redirect is followed only if it stays on this site, so no
 * request ever leaves the garden.
 *
 * @param string $url URL of the page, on this site.
 * @return string|WP_Error HTML or error.
 */
function a_tao_deep_fetch( $url ) {
	for ( $hop = 0; $hop <= 3; $hop++ ) {
		$outside = a_tao_deep_outside_host( $url );
		if ( '' !== $outside || ! preg_match( '#^https?://#i', (string) $url ) ) {
			return new WP_Error(
				'a_tao_deep_outside',
				/* translators: %s: host name of another site, e.g. example.com. */
				sprintf( __( 'This address leads to another site (%s), so I did not look at it.', 'a-tao-deep' ), '' !== $outside ? $outside : (string) $url )
			);
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 20,
				'redirection' => 0,
				/** This filter is documented in wp-includes/class-wp-http-streams.php */
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- A filter of WordPress itself, as in Site Health.
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
				'user-agent'  => 'A Tao Deep/' . A_TAO_DEEP_VERSION,
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code >= 300 && $code < 400 ) {
			$location = (string) wp_remote_retrieve_header( $response, 'location' );
			if ( '' === $location ) {
				break;
			}
			$url = WP_Http::make_absolute_url( $location, $url );
			continue;
		}
		if ( $code >= 400 ) {
			/* translators: %d: HTTP status code, e.g. 404. */
			return new WP_Error( 'a_tao_deep_status', sprintf( __( 'The page answered with code %d.', 'a-tao-deep' ), $code ) );
		}
		return (string) wp_remote_retrieve_body( $response );
	}

	return new WP_Error( 'a_tao_deep_redirects', __( 'The page kept sending me elsewhere, so I stopped looking.', 'a-tao-deep' ) );
}

/**
 * Turns a URL or path given by the user into a URL of this site.
 *
 * @param string $given URL or path.
 * @return string Empty if it is not a page of this site.
 */
function a_tao_deep_own_url( $given ) {
	$given = trim( (string) $given );
	if ( '' === $given ) {
		return '';
	}
	if ( 0 === strpos( $given, '/' ) && 0 !== strpos( $given, '//' ) ) {
		return home_url( $given );
	}
	if ( ! preg_match( '#^https?://#i', $given ) ) {
		return '';
	}
	$host = strtolower( (string) wp_parse_url( $given, PHP_URL_HOST ) );
	return in_array( $host, a_tao_deep_own_hosts(), true ) ? esc_url_raw( $given ) : '';
}

/**
 * Looks at the home page, the latest post and, if given, one more page.
 *
 * @param string $extra Another page of the site (URL or path), optional.
 * @return array The look: time, pages, doors.
 */
function a_tao_deep_look( $extra = '' ) {
	$pages = array(
		array(
			'label' => 'home',
			'url'   => home_url( '/' ),
		),
	);

	$latest = get_posts(
		array(
			'numberposts' => 1,
			'post_type'   => 'post',
			'post_status' => 'publish',
		)
	);
	if ( ! empty( $latest ) ) {
		$pages[] = array(
			'label' => 'post',
			'url'   => get_permalink( $latest[0] ),
			'title' => get_the_title( $latest[0] ),
		);
	}

	$extra = a_tao_deep_own_url( $extra );
	if ( '' !== $extra ) {
		$pages[] = array(
			'label' => 'other',
			'url'   => $extra,
		);
	}

	$doors      = array();
	$own_styles = array();

	foreach ( $pages as $i => $page ) {
		$html = a_tao_deep_fetch( $page['url'] );
		if ( is_wp_error( $html ) ) {
			$pages[ $i ]['error'] = $html->get_error_message();
			continue;
		}
		foreach ( a_tao_deep_read_html( $html, $page['label'], $doors ) as $style ) {
			$own_styles[ $style ] = $page['label'];
		}
	}

	// The site's own stylesheets can open doors too (fonts, @import).
	$count = 0;
	foreach ( $own_styles as $style => $where ) {
		if ( ++$count > 15 ) {
			break;
		}
		$url = html_entity_decode( $style, ENT_QUOTES );
		if ( 0 === strpos( $url, '//' ) ) {
			$url = ( is_ssl() ? 'https:' : 'http:' ) . $url;
		} elseif ( 0 === strpos( $url, '/' ) ) {
			$url = home_url( $url );
		}
		$css = a_tao_deep_fetch( $url );
		if ( ! is_wp_error( $css ) ) {
			a_tao_deep_read_css( $doors, $css, $where );
		}
	}

	ksort( $doors );

	return array(
		'time'  => time(),
		'pages' => $pages,
		'doors' => $doors,
	);
}
