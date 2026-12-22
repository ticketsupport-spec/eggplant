<?php
/**
 * Front-page template – takes over the entire WordPress page.
 * Shared layout for the event-center portal.
 *
 * @since 1.0.0
 * @package Eggplant
 */

if ( ! defined( 'WPINC' ) ) {
  die;
}

$settings = Eggplant_Settings::get_all();
$title    = Eggplant_Frontend::portal_title();
$view     = Eggplant_Frontend::portal_view();
$pages    = Eggplant_Frontend::portal_pages();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo( 'charset' ); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php if ( ! current_theme_supports( 'title-tag' ) ) : ?>
    <title><?php echo wp_get_document_title(); ?></title>
  <?php endif; ?>
  <?php wp_head(); ?>
</head>
<body class="eg-portal-page">
<?php wp_body_open(); ?>
<a class="eg-skip-link" href="#eg-main"><?php esc_html_e( 'Skip to content', 'eggplant' ); ?></a>

<!-- ======================================================
     ADMIN QUICK LINKS (visible to admins only)
====================================================== -->
<?php
$staff_tasks_url    = $settings['staff_tasks_url'] ?? '';
$staff_clock_url    = $settings['staff_clock_url'] ?? '';
$box_office_url     = $settings['box_office_url'] ?? '';
$ticket_scanner_url = $settings['ticket_scanner_url'] ?? '';
$pos_url            = $settings['pos_url'] ?? '';
if ( current_user_can( 'manage_options' ) ) :
?>
<div class="eg-admin-links" role="navigation" aria-label="<?php esc_attr_e( 'Staff quick links', 'eggplant' ); ?>">
  <span class="eg-admin-links__label"><?php esc_html_e( 'Staff:', 'eggplant' ); ?></span>
  <a href="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-availability' ) ); ?>" class="eg-admin-links__link"><?php esc_html_e( 'Availability Calendar', 'eggplant' ); ?></a>
  <a href="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-bookings' ) ); ?>" class="eg-admin-links__link"><?php esc_html_e( 'Booking Requests', 'eggplant' ); ?></a>
  <?php if ( $staff_tasks_url ) : ?>
    <a href="<?php echo esc_url( $staff_tasks_url ); ?>" class="eg-admin-links__link"><?php esc_html_e( 'Operational Tasks', 'eggplant' ); ?></a>
  <?php endif; ?>
  <?php if ( $staff_clock_url ) : ?>
    <a href="<?php echo esc_url( $staff_clock_url ); ?>" class="eg-admin-links__link"><?php esc_html_e( 'Staff Clock-In', 'eggplant' ); ?></a>
  <?php endif; ?>
  <?php if ( $box_office_url ) : ?>
    <a href="<?php echo esc_url( $box_office_url ); ?>" class="eg-admin-links__link"><?php esc_html_e( 'Box Office', 'eggplant' ); ?></a>
  <?php endif; ?>
  <?php if ( $ticket_scanner_url ) : ?>
    <a href="<?php echo esc_url( $ticket_scanner_url ); ?>" class="eg-admin-links__link"><?php esc_html_e( 'Ticket Scanner', 'eggplant' ); ?></a>
  <?php endif; ?>
  <?php if ( $pos_url ) : ?>
    <a href="<?php echo esc_url( $pos_url ); ?>" class="eg-admin-links__link"><?php esc_html_e( 'Point of Sale', 'eggplant' ); ?></a>
  <?php endif; ?>
</div>
<?php endif; ?>

<header class="eg-site-header">
  <div class="eg-container eg-site-header__inner">
    <a class="eg-site-brand" href="<?php echo esc_url( Eggplant_Frontend::portal_url( 'home' ) ); ?>">
      <span class="eg-site-brand__mark" aria-hidden="true"></span><?php echo esc_html( $title ); ?>
    </a>
    <button type="button" class="eg-menu-toggle" id="eg-menu-toggle" aria-expanded="false" aria-controls="eg-site-menu" hidden><?php esc_html_e( 'Menu', 'eggplant' ); ?><span aria-hidden="true"></span></button>
    <nav class="eg-site-menu" id="eg-site-menu" aria-label="<?php esc_attr_e( 'Main navigation', 'eggplant' ); ?>">
      <?php foreach ( $pages as $key => $label ) : ?>
        <a href="<?php echo esc_url( Eggplant_Frontend::portal_url( $key ) ); ?>"<?php echo $key === $view ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</header>

<main class="eg-main" id="eg-main">
  <div class="eg-container">
  <?php if ( 'home' === $view ) : ?>
    <section class="eg-hero<?php echo ! empty( $settings['header_image_url'] ) ? ' eg-hero--with-image' : ''; ?>" aria-labelledby="eg-home-title">
      <?php if ( ! empty( $settings['header_image_url'] ) ) : ?>
        <img class="eg-hero__image" src="<?php echo esc_url( $settings['header_image_url'] ); ?>" alt="" fetchpriority="high">
      <?php endif; ?>
      <div class="eg-hero__content">
        <p class="eg-eyebrow"><?php echo esc_html( $settings['home_tagline'] ?? 'Live events & private bookings' ); ?></p>
        <h1 id="eg-home-title"><?php echo esc_html( $title ); ?></h1>
        <p class="eg-hero__intro"><?php echo esc_html( $settings['home_intro'] ?? 'Find your next night out, or make the space yours.' ); ?></p>
        <div class="eg-portal-actions">
          <a class="eg-portal-button" href="<?php echo esc_url( Eggplant_Frontend::portal_url( 'events' ) ); ?>"><?php esc_html_e( 'Explore upcoming events', 'eggplant' ); ?> <span aria-hidden="true">&rarr;</span></a>
          <a class="eg-portal-button eg-portal-button--outline" href="<?php echo esc_url( Eggplant_Frontend::portal_url( 'bookings' ) ); ?>"><?php esc_html_e( 'Check availability', 'eggplant' ); ?></a>
        </div>
      </div>
    </section>
    <?php if ( ! empty( $settings['front_page_info'] ) ) : ?>
    <div class="eg-portal-panel eg-portal-copy eg-front-info">
      <?php echo wp_kses_post( $settings['front_page_info'] ); ?>
    </div>
    <?php endif; ?>
    <div class="eg-home-links">
      <a href="<?php echo esc_url( Eggplant_Frontend::portal_url( 'about' ) ); ?>"><span class="eg-eyebrow"><?php esc_html_e( 'The venue', 'eggplant' ); ?></span><strong><?php esc_html_e( 'Get to know the space', 'eggplant' ); ?> <span aria-hidden="true">&nearr;</span></strong></a>
      <a href="<?php echo esc_url( Eggplant_Frontend::portal_url( 'bookings' ) ); ?>"><span class="eg-eyebrow"><?php esc_html_e( 'Private bookings', 'eggplant' ); ?></span><strong><?php esc_html_e( 'Plan an event of your own', 'eggplant' ); ?> <span aria-hidden="true">&nearr;</span></strong></a>
    </div>
  <?php else : ?>
    <div class="eg-page-heading">
      <p class="eg-eyebrow"><?php echo esc_html( $title ); ?></p>
      <h1><?php echo esc_html( $pages[ $view ] ); ?></h1>
      <?php if ( 'events' === $view ) : ?>
        <p><?php esc_html_e( 'Find out what’s on and pick your next night out.', 'eggplant' ); ?></p>
      <?php elseif ( 'gallery' === $view ) : ?>
        <p><?php esc_html_e( 'Step inside. Explore the spaces, the details, and the moments that bring our venue to life.', 'eggplant' ); ?></p>
      <?php elseif ( 'bookings' === $view ) : ?>
        <p><?php echo ! empty( $settings['show_booking_form'] )
          ? esc_html__( 'Find an open date, choose your space, and send us a booking request.', 'eggplant' )
          : esc_html__( 'Check which dates and spaces are available.', 'eggplant' ); ?></p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ( 'about' === $view ) : ?>
    <div class="eg-portal-panel eg-portal-copy">
      <?php if ( ! empty( $settings['about_info'] ) ) : ?>
        <?php echo wp_kses_post( wpautop( $settings['about_info'] ) ); ?>
      <?php else : ?>
        <p><?php esc_html_e( 'Join us for an upcoming event or explore availability for your own booking.', 'eggplant' ); ?></p>
      <?php endif; ?>
      <div class="eg-portal-actions">
        <a class="eg-portal-button" href="<?php echo esc_url( Eggplant_Frontend::portal_url( 'events' ) ); ?>"><?php esc_html_e( 'Upcoming Events', 'eggplant' ); ?></a>
        <a class="eg-portal-button eg-portal-button--outline" href="<?php echo esc_url( Eggplant_Frontend::portal_url( 'bookings' ) ); ?>"><?php esc_html_e( 'Bookings', 'eggplant' ); ?></a>
      </div>
    </div>
  <?php elseif ( 'events' === $view ) : ?>
    <?php include __DIR__ . '/upcoming-events.php'; ?>
  <?php elseif ( 'gallery' === $view ) : ?>
    <?php include __DIR__ . '/gallery.php'; ?>
  <?php elseif ( 'bookings' === $view ) : ?>
    <?php $floors = Eggplant_Floor_Calendar::floor_names(); ?>
    <?php include __DIR__ . '/calendar.php'; ?>

    <!-- BOOKING FORM -->
    <?php if ( ! empty( $settings['show_booking_form'] ) ) : ?>
    <section class="eg-booking-section" id="eg-booking-section">
      <h2 class="eg-section-title"><?php esc_html_e( 'Request a Booking', 'eggplant' ); ?></h2>
      <form class="eg-booking-form" id="eg-booking-form" novalidate>

        <div class="eg-form-row">
          <label for="eg-name"><?php esc_html_e( 'Full Name *', 'eggplant' ); ?></label>
          <input type="text" id="eg-name" name="name" required autocomplete="name">
        </div>

        <div class="eg-form-row">
          <label for="eg-email"><?php esc_html_e( 'Email Address *', 'eggplant' ); ?></label>
          <input type="email" id="eg-email" name="email" required autocomplete="email">
        </div>

        <div class="eg-form-row">
          <label for="eg-phone"><?php esc_html_e( 'Phone Number', 'eggplant' ); ?></label>
          <input type="tel" id="eg-phone" name="phone" autocomplete="tel">
        </div>

        <div class="eg-form-row">
          <label for="eg-event-type"><?php esc_html_e( 'Type of Event', 'eggplant' ); ?></label>
          <input type="text" id="eg-event-type" name="event_type" placeholder="<?php esc_attr_e( 'e.g. Concert, Comedy Show, Private Party…', 'eggplant' ); ?>">
        </div>

        <div class="eg-form-row">
          <label for="eg-event-date"><?php esc_html_e( 'Preferred Date', 'eggplant' ); ?></label>
          <input type="date" id="eg-event-date" name="event_date" required>
        </div>

        <div class="eg-form-row">
          <label for="eg-floor"><?php esc_html_e( 'Floor *', 'eggplant' ); ?></label>
          <select id="eg-floor" name="floor" required>
            <option value=""><?php esc_html_e( '— Select a floor —', 'eggplant' ); ?></option>
            <?php foreach ( Eggplant_Floor_Calendar::booking_floor_names() as $floor_key => $floor_name ) : ?>
              <option value="<?php echo esc_attr( $floor_key ); ?>"><?php echo esc_html( $floor_name ); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="eg-form-row">
          <label for="eg-message"><?php esc_html_e( 'Tell us about your event', 'eggplant' ); ?></label>
          <textarea id="eg-message" name="message" rows="5" placeholder="<?php esc_attr_e( 'Expected attendance, equipment needs, special requests…', 'eggplant' ); ?>"></textarea>
        </div>

        <div class="eg-form-row">
          <button type="submit" class="eg-btn eg-btn--primary" id="eg-booking-submit"><?php esc_html_e( 'Send Booking Request', 'eggplant' ); ?></button>
        </div>

        <div id="eg-booking-response" role="alert" aria-live="assertive"></div>
      </form>
    </section>
    <?php endif; ?>
    <?php include __DIR__ . '/event-modal.php'; ?>
  <?php endif; ?>
  </div>
</main>

<footer class="eg-site-footer">
  <div class="eg-container">
    <span><?php echo esc_html( $title ); ?></span>
    <a href="<?php echo esc_url( Eggplant_Frontend::portal_url( 'events' ) ); ?>"><?php esc_html_e( 'See what’s on', 'eggplant' ); ?> <span aria-hidden="true">&nearr;</span></a>
  </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
