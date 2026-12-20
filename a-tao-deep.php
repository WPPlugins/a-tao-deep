<?php
/**
 * Plugin Name:       A Tao Deep
 * Plugin URI:        https://wordpress.org/plugins/a-tao-deep/
 * Description:       A quiet watch over the doors your site opens to the outside: what your visitors’ browsers fetch from other houses, and whom your site calls on its own. In plain words, with a hint on how to close each door.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Sean Durnin
 * Author URI:        https://wpkaizen.life/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       a-tao-deep
 *
 * @package A_Tao_Deep
 */

defined( 'ABSPATH' ) || exit;

const A_TAO_DEEP_VERSION = '1.0.0';

require_once __DIR__ . '/includes/doors.php';
require_once __DIR__ . '/includes/look.php';
require_once __DIR__ . '/includes/calls.php';

/**
 * Remembers when Deep began to keep watch.
 */
function a_tao_deep_activate() {
	add_option( 'a_tao_deep_since', time(), '', false );
}
register_activation_hook( __FILE__, 'a_tao_deep_activate' );

/**
 * When Deep began to keep watch.
 *
 * @return int Timestamp.
 */
function a_tao_deep_since() {
	$since = (int) get_option( 'a_tao_deep_since', 0 );
	if ( ! $since ) {
		$since = time();
		update_option( 'a_tao_deep_since', $since, false );
	}
	return $since;
}

/**
 * The three lines of the Tao Te Ching behind A Tao Deep (James Legge, 1891).
 *
 * @return array[] Each line: text, chapter.
 */
function a_tao_deep_lines() {
	return array(
		array(
			'text'    => __( 'Fishes should not be taken from the deep.', 'a-tao-deep' ),
			'chapter' => 36,
		),
		array(
			'text'    => __( 'Let him keep his mouth closed, and shut up the portals.', 'a-tao-deep' ),
			'chapter' => 52,
		),
		array(
			'text'    => __( 'It is on their empty hollowness that their use depends.', 'a-tao-deep' ),
			'chapter' => 11,
		),
	);
}

/**
 * The line of the day, the same all day long.
 *
 * @return array { text, chapter }
 */
function a_tao_deep_line_of_the_day() {
	$lines = a_tao_deep_lines();
	return $lines[ (int) wp_date( 'z' ) % count( $lines ) ];
}

/**
 * The ink of the day, as in A Tao Echo and A Tao Breath: Monday red … Sunday violet.
 *
 * @return string Hex colour.
 */
function a_tao_deep_ink() {
	$inks = array( '#b42318', '#a2480a', '#7d6200', '#1e7a3a', '#1d5fb0', '#4338a8', '#7a2e9a' );
	return $inks[ ( (int) wp_date( 'N' ) - 1 ) % 7 ];
}

/**
 * Words for the kinds of doors.
 *
 * @return string[]
 */
function a_tao_deep_kind_names() {
	return array(
		'font'    => __( 'font', 'a-tao-deep' ),
		'style'   => __( 'style', 'a-tao-deep' ),
		'script'  => __( 'script', 'a-tao-deep' ),
		'image'   => __( 'image', 'a-tao-deep' ),
		'frame'   => __( 'embedded page', 'a-tao-deep' ),
		'media'   => __( 'audio or video', 'a-tao-deep' ),
		'hint'    => __( 'early handshake', 'a-tao-deep' ),
		'mention' => __( 'named in a script', 'a-tao-deep' ),
	);
}

/**
 * Words for the pages Deep looks at.
 *
 * @param array $page Page of the look.
 * @return string
 */
function a_tao_deep_page_name( $page ) {
	switch ( $page['label'] ) {
		case 'home':
			return __( 'Home', 'a-tao-deep' );
		case 'post':
			return __( 'Latest post', 'a-tao-deep' );
	}
	return __( 'Another page', 'a-tao-deep' );
}

/**
 * Adds the page under Tools.
 */
function a_tao_deep_menu() {
	add_management_page(
		__( 'A Tao Deep — Open doors', 'a-tao-deep' ),
		__( 'Open doors', 'a-tao-deep' ),
		'manage_options',
		'a-tao-deep',
		'a_tao_deep_page'
	);
}
add_action( 'admin_menu', 'a_tao_deep_menu' );

/**
 * Loads the style on the page of Deep and on the Dashboard.
 *
 * @param string $hook_suffix Admin page.
 */
function a_tao_deep_assets( $hook_suffix ) {
	if ( 'tools_page_a-tao-deep' !== $hook_suffix && 'index.php' !== $hook_suffix ) {
		return;
	}
	wp_enqueue_style( 'a-tao-deep', plugins_url( 'assets/a-tao-deep.css', __FILE__ ), array(), A_TAO_DEEP_VERSION );
	wp_add_inline_style( 'a-tao-deep', ':root{--a-tao-deep-ink:' . a_tao_deep_ink() . ';}' );
}
add_action( 'admin_enqueue_scripts', 'a_tao_deep_assets' );

/**
 * Adds a link to the page from the list of plugins.
 *
 * @param string[] $links Action links.
 * @return string[]
 */
function a_tao_deep_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'tools.php?page=a-tao-deep' ) ) . '">' . esc_html__( 'Open doors', 'a-tao-deep' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'a_tao_deep_action_links' );

/**
 * Looks now (form on the page).
 */
function a_tao_deep_handle_look() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'a-tao-deep' ), 403 );
	}
	check_admin_referer( 'a_tao_deep_look' );

	$extra = isset( $_POST['a_tao_deep_extra'] ) ? sanitize_text_field( wp_unslash( $_POST['a_tao_deep_extra'] ) ) : '';
	$look  = a_tao_deep_look( $extra );
	update_option( 'a_tao_deep_look', $look, false );

	$done = ( '' !== $extra && '' === a_tao_deep_own_url( $extra ) ) ? 'looked-not-own' : 'looked';
	set_transient( 'a_tao_deep_said_' . get_current_user_id(), $done, MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'tools.php?page=a-tao-deep' ) );
	exit;
}
add_action( 'admin_post_a_tao_deep_look', 'a_tao_deep_handle_look' );

/**
 * Starts the watch behind the scenes again.
 */
function a_tao_deep_handle_forget() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'a-tao-deep' ), 403 );
	}
	check_admin_referer( 'a_tao_deep_forget' );

	delete_option( 'a_tao_deep_calls' );
	update_option( 'a_tao_deep_since', time(), false );

	set_transient( 'a_tao_deep_said_' . get_current_user_id(), 'forgot', MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'tools.php?page=a-tao-deep#a-tao-deep-behind' ) );
	exit;
}
add_action( 'admin_post_a_tao_deep_forget', 'a_tao_deep_handle_forget' );

/**
 * The ensō of Deep: a painted image if there is one, otherwise a circle in CSS
 * with a small fish resting at the bottom.
 */
function a_tao_deep_enso() {
	if ( file_exists( __DIR__ . '/assets/enso-deep.png' ) ) {
		printf(
			'<img class="a-tao-deep-enso a-tao-deep-enso--painted" src="%s" alt="" width="64" height="64" />',
			esc_url( plugins_url( 'assets/enso-deep.png', __FILE__ ) )
		);
		return;
	}
	echo '<span class="a-tao-deep-enso" aria-hidden="true"><span class="a-tao-deep-enso__fish"></span></span>';
}

/**
 * One door, as a card.
 *
 * @param string $host Host name.
 * @param array  $data What Deep knows of it.
 * @param string $side 'page' or 'server'.
 */
function a_tao_deep_door( $host, $data, $side ) {
	$door  = a_tao_deep_find_door( $host );
	$kinds = 'page' === $side ? array_keys( $data['kinds'] ) : array();
	$words = $door ? $door : a_tao_deep_plain_words( $side, $kinds );
	$names = a_tao_deep_kind_names();
	?>
	<li class="a-tao-deep-door">
		<h3 class="a-tao-deep-door__name">
			<?php echo esc_html( $door ? $door['name'] : $host ); ?>
			<?php if ( $door ) : ?>
				<code><?php echo esc_html( $host ); ?></code>
			<?php endif; ?>
		</h3>
		<?php if ( $kinds ) : ?>
			<p class="a-tao-deep-door__kinds">
				<?php foreach ( $kinds as $kind ) : ?>
					<span class="a-tao-deep-chip"><?php echo esc_html( isset( $names[ $kind ] ) ? $names[ $kind ] : $kind ); ?></span>
				<?php endforeach; ?>
			</p>
		<?php endif; ?>
		<dl class="a-tao-deep-door__words">
			<dt><?php esc_html_e( 'What goes out', 'a-tao-deep' ); ?></dt>
			<dd><?php echo esc_html( $words['what'] ); ?></dd>
			<dt><?php esc_html_e( 'To close it', 'a-tao-deep' ); ?></dt>
			<dd><?php echo esc_html( $words['close'] ); ?></dd>
		</dl>
		<p class="a-tao-deep-door__seen">
			<?php
			if ( 'page' === $side ) {
				$pages = array();
				foreach ( array_keys( $data['where'] ) as $label ) {
					$pages[] = a_tao_deep_page_name( array( 'label' => $label ) );
				}
				printf(
					/* translators: %s: names of pages, e.g. "Home, Latest post". */
					esc_html__( 'Seen in: %s', 'a-tao-deep' ),
					esc_html( implode( ', ', $pages ) )
				);
				if ( ! empty( $data['samples'] ) ) {
					echo '<br />';
					foreach ( $data['samples'] as $sample ) {
						echo '<code class="a-tao-deep-sample">' . esc_html( $sample ) . '</code> ';
					}
				}
			} else {
				printf(
					/* translators: 1: who called, e.g. "WordPress, Akismet"; 2: how many times; 3: time ago, e.g. "2 hours". */
					esc_html( _n( 'Who knocks: %1$s · %2$s time · last %3$s ago', 'Who knocks: %1$s · %2$s times · last %3$s ago', (int) $data['count'], 'a-tao-deep' ) ),
					esc_html( implode( ', ', array_map( 'a_tao_deep_caller_name', $data['callers'] ) ) ),
					esc_html( number_format_i18n( (int) $data['count'] ) ),
					esc_html( human_time_diff( (int) $data['last'] ) )
				);
			}
			?>
		</p>
	</li>
	<?php
}

/**
 * The page: Tools › Open doors.
 */
function a_tao_deep_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$look  = get_option( 'a_tao_deep_look', array() );
	$calls = get_option( 'a_tao_deep_calls', array() );
	$calls = is_array( $calls ) ? $calls : array();
	uasort(
		$calls,
		static function ( $a, $b ) {
			return $b['last'] - $a['last'];
		}
	);
	$line = a_tao_deep_line_of_the_day();

	$done = (string) get_transient( 'a_tao_deep_said_' . get_current_user_id() );
	if ( '' !== $done ) {
		delete_transient( 'a_tao_deep_said_' . get_current_user_id() );
	}
	?>
	<div class="wrap a-tao-deep">
		<header class="a-tao-deep-header">
			<?php a_tao_deep_enso(); ?>
			<div>
				<h1><?php esc_html_e( 'Open doors', 'a-tao-deep' ); ?></h1>
				<p class="a-tao-deep-line">
					<?php echo esc_html( $line['text'] ); ?>
					<span class="a-tao-deep-line__source">
						<?php
						/* translators: %d: chapter of the Tao Te Ching. */
						echo esc_html( sprintf( __( 'Tao Te Ching, %d', 'a-tao-deep' ), $line['chapter'] ) );
						?>
					</span>
				</p>
			</div>
		</header>
		<hr class="wp-header-end" />

		<?php if ( 'looked' === $done ) : ?>
			<div class="notice notice-success is-dismissible" role="status"><p><?php esc_html_e( 'I have looked. Here is what I saw.', 'a-tao-deep' ); ?></p></div>
		<?php elseif ( 'looked-not-own' === $done ) : ?>
			<div class="notice notice-warning is-dismissible" role="status"><p><?php esc_html_e( 'I have looked, but the other page you gave is not on this site, so I left it out.', 'a-tao-deep' ); ?></p></div>
		<?php elseif ( 'forgot' === $done ) : ?>
			<div class="notice notice-success is-dismissible" role="status"><p><?php esc_html_e( 'The watch behind the scenes begins again from now.', 'a-tao-deep' ); ?></p></div>
		<?php endif; ?>

		<p class="a-tao-deep-lead"><?php esc_html_e( 'Here you can see who your site talks to, outside your own garden.', 'a-tao-deep' ); ?></p>
		<p class="a-tao-deep-intro"><?php esc_html_e( 'Every page of your site can open doors to other houses: letters from a font service, a video, a call to a server far away. Each door lets a little of your visitors out. Here you can see them, calmly, one by one.', 'a-tao-deep' ); ?></p>

		<section class="a-tao-deep-section" aria-labelledby="a-tao-deep-in-the-page">
			<h2 id="a-tao-deep-in-the-page"><?php esc_html_e( 'In the page', 'a-tao-deep' ); ?></h2>
			<p class="a-tao-deep-sub"><?php esc_html_e( 'What your visitors’ browsers fetch from elsewhere. I look at your pages from inside your site, as a visitor who is not logged in sees them.', 'a-tao-deep' ); ?></p>

			<form class="a-tao-deep-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="a_tao_deep_look" />
				<?php wp_nonce_field( 'a_tao_deep_look' ); ?>
				<label for="a-tao-deep-extra"><?php esc_html_e( 'Also look at (optional)', 'a-tao-deep' ); ?></label>
				<input type="text" id="a-tao-deep-extra" name="a_tao_deep_extra" class="regular-text" placeholder="/contact/" aria-describedby="a-tao-deep-extra-help" />
				<?php submit_button( __( 'Look now', 'a-tao-deep' ), 'primary', 'submit', false ); ?>
				<p id="a-tao-deep-extra-help" class="description">
					<?php esc_html_e( 'I always look at the home page and the latest post. You can add one more page of this site: write the part of its address after the name of your site, such as /about/ or /contact/, or paste the full address.', 'a-tao-deep' ); ?>
					<br />
					<?php esc_html_e( 'The pages most likely to open doors are those with a video, a map, a contact form or comments.', 'a-tao-deep' ); ?>
				</p>
			</form>

			<?php if ( empty( $look['time'] ) ) : ?>
				<p class="a-tao-deep-quiet"><?php esc_html_e( 'I haven’t looked yet. When you are ready, press “Look now”.', 'a-tao-deep' ); ?></p>
			<?php else : ?>
				<p class="a-tao-deep-meta">
					<?php
					printf(
						/* translators: 1: time ago, e.g. "5 minutes"; 2: names of pages. */
						esc_html__( 'Last look: %1$s ago, at %2$s.', 'a-tao-deep' ),
						esc_html( human_time_diff( (int) $look['time'] ) ),
						esc_html( implode( ', ', array_map( 'a_tao_deep_page_name', $look['pages'] ) ) )
					);
					?>
				</p>
				<?php foreach ( $look['pages'] as $page ) : ?>
					<?php if ( ! empty( $page['error'] ) ) : ?>
						<div class="notice notice-warning inline"><p>
							<?php
							printf(
								/* translators: 1: name of a page; 2: the reason. */
								esc_html__( 'I couldn’t look at %1$s: %2$s Site Health may tell you more about the site reaching itself.', 'a-tao-deep' ),
								esc_html( a_tao_deep_page_name( $page ) ),
								esc_html( $page['error'] )
							);
							?>
						</p></div>
					<?php endif; ?>
				<?php endforeach; ?>

				<?php if ( empty( $look['doors'] ) ) : ?>
					<p class="a-tao-deep-quiet"><?php esc_html_e( 'No doors open in the page. Everything your visitors receive comes from your own garden.', 'a-tao-deep' ); ?></p>
				<?php else : ?>
					<p class="a-tao-deep-count">
						<?php
						$open = count( $look['doors'] );
						/* translators: %s: number of doors. */
						echo esc_html( sprintf( _n( '%s door open', '%s doors open', $open, 'a-tao-deep' ), number_format_i18n( $open ) ) );
						?>
					</p>
					<ul class="a-tao-deep-doors">
						<?php
						foreach ( $look['doors'] as $host => $data ) {
							a_tao_deep_door( $host, $data, 'page' );
						}
						?>
					</ul>
				<?php endif; ?>
			<?php endif; ?>
		</section>

		<section class="a-tao-deep-section" id="a-tao-deep-behind" aria-labelledby="a-tao-deep-behind-title">
			<h2 id="a-tao-deep-behind-title"><?php esc_html_e( 'Behind the scenes', 'a-tao-deep' ); ?></h2>
			<p class="a-tao-deep-sub"><?php esc_html_e( 'Whom your site calls on its own, without any visitor: updates, spam checks, licences, services.', 'a-tao-deep' ); ?></p>
			<p class="a-tao-deep-meta">
				<?php
				printf(
					/* translators: %s: a date. */
					esc_html__( 'Keeping watch since %s.', 'a-tao-deep' ),
					esc_html( wp_date( get_option( 'date_format' ), a_tao_deep_since() ) )
				);
				?>
			</p>

			<?php if ( empty( $calls ) ) : ?>
				<p class="a-tao-deep-quiet"><?php esc_html_e( 'No calls to the outside yet. I keep watch quietly: come back in a day or two.', 'a-tao-deep' ); ?></p>
			<?php else : ?>
				<p class="a-tao-deep-count">
					<?php
					$called = count( $calls );
					/* translators: %s: number of addresses. */
					echo esc_html( sprintf( _n( '%s address called', '%s addresses called', $called, 'a-tao-deep' ), number_format_i18n( $called ) ) );
					?>
				</p>
				<ul class="a-tao-deep-doors">
					<?php
					foreach ( $calls as $host => $data ) {
						a_tao_deep_door( $host, $data, 'server' );
					}
					?>
				</ul>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="a_tao_deep_forget" />
					<?php wp_nonce_field( 'a_tao_deep_forget' ); ?>
					<?php submit_button( __( 'Begin again', 'a-tao-deep' ), 'secondary small', 'submit', false ); ?>
				</form>
			<?php endif; ?>
		</section>

		<p class="a-tao-deep-promise"><?php esc_html_e( 'A Tao Deep only looks and tells. It blocks nothing, sends nothing anywhere, and keeps only the names of the houses, never what passes through the doors.', 'a-tao-deep' ); ?></p>
	</div>
	<?php
}

/**
 * Adds Today's depth to the Dashboard.
 */
function a_tao_deep_dashboard() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_add_dashboard_widget( 'a_tao_deep_today', __( 'Today’s depth', 'a-tao-deep' ), 'a_tao_deep_today' );
}
add_action( 'wp_dashboard_setup', 'a_tao_deep_dashboard' );

/**
 * Today's depth: the line of the day and a quiet count of the doors.
 */
function a_tao_deep_today() {
	$line  = a_tao_deep_line_of_the_day();
	$look  = get_option( 'a_tao_deep_look', array() );
	$calls = get_option( 'a_tao_deep_calls', array() );
	$link  = admin_url( 'tools.php?page=a-tao-deep' );
	?>
	<div class="a-tao-deep-today" data-color="<?php echo esc_attr( (string) ( (int) wp_date( 'N' ) - 1 ) ); ?>">
		<?php a_tao_deep_enso(); ?>
		<p class="a-tao-deep-line">
			<?php echo esc_html( $line['text'] ); ?>
			<span class="a-tao-deep-line__source">
				<?php
				/* translators: %d: chapter of the Tao Te Ching. */
				echo esc_html( sprintf( __( 'Tao Te Ching, %d', 'a-tao-deep' ), $line['chapter'] ) );
				?>
			</span>
		</p>
		<?php if ( empty( $look['time'] ) ) : ?>
			<p class="a-tao-deep-today__count"><?php esc_html_e( 'I haven’t looked at your pages yet.', 'a-tao-deep' ); ?></p>
			<p><a href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'Look now ›', 'a-tao-deep' ); ?></a></p>
		<?php else : ?>
			<p class="a-tao-deep-today__count">
				<?php
				$open   = empty( $look['doors'] ) ? 0 : count( $look['doors'] );
				$called = is_array( $calls ) ? count( $calls ) : 0;
				/* translators: %s: number of doors. */
				echo esc_html( sprintf( _n( 'In the page: %s door open', 'In the page: %s doors open', $open, 'a-tao-deep' ), number_format_i18n( $open ) ) );
				echo '<br />';
				/* translators: %s: number of addresses. */
				echo esc_html( sprintf( _n( 'Behind the scenes: %s address called', 'Behind the scenes: %s addresses called', $called, 'a-tao-deep' ), number_format_i18n( $called ) ) );
				?>
			</p>
			<p><a href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'See the doors ›', 'a-tao-deep' ); ?></a></p>
		<?php endif; ?>
	</div>
	<?php
}
