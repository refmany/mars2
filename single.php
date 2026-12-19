<?php
/**
 * Файл: single.php
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$journal_url = function_exists( 'mars2_get_journal_url' ) ? mars2_get_journal_url() : home_url( '/journal/' );
?>

<?php
while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'mars-page mars-single-article' ); ?> itemscope itemtype="https://schema.org/BlogPosting">
		<header class="mars-page-header">
			<div class="mars-page-header__meta">
				<a href="<?php echo esc_url( $journal_url ); ?>" class="mars-back-link">
					<?php esc_html_e( '← ЖУРНАЛ И ОБНОВЛЕНИЯ', 'mars2' ); ?>
				</a>
				<div style="display:flex;align-items:center;gap:12px;">
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>" itemprop="datePublished">
						<?php echo esc_html( get_the_date( 'd.m.Y' ) ); ?>
					</time>
					<meta itemprop="dateModified" content="<?php echo esc_attr( get_the_modified_date( 'c' ) ); ?>">
					<?php if ( function_exists( 'mars2_is_admin_user' ) && mars2_is_admin_user() ) : ?>
						<a href="<?php echo esc_url( get_edit_post_link( get_the_ID() ) ); ?>" class="mars-section-link">
							<?php esc_html_e( 'РЕДАКТИРОВАТЬ ↗', 'mars2' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
			<h1 class="mars-page-title" itemprop="headline"><?php the_title(); ?></h1>
		</header>

		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="mars-single-article__cover">
				<?php mars2_render_post_cover( get_the_ID(), 'full', array( 'itemprop' => 'image' ) ); ?>
			</figure>
		<?php endif; ?>

		<div class="mars-single-article__content" itemprop="articleBody">
			<?php
			the_content();

			wp_link_pages(
				array(
					'before' => '<div class="mars-page-links">' . esc_html__( 'Страницы:', 'mars2' ),
					'after'  => '</div>',
				)
			);
			?>
		</div>

		<footer class="mars-single-article__footer">
			<div class="mars-single-article__nav">
				<div class="mars-single-article__prev">
					<?php previous_post_link( '%link', __( '← ПРЕДЫДУЩИЙ МАТЕРИАЛ', 'mars2' ) ); ?>
				</div>
				<div class="mars-single-article__next">
					<?php next_post_link( '%link', __( 'СЛЕДУЮЩИЙ МАТЕРИАЛ →', 'mars2' ) ); ?>
				</div>
			</div>
		</footer>
	</article>
<?php endwhile; ?>

<?php
get_footer();