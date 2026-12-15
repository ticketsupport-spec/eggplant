<?php
/**
 * Front-page template – takes over the entire WordPress page.
 * Renders the event-center portal: carousel, calendar, booking form.
 *
 * @since 1.0.0
 * @package Eggplant
 */

if ( ! defined( 'WPINC' ) ) {
  die;
}

$settings = Eggplant_Settings::get_all();
$events   = Eggplant_DB::get_active_events();
$title    = $settings['portal_title'] ?? 'Event Center';
$floors   = Eggplant_Floor_Calendar::floor_names();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo( 'charset' ); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo esc_html( $title ); ?></title>
  <?php wp_head(); ?>
</head>
<body class="eg-portal-page">

<!-- ======================================================
     CAROUSEL
====================================================== -->
<?php if ( ! empty( $events ) ) : ?>
<section class="eg-carousel" aria-label="<?php esc_attr_e( 'Upcoming Events', 'eggplant' ); ?>">
  <div class="eg-carousel__track" id="eg-carousel-track">
    <?php foreach ( $events as $event ) : ?>
    <article class="eg-carousel__slide">
      <?php if ( $event['link_url'] ) : ?>
        <a href="<?php echo esc_url( $event['link_url'] ); ?>" class="eg-carousel__link" target="_blank" rel="noopener noreferrer">
      <?php endif; ?>

      <?php if ( $event['image_url'] ) : ?>
        <div class="eg-carousel__img-wrap">
          <img src="<?php echo esc_url( $event['image_url'] ); ?>" alt="<?php echo esc_attr( $event['title'] ); ?>" loading="lazy">
        </div>
      <?php endif; ?>

      <div class="eg-carousel__content">
        <h2 class="eg-carousel__title"><?php echo esc_html( $event['title'] ); ?></h2>
        <?php if ( $event['description'] ) : ?>
          <p class="eg-carousel__desc"><?php echo wp_kses_post( $event['description'] ); ?></p>
        <?php endif; ?>
        <?php if ( $event['start_date'] ) : ?>
          <p class="eg-carousel__date">
            <?php
            echo esc_html(
              date_i18n( get_option( 'date_format' ), strtotime( $event['start_date'] ) ) .
              ( $event['end_date'] ? ' – ' . date_i18n( get_option( 'date_format' ), strtotime( $event['end_date'] ) ) : '' )
            );
            ?>
          </p>
        <?php endif; ?>
      </div>

      <?php if ( $event['link_url'] ) : ?>
        </a>
      <?php endif; ?>
      <?php if ( ! empty( $event['ticket_url'] ) && esc_url( $event['ticket_url'], array( 'http', 'https' ) ) ) : ?>
        <a href="<?php echo esc_url( $event['ticket_url'], array( 'http', 'https' ) ); ?>" class="eg-btn eg-btn--primary eg-carousel__tickets" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get Tickets', 'eggplant' ); ?></a>
      <?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>

  <?php if ( count( $events ) > 1 ) : ?>
  <button class="eg-carousel__btn eg-carousel__btn--prev" aria-label="<?php esc_attr_e( 'Previous', 'eggplant' ); ?>">&#10094;</button>
  <button class="eg-carousel__btn eg-carousel__btn--next" aria-label="<?php esc_attr_e( 'Next', 'eggplant' ); ?>">&#10095;</button>
  <div class="eg-carousel__dots" id="eg-carousel-dots">
    <?php foreach ( $events as $i => $_ ) : ?>
    <button class="eg-carousel__dot <?php echo $i === 0 ? 'eg-carousel__dot--active' : ''; ?>"
            aria-label="<?php /* translators: %d: slide number */ echo esc_attr( sprintf( __( 'Slide %d', 'eggplant' ), $i + 1 ) ); ?>"
            data-index="<?php echo esc_attr( $i ); ?>"></button>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>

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

<!-- ======================================================
     MAIN CONTENT: CALENDAR + BOOKING FORM
====================================================== -->
<main class="eg-main">
  <div class="eg-container">

    <!-- FRONT PAGE INFO -->
    <?php if ( ! empty( $settings['front_page_info'] ) ) : ?>
    <div class="eg-front-info">
      <?php echo wp_kses_post( $settings['front_page_info'] ); ?>
    </div>
    <?php endif; ?>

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

  </div><!-- .eg-container -->
</main>

<?php include __DIR__ . '/event-modal.php'; ?>

<?php wp_footer(); ?>
</body>
</html>
