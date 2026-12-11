<?php
/**
 * Plugin Name: SEO Head Core
 * Description: Head-Cleanup, Inhaltsverzeichnis, Lesezeit, ähnliche Artikel, Datum, IndexNow und ein paar Wartungs-Endpunkte für seo-head.de.
 * Version: 1.6.2
 * Plugin URI: https://github.com/stephde123/seo-head-core
 * License: GPL-2.0-or-later
 * Author: Stephan Depta
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Text Domain: seo-head-core
 */

defined( 'ABSPATH' ) || exit;

define( 'SHC_VERSION', '1.6.2' );

add_action( 'init', function () {
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
	remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head', 10 );
} );
add_filter( 'the_generator', '__return_empty_string' );

add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
} );

add_action( 'pre_ping', function ( &$links ) {
	$home = home_url();
	foreach ( $links as $i => $link ) {
		if ( 0 === strpos( $link, $home ) ) {
			unset( $links[ $i ] );
		}
	}
} );

add_filter( 'fallback_intermediate_image_sizes', '__return_empty_array' );

add_filter( 'wpseo_debug_markers', '__return_false' );

add_filter( 'wp_calculate_image_sizes', function ( $sizes, $size ) {
	if ( is_admin() || ! is_singular() ) {
		return $sizes;
	}
	$width = is_array( $size ) ? (int) $size[0] : 0;
	if ( $width >= 720 ) {
		return '(max-width: 768px) calc(100vw - 32px), 720px';
	}
	return $sizes;
}, 10, 2 );

function shc_reading_time( $post = null ) {
	$post  = get_post( $post );
	if ( ! $post ) {
		return 0;
	}
	$words = str_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 0, 'äöüÄÖÜß' );
	return max( 1, (int) round( $words / 220 ) );
}
add_shortcode( 'sh_reading_time', function () {
	return esc_html( shc_reading_time() . ' Min. Lesezeit' );
} );

function shc_slug( $text, &$used ) {
	$slug = sanitize_title( remove_accents( wp_strip_all_tags( $text ) ) );
	$slug = $slug ? $slug : 'abschnitt';
	$base = $slug;
	$n    = 2;
	while ( isset( $used[ $slug ] ) ) {
		$slug = $base . '-' . $n++;
	}
	$used[ $slug ] = true;
	return $slug;
}

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$used  = array();
	$items = array();
	$content = preg_replace_callback(
		'#<h2([^>]*)>(.*?)</h2>#is',
		function ( $m ) use ( &$used, &$items ) {
			$attrs = $m[1];
			if ( preg_match( '#\sid=["\']([^"\']+)["\']#', $attrs, $idm ) ) {
				$id = $idm[1];
				$used[ $id ] = true;
			} else {
				$id    = shc_slug( $m[2], $used );
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}
			$items[] = array( $id, wp_strip_all_tags( $m[2] ) );
			return '<h2' . $attrs . '>' . $m[2] . '</h2>';
		},
		$content
	);
	if ( count( $items ) < 3 || false !== strpos( $content, 'class="sh-toc' ) ) {
		return $content;
	}
	$toc = '<nav class="sh-toc" aria-label="Inhaltsverzeichnis"><p class="sh-toc__title">Inhalt</p><ol>';
	foreach ( $items as $it ) {
		$toc .= '<li><a href="#' . esc_attr( $it[0] ) . '">' . esc_html( $it[1] ) . '</a></li>';
	}
	$toc .= '</ol></nav>';
	$pos = stripos( $content, '<h2' );
	return substr( $content, 0, $pos ) . $toc . substr( $content, $pos );
}, 20 );

add_shortcode( 'sh_related', function ( $atts ) {
	$atts = shortcode_atts( array( 'count' => 3 ), $atts );
	$post = get_post();
	if ( ! $post ) {
		return '';
	}
	$cats = wp_get_post_categories( $post->ID );
	$args = array(
		'post_type'           => 'post',
		'posts_per_page'      => (int) $atts['count'],
		'post__not_in'        => array( $post->ID ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'category__in'        => $cats,
		'orderby'             => 'modified',
	);
	$q = new WP_Query( $args );
	if ( $q->post_count < (int) $atts['count'] ) {
		unset( $args['category__in'] );
		$args['orderby'] = 'date';
		$q = new WP_Query( $args );
	}
	if ( ! $q->have_posts() ) {
		return '';
	}
	$out = '<ul class="sh-related">';
	foreach ( $q->posts as $p ) {
		$cat  = get_the_category( $p->ID );
		$out .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">'
			. '<span class="sh-related__meta">' . esc_html( $cat ? $cat[0]->name : 'Artikel' ) . ' · ' . esc_html( shc_reading_time( $p ) ) . ' Min.</span>'
			. '<span class="sh-related__title">' . esc_html( get_the_title( $p ) ) . '</span></a></li>';
	}
	return $out . '</ul>';
} );

add_action( 'wp_head', function () {
	echo '<style id="shc-ads">ins.adsbygoogle{display:block;min-height:280px}@media(min-width:782px){ins.adsbygoogle{min-height:250px}}.sh-ad-label{font:13px/1.4 system-ui,sans-serif;color:#5a6b80;margin:0 0 6px}</style>' . "\n";
}, 5 );

add_action( 'init', function () {
	$keys = array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_focuskw', '_yoast_wpseo_meta-robots-noindex', '_yoast_wpseo_canonical' );
	foreach ( array( 'post', 'page' ) as $type ) {
		foreach ( $keys as $key ) {
			register_post_meta( $type, $key, array(
				'type'          => 'string',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
			) );
		}
	}
} );

function shc_date_html( $post ) {
	if ( ! $post ) {
		return '';
	}
	$pub = get_post_time( 'U', true, $post );
	$mod = get_post_modified_time( 'U', true, $post );
	if ( $mod - $pub > DAY_IN_SECONDS ) {
		return '<time datetime="' . esc_attr( get_post_modified_time( 'c', true, $post ) ) . '">Aktualisiert am ' . esc_html( get_post_modified_time( 'd.m.Y', false, $post ) ) . '</time>';
	}
	return '<time datetime="' . esc_attr( get_post_time( 'c', true, $post ) ) . '">' . esc_html( get_post_time( 'd.m.Y', false, $post ) ) . '</time>';
}
add_shortcode( 'sh_date', function () {
	return shc_date_html( get_post() );
} );
add_filter( 'render_block_core/post-date', function ( $content, $block, $instance ) {
	if ( empty( $block['attrs']['className'] ) || false === strpos( $block['attrs']['className'], 'sh-date' ) ) {
		return $content;
	}
	$id   = isset( $instance->context['postId'] ) ? $instance->context['postId'] : get_the_ID();
	$post = get_post( $id );
	return $post ? '<div class="wp-block-post-date sh-meta">' . shc_date_html( $post ) . '</div>' : $content;
}, 10, 3 );

function shc_indexnow_key() {
	return (string) get_option( 'shc_indexnow_key', '' );
}

function shc_indexnow( $urls ) {
	$urls = array_values( array_unique( array_filter( (array) $urls ) ) );
	if ( ! $urls || ! shc_indexnow_key() || wp_get_environment_type() !== 'production' ) {
		return;
	}
	wp_remote_post( 'https://api.indexnow.org/indexnow', array(
		'timeout'  => 5,
		'blocking' => false,
		'headers'  => array( 'Content-Type' => 'application/json; charset=utf-8' ),
		'body'     => wp_json_encode( array(
			'host'        => wp_parse_url( home_url(), PHP_URL_HOST ),
			'key'         => shc_indexnow_key(),
			'keyLocation' => home_url( '/' . shc_indexnow_key() . '.txt' ),
			'urlList'     => $urls,
		) ),
	) );
}
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		return;
	}
	if ( 'publish' === $new ) {
		shc_indexnow( array( get_permalink( $post ), home_url( '/' ) ) );
	} elseif ( 'publish' === $old ) {
		shc_indexnow( array( get_permalink( $post ) ) );
	}
}, 10, 3 );

add_action( 'rest_api_init', function () {
	$admin = function () {
		return current_user_can( 'manage_options' );
	};

	register_rest_route( 'seohead/v1', '/flyingpress/config', array(
		'methods'             => 'POST',
		'permission_callback' => $admin,
		'callback'            => function ( WP_REST_Request $r ) {
			if ( ! class_exists( '\FlyingPress\Config' ) ) {
				return new WP_Error( 'shc_no_fp', 'FlyingPress nicht aktiv', array( 'status' => 500 ) );
			}
			$new = $r->get_json_params();
			if ( ! empty( $new ) ) {
				\FlyingPress\Config::update_config( $new );
			}
			$cfg = \FlyingPress\Config::$config;
			unset( $cfg['license_key'], $cfg['flying_cdn_api_key'], $cfg['cf_api_key'] );
			return $cfg;
		},
	) );

	register_rest_route( 'seohead/v1', '/flyingpress/(?P<action>[a-z-]+)', array(
		'methods'             => 'POST',
		'permission_callback' => $admin,
		'callback'            => function ( WP_REST_Request $r ) {
			$map = array(
				'optimize-images'   => array( '\FlyingPress\ImageOptimizer', 'optimize_images' ),
				'image-status'      => array( '\FlyingPress\ImageOptimizer', 'get_status' ),
				'purge-everything'  => array( '\FlyingPress\Purge', 'purge_everything' ),
				'preload'           => array( '\FlyingPress\Preload', 'preload_cache' ),
				'clean-database'    => array( '\FlyingPress\Database', 'clean' ),
			);
			$a = $r['action'];
			if ( ! isset( $map[ $a ] ) || ! is_callable( $map[ $a ] ) ) {
				return new WP_Error( 'shc_bad_action', 'Unbekannte oder nicht verfügbare Aktion', array( 'status' => 400 ) );
			}
			return rest_ensure_response( call_user_func( $map[ $a ] ) );
		},
	) );

	register_rest_route( 'seohead/v1', '/theme', array(
		'methods'             => 'POST',
		'permission_callback' => function () {
			return current_user_can( 'switch_themes' );
		},
		'callback'            => function ( WP_REST_Request $r ) {
			$slug  = sanitize_key( $r->get_param( 'stylesheet' ) );
			$theme = wp_get_theme( $slug );
			if ( ! $theme->exists() ) {
				return new WP_Error( 'shc_no_theme', 'Theme nicht gefunden', array( 'status' => 404 ) );
			}
			switch_theme( $slug );
			return array( 'active' => get_stylesheet() );
		},
	) );

	register_rest_route( 'seohead/v1', '/option/(?P<name>[A-Za-z0-9_\-]+)', array(
		'methods'             => array( 'GET', 'POST' ),
		'permission_callback' => $admin,
		'callback'            => function ( WP_REST_Request $r ) {
			$name = $r['name'];
			if ( 'POST' === $r->get_method() ) {
				update_option( $name, $r->get_json_params()['value'] ?? null );
			}
			return array( 'name' => $name, 'value' => get_option( $name ) );
		},
	) );
} );

require_once __DIR__ . '/includes/ki-check.php';
require_once __DIR__ . '/includes/schema.php';
require_once __DIR__ . '/includes/bildcheck.php';

add_filter( 'wpseo_schema_person', function ( $data ) {
	$same = get_option( 'shc_person_sameas' );
	if ( is_array( $same ) && $same ) {
		$data['sameAs'] = array_values( array_unique( array_merge( (array) ( $data['sameAs'] ?? array() ), $same ) ) );
	}
	$job = get_option( 'shc_person_job' );
	if ( $job ) {
		$data['jobTitle'] = $job;
	}
	return $data;
} );
