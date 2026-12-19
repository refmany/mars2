<?php
/**
 * Template Name: О бренде (MARS²)
 * Файл: page-about.php
 * Назначение: Страница «О бренде» с зигзагообразным размещением 4 смысловых блоков:
 * 1) КТО МЫ — текст слева, фото справа
 * 2) О ЧЁМ МЫ — фото слева, текст справа
 * 3) КАК ПРИШЛИ К ИДЕЕ — текст слева, фото справа
 * 4) ОСНОВАТЕЛЬ — СЕРГЕЙ — фото слева, текст справа
 * Высота фотографии в каждом блоке строго равна высоте текстового блока (не растягивает ряд).
 * Ниже располагается журнал/блог без изменений и виджет Яндекс.Карт.
 * Подключается: Выбирается как шаблон страницы «О бренде» в админке WordPress.
 *
 * @package mars2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$store_address  = get_theme_mod( 'mars2_store_address', __( 'г. Ростов-на-Дону, пр. Будённовский, д. 35', 'mars2' ) );
$contact_phone  = get_theme_mod( 'mars2_contact_phone', '+7 988 517-08-04' );
$contact_email  = get_theme_mod( 'mars2_contact_email', 'Mars.showroom2@gmail.com' );

// 4 уникальные случайные фотографии для 4 блоков страницы «О бренде».
$about_photos = function_exists( 'mars2_get_random_model_photos' ) ? mars2_get_random_model_photos( 4 ) : array();

$zigzag_blocks = array(
	array(
		'title'      => __( 'КТО МЫ', 'mars2' ),
		'lead'       => __( 'MARS² — независимый концептуальный магазин одежды в Ростове-на-Дону. С 2015 года мы создаём пространство для тех, кто воспринимает одежду как продолжение собственного характера.', 'mars2' ),
		'paragraphs' => array(
			__( 'Мы работаем с брендами, у которых есть собственный язык: узнаваемый крой, выразительные силуэты, внимание к материалам и деталям. Нас интересуют не случайные вещи и не мимолётные тренды, а дизайн, за которым стоит позиция.', 'mars2' ),
			__( 'MARS² — это авторский отбор, камерная атмосфера и возможность увидеть моду за пределами привычного ассортимента. Здесь нет задачи понравиться каждому. Есть желание объединять людей, которым близки независимость, вкус и свобода выбора.', 'mars2' ),
			__( 'За более чем десять лет менялись коллекции, имена и визуальные ориентиры. Не менялось главное: мы выбираем то, во что верим сами.', 'mars2' ),
		),
		'img'        => $about_photos[0] ?? 'PLACEHOLDER_PHOTO_ABOUT_01.jpg',
		'alt'        => __( 'MARS² — Кто мы', 'mars2' ),
		'reverse'    => false,
		'show_stamp' => true,
	),
	array(
		'title'      => __( 'О ЧЁМ МЫ', 'mars2' ),
		'lead'       => __( 'Мы о характере. О смелости выбирать своё. О вещах, которые не требуют объяснений.', 'mars2' ),
		'paragraphs' => array(
			__( 'Для нас одежда — часть более широкого культурного контекста. Музыка, искусство, городская среда и личный опыт влияют на то, как человек выглядит и что хочет сказать миру.', 'mars2' ),
			__( 'Поэтому в MARS² важен не только результат, но и замысел: почему дизайнер выбрал именно эту форму, как работает ткань, что меняет необычная пропорция, какую эмоцию создаёт вещь.', 'mars2' ),
			__( 'Мы ценим локальные и независимые марки за способность говорить собственным голосом. Поддерживаем эксперимент, неочевидные сочетания и право не вписываться в общепринятые представления о стиле.', 'mars2' ),
			__( 'MARS² — место, где одежду выбирают осознанно, а индивидуальность не превращают в маркетинговый лозунг.', 'mars2' ),
		),
		'img'        => $about_photos[1] ?? 'PLACEHOLDER_PHOTO_ABOUT_02.jpg',
		'alt'        => __( 'MARS² — О чём мы', 'mars2' ),
		'reverse'    => true,
		'show_stamp' => false,
	),
	array(
		'title'      => __( 'КАК ПРИШЛИ К ИДЕЕ', 'mars2' ),
		'lead'       => __( 'В 2015 году в Ростове не хватало места, в котором можно было бы познакомиться с независимой модой в камерной, живой атмосфере.', 'mars2' ),
		'paragraphs' => array(
			__( 'В привычной рознице было сложно найти одежду с нетривиальным кроем, выразительной конструкцией и собственным характером. Идея MARS² родилась из этого отсутствия и из желания предложить городу другой опыт.', 'mars2' ),
			__( 'Не просто развесить вещи на рейлах, а собрать их в цельную историю. Не просто продавать бренды, а объяснять их язык через пространство, подбор коллекций и общение с людьми.', 'mars2' ),
			__( 'Так MARS² стал проектом, в котором личный вкус превратился в принцип работы. Мы продолжаем искать новые имена, экспериментировать с ассортиментом и развивать среду вокруг магазина, сохраняя независимый взгляд, с которого всё началось.', 'mars2' ),
		),
		'img'        => $about_photos[2] ?? 'PLACEHOLDER_PHOTO_ABOUT_03.jpg',
		'alt'        => __( 'MARS² — Как пришли к идее', 'mars2' ),
		'reverse'    => false,
		'show_stamp' => false,
	),
	array(
		'title'      => __( 'ОСНОВАТЕЛЬ — СЕРГЕЙ', 'mars2' ),
		'lead'       => __( 'MARS² основал Сергей в 2015 году. В основе проекта — его личный интерес к одежде, визуальной культуре и музыке.', 'mars2' ),
		'paragraphs' => array(
			__( 'Диджеинг и мода для него существуют в одной системе координат. В обоих случаях важны насмотренность, чувство ритма, внимание к нюансам и способность соединить разные элементы в узнаваемое целое.', 'mars2' ),
			__( 'Музыкальный сет складывается из тщательно выбранных треков. Ассортимент MARS² — из брендов и вещей, которые вместе формируют определённое настроение. В этом подходе нет случайного набора: важны сочетание, контраст и общая идея.', 'mars2' ),
			__( 'Сергей задумывал MARS² как альтернативу привычному формату магазина — место, где собственный вкус можно превратить в диалог с городом. Сегодня эта идея остаётся основой проекта: знакомить людей с независимой модой и создавать пространство, в котором встречаются одежда, музыка и близкие по духу люди.', 'mars2' ),
		),
		'img'        => $about_photos[3] ?? 'PLACEHOLDER_PHOTO_ABOUT_04.jpg',
		'alt'        => __( 'MARS² — Основатель Сергей', 'mars2' ),
		'reverse'    => true,
		'show_stamp' => false,
	),
);

$org_schema = array(
	'@context'     => 'https://schema.org',
	'@type'        => 'Organization',
	'name'         => 'MARS²',
	'url'          => home_url( '/' ),
	'logo'         => MARS2_LOGO_SOLID_URI,
	'foundingDate' => '2015',
	'founder'      => array(
		'@type' => 'Person',
		'name'  => 'Добровольский Сергей Васильевич',
	),
	'description'  => __( 'MARS² — независимый концептуальный магазин одежды в Ростове-на-Дону с 2015 года. Авторский отбор, камерная атмосфера и независимая мода.', 'mars2' ),
	'address'      => array(
		'@type'           => 'PostalAddress',
		'addressLocality' => 'Ростов-на-Дону',
		'streetAddress'   => 'пр. Будённовский, д. 35',
		'addressCountry'  => 'RU',
	),
	'contactPoint' => array(
		'@type'       => 'ContactPoint',
		'telephone'   => $contact_phone,
		'email'       => $contact_email,
		'contactType' => 'customer service',
	),
);
?>

<script type="application/ld+json">
<?php echo wp_json_encode( $org_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ); ?>
</script>

<article class="mars-page mars-about-page" itemscope itemtype="https://schema.org/AboutPage">
	<!-- ЧАСТЬ 1: О БРЕНДЕ MARS² (4 БЛОКА ЗИГЗАГОМ) -->
	<header class="mars-page-header">
		<div class="mars-page-header__meta">
			<span><?php esc_html_e( 'НЕЗАВИСИМЫЙ ВЗГЛЯД НА ОДЕЖДУ С 2015 ГОДА', 'mars2' ); ?></span>
			<span><?php esc_html_e( 'EST. 2015 // РОСТОВ-НА-ДОНУ', 'mars2' ); ?></span>
		</div>
		<h1 class="mars-page-title" itemprop="headline">
			<?php esc_html_e( 'О БРЕНДЕ / MARS²', 'mars2' ); ?>
		</h1>
	</header>

	<section class="mars-about-zigzag" aria-label="<?php esc_attr_e( 'История и философия MARS²', 'mars2' ); ?>">
		<?php foreach ( $zigzag_blocks as $block ) : ?>
			<div class="mars-about-zigzag__row<?php echo $block['reverse'] ? ' mars-about-zigzag__row--reverse' : ''; ?>">
				<div class="mars-about-zigzag__content">
					<h2 class="mars-about-chapter__title"><?php echo esc_html( $block['title'] ); ?></h2>
					<p class="mars-about-story__statement">
						<?php echo esc_html( $block['lead'] ); ?>
					</p>
					<?php foreach ( $block['paragraphs'] as $paragraph ) : ?>
						<p class="mars-about-story__text">
							<?php echo esc_html( $paragraph ); ?>
						</p>
					<?php endforeach; ?>
				</div>

				<div class="mars-about-zigzag__media">
					<img
						src="<?php echo esc_url( $block['img'] ); ?>"
						alt="<?php echo esc_attr( $block['alt'] ); ?>"
						loading="lazy"
						referrerpolicy="no-referrer"
					>
					<?php if ( ! empty( $block['show_stamp'] ) ) : ?>
						<div class="mars-about-story__logo-stamp" aria-hidden="true">
							<?php echo mars_icon( 'logo-mars2-outline' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</section>

	<!-- МИНИМАЛИСТИЧНЫЙ РАЗДЕЛИТЕЛЬ -->
	<div class="mars-section-divider" role="separator">
		<span class="mars-section-divider__label"><?php esc_html_e( 'ЖУРНАЛ / BLOG //', 'mars2' ); ?></span>
	</div>

	<!-- ЧАСТЬ 2: ВНУТРЕННИЙ ВЛОГ / ЖУРНАЛ (ЗАПИСИ КАТЕГОРИИ journal — БЕЗ ИЗМЕНЕНИЙ) -->
	<section class="mars-journal" aria-labelledby="mars-journal-heading">
		<div class="mars-section-head">
			<h2 id="mars-journal-heading" class="mars-section-title">
				<?php esc_html_e( 'ЖУРНАЛ / BLOG', 'mars2' ); ?>
			</h2>
			<?php
			$journal_cat = get_category_by_slug( 'journal' );
			if ( $journal_cat ) :
				?>
				<a href="<?php echo esc_url( get_category_link( $journal_cat->term_id ) ); ?>" class="mars-section-link">
					<?php esc_html_e( 'АРХИВ СТАТЕЙ ↗', 'mars2' ); ?>
				</a>
			<?php endif; ?>
		</div>

		<?php
		$journal_paged = max( 1, get_query_var( 'paged' ) );
		$journal_query = new WP_Query(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'category_name'  => 'journal',
				'posts_per_page' => 6,
				'paged'          => $journal_paged,
			)
		);
		?>

		<?php if ( $journal_query->have_posts() ) : ?>
			<div class="mars-journal-grid">
				<?php
				while ( $journal_query->have_posts() ) :
					$journal_query->the_post();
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
							<h3 class="mars-journal-card__title">
								<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
							</h3>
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

			<?php if ( $journal_query->max_num_pages > 1 ) : ?>
				<nav class="mars-pagination" aria-label="<?php esc_attr_e( 'Навигация по статьям журнала', 'mars2' ); ?>">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'total'     => $journal_query->max_num_pages,
								'current'   => $journal_paged,
								'prev_text' => __( '← НАЗАД', 'mars2' ),
								'next_text' => __( 'ДАЛЕЕ →', 'mars2' ),
							)
						)
					);
					?>
				</nav>
			<?php endif; ?>
			<?php wp_reset_postdata(); ?>
		<?php else : ?>
			<p class="mars-empty-state">
				<?php esc_html_e( 'Материалы рубрики «Журнал» (категория journal) скоро будут опубликованы.', 'mars2' ); ?>
			</p>
		<?php endif; ?>
	</section>

	<!-- ЧАСТЬ 3: БЛОК «МЫ НА КАРТЕ» (ПУСТОЙ СЛОТ ПОД ИНТЕГРАЦИЮ КАРТЫ, ОТСТУПЫ ПО 150PX) -->
	<section class="mars-map-section mars-about-map-section" aria-labelledby="mars-about-map-heading">
		<div class="mars-section-head">
			<h2 id="mars-about-map-heading" class="mars-section-title">
				<?php esc_html_e( 'МЫ НА КАРТЕ / LOCATION', 'mars2' ); ?>
			</h2>
			<span><?php echo esc_html( $store_address ); ?></span>
		</div>

		<div class="mars-map-frame" id="mars-about-map-container">
			<div class="mars-map-placeholder">
				<p class="mars-map-placeholder__title"><?php esc_html_e( 'МЕСТО ПОД ИНТЕГРАЦИЮ КАРТЫ // MARS²', 'mars2' ); ?></p>
				<p class="mars-map-placeholder__address"><?php echo esc_html( $store_address ); ?></p>
			</div>
		</div>
	</section>
</article>

<?php
get_footer();
