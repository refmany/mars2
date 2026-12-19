<?php
/**
 * Файл: index.php
 * Назначение: Обязательный базовый шаблон темы WordPress (fallback).
 * Необходим ядру WordPress для распознавания и активации темы mars2,
 * а также используется для вывода ленты записей, если не задан более специфичный шаблон.
 * Подключается: Автоматически ядром WordPress.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	// Для локального запуска через встроенный сервер PHP (`php -S localhost:8000`) без указания роутера.
	if ( 'cli-server' === PHP_SAPI && file_exists( __DIR__ . '/preview.php' ) ) {
		require __DIR__ . '/preview.php';
		return;
	}
	exit;
}

get_header();
?>

<section class="mars-page mars-index-page">
	<header class="mars-page-header">
		<div class="mars-page-header__meta">
			<span><?php esc_html_e( 'MARS² // ARCHIVE STREAM', 'mars2' ); ?></span>
			<span><?php esc_html_e( 'RE-SELL & ORIGINAL BRAND', 'mars2' ); ?></span>
		</div>
		<h1 class="mars-page-title">
			<?php
			if ( is_home() && ! is_front_page() ) {
				single_post_title();
			} else {
				esc_html_e( 'ЖУРНАЛ И ОБНОВЛЕНИЯ / MARS²', 'mars2' );
			}
			?>
		</h1>
	</header>

	<?php if ( have_posts() ) : ?>
		<div class="mars-journal-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'mars-journal-card' ); ?>>
					<a href="<?php the_permalink(); ?>" class="mars-journal-card__media">
						<?php if ( has_post_thumbnail() ) : ?>
							<?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy' ) ); ?>
						<?php else : ?>
							<img src="PLACEHOLDER_JOURNAL_COVER.jpg" alt="<?php the_title_attribute(); ?>" loading="lazy">
						<?php endif; ?>
					</a>

					<div class="mars-journal-card__body">
						<time class="mars-journal-card__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
							<?php echo esc_html( get_the_date( 'd.m.Y' ) ); ?>
						</time>
						<h2 class="mars-journal-card__title">
							<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
						</h2>
						<p class="mars-journal-card__excerpt">
							<?php echo esc_html( wp_trim_words( get_the_excerpt(), 22, '…' ) ); ?>
						</p>
						<a href="<?php the_permalink(); ?>" class="mars-journal-card__more">
							<?php esc_html_e( 'ЧИТАТЬ МАТЕРИАЛ ↗', 'mars2' ); ?>
						</a>
					</div>
				</article>
			<?php endwhile; ?>
		</div>

		<nav class="mars-pagination" aria-label="<?php esc_attr_e( 'Навигация по страницам', 'mars2' ); ?>">
			<?php
			echo wp_kses_post(
				paginate_links(
					array(
						'prev_text' => __( '← НАЗАД', 'mars2' ),
						'next_text' => __( 'ДАЛЕЕ →', 'mars2' ),
					)
				)
			);
			?>
		</nav>
	<?php else : ?>
		<p class="mars-empty-state">
			<?php esc_html_e( 'Материалы скоро появятся.', 'mars2' ); ?>
		</p>
	<?php endif; ?>
</section>

<?php
get_footer();