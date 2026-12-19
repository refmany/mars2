<?php
/**
 * Файл: template-parts/brand-index.php
 * Назначение: Алфавитный навигатор и каталог брендов таксономии `brand`.
 * В компактном режиме (на главной странице) отображает матрицу букв A–Z / А–Я
 * со ссылкой на полный каталог; в полном режиме (page-brands.php) — выводит
 * полный перечень брендов по алфавиту в 4 колонки с полными названиями (в стиле референса)
 * и быстрой фильтрацией по буквам.
 * Подключается: В front-page.php (compact => true) и page-brands.php (compact => false).
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_compact = ! empty( $args['compact'] );

$terms = get_terms(
	array(
		'taxonomy'   => 'brand',
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
);

$grouped_brands = array();
$sorted_terms   = array();

if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
	$sorted_terms = $terms;
	usort(
		$sorted_terms,
		function ( $a, $b ) {
			return strcasecmp( (string) $a->name, (string) $b->name );
		}
	);

	foreach ( $sorted_terms as $term ) {
		$first_char = mb_strtoupper( mb_substr( trim( $term->name ), 0, 1, 'UTF-8' ), 'UTF-8' );
		if ( preg_match( '/[0-9]/u', $first_char ) ) {
			$first_char = '0-9';
		}
		if ( ! isset( $grouped_brands[ $first_char ] ) ) {
			$grouped_brands[ $first_char ] = array();
		}
		$grouped_brands[ $first_char ][] = $term;
	}
}

$latin_alphabet    = range( 'A', 'Z' );
$cyrillic_alphabet = array( 'А', 'Б', 'В', 'Г', 'Д', 'Е', 'Ё', 'Ж', 'З', 'И', 'Й', 'К', 'Л', 'М', 'Н', 'О', 'П', 'Р', 'С', 'Т', 'У', 'Ф', 'Х', 'Ц', 'Ч', 'Ш', 'Щ', 'Э', 'Ю', 'Я' );
$brands_page_url   = home_url( '/brands/' );
$active_letter     = isset( $_GET['letter'] ) ? mb_strtoupper( sanitize_text_field( wp_unslash( $_GET['letter'] ) ), 'UTF-8' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>

<div class="mars-brands-widget<?php echo $is_compact ? ' mars-brands-widget--compact' : ' mars-brands-widget--full'; ?>" data-brand-directory>
	<!-- Вертикальная полоса слева: A–Z / БРЕНДЫ -->
	<div class="mars-brands-widget__rail" aria-hidden="true">
		<span class="mars-brands-widget__rail-top">A–Z</span>
		<span class="mars-brands-widget__rail-bottom"><?php esc_html_e( 'A–Z / БРЕНДЫ', 'mars2' ); ?></span>
	</div>

	<div class="mars-brands-widget__content">
		<div class="mars-brands-widget__head">
			<h2 class="mars-section-title"><?php esc_html_e( 'БРЕНДЫ / BRANDS', 'mars2' ); ?></h2>
			<?php if ( $is_compact ) : ?>
				<a href="<?php echo esc_url( $brands_page_url ); ?>" class="mars-section-link">
					<?php esc_html_e( 'ВСЕ ↗', 'mars2' ); ?>
				</a>
			<?php else : ?>
				<button type="button" class="mars-section-link js-mars-brand-filter is-active" data-filter-letter="ALL">
					<?php esc_html_e( 'ВСЕ БРЕНДЫ', 'mars2' ); ?>
				</button>
			<?php endif; ?>
		</div>

		<!-- Алфавитная навигация (латиница + кириллица) -->
		<nav class="mars-brands-alpha" aria-label="<?php esc_attr_e( 'Алфавитный указатель брендов', 'mars2' ); ?>">
			<div class="mars-brands-alpha__group">
				<?php foreach ( $latin_alphabet as $letter ) : ?>
					<?php
					$has_items = ! empty( $grouped_brands[ $letter ] );
					$target    = $is_compact
						? add_query_arg( 'letter', $letter, $brands_page_url )
						: '#brand-letter-' . rawurlencode( $letter );
					?>
					<?php if ( $has_items ) : ?>
						<a
							href="<?php echo esc_url( $target ); ?>"
							class="mars-brands-alpha__letter is-available<?php echo ( $active_letter === $letter ) ? ' is-active' : ''; ?>"
							data-filter-letter="<?php echo esc_attr( $letter ); ?>"
						>
							<?php echo esc_html( $letter ); ?>
						</a>
					<?php else : ?>
						<span class="mars-brands-alpha__letter is-disabled"><?php echo esc_html( $letter ); ?></span>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>

			<div class="mars-brands-alpha__group mars-brands-alpha__group--cyr">
				<?php foreach ( $cyrillic_alphabet as $letter ) : ?>
					<?php
					$has_items = ! empty( $grouped_brands[ $letter ] );
					$target    = $is_compact
						? add_query_arg( 'letter', $letter, $brands_page_url )
						: '#brand-letter-' . rawurlencode( $letter );
					?>
					<?php if ( $has_items ) : ?>
						<a
							href="<?php echo esc_url( $target ); ?>"
							class="mars-brands-alpha__letter is-available<?php echo ( $active_letter === $letter ) ? ' is-active' : ''; ?>"
							data-filter-letter="<?php echo esc_attr( $letter ); ?>"
						>
							<?php echo esc_html( $letter ); ?>
						</a>
					<?php else : ?>
						<span class="mars-brands-alpha__letter is-disabled"><?php echo esc_html( $letter ); ?></span>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</nav>

		<?php if ( ! $is_compact ) : ?>
			<!-- Перечень всех брендов с полным названием по алфавиту в 4 колонки (в стиле OTDEL) -->
			<div class="mars-brands-directory" id="mars-brands-directory-list">
				<?php if ( ! empty( $sorted_terms ) ) : ?>
					<ul class="mars-brands-columns">
						<?php foreach ( $sorted_terms as $brand_term ) : ?>
							<?php
							$first_char = mb_strtoupper( mb_substr( trim( $brand_term->name ), 0, 1, 'UTF-8' ), 'UTF-8' );
							$is_hidden  = ( '' !== $active_letter && $active_letter !== $first_char );
							?>
							<li
								class="mars-brands-columns__item"
								data-brand-letter="<?php echo esc_attr( $first_char ); ?>"
								<?php echo $is_hidden ? 'hidden' : ''; ?>
							>
								<a href="<?php echo esc_url( get_term_link( $brand_term ) ); ?>" class="mars-brands-columns__link">
									<?php echo esc_html( $brand_term->name ); ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="mars-empty-state"><?php esc_html_e( 'Список брендов формируется.', 'mars2' ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
