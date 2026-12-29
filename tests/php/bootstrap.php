<?php
/**
 * Minimal WordPress compatibility layer for pure theme unit tests.
 *
 * @package TwentyTwentyFiveChild
 */

define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );
define( 'WEEK_IN_SECONDS', 604800 );
define( 'YEAR_IN_SECONDS', 31536000 );
define( 'COOKIEPATH', '/' );
define( 'COOKIE_DOMAIN', '' );

$GLOBALS['child_test_options']    = array();
$GLOBALS['child_test_transients'] = array();
$GLOBALS['child_test_scheduled']  = array();
$GLOBALS['child_test_posts']      = array();
$GLOBALS['child_test_post_meta']  = array();
$GLOBALS['child_test_post_status'] = array();
$GLOBALS['child_test_is_feed']    = false;
$GLOBALS['child_test_post_id']    = 0;
$GLOBALS['child_test_permalink']  = '';
$GLOBALS['child_test_response']   = array(
	'response' => array( 'code' => 200 ),
	'headers'  => array(),
	'body'     => '{}',
);

if ( ! class_exists( 'Child_Test_WPDB' ) ) {
	class Child_Test_WPDB {
		public string $prefix = 'wp_';
		public string $last_error = '';
		public array $likes = array();
		public array $locks = array();

		public function prepare( string $query, ...$args ): string {
			foreach ( $args as $arg ) {
				$replacement = is_int( $arg ) ? (string) $arg : "'" . addslashes( (string) $arg ) . "'";
				$query       = preg_replace( '/%[dis]/', $replacement, $query, 1 ) ?? $query;
			}

			return $query;
		}

		public function get_var( string $query ) {
			if ( preg_match( "/GET_LOCK\\(\\s*'([^']+)'/", $query, $matches ) ) {
				if ( isset( $this->locks[ $matches[1] ] ) ) {
					return '0';
				}

				$this->locks[ $matches[1] ] = true;
				return '1';
			}

			if ( preg_match( "/RELEASE_LOCK\\(\\s*'([^']+)'/", $query, $matches ) ) {
				unset( $this->locks[ $matches[1] ] );
				return '1';
			}

			if ( str_contains( $query, 'COUNT(*)' ) && preg_match( '/post_id = (\d+)/', $query, $matches ) ) {
				$post_id = (int) $matches[1];
				return count( array_filter( $this->likes, static fn( array $like ): bool => $like['post_id'] === $post_id ) );
			}

			if (
				str_contains( $query, 'SELECT 1' )
				&& preg_match( "/post_id = (\d+) AND visitor_hash = '([^']+)'/", $query, $matches )
			) {
				foreach ( $this->likes as $like ) {
					if ( $like['post_id'] === (int) $matches[1] && $like['visitor_hash'] === $matches[2] ) {
						return '1';
					}
				}
			}

			return null;
		}

		public function insert( string $table, array $data ): int|false {
			foreach ( $this->likes as $like ) {
				if ( $like === $data ) {
					return false;
				}
			}

			$this->likes[] = $data;
			return 1;
		}

		public function delete( string $table, array $data ): int|false {
			foreach ( $this->likes as $index => $like ) {
				if ( $like === $data ) {
					unset( $this->likes[ $index ] );
					$this->likes = array_values( $this->likes );
					return 1;
				}
			}

			return 0;
		}
	}
}

$GLOBALS['wpdb'] = new Child_Test_WPDB();

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public function __construct(
			public string $code = '',
			public string $message = '',
			public mixed $data = null
		) {
		}

		public function get_error_code(): string {
			return $this->code;
		}

		public function get_error_data(): mixed {
			return $this->data;
		}
	}
}

if ( ! class_exists( 'WP_Post' ) ) {
	class WP_Post {
		public int $ID = 0;
		public string $post_type = 'post';
		public string $post_status = 'draft';
		public string $post_title = '';
		public string $post_content = '';
		public string $post_excerpt = '';
		public string $post_password = '';
		public string $post_date = '2026-01-01 00:00:00';
		public string $post_date_gmt = '2026-01-01 00:00:00';
		public int $post_author = 1;

		/**
		 * @param array<string, mixed> $properties Post properties.
		 */
		public function __construct( array $properties = array() ) {
			foreach ( $properties as $key => $value ) {
				if ( property_exists( $this, $key ) ) {
					$this->{$key} = $value;
				}
			}
		}
	}
}

if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {
		/**
		 * @param array<string, mixed> $params Request parameters.
		 */
		public function __construct( private array $params = array() ) {
		}

		public function get_param( string $key ) {
			return $this->params[ $key ] ?? null;
		}

		public function set_param( string $key, $value ): void {
			$this->params[ $key ] = $value;
		}
	}
}

if ( ! function_exists( '__' ) ) {
	function __( string $text ): string {
		return $text;
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $value ): string {
		return (string) json_encode( $value );
	}
}

if ( ! function_exists( 'get_option' ) ) {
	function get_option( string $key, $default = false ) {
		return $GLOBALS['child_test_options'][ $key ] ?? $default;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	function update_option( string $key, $value, bool $autoload = true ): bool {
		$GLOBALS['child_test_options'][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'add_option' ) ) {
	function add_option( string $key, $value ): bool {
		if ( array_key_exists( $key, $GLOBALS['child_test_options'] ) ) {
			return false;
		}

		$GLOBALS['child_test_options'][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( string $key ): bool {
		unset( $GLOBALS['child_test_options'][ $key ] );
		return true;
	}
}

if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( string $key ) {
		return $GLOBALS['child_test_transients'][ $key ] ?? false;
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( string $key, $value ): bool {
		$GLOBALS['child_test_transients'][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( string $key ): bool {
		unset( $GLOBALS['child_test_transients'][ $key ] );
		return true;
	}
}

if ( ! function_exists( 'wp_safe_remote_get' ) ) {
	function wp_safe_remote_get() {
		return $GLOBALS['child_test_response'];
	}
}

if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) {
	function wp_remote_retrieve_response_code( array $response ): int {
		return (int) ( $response['response']['code'] ?? 0 );
	}
}

if ( ! function_exists( 'wp_remote_retrieve_body' ) ) {
	function wp_remote_retrieve_body( array $response ): string {
		return (string) ( $response['body'] ?? '' );
	}
}

if ( ! function_exists( 'wp_remote_retrieve_header' ) ) {
	function wp_remote_retrieve_header( array $response, string $header ): string {
		return (string) ( $response['headers'][ $header ] ?? '' );
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $value ): bool {
		return $value instanceof WP_Error;
	}
}

if ( ! function_exists( 'remove_accents' ) ) {
	function remove_accents( string $value ): string {
		return $value;
	}
}

if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( string $value, array $protocols = array() ): string {
		return filter_var( $value, FILTER_VALIDATE_URL ) ? $value : '';
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( string $value ): string {
		return esc_url_raw( $value );
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( string $value ): string {
		return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( string $value ): string {
		return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( string $value ): string {
		return strip_tags( $value );
	}
}

if ( ! function_exists( 'is_feed' ) ) {
	function is_feed(): bool {
		return (bool) $GLOBALS['child_test_is_feed'];
	}
}

if ( ! function_exists( 'get_the_ID' ) ) {
	function get_the_ID(): int {
		return (int) $GLOBALS['child_test_post_id'];
	}
}

if ( ! function_exists( 'get_permalink' ) ) {
	function get_permalink( $post = 0 ): string {
		if ( $post instanceof WP_Post ) {
			return 'https://example.com/notes/' . $post->ID;
		}

		if ( is_numeric( $post ) && isset( $GLOBALS['child_test_posts'][ (int) $post ] ) ) {
			return 'https://example.com/notes/' . (int) $post;
		}

		return (string) $GLOBALS['child_test_permalink'];
	}
}

if ( ! function_exists( 'get_the_date' ) ) {
	function get_the_date( string $format = '', $post = null ): string {
		$post = get_post( $post );
		if ( ! $post instanceof WP_Post ) {
			return '';
		}

		return gmdate( '' !== $format ? $format : 'F j, Y', strtotime( $post->post_date ) );
	}
}

if ( ! function_exists( 'get_post_time' ) ) {
	function get_post_time( string $format = 'U', bool $gmt = false, $post = null ) {
		unset( $gmt );
		$post = get_post( $post );
		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		return gmdate( $format, strtotime( $post->post_date ) );
	}
}

if ( ! function_exists( 'setup_postdata' ) ) {
	function setup_postdata( $post ): bool {
		return $post instanceof WP_Post;
	}
}

if ( ! function_exists( 'wp_reset_postdata' ) ) {
	function wp_reset_postdata(): void {
	}
}

if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( string $url, int $component = -1 ) {
		return parse_url( $url, $component );
	}
}

if ( ! function_exists( 'wp_html_excerpt' ) ) {
	function wp_html_excerpt( string $text, int $count, string $more = '' ): string {
		return strlen( $text ) > $count ? substr( $text, 0, $count ) . $more : $text;
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( string $value ): string {
		return preg_replace( '/[^a-z0-9_\\-]/', '', strtolower( $value ) ) ?? '';
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( string $value ): string {
		return trim( strip_tags( $value ) );
	}
}

if ( ! function_exists( 'absint' ) ) {
	function absint( $value ): int {
		return abs( (int) $value );
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action(): void {
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter(): void {
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( string $hook, $value ) {
		unset( $hook );
		return $value;
	}
}

if ( ! function_exists( 'rest_sanitize_boolean' ) ) {
	function rest_sanitize_boolean( $value ): bool {
		return filter_var( $value, FILTER_VALIDATE_BOOLEAN );
	}
}

if ( ! function_exists( 'get_post' ) ) {
	function get_post( $post_id ) {
		if ( $post_id instanceof WP_Post ) {
			return $post_id;
		}

		return $GLOBALS['child_test_posts'][ (int) $post_id ] ?? null;
	}
}

if ( ! function_exists( 'get_post_type' ) ) {
	function get_post_type( $post_id ): string|false {
		$post = get_post( $post_id );
		return $post instanceof WP_Post ? $post->post_type : false;
	}
}

if ( ! function_exists( 'post_password_required' ) ) {
	function post_password_required( $post = null ): bool {
		$post = get_post( $post );
		return $post instanceof WP_Post && '' !== $post->post_password;
	}
}

if ( ! function_exists( 'get_the_content' ) ) {
	function get_the_content( $more_link_text = null, bool $strip_teaser = false, $post = null ): string {
		unset( $more_link_text, $strip_teaser );
		$post = get_post( $post );
		if ( ! $post instanceof WP_Post ) {
			return '';
		}

		return post_password_required( $post ) ? 'Password required.' : $post->post_content;
	}
}

if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( int $post_id, string $key = '', bool $single = false ) {
		if ( '' === $key ) {
			return $GLOBALS['child_test_post_meta'][ $post_id ] ?? array();
		}

		if ( ! array_key_exists( $key, $GLOBALS['child_test_post_meta'][ $post_id ] ?? array() ) ) {
			return $single ? '' : array();
		}

		$value = $GLOBALS['child_test_post_meta'][ $post_id ][ $key ];
		return $single ? $value : array( $value );
	}
}

if ( ! function_exists( 'metadata_exists' ) ) {
	function metadata_exists( string $meta_type, int $post_id, string $key ): bool {
		unset( $meta_type );
		return array_key_exists( $key, $GLOBALS['child_test_post_meta'][ $post_id ] ?? array() );
	}
}

if ( ! function_exists( 'update_post_meta' ) ) {
	function update_post_meta( int $post_id, string $key, $value ): bool {
		$GLOBALS['child_test_post_meta'][ $post_id ][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'add_post_meta' ) ) {
	function add_post_meta( int $post_id, string $key, $value, bool $unique = false ): bool {
		if ( $unique && metadata_exists( 'post', $post_id, $key ) ) {
			return false;
		}

		$GLOBALS['child_test_post_meta'][ $post_id ][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_post_meta' ) ) {
	function delete_post_meta( int $post_id, string $key ): bool {
		unset( $GLOBALS['child_test_post_meta'][ $post_id ][ $key ] );
		return true;
	}
}

if ( ! function_exists( 'get_posts' ) ) {
	function get_posts( array $args = array() ): array {
		$posts = array_filter(
			$GLOBALS['child_test_posts'],
			static function ( WP_Post $post ) use ( $args ): bool {
				if ( isset( $args['post_type'] ) && $post->post_type !== $args['post_type'] ) {
					return false;
				}

				$statuses = (array) ( $args['post_status'] ?? array( 'publish' ) );
				if ( ! in_array( $post->post_status, $statuses, true ) ) {
					return false;
				}

				if ( in_array( $post->ID, (array) ( $args['post__not_in'] ?? array() ), true ) ) {
					return false;
				}

				if ( isset( $args['meta_key'] ) ) {
					$value = get_post_meta( $post->ID, (string) $args['meta_key'], true );
					if ( (string) $value !== (string) ( $args['meta_value'] ?? '' ) ) {
						return false;
					}
				}

				return true;
			}
		);

		usort(
			$posts,
			static fn( WP_Post $left, WP_Post $right ): int => [ $left->post_date, $left->ID ] <=> [ $right->post_date, $right->ID ]
		);

		$posts = array_slice( $posts, 0, (int) ( $args['posts_per_page'] ?? count( $posts ) ) );
		return 'ids' === ( $args['fields'] ?? '' )
			? array_map( static fn( WP_Post $post ): int => $post->ID, $posts )
			: array_values( $posts );
	}
}

if ( ! function_exists( 'wp_next_scheduled' ) ) {
	function wp_next_scheduled( string $hook, array $args = array() ) {
		$key = $hook . ':' . serialize( $args );
		return $GLOBALS['child_test_scheduled'][ $key ] ?? false;
	}
}

if ( ! function_exists( 'wp_schedule_single_event' ) ) {
	function wp_schedule_single_event( int $timestamp, string $hook, array $args = array() ): bool {
		$key                                      = $hook . ':' . serialize( $args );
		$GLOBALS['child_test_scheduled'][ $key ] = $timestamp;
		return true;
	}
}

if ( ! function_exists( 'wp_generate_uuid4' ) ) {
	function wp_generate_uuid4(): string {
		return '11111111-1111-4111-8111-111111111111';
	}
}

if ( ! function_exists( 'wp_salt' ) ) {
	function wp_salt(): string {
		return 'test-salt';
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( string $value ): string {
		return stripslashes( $value );
	}
}

if ( ! function_exists( 'is_ssl' ) ) {
	function is_ssl(): bool {
		return false;
	}
}

if ( ! function_exists( 'get_post_status' ) ) {
	function get_post_status( int $post_id ): string|false {
		$post = get_post( $post_id );
		if ( $post instanceof WP_Post ) {
			return $post->post_status;
		}

		return $GLOBALS['child_test_post_status'][ $post_id ] ?? false;
	}
}

$GLOBALS['child_test_theme_mods'] = array();

if ( ! function_exists( 'get_theme_mod' ) ) {
	function get_theme_mod( string $name, $default = false ) {
		return $GLOBALS['child_test_theme_mods'][ $name ] ?? $default;
	}
}

if ( ! function_exists( 'remove_theme_mod' ) ) {
	function remove_theme_mod( string $name ): void {
		unset( $GLOBALS['child_test_theme_mods'][ $name ] );
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( string $text ): string {
		return $text;
	}
}

if ( ! function_exists( 'get_block_wrapper_attributes' ) ) {
	function get_block_wrapper_attributes( array $extra = array() ): string {
		$html = 'class="wp-block-child-test"';
		foreach ( $extra as $name => $value ) {
			$html .= sprintf( ' %s="%s"', $name, esc_attr( (string) $value ) );
		}

		return $html;
	}
}

require_once dirname( __DIR__, 2 ) . '/inc/internet-time.php';
require_once dirname( __DIR__, 2 ) . '/inc/notes.php';
require_once dirname( __DIR__, 2 ) . '/inc/note-threads.php';
require_once dirname( __DIR__, 2 ) . '/inc/videogame-cover.php';
require_once dirname( __DIR__, 2 ) . '/inc/media-cover-grid-dedupe.php';
require_once dirname( __DIR__, 2 ) . '/inc/media-cover-grid-normalizers.php';
require_once dirname( __DIR__, 2 ) . '/inc/post-likes.php';
require_once dirname( __DIR__, 2 ) . '/inc/rss-block-fallbacks.php';
require_once dirname( __DIR__, 2 ) . '/inc/provider-http.php';
require_once dirname( __DIR__, 2 ) . '/inc/pixelfed-feed.php';
require_once dirname( __DIR__, 2 ) . '/inc/visual-link-preview-async.php';
require_once dirname( __DIR__, 2 ) . '/inc/head-footer-injections.php';
require_once dirname( __DIR__, 2 ) . '/inc/dark-mode.php';
