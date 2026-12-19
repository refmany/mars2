<?php
/**
 * Файл: template-parts/marquee.php
 * Назначение: Тонкая разделительная полоса-маркиза с повторяющимся текстом (например,
 * «NEW DROP // 2026 // RE-SELL»), разделяющая секции и ряды фотографий на главной странице.
 * Подключается: В front-page.php и других шаблонах через get_template_part( 'template-parts/marquee', null, array( 'text' => '...' ) ).
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$marquee_text = ! empty( $args['text'] )
	? $args['text']
	: __( 'NEW DROP // 2026 // RE-SELL // MARS² ORIGINAL BRAND', 'mars2' );
?>

<div class="mars-marquee" role="region" aria-label="<?php esc_attr_e( 'Информационная строка', 'mars2' ); ?>">
	<div class="mars-marquee__track">
		<?php for ( $i = 0; $i < 8; $i++ ) : ?>
			<span class="mars-marquee__item" <?php echo $i > 0 ? 'aria-hidden="true"' : ''; ?>>
				<?php echo esc_html( $marquee_text ); ?>
			</span>
		<?php endfor; ?>
	</div>
</div>