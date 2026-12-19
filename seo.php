<?php
/**
 * Файл: inc/seo.php
 * Назначение: SEO-метатеги, OpenGraph, robots и JSON-LD Schema.org
 * для главной, каталога, брендов, товаров и статей журнала.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'document_title_parts', function ( $title ) {
	if ( is_front_page() ) {
		$title['title']   = 'MARS² — Интернет-магазин оригинальной одежды и архивного ресейла';
		$title['tagline'] = 'Re-sell & Original Brand';
	} elseif ( function_exists( 'is_product' ) && is_product() ) {
		global $post;
		$terms = get_the_terms( $post->ID, 'brand' );
		$brand = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? $terms[0]->name . ' — ' : '';
		$title['title'] = $brand . get_the_title( $post->ID ) . ' — купить в MARS²';
	} elseif ( is_singular( 'post' ) ) {
		global $post;
		$title['title'] = get_the_title( $post->ID ) . ' — Журнал MARS²';
	} elseif ( is_page_template( 'page-journal.php' ) || is_category( 'journal' ) || is_home() ) {
		$title['title'] = 'Журнал и обновления MARS² — статьи, релизы и архив';
	} elseif ( is_tax( 'brand' ) ) {
		$term = get_queried_object();
		if ( $term && ! empty( $term->name ) ) {
			$title['title'] = 'Купить ' . $term->name . ' — оригинал и архивный ресейл в MARS²';
		}
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$title['title'] = 'Каталог одежды и аксессуаров — MARS²';
	}
	return $title;
} );

add_action( 'wp_head', function () {
	$site_name   = 'MARS²';
	$default_img = defined( 'MARS2_LOGO_SOLID_URI' ) ? MARS2_LOGO_SOLID_URI : '';
	$title       = wp_get_document_title();
	$description = 'MARS² Re-sell & Original Brand — селективный магазин оригинальной дизайнерской одежды, архивного ресейла и лимитированных дропов с доставкой СДЭК по России.';
	$url         = home_url( add_query_arg( array() ) );
	$og_type     = 'website';
	$og_image    = $default_img;
	$noindex     = false;

	if (
		( function_exists( 'is_cart' ) && is_cart() ) ||
		( function_exists( 'is_checkout' ) && is_checkout() ) ||
		( function_exists( 'is_account_page' ) && is_account_page() ) ||
		is_search() ||
		is_404() ||
		! empty( $_GET ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	) {
		$noindex = true;
	}

	if ( function_exists( 'is_product' ) && is_product() ) {
		global $post;
		$product  = wc_get_product( $post->ID );
		$og_type  = 'product';
		$url      = get_permalink( $post->ID );
		$raw_desc = $product ? ( $product->get_short_description() ?: $product->get_description() ) : '';
		if ( $raw_desc ) {
			$description = wp_trim_words( wp_strip_all_tags( $raw_desc ), 26, '...' );
		}
		if ( $product && $product->get_image_id() ) {
			$img = wp_get_attachment_image_url( $product->get_image_id(), 'full' );
			if ( $img ) {
				$og_image = $img;
			}
		}
	} elseif ( is_singular( 'post' ) ) {
		global $post;
		$og_type = 'article';
		$url     = get_permalink( $post->ID );
		$raw_txt = $post->post_excerpt ?: $post->post_content;
		if ( ! empty( $raw_txt ) ) {
			$description = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $raw_txt ) ), 28, '...' );
		}
		if ( has_post_thumbnail( $post->ID ) ) {
			$img = get_the_post_thumbnail_url( $post->ID, 'full' );
			if ( $img ) {
				$og_image = $img;
			}
		}
	} elseif ( is_tax( 'brand' ) ) {
		$term = get_queried_object();
		if ( $term ) {
			$url         = get_term_link( $term );
			$description = ! empty( $term->description )
				? wp_trim_words( wp_strip_all_tags( $term->description ), 26, '...' )
				: sprintf( 'Оригинальные вещи и архивные позиции бренда %s в магазине MARS². Проверка подлинности и доставка СДЭК по всей России.', $term->name );
		}
	} elseif ( is_singular() ) {
		global $post;
		$url = get_permalink( $post->ID );
		if ( ! empty( $post->post_excerpt ) || ! empty( $post->post_content ) ) {
			$description = wp_trim_words( wp_strip_all_tags( $post->post_excerpt ?: $post->post_content ), 26, '...' );
		}
		if ( has_post_thumbnail( $post->ID ) ) {
			$og_image = get_the_post_thumbnail_url( $post->ID, 'full' );
		}
	}

	$canonical = strtok( is_string( $url ) ? $url : home_url( '/' ), '?' );

	if ( $noindex ) {
		echo '<meta name="robots" content="noindex, nofollow">' . "\n";
	} else {
		echo '<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">' . "\n";
		echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
	}

	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $canonical ) . '">' . "\n";
	if ( $og_image ) {
		echo '<meta property="og:image" content="' . esc_url( $og_image ) . '">' . "\n";
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

	if ( is_singular( 'post' ) ) {
		global $post;
		echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c', $post->ID ) ) . '">' . "\n";
		echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( 'c', $post->ID ) ) . '">' . "\n";

		$plain_body = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ) ) );

		$article_schema = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'BlogPosting',
			'mainEntityOfPage' => array(
				'@type' => 'WebPage',
				'@id'   => $canonical,
			),
			'headline'         => get_the_title( $post->ID ),
			'description'      => $description,
			'articleBody'      => $plain_body,
			'image'            => $og_image ? array( $og_image ) : array(),
			'datePublished'    => get_the_date( 'c', $post->ID ),
			'dateModified'     => get_the_modified_date( 'c', $post->ID ),
			'author'           => array(
				'@type' => 'Organization',
				'name'  => 'MARS² Editorial',
				'url'   => home_url( '/' ),
			),
			'publisher'        => array(
				'@type' => 'Organization',
				'name'  => 'MARS²',
				'logo'  => array(
					'@type' => 'ImageObject',
					'url'   => $default_img,
				),
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $article_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";

		$breadcrumbs_schema = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => array(
				array(
					'@type'    => 'ListItem',
					'position' => 1,
					'name'     => 'Главная',
					'item'     => home_url( '/' ),
				),
				array(
					'@type'    => 'ListItem',
					'position' => 2,
					'name'     => 'Журнал и обновления',
					'item'     => function_exists( 'mars2_get_journal_url' ) ? mars2_get_journal_url() : home_url( '/journal/' ),
				),
				array(
					'@type'    => 'ListItem',
					'position' => 3,
					'name'     => get_the_title( $post->ID ),
					'item'     => $canonical,
				),
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $breadcrumbs_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	} elseif ( is_front_page() ) {
		$org_schema = array(
			'@context'  => 'https://schema.org',
			'@type'     => 'ClothingStore',
			'name'      => 'MARS²',
			'url'       => home_url( '/' ),
			'logo'      => $default_img,
			'telephone' => get_theme_mod( 'mars2_contact_phone', '+7 988 517-08-04' ),
			'email'     => get_theme_mod( 'mars2_contact_email', 'Mars.showroom2@gmail.com' ),
			'address'   => array(
				'@type'           => 'PostalAddress',
				'addressLocality' => 'Ростов-на-Дону',
				'streetAddress'   => 'пр. Будённовский, д. 35',
				'addressCountry'  => 'RU',
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $org_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	} elseif ( function_exists( 'is_product' ) && is_product() && isset( $product ) && is_a( $product, 'WC_Product' ) ) {
		$terms       = get_the_terms( $product->get_id(), 'brand' );
		$brand_name  = ( ! empty( $terms ) && ! is_wp_error( $terms ) ) ? $terms[0]->name : 'MARS²';
		$prod_schema = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Product',
			'name'        => $product->get_name(),
			'description' => $description,
			'sku'         => $product->get_sku() ?: (string) $product->get_id(),
			'image'       => $og_image ? array( $og_image ) : array(),
			'brand'       => array(
				'@type' => 'Brand',
				'name'  => $brand_name,
			),
			'offers'      => array(
				'@type'         => 'Offer',
				'url'           => $canonical,
				'priceCurrency' => 'RUB',
				'price'         => (string) $product->get_price(),
				'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $prod_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}
}, 5 );