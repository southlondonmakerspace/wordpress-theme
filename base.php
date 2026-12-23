<!doctype html>
<!--

	MMMMMMMM                    MMMMMMMM
	 MMMMMMMM                  MMMM MMMM
	MMMMMMMMMM                MMMM   MMM
	   MMMMMMMM              MMMMM   MMM
	MMMMMMMMMMMM            MMMMMM   MMM
	 MMMMMMMMMMMM          MMMMMMM   MMM
	MMMMMMMMMMMMMM        MMMMMMMM   MMM
	   MMMMMMMMMMMM      MMMMMMMMM   MMM
	MMMMMMMMMMMMMMMM    MMMMMMMMMM   MMM
	 MMMMMMMM MMMMMMM  MMMMMMM MMM   MMM
	MMMMMMMMM  MMMMM  MMMMMMM  MMM   MMM
	   MMMMMM   MMM  MMMMMMM   MMM   MMM
	MMMMMMMMM       MM MMMM    MMM   MMM
	 MMMMMMMM      MM   MM     MMM   MMM
	MMMMMMMMM       MM MM      MMM   MMM
	   MMMMMM        MMM       MMM   MMM
	MMMMMMMMM         M        MMM   MMM
	 MMMMMMMM                  MMMM MMMM
	MMMMMMMMM                  MMMMMMMMM

	South London Makerspace
	=======================

	If you are reading this you obviously know your way around a web browser.
	Why not volunteer to help with the various development and maintenance projects Makerspace has.

	Email us: systems@southlondonmakerspace.org

-->
<html <?php language_attributes()?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ) ?>" />
		<meta name="viewport" content="width=device-width, initial-scale=1">

		<?php wp_head() ?>
	</head>
	<body <?php body_class() ?>>
		<?php wp_body_open() ?>
		<a class="skip-link btn" href="#content">Skip to content</a>
		<header>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="logo"><?php bloginfo( 'name' ) ?></a>
			<?php if ( has_nav_menu( 'slms_home_links' ) ) : ?>
				<nav class="site-nav" aria-label="Site">
					<?php // On narrow screens the summary is a menu button; on wide ones it's hidden and the links always show ?>
					<details>
						<summary aria-label="Menu"><?php echo slms_icon( 'bars', '1.5em' ) ?></summary>
						<?php
							// The basket, for logged-in users, is the menu's last item
							$cart = slms_cart_link();
							wp_nav_menu( array(
								'theme_location' => 'slms_home_links',
								'container'      => false,
								'items_wrap'     => '<ul id="%1$s" class="%2$s">%3$s' . ( $cart ? '<li class="menu-item-cart">' . $cart . '</li>' : '' ) . '</ul>',
							) );
						?>
					</details>
				</nav>
			<?php endif; ?>
			<?php // What fills the hero at the top of the page, chosen in the editor (see inc/hero.php) ?>
			<?php $hero = slms_hero(); ?>
			<?php if ( 'map' === $hero ) : ?>
				<div class="hero" id="map">
					<?php // Its credit, which OpenStreetMap's licence asks to be shown when the map loads: open, then closed after a few seconds (see main.js) ?>
					<?php slms_hero_caption( 'Map data &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, map tiles by <a href="https://protomaps.com">Protomaps</a>', 'Map credits', 'copyright', true ); ?>
				</div>
			<?php elseif ( 'embed' === $hero ) : ?>
				<div class="hero hero--embed"><?php echo slms_hero_embed( get_queried_object_id() ) ?></div>
			<?php elseif ( 'gallery' === $hero ) : ?>
				<?php
					// A row of images to swipe or scroll through, one at a time.
					// gallery.js adds arrows and dots beside the caption's button,
					// which shows each image's caption, and turns it by itself.
					$gallery  = slms_hero_gallery( get_queried_object_id() );
					$captions = array_map( 'wp_get_attachment_caption', $gallery );
				?>
				<div class="hero hero--gallery" role="region" aria-roledescription="carousel" aria-label="Gallery" data-seconds="<?php echo esc_attr( slms_hero_seconds( get_queried_object_id() ) ) ?>">
					<ul tabindex="0" aria-label="Images">
						<?php foreach ( $gallery as $i => $image ) : ?>
							<li data-caption="<?php echo esc_attr( $captions[ $i ] ) ?>"><?php echo slms_hero_image( $image, $i ? array() : array( 'loading' => false, 'fetchpriority' => 'high' ) ) ?></li>
						<?php endforeach ?>
					</ul>
					<?php if ( array_filter( $captions ) ) : ?>
						<?php slms_hero_caption( esc_html( $captions[0] ), 'Image caption', 'camera' ); ?>
					<?php endif; ?>
				</div>
			<?php elseif ( 'featured' === $hero ) : ?>
				<figure class="hero">
					<?php echo slms_hero_image( get_post_thumbnail_id( get_queried_object_id() ), array( 'loading' => false, 'fetchpriority' => 'high' ) ) ?>
					<?php if ( $caption = get_the_post_thumbnail_caption( get_queried_object_id() ) ) : ?>
						<?php slms_hero_caption( nl2br( esc_html( $caption ) ), 'Image caption', 'camera' ); ?>
					<?php endif; ?>
				</figure>
			<?php endif; ?>
		</header>
		<?php include slms_template_path(); ?>
		<?php
			$find_us      = slms_page_url( 'find-us' );
			$open_evening = ( new slms_events() )->next_open_evening();
			$menu         = wp_get_nav_menu_object( get_nav_menu_locations()['slms_footer_links'] ?? 0 );
		?>
		<footer>
		<section class="wrap ruled">
			<div class="footer">
				<div>
					<h2>Visit</h2>
					<p>Arch 1129&ndash;1130<br>41 Norwood Road<br>London SE24 9AJ</p>
					<?php if ( $find_us ) : ?>
						<p><?php echo slms_more_link( $find_us, 'Find us' ) ?></p>
					<?php endif ?>
				</div>
				<div>
					<h2>Open evenings</h2>
					<p>The way to look round and meet members.</p>
					<?php if ( $open_evening ) : ?>
						<p>Next: <?php echo esc_html( wp_date( 'l, jS F', $open_evening['start']->getTimestamp() ) ) ?><br><?php echo esc_html( wp_date( 'H:i', $open_evening['start']->getTimestamp() ) . '–' . wp_date( 'H:i', $open_evening['end']->getTimestamp() ) ) ?></p>
						<p><?php echo slms_more_link( $open_evening['url'], 'Open evening details' ) ?></p>
					<?php endif ?>
				</div>
				<?php if ( $menu ) : ?>
					<div>
						<h2><?php echo esc_html( $menu->name ) ?></h2>
						<?php wp_nav_menu( array( 'theme_location' => 'slms_footer_links', 'container' => false, 'menu_class' => 'links', 'depth' => 1 ) ); ?>
					</div>
				<?php endif ?>
			</div>
		</section>
		<section class="wrap ruled">
			<?php slms_social_links() ?>
		</section>
		<?php // The Supporter widgets in the Supporters area, if there are any, on the front page ?>
		<?php if ( is_front_page() && is_active_sidebar( 'slms_supporters' ) ) : ?>
		<section class="wrap ruled">
			<h2>Supporters</h2>
			<ul class="sponsors"><?php dynamic_sidebar( 'slms_supporters' ); ?></ul>
		</section>
		<?php endif; ?>
		<section class="wrap ruled">
			<p>&copy;2013&mdash;<?php echo date( 'Y' ); ?> South London Makerspace</p>
			<p>Proud to be part of the London <a href="http://openworkshopnetwork.com/">Open Workshop Network</a></p>
		</section>
		<?php // The company's registration details, which its website has to show ?>
		<?php $vat = SLMS_Company_Details::value( 'vat' ); ?>
		<div class="legal-band">
			<section class="wrap">
				<p>South London Makerspace is a company limited by guarantee, registered in England and Wales, company number&nbsp;<a href="<?php echo esc_url( 'https://find-and-update.company-information.service.gov.uk/company/' . SLMS_Company_Directors::company() ); ?>" rel="external"><?php echo esc_html( SLMS_Company_Details::value( 'number' ) ); ?></a>.</p>
				<?php if ( '' !== SLMS_Company_Details::value( 'office' ) ) : ?>
				<p>Registered office: <?php echo esc_html( SLMS_Company_Details::value( 'office' ) ); ?>.</p>
				<?php endif ?>
				<?php if ( '' !== $vat ) : ?>
				<p>VAT number&nbsp;<a href="https://www.gov.uk/check-uk-vat-number" rel="external"><?php echo esc_html( $vat ); ?></a>.</p>
				<?php endif ?>
			</section>
		</div>
		</footer>
		<?php wp_footer() ?>
	</body>
</html>
