<?php
/**
 * Файл: woocommerce/content-product.php
 * Назначение: Переопределение стандартного элемента цикла товаров WooCommerce.
 * Делегирует рендер единому компоненту карточки товара template-parts/product-card.php.
 * Подключается: Стандартными шорткодами и циклами WooCommerce (wc_get_template_part( 'content', 'product' )).
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var WC_Product|null $product */
global $product;

if ( ! is_a( $product, 'WC_Product' ) || ! $product->is_visible() ) {
	return;
}

get_template_part( 'template-parts/product-card' );