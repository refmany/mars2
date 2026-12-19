<?php
/**
 * Файл: archive.php
 * Назначение: Архивный шаблон для рубрик и меток журнала (включая категорию `journal`).
 * Подключается: Автоматически WordPress при просмотре архивов записей блога/журнала.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<section class="mars-page mars-archive-page">
	<header class="mars-page-header">
		<div class="mars-page-header__meta">
			<a href="<?php echo esc_url( home_url( '/about/' ) ); ?>" class="mars-back-link">
				<?php esc_html_e( '← О БРЕНДЕ / ЖУРНАЛ', 'mars2' ); ?>
			</a>
			<span><?php esc_html_e( 'MARS² EDITORIAL ARCHIVE', 'mars2' ); ?></span>
		</div>
		<h1 class="mars-page-title"><?php echo wp_kses_post( get_the_archive_title() ); ?></h1>
		<?php if ( get_the_archive_description() ) : ?>
			<div class="mars-page-header__desc"><?php echo wp_kses_post( get_the_archive_description() ); ?></div>
		<?php endif; ?>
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

		<nav class="mars-pagination" aria-label="<?php esc_attr_e( 'Пагинация архива', 'mars2' ); ?>">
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
		<p class="mars-empty-state"><?php esc_html_e( 'Записей в данном разделе пока нет.', 'mars2' ); ?></p>
	<?php endif; ?>
</section>

<?php
get_footer();