<?php
/** @package Eggplant */

if ( ! defined( 'WPINC' ) ) {
  die;
}

$events = Eggplant_DB::get_upcoming_events();
$date_format = get_option( 'date_format' );
$timezone = wp_timezone();
?>
<?php if ( ! $events ) : ?>
  <div class="eg-portal-panel">
    <h2><?php esc_html_e( 'Nothing on the calendar just yet.', 'eggplant' ); ?></h2>
    <p><?php esc_html_e( 'Check back for new dates, or book the space for an event of your own.', 'eggplant' ); ?></p>
    <a class="eg-portal-button eg-portal-button--outline" href="<?php echo esc_url( Eggplant_Frontend::portal_url( 'bookings' ) ); ?>"><?php esc_html_e( 'View availability', 'eggplant' ); ?></a>
  </div>
<?php else : ?>
  <div class="eg-event-list">
  <?php foreach ( $events as $event ) :
    $start = new DateTimeImmutable( $event['start_date'], $timezone );
    $end = ! empty( $event['end_date'] ) && $event['end_date'] > $event['start_date'] ? new DateTimeImmutable( $event['end_date'], $timezone ) : null;
    $image = esc_url( $event['image_url'], array( 'http', 'https' ) );
    $video = empty( $event['video_id'] ) ? '' : esc_url( (string) wp_get_attachment_url( (int) $event['video_id'] ), array( 'http', 'https' ) );
    $details = esc_url( $event['link_url'] );
    $tickets = esc_url( $event['ticket_url'], array( 'http', 'https' ) );
    ?>
    <article class="eg-event-card">
      <?php if ( $video ) : ?>
        <a class="eg-event-card__media eg-event-card__trailer" href="<?php echo $video; ?>"
           data-title="<?php echo esc_attr( $event['title'] ); ?>"
           aria-label="<?php /* translators: %s: event title. */ echo esc_attr( sprintf( __( 'Play video for %s', 'eggplant' ), $event['title'] ) ); ?>">
      <?php else : ?>
        <div class="eg-event-card__media">
      <?php endif; ?>
        <?php if ( $image ) : ?>
          <img src="<?php echo $image; ?>" alt="" loading="lazy" decoding="async">
        <?php else : ?>
          <span class="eg-event-card__day" aria-hidden="true"><?php echo esc_html( wp_date( 'd', $start->getTimestamp(), $timezone ) ); ?></span>
        <?php endif; ?>
        <?php if ( $video ) : ?>
          <span class="eg-event-card__play"><span aria-hidden="true">&#9654;</span> <?php esc_html_e( 'Play video', 'eggplant' ); ?></span>
        <?php endif; ?>
      <?php echo $video ? '</a>' : '</div>'; ?>
      <div class="eg-event-card__body">
        <p class="eg-eyebrow">
          <time datetime="<?php echo esc_attr( $event['start_date'] ); ?>"><?php echo esc_html( wp_date( $date_format, $start->getTimestamp(), $timezone ) ); ?></time>
          <?php if ( $end ) : ?>
            &ndash; <time datetime="<?php echo esc_attr( $event['end_date'] ); ?>"><?php echo esc_html( wp_date( $date_format, $end->getTimestamp(), $timezone ) ); ?></time>
          <?php endif; ?>
        </p>
        <h2><?php echo esc_html( $event['title'] ); ?></h2>
        <?php if ( $event['description'] ) : ?>
          <div class="eg-event-card__description"><?php echo wp_kses_post( wpautop( $event['description'] ) ); ?></div>
        <?php endif; ?>
        <?php if ( $tickets || $details ) : ?>
          <div class="eg-portal-actions">
            <?php if ( $tickets ) : ?>
              <a class="eg-portal-button" href="<?php echo $tickets; ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get Tickets', 'eggplant' ); ?></a>
            <?php endif; ?>
            <?php if ( $details ) : ?>
              <a class="eg-portal-button eg-portal-button--outline" href="<?php echo $details; ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Event Details', 'eggplant' ); ?></a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
  <dialog class="eg-trailer-dialog" id="eg-trailer-dialog" aria-labelledby="eg-trailer-title">
    <div class="eg-trailer-dialog__header">
      <h2 id="eg-trailer-title"></h2>
      <form method="dialog"><button class="eg-portal-button eg-portal-button--outline" autofocus><?php esc_html_e( 'Close video', 'eggplant' ); ?></button></form>
    </div>
    <video controls playsinline preload="none"></video>
    <p id="eg-trailer-error" role="status" hidden><?php esc_html_e( 'This clip could not be played here.', 'eggplant' ); ?></p>
    <p><a id="eg-trailer-file"><?php esc_html_e( 'Open video file', 'eggplant' ); ?></a></p>
  </dialog>
<?php endif; ?>
