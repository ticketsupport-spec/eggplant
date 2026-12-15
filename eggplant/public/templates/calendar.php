    <!-- CALENDAR -->
    <section class="eg-calendar-section">
      <h2 class="eg-section-title"><?php esc_html_e( 'Availability Calendar', 'eggplant' ); ?></h2>

      <!-- Legend -->
      <ul class="eg-legend">
        <li><span class="eg-legend__dot eg-legend__dot--available"></span><?php esc_html_e( 'Available', 'eggplant' ); ?></li>
        <li><span class="eg-legend__dot eg-legend__dot--private"></span><?php esc_html_e( 'Private Event', 'eggplant' ); ?></li>
        <li><span class="eg-legend__dot eg-legend__dot--public"></span><?php esc_html_e( 'Public Event (click for details)', 'eggplant' ); ?></li>
        <li><span class="eg-legend__dot eg-legend__dot--blocked"></span><?php esc_html_e( 'Unavailable', 'eggplant' ); ?></li>
      </ul>
      <p class="eg-calendar__hint">
        <?php
        echo esc_html( sprintf(
          /* translators: 1: floor 1 name, 2: floor 2 name */
          __( 'Each day shows %1$s (top) and %2$s (bottom). One event per floor per day.', 'eggplant' ),
          $floors['floor_1'],
          $floors['floor_2']
        ) );
        ?>
      </p>

      <!-- Calendar nav -->
      <div class="eg-calendar__nav">
        <button id="eg-cal-prev" aria-label="<?php esc_attr_e( 'Previous month', 'eggplant' ); ?>">&#8592;</button>
        <span   id="eg-cal-heading"></span>
        <button id="eg-cal-next" aria-label="<?php esc_attr_e( 'Next month', 'eggplant' ); ?>">&#8594;</button>
      </div>

      <!-- Calendar grid -->
      <div class="eg-calendar__grid-wrap">
        <div class="eg-calendar__weekdays">
          <?php
          $days = array( 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' );
          foreach ( $days as $d ) {
            echo '<div class="eg-calendar__weekday">' . esc_html__( $d, 'eggplant' ) . '</div>';
          }
          ?>
        </div>
        <div class="eg-calendar__grid" id="eg-calendar-grid" aria-live="polite"></div>
      </div>

      <!-- Slot detail panel -->
      <div class="eg-slot-detail" id="eg-slot-detail" aria-live="polite" hidden>
        <h3 id="eg-slot-detail-date"></h3>
        <ul id="eg-slot-detail-list"></ul>
        <?php if ( ! empty( $settings['show_booking_form'] ) ) : ?>
        <button class="eg-btn eg-btn--primary" id="eg-slot-book-btn"><?php esc_html_e( 'Request to Book This Date', 'eggplant' ); ?></button>
        <?php endif; ?>
      </div>
    </section>
