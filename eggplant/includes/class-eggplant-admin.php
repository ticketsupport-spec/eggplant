<?php

/**
 * Registers and renders all admin pages for the Eggplant plugin.
 *
 * @since 1.0.0
 * @package Eggplant
 */

class Eggplant_Admin {

  public function __construct() {
    add_action( 'admin_menu',            array( $this, 'add_menus' ) );
    add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    add_action( 'admin_post_eggplant_delete_booking', array( $this, 'handle_delete_booking' ) );

    // AJAX handlers for admin actions.
    add_action( 'wp_ajax_eggplant_admin_add_slot',    array( $this, 'ajax_add_slot' ) );
    add_action( 'wp_ajax_eggplant_admin_update_slot', array( $this, 'ajax_update_slot' ) );
    add_action( 'wp_ajax_eggplant_admin_delete_slot', array( $this, 'ajax_delete_slot' ) );
    add_action( 'wp_ajax_eggplant_admin_get_slots',   array( $this, 'ajax_get_slots' ) );

    add_action( 'wp_ajax_eggplant_admin_save_event',   array( $this, 'ajax_save_event' ) );
    add_action( 'wp_ajax_eggplant_admin_delete_event', array( $this, 'ajax_delete_event' ) );
    add_action( 'wp_ajax_eggplant_admin_get_event',    array( $this, 'ajax_get_event' ) );

    add_action( 'wp_ajax_eggplant_admin_update_booking', array( $this, 'ajax_update_booking' ) );
    add_action( 'wp_ajax_eggplant_admin_reply_booking',  array( $this, 'ajax_reply_booking' ) );
  }

  // ------------------------------------------------------------------ menus

  public function add_menus(): void {
    add_menu_page(
      __( 'Event Portal', 'eggplant' ),
      __( 'Event Portal', 'eggplant' ),
      'manage_options',
      'eggplant',
      array( $this, 'page_dashboard' ),
      'dashicons-calendar-alt',
      6
    );

    add_submenu_page(
      'eggplant',
      __( 'Time Slots', 'eggplant' ),
      __( 'Time Slots', 'eggplant' ),
      'manage_options',
      'eggplant-slots',
      array( $this, 'page_slots' )
    );

    add_submenu_page(
      'eggplant',
      __( 'Events / Ads', 'eggplant' ),
      __( 'Events / Ads', 'eggplant' ),
      'manage_options',
      'eggplant-events',
      array( $this, 'page_events' )
    );

    add_submenu_page(
      'eggplant',
      __( 'Booking Requests', 'eggplant' ),
      __( 'Booking Requests', 'eggplant' ),
      'manage_options',
      'eggplant-bookings',
      array( $this, 'page_bookings' )
    );

    add_submenu_page(
      'eggplant',
      __( 'Operations', 'eggplant' ),
      __( 'Operations', 'eggplant' ),
      'manage_options',
      'eggplant-operations',
      array( $this, 'page_operations' )
    );

    add_submenu_page(
      'eggplant',
      __( 'Staff', 'eggplant' ),
      __( 'Staff', 'eggplant' ),
      'manage_options',
      'eggplant-staff',
      array( 'Eggplant_Payroll', 'render_staff_page' )
    );

    add_submenu_page(
      'eggplant',
      __( 'Payroll', 'eggplant' ),
      __( 'Payroll', 'eggplant' ),
      'manage_options',
      'eggplant-payroll',
      array( 'Eggplant_Payroll', 'render_payroll_page' )
    );

    add_submenu_page(
      'eggplant',
      __( 'Staff Clock', 'eggplant' ),
      __( 'Staff Clock', 'eggplant' ),
      'manage_options',
      'eggplant-staff-clock',
      array( $this, 'page_staff_clock' )
    );

    add_submenu_page(
      'eggplant',
      __( 'Settings', 'eggplant' ),
      __( 'Settings', 'eggplant' ),
      'manage_options',
      'eggplant-settings',
      array( $this, 'page_settings' )
    );

    // POS admin pages are registered by Eggplant_POS_Admin.
    add_action( 'admin_menu', array( 'Eggplant_POS_Admin', 'add_menus' ), 12 );
  }

  // ------------------------------------------------------------------ assets

  public function enqueue_assets( string $hook ): void {
    $pages = array(
      'toplevel_page_eggplant',
      'event-portal_page_eggplant-slots',
      'event-portal_page_eggplant-events',
      'event-portal_page_eggplant-bookings',
      'event-portal_page_eggplant-operations',
      'event-portal_page_eggplant-staff',
      'event-portal_page_eggplant-payroll',
      'event-portal_page_eggplant-staff-clock',
      'event-portal_page_eggplant-settings',
      'event-portal_page_eggplant-ticketing-dashboard',
      'event-portal_page_eggplant-ticketing-events',
      'event-portal_page_eggplant-ticketing-discounts',
      'event-portal_page_eggplant-ticketing-orders',
      'event-portal_page_eggplant-ticketing-scans',
      'event-portal_page_eggplant-ticketing-settlements',
      'event-portal_page_eggplant-pos-items',
      'event-portal_page_eggplant-pos-sales',
      'event-portal_page_eggplant-pos-inventory',
      'event-portal_page_eggplant-pos-profit',
    );
    if ( ! in_array( $hook, $pages, true ) ) {
      return;
    }

    if ( in_array( $hook, array( 'event-portal_page_eggplant-events', 'event-portal_page_eggplant-settings' ), true ) ) {
      wp_enqueue_media();
    }

    wp_enqueue_style(
      'eggplant-admin',
      EGGPLANT_PLUGIN_URL . 'admin/css/admin.css',
      array(),
      EGGPLANT_VERSION
    );

    wp_enqueue_script(
      'eggplant-admin',
      EGGPLANT_PLUGIN_URL . 'admin/js/admin.js',
      array( 'jquery' ),
      EGGPLANT_VERSION,
      true
    );

    wp_localize_script( 'eggplant-admin', 'EggplantAdmin', array(
      'ajaxUrl' => admin_url( 'admin-ajax.php' ),
      'nonce'   => wp_create_nonce( 'eggplant_admin_nonce' ),
      'floors'  => Eggplant_Floor_Calendar::booking_floor_names(),
    ) );
  }

  // ------------------------------------------------------------------ page: dashboard

  public function page_dashboard(): void {
    $bookings = Eggplant_DB::get_all_bookings();
    $new_count = count( array_filter( $bookings, fn( $b ) => $b['status'] === 'new' ) );
    $slots     = Eggplant_DB::get_all_slots();
    $events    = Eggplant_DB::get_all_events();
    $tasks     = Eggplant_DB::get_active_tasks();
    $overdue_count = count(
      array_filter(
        $tasks,
        static function ( $task ) {
          $status = Eggplant_Operations::get_task_status( $task );
          return ! empty( $status['is_overdue'] );
        }
      )
    );
    $settings = Eggplant_Settings::get_all();
    $box_office_url = $settings['box_office_url'] ?? '';
    $ticket_scanner_url = $settings['ticket_scanner_url'] ?? '';
    $staff_entries = Eggplant_DB::get_recent_staff_checkins( 100 );
    $checked_in_count = count(
      array_filter(
        $staff_entries,
        static function ( $entry ) {
          return empty( $entry['clock_out_at'] ) || '0000-00-00 00:00:00' === $entry['clock_out_at'];
        }
      )
    );
    $low_stock_count = count( Eggplant_POS::get_low_stock_items() );
    ?>
    <div class="wrap eg-admin">
      <h1><?php esc_html_e( 'Event Portal – Dashboard', 'eggplant' ); ?></h1>
      <div class="eg-dash-cards">
        <div class="eg-dash-card">
          <span class="eg-dash-number"><?php echo count( $slots ); ?></span>
          <span class="eg-dash-label"><?php esc_html_e( 'Time Slots', 'eggplant' ); ?></span>
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-slots' ) ); ?>"><?php esc_html_e( 'Manage', 'eggplant' ); ?></a>
        </div>
        <div class="eg-dash-card">
          <span class="eg-dash-number"><?php echo count( $events ); ?></span>
          <span class="eg-dash-label"><?php esc_html_e( 'Events / Ads', 'eggplant' ); ?></span>
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-events' ) ); ?>"><?php esc_html_e( 'Manage', 'eggplant' ); ?></a>
        </div>
        <div class="eg-dash-card <?php echo $new_count ? 'eg-dash-card--alert' : ''; ?>">
          <span class="eg-dash-number"><?php echo $new_count; ?></span>
          <span class="eg-dash-label"><?php esc_html_e( 'New Booking Requests', 'eggplant' ); ?></span>
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-bookings' ) ); ?>"><?php esc_html_e( 'View All', 'eggplant' ); ?></a>
        </div>
        <div class="eg-dash-card <?php echo $overdue_count ? 'eg-dash-card--alert' : ''; ?>">
          <span class="eg-dash-number"><?php echo esc_html( $overdue_count ); ?></span>
          <span class="eg-dash-label"><?php esc_html_e( 'Overdue Tasks', 'eggplant' ); ?></span>
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-operations' ) ); ?>"><?php esc_html_e( 'Manage', 'eggplant' ); ?></a>
        </div>
        <div class="eg-dash-card">
          <span class="eg-dash-number"><?php echo esc_html( $checked_in_count ); ?></span>
          <span class="eg-dash-label"><?php esc_html_e( 'Staff Checked In', 'eggplant' ); ?></span>
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-staff-clock' ) ); ?>"><?php esc_html_e( 'View Clock', 'eggplant' ); ?></a>
        </div>
        <div class="eg-dash-card <?php echo $low_stock_count ? 'eg-dash-card--alert' : ''; ?>">
          <span class="eg-dash-number"><?php echo esc_html( $low_stock_count ); ?></span>
          <span class="eg-dash-label"><?php esc_html_e( 'POS Low-Stock Items', 'eggplant' ); ?></span>
          <a href="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-pos-inventory' ) ); ?>"><?php esc_html_e( 'View Inventory', 'eggplant' ); ?></a>
        </div>
      </div>

      <?php if ( $box_office_url || $ticket_scanner_url ) : ?>
      <div class="eg-card">
        <h2><?php esc_html_e( 'Ticketing Quick Links', 'eggplant' ); ?></h2>
        <p>
          <?php if ( $box_office_url ) : ?>
            <a class="button button-primary" href="<?php echo esc_url( $box_office_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Box Office Page', 'eggplant' ); ?></a>
          <?php endif; ?>
          <?php if ( $ticket_scanner_url ) : ?>
            <a class="button" href="<?php echo esc_url( $ticket_scanner_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open Ticket Scanner Page', 'eggplant' ); ?></a>
          <?php endif; ?>
        </p>
      </div>
      <?php endif; ?>
      <?php
      $pos_url = $settings['pos_url'] ?? '';
      if ( $pos_url ) : ?>
      <div class="eg-card">
        <h2><?php esc_html_e( 'Point of Sale', 'eggplant' ); ?></h2>
        <p>
          <a class="button button-primary" href="<?php echo esc_url( $pos_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open POS Terminal', 'eggplant' ); ?></a>
          <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-pos-items' ) ); ?>"><?php esc_html_e( 'Manage Items', 'eggplant' ); ?></a>
          <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-pos-sales' ) ); ?>"><?php esc_html_e( 'Sales Report', 'eggplant' ); ?></a>
          <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-pos-inventory' ) ); ?>"><?php esc_html_e( 'Inventory', 'eggplant' ); ?></a>
        </p>
      </div>
      <?php endif; ?>
    </div>
    <?php
  }

  // ------------------------------------------------------------------ page: time slots

  public function page_slots(): void {
    ?>
    <div class="wrap eg-admin">
      <h1><?php esc_html_e( 'Time Slots', 'eggplant' ); ?></h1>

      <!-- Add slot form -->
      <div class="eg-card" id="eg-add-slot-card">
        <h2 id="eg-slot-form-title"><?php esc_html_e( 'Add Time Slot', 'eggplant' ); ?></h2>
        <form id="eg-add-slot-form">
          <input type="hidden" id="eg-slot-id" value="">
          <div class="eg-form-row">
            <label><?php esc_html_e( 'Date', 'eggplant' ); ?></label>
            <input type="date" id="eg-slot-date" required>
          </div>
          <div class="eg-form-row">
            <label><?php esc_html_e( 'Start Time', 'eggplant' ); ?></label>
            <input type="time" id="eg-slot-start" required>
          </div>
          <div class="eg-form-row">
            <label><?php esc_html_e( 'End Time', 'eggplant' ); ?></label>
            <input type="time" id="eg-slot-end" required>
          </div>
          <div class="eg-form-row">
            <label for="eg-slot-floor"><?php esc_html_e( 'Floor', 'eggplant' ); ?></label>
            <select id="eg-slot-floor" required>
              <?php foreach ( Eggplant_Floor_Calendar::booking_floor_names() as $key => $name ) : ?>
                <option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $name ); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="eg-form-row">
            <label><?php esc_html_e( 'Label (optional)', 'eggplant' ); ?></label>
            <input type="text" id="eg-slot-label" placeholder="<?php esc_attr_e( 'e.g. Evening Show', 'eggplant' ); ?>">
          </div>
          <div class="eg-form-row">
            <label for="eg-slot-notes"><?php esc_html_e( 'Event Notes (admin only)', 'eggplant' ); ?></label>
            <textarea id="eg-slot-notes" rows="4" aria-describedby="eg-slot-notes-help"></textarea>
          </div>
          <p class="description" id="eg-slot-notes-help"><?php esc_html_e( 'Save special requests or information for this event. Notes are only visible to administrators, even for public events. Use Edit to update or clear them later.', 'eggplant' ); ?></p>
          <div class="eg-form-row">
            <label for="eg-slot-ticket-url"><?php esc_html_e( 'Ticket Sales URL', 'eggplant' ); ?></label>
            <input type="url" id="eg-slot-ticket-url" placeholder="https://">
          </div>
          <p class="description"><?php esc_html_e( 'Copied to Events / Ads when you add or update an advertisement for this slot.', 'eggplant' ); ?></p>
          <div class="eg-form-row">
            <label><?php esc_html_e( 'Status', 'eggplant' ); ?></label>
            <select id="eg-slot-status">
              <option value="available"><?php esc_html_e( 'Available', 'eggplant' ); ?></option>
              <option value="held"><?php esc_html_e( 'Hold', 'eggplant' ); ?></option>
              <option value="booked"><?php esc_html_e( 'Booked', 'eggplant' ); ?></option>
            </select>
          </div>
          <div class="eg-form-row">
            <label for="eg-slot-visibility"><?php esc_html_e( 'Event Type', 'eggplant' ); ?></label>
            <select id="eg-slot-visibility">
              <option value="private"><?php esc_html_e( 'PRIVATE EVENT (purple blackout, details hidden)', 'eggplant' ); ?></option>
              <option value="public"><?php esc_html_e( 'PUBLIC EVENT (label, times and image shown)', 'eggplant' ); ?></option>
            </select>
          </div>
          <div class="eg-slot-public-fields" hidden>
            <div class="eg-form-row">
              <label for="eg-slot-image"><?php esc_html_e( 'Calendar Image', 'eggplant' ); ?></label>
              <span class="eg-media-field">
                <input type="url" id="eg-slot-image" placeholder="https://">
                <button type="button" class="button eg-media-pick" data-target="#eg-slot-image"><?php esc_html_e( 'Upload / Choose Image', 'eggplant' ); ?></button>
                <button type="button" class="button eg-media-clear" data-target="#eg-slot-image"><?php esc_html_e( 'Remove', 'eggplant' ); ?></button>
              </span>
            </div>
            <div class="eg-form-row">
              <label></label>
              <img class="eg-media-preview" data-for="#eg-slot-image" alt="" hidden>
            </div>
            <p class="description"><?php esc_html_e( 'When booked, the image covers this day on the public and admin calendars. Leave empty to use the Public Event color.', 'eggplant' ); ?></p>
          </div>
          <div class="eg-form-row">
            <label for="eg-slot-add-event"><?php esc_html_e( 'Events / Ads', 'eggplant' ); ?></label>
            <label><input type="checkbox" id="eg-slot-add-event"> <?php esc_html_e( 'Also add / update Events / Ads for this slot', 'eggplant' ); ?></label>
          </div>
          <p class="description"><?php esc_html_e( 'Publishes the label, image, ticket sales URL, date, times and floor in Events / Ads, even for a private slot. Admin-only notes are never copied. Leave unchecked to keep Events / Ads unchanged.', 'eggplant' ); ?></p>
          <button type="submit" class="button button-primary" id="eg-slot-submit"><?php esc_html_e( 'Add Slot', 'eggplant' ); ?></button>
          <button type="button" class="button" id="eg-slot-cancel" hidden><?php esc_html_e( 'Cancel', 'eggplant' ); ?></button>
          <span class="eg-msg" id="eg-add-slot-msg"></span>
        </form>
      </div>

      <!-- Slots table -->
      <div class="eg-card">
        <h2><?php esc_html_e( 'All Time Slots', 'eggplant' ); ?></h2>
        <div class="eg-table-wrap" id="eg-slots-table-wrap">
          <?php $this->render_slots_table(); ?>
        </div>
      </div>
    </div>
    <?php
    Eggplant_Floor_Calendar::render_admin_page( true );
  }

  private function render_slots_table(): void {
    $slots = Eggplant_DB::get_all_slots();
    if ( empty( $slots ) ) {
      echo '<p>' . esc_html__( 'No time slots yet.', 'eggplant' ) . '</p>';
      return;
    }
    ?>
    <table class="widefat striped eg-slots-table">
      <thead>
        <tr>
          <th><?php esc_html_e( 'Date', 'eggplant' ); ?></th>
          <th><?php esc_html_e( 'Start', 'eggplant' ); ?></th>
          <th><?php esc_html_e( 'End', 'eggplant' ); ?></th>
          <th><?php esc_html_e( 'Floor', 'eggplant' ); ?></th>
          <th><?php esc_html_e( 'Label', 'eggplant' ); ?></th>
          <th><?php esc_html_e( 'Event Notes (admin only)', 'eggplant' ); ?></th>
          <th><?php esc_html_e( 'Status', 'eggplant' ); ?></th>
          <th><?php esc_html_e( 'Event Type', 'eggplant' ); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ( $slots as $slot ) : ?>
        <tr id="eg-slot-row-<?php echo esc_attr( $slot['id'] ); ?>">
          <td>
            <?php echo esc_html( $slot['slot_date'] ); ?>
            <div class="eg-slot-actions">
              <button type="button" class="button eg-edit-slot" data-id="<?php echo esc_attr( $slot['id'] ); ?>"><?php esc_html_e( 'Edit', 'eggplant' ); ?></button>
              <button type="button" class="button eg-slot-add-event" data-id="<?php echo esc_attr( $slot['id'] ); ?>"><?php esc_html_e( 'Add / Update Events / Ads', 'eggplant' ); ?></button>
              <button type="button" class="button eg-delete-slot" data-id="<?php echo esc_attr( $slot['id'] ); ?>"><?php esc_html_e( 'Delete', 'eggplant' ); ?></button>
            </div>
          </td>
          <td><?php echo esc_html( substr( $slot['start_time'], 0, 5 ) ); ?></td>
          <td><?php echo esc_html( substr( $slot['end_time'],   0, 5 ) ); ?></td>
          <td>
            <select class="eg-slot-floor-select" data-id="<?php echo esc_attr( $slot['id'] ); ?>" aria-label="<?php esc_attr_e( 'Floor', 'eggplant' ); ?>">
              <?php foreach ( Eggplant_Floor_Calendar::booking_floor_names() as $key => $name ) : ?>
                <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $slot['floor'], $key ); ?>><?php echo esc_html( $name ); ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td><?php echo esc_html( $slot['label'] ); ?></td>
          <td class="eg-slot-notes"><?php echo esc_html( $slot['notes'] ?? '' ); ?></td>
          <td>
            <select class="eg-slot-status-select" data-id="<?php echo esc_attr( $slot['id'] ); ?>">
              <option value="available" <?php selected( $slot['status'], 'available' ); ?>><?php esc_html_e( 'Available', 'eggplant' ); ?></option>
              <option value="held"      <?php selected( $slot['status'], 'held' );      ?>><?php esc_html_e( 'Hold',      'eggplant' ); ?></option>
              <option value="booked"    <?php selected( $slot['status'], 'booked' );    ?>><?php esc_html_e( 'Booked',    'eggplant' ); ?></option>
            </select>
          </td>
          <td>
            <?php $visibility = 'public' === ( $slot['visibility'] ?? '' ) ? 'public' : 'private'; ?>
            <select class="eg-slot-visibility-select" data-id="<?php echo esc_attr( $slot['id'] ); ?>" aria-label="<?php esc_attr_e( 'Event Type', 'eggplant' ); ?>">
              <option value="private" <?php selected( $visibility, 'private' ); ?>><?php esc_html_e( 'Private Event', 'eggplant' ); ?></option>
              <option value="public"  <?php selected( $visibility, 'public' );  ?>><?php esc_html_e( 'Public Event',  'eggplant' ); ?></option>
            </select>
            <?php if ( ! empty( $slot['image_url'] ) ) : ?>
              <img class="eg-slot-thumb" src="<?php echo esc_url( $slot['image_url'] ); ?>" alt="">
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php
  }

  // ------------------------------------------------------------------ page: events

  public function page_events(): void {
    ?>
    <div class="wrap eg-admin">
      <h1><?php esc_html_e( 'Events / Advertisements', 'eggplant' ); ?></h1>

      <div class="eg-card" id="eg-event-form-card">
        <h2 id="eg-event-form-title"><?php esc_html_e( 'Add Event / Advertisement', 'eggplant' ); ?></h2>
        <form id="eg-event-form">
          <input type="hidden" id="eg-event-id" value="">
          <div class="eg-form-row">
            <label><?php esc_html_e( 'Title *', 'eggplant' ); ?></label>
            <input type="text" id="eg-event-title" required>
          </div>
          <div class="eg-form-row">
            <label><?php esc_html_e( 'Description', 'eggplant' ); ?></label>
            <textarea id="eg-event-description" rows="3"></textarea>
          </div>
          <div class="eg-form-row">
            <label for="eg-event-image-url"><?php esc_html_e( 'Event Image', 'eggplant' ); ?></label>
            <input type="url" id="eg-event-image-url">
            <button type="button" class="button eg-choose-image" data-input="eg-event-image-url"><?php esc_html_e( 'Upload / Choose Image', 'eggplant' ); ?></button>
          </div>
          <div class="eg-form-row">
            <span><?php esc_html_e( 'Event Video (optional)', 'eggplant' ); ?></span>
            <input type="hidden" id="eg-event-video-id">
            <div>
              <button type="button" class="button" id="eg-choose-video"><?php esc_html_e( 'Upload / Choose Video', 'eggplant' ); ?></button>
              <button type="button" class="button" id="eg-remove-video" disabled><?php esc_html_e( 'Remove Video', 'eggplant' ); ?></button>
              <span id="eg-event-video-name" aria-live="polite"></span>
            </div>
            <p class="description"><?php esc_html_e( 'Choose a short MP4 or WebM clip. Visitors can play it by clicking the event image.', 'eggplant' ); ?></p>
          </div>
          <div class="eg-form-row">
            <label><?php esc_html_e( 'Link URL', 'eggplant' ); ?></label>
            <input type="url" id="eg-event-link-url">
          </div>
          <div class="eg-form-row">
            <label for="eg-event-ticket-url"><?php esc_html_e( 'Ticket Sales URL', 'eggplant' ); ?></label>
            <input type="url" id="eg-event-ticket-url">
            <p class="description"><?php esc_html_e( 'Adds a Get Tickets button to this event or advertisement.', 'eggplant' ); ?></p>
          </div>
          <div class="eg-form-row">
            <label for="eg-event-start-date"><?php esc_html_e( 'Event Date', 'eggplant' ); ?></label>
            <input type="date" id="eg-event-start-date">
            <p class="description"><?php esc_html_e( 'Active events need a date to appear on Upcoming Events.', 'eggplant' ); ?></p>
          </div>
          <div class="eg-form-row">
            <label><?php esc_html_e( 'End Date', 'eggplant' ); ?></label>
            <input type="date" id="eg-event-end-date">
          </div>
          <div class="eg-form-row">
            <label for="eg-event-sort"><?php esc_html_e( 'Sort Order (Same Date)', 'eggplant' ); ?></label>
            <input type="number" id="eg-event-sort" value="0" min="0">
          </div>
          <div class="eg-form-row">
            <label><?php esc_html_e( 'Active', 'eggplant' ); ?></label>
            <input type="checkbox" id="eg-event-active" checked>
          </div>
          <button type="submit" class="button button-primary" id="eg-event-submit"><?php esc_html_e( 'Add Event', 'eggplant' ); ?></button>
          <button type="button" class="button" id="eg-event-cancel" style="display:none"><?php esc_html_e( 'Cancel', 'eggplant' ); ?></button>
          <span class="eg-msg" id="eg-event-msg"></span>
        </form>
      </div>

      <div class="eg-card">
        <h2><?php esc_html_e( 'All Events / Ads', 'eggplant' ); ?></h2>
        <div id="eg-events-table-wrap">
          <?php $this->render_events_table(); ?>
        </div>
      </div>
    </div>
    <?php
  }

  private function render_events_table(): void {
    $events = Eggplant_DB::get_all_events();
    if ( empty( $events ) ) {
      echo '<p>' . esc_html__( 'No events yet.', 'eggplant' ) . '</p>';
      return;
    }
    ?>
    <table class="widefat striped">
      <thead>
        <tr>
          <th><?php esc_html_e( 'Image', 'eggplant' ); ?></th>
          <th><?php esc_html_e( 'Title', 'eggplant' ); ?></th>
          <th><?php esc_html_e( 'Dates', 'eggplant' ); ?></th>
          <th><?php esc_html_e( 'Order', 'eggplant' ); ?></th>
          <th><?php esc_html_e( 'Active', 'eggplant' ); ?></th>
          <th><?php esc_html_e( 'Actions', 'eggplant' ); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ( $events as $event ) : ?>
        <tr id="eg-event-row-<?php echo esc_attr( $event['id'] ); ?>">
          <td>
            <?php if ( $event['image_url'] ) : ?>
            <img src="<?php echo esc_url( $event['image_url'] ); ?>" style="max-width:80px;max-height:50px;object-fit:cover;" alt="">
            <?php endif; ?>
          </td>
          <td><?php echo esc_html( $event['title'] ); ?></td>
          <td><?php echo esc_html( ( $event['start_date'] ?: '' ) . ( $event['end_date'] ? ' – ' . $event['end_date'] : '' ) ); ?></td>
          <td><?php echo esc_html( $event['sort_order'] ); ?></td>
          <td><?php echo $event['active'] ? '✅' : '❌'; ?></td>
          <td>
            <button class="button eg-edit-event" data-id="<?php echo esc_attr( $event['id'] ); ?>"><?php esc_html_e( 'Edit', 'eggplant' ); ?></button>
            <button class="button eg-delete-event" data-id="<?php echo esc_attr( $event['id'] ); ?>"><?php esc_html_e( 'Delete', 'eggplant' ); ?></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php
  }

  // ------------------------------------------------------------------ page: bookings

  public function page_bookings(): void {
    $bookings    = Eggplant_DB::get_all_bookings();
    $floor_names = Eggplant_Floor_Calendar::booking_floor_names();
    $message     = isset( $_GET['eggplant_message'] ) ? sanitize_text_field( wp_unslash( $_GET['eggplant_message'] ) ) : '';
    ?>
    <div class="wrap eg-admin">
      <h1><?php esc_html_e( 'Booking Requests', 'eggplant' ); ?></h1>
      <?php if ( $message ) : ?>
        <div class="notice notice-info is-dismissible"><p><?php echo esc_html( $message ); ?></p></div>
      <?php endif; ?>
      <p class="description"><?php esc_html_e( 'Approving a request automatically books the requested floor(s) on the Floor Calendar as a PRIVATE EVENT (if all requested floors are still free). Declining it frees those floors again.', 'eggplant' ); ?></p>
      <?php if ( empty( $bookings ) ) : ?>
        <p><?php esc_html_e( 'No booking requests yet.', 'eggplant' ); ?></p>
      <?php else : ?>
      <table class="widefat striped eg-bookings-table">
        <thead>
          <tr>
            <th><?php esc_html_e( 'Date Submitted', 'eggplant' ); ?></th>
            <th><?php esc_html_e( 'Name', 'eggplant' ); ?></th>
            <th><?php esc_html_e( 'Email', 'eggplant' ); ?></th>
            <th><?php esc_html_e( 'Phone', 'eggplant' ); ?></th>
            <th><?php esc_html_e( 'Event Type', 'eggplant' ); ?></th>
            <th><?php esc_html_e( 'Requested Date', 'eggplant' ); ?></th>
            <th><?php esc_html_e( 'Floor', 'eggplant' ); ?></th>
            <th><?php esc_html_e( 'Time Slot', 'eggplant' ); ?></th>
            <th><?php esc_html_e( 'Message', 'eggplant' ); ?></th>
            <th><?php esc_html_e( 'Status', 'eggplant' ); ?></th>
            <th><?php esc_html_e( 'Reply', 'eggplant' ); ?></th>
            <th><?php esc_html_e( 'Actions', 'eggplant' ); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ( $bookings as $booking ) : ?>
          <tr id="eg-booking-row-<?php echo esc_attr( $booking['id'] ); ?>" class="<?php echo 'new' === $booking['status'] ? 'eg-booking-row--new' : ''; ?>">
            <td data-label="<?php esc_attr_e( 'Date Submitted', 'eggplant' ); ?>"><?php echo esc_html( $booking['created_at'] ); ?></td>
            <td data-label="<?php esc_attr_e( 'Name', 'eggplant' ); ?>"><?php echo esc_html( $booking['name'] ); ?></td>
            <td data-label="<?php esc_attr_e( 'Email', 'eggplant' ); ?>"><a href="mailto:<?php echo esc_attr( $booking['email'] ); ?>"><?php echo esc_html( $booking['email'] ); ?></a></td>
            <td data-label="<?php esc_attr_e( 'Phone', 'eggplant' ); ?>"><?php echo esc_html( $booking['phone'] ); ?></td>
            <td data-label="<?php esc_attr_e( 'Event Type', 'eggplant' ); ?>"><?php echo esc_html( $booking['event_type'] ); ?></td>
            <td data-label="<?php esc_attr_e( 'Requested Date', 'eggplant' ); ?>"><?php echo esc_html( $booking['event_date'] ); ?></td>
            <td data-label="<?php esc_attr_e( 'Floor', 'eggplant' ); ?>"><?php echo esc_html( $floor_names[ $booking['floor'] ?? '' ] ?? '' ); ?></td>
            <td data-label="<?php esc_attr_e( 'Time Slot', 'eggplant' ); ?>"><?php
              if ( $booking['start_time'] ) {
                echo esc_html( substr( $booking['start_time'], 0, 5 ) . ' – ' . substr( $booking['end_time'], 0, 5 ) );
                if ( $booking['slot_label'] ) {
                  echo ' (' . esc_html( $booking['slot_label'] ) . ')';
                }
              }
            ?></td>
            <td data-label="<?php esc_attr_e( 'Message', 'eggplant' ); ?>"><?php echo esc_html( $booking['message'] ); ?></td>
            <td data-label="<?php esc_attr_e( 'Status', 'eggplant' ); ?>">
              <select class="eg-booking-status-select" data-id="<?php echo esc_attr( $booking['id'] ); ?>">
                <option value="new"      <?php selected( $booking['status'], 'new' );      ?>><?php esc_html_e( 'New',      'eggplant' ); ?></option>
                <option value="reviewed" <?php selected( $booking['status'], 'reviewed' ); ?>><?php esc_html_e( 'Reviewed', 'eggplant' ); ?></option>
                <option value="approved" <?php selected( $booking['status'], 'approved' ); ?>><?php esc_html_e( 'Approved', 'eggplant' ); ?></option>
                <option value="declined" <?php selected( $booking['status'], 'declined' ); ?>><?php esc_html_e( 'Declined', 'eggplant' ); ?></option>
              </select>
            </td>
            <td data-label="<?php esc_attr_e( 'Reply', 'eggplant' ); ?>">
              <form class="eg-booking-reply-form" data-id="<?php echo esc_attr( $booking['id'] ); ?>">
                <input type="text" class="eg-booking-reply-subject" value="<?php echo esc_attr( sprintf( __( 'Re: Your booking request for %s', 'eggplant' ), $booking['event_date'] ) ); ?>" aria-label="<?php esc_attr_e( 'Email subject', 'eggplant' ); ?>">
                <textarea class="eg-booking-reply-message" rows="3" required aria-label="<?php esc_attr_e( 'Reply message', 'eggplant' ); ?>"></textarea>
                <button type="submit" class="button"><?php esc_html_e( 'Send Reply', 'eggplant' ); ?></button>
                <span class="eg-booking-reply-result" role="status" aria-live="polite"></span>
              </form>
            </td>
            <td data-label="<?php esc_attr_e( 'Actions', 'eggplant' ); ?>">
              <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Delete this booking request? Its linked Floor Calendar booking will also be removed.', 'eggplant' ) ) ); ?>);">
                <input type="hidden" name="action" value="eggplant_delete_booking">
                <input type="hidden" name="booking_id" value="<?php echo esc_attr( $booking['id'] ); ?>">
                <?php wp_nonce_field( 'eggplant_delete_booking_' . $booking['id'], 'eggplant_delete_booking_nonce' ); ?>
                <button type="submit" class="button button-link-delete"><?php esc_html_e( 'Delete', 'eggplant' ); ?></button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
    <?php
  }

  /**
   * Delete a booking request and its linked Floor Calendar booking.
   */
  public function handle_delete_booking(): void {
    if ( ! current_user_can( 'manage_options' ) ) {
      wp_die( esc_html__( 'You are not allowed to delete booking requests.', 'eggplant' ) );
    }

    $booking_id = absint( $_POST['booking_id'] ?? 0 );
    check_admin_referer( 'eggplant_delete_booking_' . $booking_id, 'eggplant_delete_booking_nonce' );

    $booking = Eggplant_DB::get_booking( $booking_id );
    if ( ! $booking ) {
      $message = __( 'Booking request not found.', 'eggplant' );
    } elseif ( ! Eggplant_DB::delete_booking( $booking_id ) ) {
      $message = __( 'The booking request could not be deleted.', 'eggplant' );
    } elseif ( ! Eggplant_Floor_Calendar::delete_for_booking( $booking_id ) ) {
      $message = __( 'Booking request deleted, but its Floor Calendar booking could not be removed.', 'eggplant' );
    } else {
      $message = __( 'Booking request deleted.', 'eggplant' );
    }

    wp_safe_redirect(
      add_query_arg(
        'eggplant_message',
        $message,
        admin_url( 'admin.php?page=eggplant-bookings' )
      )
    );
    exit;
  }

  // ------------------------------------------------------------------ page: operations

  public function page_operations(): void {
    $tasks        = Eggplant_DB::get_all_tasks();
    $edit_task_id = intval( $_GET['task_id'] ?? 0 );
    $edit_task    = $edit_task_id ? Eggplant_DB::get_task( $edit_task_id ) : null;
    $message      = isset( $_GET['eggplant_message'] ) ? sanitize_text_field( wp_unslash( $_GET['eggplant_message'] ) ) : '';
    $intervals    = Eggplant_Operations::get_interval_options();
    $completions  = Eggplant_DB::get_recent_task_completions( 10 );
    ?>
    <div class="wrap eg-admin">
      <h1><?php esc_html_e( 'Operational Tasks', 'eggplant' ); ?></h1>
      <?php if ( $message ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php echo esc_html( $message ); ?></p></div>
      <?php endif; ?>

      <div class="eg-card" id="eg-operations-form-card">
        <h2><?php echo $edit_task ? esc_html__( 'Edit Task', 'eggplant' ) : esc_html__( 'Add Task', 'eggplant' ); ?></h2>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
          <input type="hidden" name="action" value="eggplant_save_task">
          <input type="hidden" name="task_id" value="<?php echo esc_attr( $edit_task['id'] ?? 0 ); ?>">
          <?php wp_nonce_field( 'eggplant_save_task', 'eggplant_save_task_nonce' ); ?>

          <div class="eg-form-row">
            <label for="eg-task-name"><?php esc_html_e( 'Task Name', 'eggplant' ); ?></label>
            <input type="text" id="eg-task-name" name="task_name" value="<?php echo esc_attr( $edit_task['task_name'] ?? '' ); ?>" required>
          </div>

          <div class="eg-form-row">
            <label for="eg-task-interval-type"><?php esc_html_e( 'Interval Type', 'eggplant' ); ?></label>
            <select id="eg-task-interval-type" name="interval_type">
              <?php foreach ( $intervals as $value => $label ) : ?>
                <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $edit_task['interval_type'] ?? 'hours', $value ); ?>><?php echo esc_html( $label ); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="eg-form-row">
            <label for="eg-task-interval-value"><?php esc_html_e( 'Interval Value', 'eggplant' ); ?></label>
            <input type="number" id="eg-task-interval-value" name="interval_value" value="<?php echo esc_attr( $edit_task['interval_value'] ?? 1 ); ?>" min="1" step="1">
          </div>

          <div class="eg-form-row">
            <label for="eg-task-active"><?php esc_html_e( 'Active', 'eggplant' ); ?></label>
            <input type="checkbox" id="eg-task-active" name="active" value="1" <?php checked( intval( $edit_task['active'] ?? 1 ), 1 ); ?>>
          </div>

          <div class="eg-form-row">
            <button type="submit" class="button button-primary"><?php echo $edit_task ? esc_html__( 'Update Task', 'eggplant' ) : esc_html__( 'Add Task', 'eggplant' ); ?></button>
            <?php if ( $edit_task ) : ?>
              <a href="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-operations' ) ); ?>" class="button"><?php esc_html_e( 'Cancel', 'eggplant' ); ?></a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <div class="eg-card">
        <h2><?php esc_html_e( 'All Tasks', 'eggplant' ); ?></h2>
        <?php if ( empty( $tasks ) ) : ?>
          <p><?php esc_html_e( 'No recurring tasks yet.', 'eggplant' ); ?></p>
        <?php else : ?>
          <div class="eg-table-wrap">
            <table class="widefat striped eg-operations-table">
              <thead>
                <tr>
                  <th><?php esc_html_e( 'Task', 'eggplant' ); ?></th>
                  <th><?php esc_html_e( 'Interval', 'eggplant' ); ?></th>
                  <th><?php esc_html_e( 'Last Completed', 'eggplant' ); ?></th>
                  <th><?php esc_html_e( 'Due', 'eggplant' ); ?></th>
                  <th><?php esc_html_e( 'Status', 'eggplant' ); ?></th>
                  <th><?php esc_html_e( 'Actions', 'eggplant' ); ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ( $tasks as $task ) : ?>
                  <?php $status = Eggplant_Operations::get_task_status( $task ); ?>
                  <tr class="<?php echo $status['is_overdue'] ? 'eg-row--overdue' : ''; ?>">
                    <td>
                      <strong><?php echo esc_html( $task['task_name'] ); ?></strong>
                      <?php if ( ! intval( $task['active'] ) ) : ?>
                        <div class="description"><?php esc_html_e( 'Inactive', 'eggplant' ); ?></div>
                      <?php endif; ?>
                    </td>
                    <td><?php echo esc_html( Eggplant_Operations::get_interval_label( $task ) ); ?></td>
                    <td><?php echo esc_html( Eggplant_Operations::format_datetime( $status['last_completed_at'] ) ); ?></td>
                    <td><?php echo esc_html( Eggplant_Operations::format_datetime( $status['next_due_at'] ) ); ?></td>
                    <td><span class="eg-task-status <?php echo $status['is_overdue'] ? 'eg-task-status--overdue' : ''; ?>"><?php echo esc_html( $status['status_label'] ); ?></span></td>
                    <td>
                      <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="eg-inline-form">
                        <input type="hidden" name="action" value="eggplant_complete_task">
                        <input type="hidden" name="task_id" value="<?php echo esc_attr( $task['id'] ); ?>">
                        <input type="hidden" name="redirect_to" value="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-operations' ) ); ?>">
                        <?php wp_nonce_field( 'eggplant_complete_task_' . $task['id'], 'eggplant_complete_task_nonce' ); ?>
                        <input type="text" name="staff_identifier" placeholder="<?php esc_attr_e( 'Name or ID', 'eggplant' ); ?>">
                        <button type="submit" class="button button-primary button-small"><?php esc_html_e( 'Mark Complete', 'eggplant' ); ?></button>
                        <a href="<?php echo esc_url( Eggplant_Operations::get_admin_tasks_url( intval( $task['id'] ) ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'eggplant' ); ?></a>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div class="eg-card">
        <h2><?php esc_html_e( 'Recent Task Completions', 'eggplant' ); ?></h2>
        <?php if ( empty( $completions ) ) : ?>
          <p><?php esc_html_e( 'No task completions have been recorded yet.', 'eggplant' ); ?></p>
        <?php else : ?>
          <div class="eg-table-wrap">
            <table class="widefat striped">
              <thead>
                <tr>
                  <th><?php esc_html_e( 'Task', 'eggplant' ); ?></th>
                  <th><?php esc_html_e( 'Completed By', 'eggplant' ); ?></th>
                  <th><?php esc_html_e( 'Completed At', 'eggplant' ); ?></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ( $completions as $completion ) : ?>
                  <tr>
                    <td><?php echo esc_html( $completion['task_name'] ); ?></td>
                    <td><?php echo esc_html( $completion['staff_identifier'] ?: __( 'Not provided', 'eggplant' ) ); ?></td>
                    <td><?php echo esc_html( Eggplant_Operations::format_datetime( $completion['completed_at'] ) ); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <?php
  }

  // ------------------------------------------------------------------ page: staff clock

  public function page_staff_clock(): void {
    ?>
    <div class="wrap eg-admin">
      <h1><?php esc_html_e( 'Staff Clock', 'eggplant' ); ?></h1>

      <div class="eg-card">
        <h2><?php esc_html_e( 'Clock In / Out', 'eggplant' ); ?></h2>
        <?php
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted internal shortcode renderer.
        echo Eggplant_Operations::render_staff_clock_shortcode();
        ?>
      </div>

      <div class="eg-card">
        <h2><?php esc_html_e( 'Recent Entries', 'eggplant' ); ?></h2>
        <?php Eggplant_Payroll::render_staff_entry_table( true, 50 ); ?>
      </div>
    </div>
    <?php
  }

  // ------------------------------------------------------------------ page: settings

  public function page_settings(): void {
    // Handle form save.
    if ( isset( $_POST['eggplant_settings_nonce'] ) &&
         wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['eggplant_settings_nonce'] ) ), 'eggplant_save_settings' ) ) {
      $this->save_settings();
      echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'eggplant' ) . '</p></div>';
    }

    $settings = Eggplant_Settings::get_all();
    ?>
    <div class="wrap eg-admin">
      <h1><?php esc_html_e( 'Event Portal Settings', 'eggplant' ); ?></h1>
      <form method="post" action="">
        <?php wp_nonce_field( 'eggplant_save_settings', 'eggplant_settings_nonce' ); ?>

        <div class="eg-card">
          <h2><?php esc_html_e( 'General', 'eggplant' ); ?></h2>
          <table class="form-table">
            <tr>
              <th><?php esc_html_e( 'Portal Title', 'eggplant' ); ?></th>
              <td><input type="text" name="portal_title" value="<?php echo esc_attr( $settings['portal_title'] ); ?>" class="regular-text"></td>
            </tr>
            <tr>
              <th><label for="eg-portal-title-font"><?php esc_html_e( 'Website Name Font', 'eggplant' ); ?></label></th>
              <td>
                <select id="eg-portal-title-font" name="portal_title_font">
                  <?php foreach ( Eggplant_Settings::portal_title_font_options() as $font_key => $font ) : ?>
                    <option value="<?php echo esc_attr( $font_key ); ?>" <?php selected( $settings['portal_title_font'], $font_key ); ?>><?php echo esc_html( $font['label'] ); ?></option>
                  <?php endforeach; ?>
                </select>
                <p class="description"><?php esc_html_e( 'Changes the portal name in the header and homepage hero.', 'eggplant' ); ?></p>
              </td>
            </tr>
            <tr>
              <th><label for="eg-home-title-size"><?php esc_html_e( 'Homepage Title Size (Desktop)', 'eggplant' ); ?></label></th>
              <td>
                <input type="number" id="eg-home-title-size" name="home_title_size" value="<?php echo esc_attr( $settings['home_title_size'] ); ?>" min="36" max="120" step="1"> px
                <p class="description"><?php esc_html_e( 'Sets the homepage title size on screens wider than 700px. Reduce it if the title wraps; mobile sizing remains responsive.', 'eggplant' ); ?></p>
              </td>
            </tr>
            <tr>
              <th><label for="eg-hero-image-max-height"><?php esc_html_e( 'Hero with Image Max Height', 'eggplant' ); ?></label></th>
              <td>
                <input type="number" id="eg-hero-image-max-height" name="hero_image_max_height" value="<?php echo esc_attr( $settings['hero_image_max_height'] ); ?>" min="240" max="1000" step="1" placeholder="<?php esc_attr_e( 'No limit', 'eggplant' ); ?>"> px
                <p class="description"><?php esc_html_e( 'Optional. Set a maximum height in pixels for the homepage hero when it has an image. Leave blank to keep the responsive default.', 'eggplant' ); ?></p>
              </td>
            </tr>
            <tr>
              <th><label for="eg-home-tagline"><?php esc_html_e( 'Homepage Tagline', 'eggplant' ); ?></label></th>
              <td><input type="text" id="eg-home-tagline" name="home_tagline" value="<?php echo esc_attr( $settings['home_tagline'] ); ?>" class="regular-text"></td>
            </tr>
            <tr>
              <th><label for="eg-home-intro"><?php esc_html_e( 'Homepage Intro', 'eggplant' ); ?></label></th>
              <td><input type="text" id="eg-home-intro" name="home_intro" value="<?php echo esc_attr( $settings['home_intro'] ); ?>" class="regular-text"></td>
            </tr>
            <tr>
              <th><label for="eg-header-image"><?php esc_html_e( 'Homepage Header Image', 'eggplant' ); ?></label></th>
              <td>
                <input type="url" id="eg-header-image" name="header_image_url" value="<?php echo esc_attr( $settings['header_image_url'] ); ?>" class="regular-text">
                <button type="button" class="button eg-choose-image" data-input="eg-header-image"><?php esc_html_e( 'Upload / Choose Image', 'eggplant' ); ?></button>
                <p class="description"><?php esc_html_e( 'A wide image works best. Leave this field blank to use the default artwork.', 'eggplant' ); ?></p>
              </td>
            </tr>
            <tr>
              <th><?php esc_html_e( 'Contact / Notification Email', 'eggplant' ); ?></th>
              <td><input type="email" name="contact_email" value="<?php echo esc_attr( $settings['contact_email'] ); ?>" class="regular-text"></td>
            </tr>
            <tr>
              <th><?php esc_html_e( 'Show Booking Form', 'eggplant' ); ?></th>
              <td><input type="checkbox" name="show_booking_form" value="1" <?php checked( $settings['show_booking_form'], 1 ); ?>></td>
            </tr>
            <tr>
              <th><?php esc_html_e( 'Floor 1 Name', 'eggplant' ); ?></th>
              <td><input type="text" name="floor_1_name" value="<?php echo esc_attr( $settings['floor_1_name'] ); ?>" class="regular-text"></td>
            </tr>
            <tr>
              <th><?php esc_html_e( 'Floor 2 Name', 'eggplant' ); ?></th>
              <td><input type="text" name="floor_2_name" value="<?php echo esc_attr( $settings['floor_2_name'] ); ?>" class="regular-text"></td>
            </tr>
          </table>
        </div>

        <div class="eg-card">
          <h2><?php esc_html_e( 'Colors', 'eggplant' ); ?></h2>
          <table class="form-table">
            <?php
            $color_fields = array(
              'bg_color'        => __( 'Background Color',        'eggplant' ),
              'primary_color'   => __( 'Primary / Accent Color',  'eggplant' ),
              'secondary_color' => __( 'Secondary Color',         'eggplant' ),
              'text_color'      => __( 'Text Color',              'eggplant' ),
              'available_color' => __( 'Calendar: Available Day', 'eggplant' ),
              'booked_color'    => __( 'Calendar: Booked Day',    'eggplant' ),
              'held_color'      => __( 'Calendar: Held Day',      'eggplant' ),
              'private_color'   => __( 'Calendar: Private Event', 'eggplant' ),
              'public_color'    => __( 'Calendar: Public Event',  'eggplant' ),
              'blocked_color'   => __( 'Calendar: Unavailable',   'eggplant' ),
            );
            foreach ( $color_fields as $key => $label ) :
            ?>
            <tr>
              <th><?php echo esc_html( $label ); ?></th>
              <td>
                <input type="color" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $settings[ $key ] ); ?>" aria-label="<?php echo esc_attr( $label ); ?>">
                <input type="text"  name="<?php echo esc_attr( $key ); ?>_text" value="<?php echo esc_attr( $settings[ $key ] ); ?>" class="eg-color-text" data-for="<?php echo esc_attr( $key ); ?>" aria-label="<?php /* translators: %s: color field name */ echo esc_attr( sprintf( __( '%s hex value', 'eggplant' ), $label ) ); ?>">
              </td>
            </tr>
            <?php endforeach; ?>
          </table>
        </div>

        <div class="eg-card">
          <h2><?php esc_html_e( 'About Page', 'eggplant' ); ?></h2>
          <?php wp_editor( $settings['about_info'], 'about_info', array( 'textarea_rows' => 8, 'media_buttons' => false ) ); ?>
        </div>

        <div class="eg-card">
          <h2><?php esc_html_e( 'Front Page Info', 'eggplant' ); ?></h2>
          <p class="description"><?php esc_html_e( 'Content displayed below the homepage header. HTML is allowed.', 'eggplant' ); ?></p>
          <?php
          wp_editor(
            $settings['front_page_info'],
            'front_page_info',
            array(
              'textarea_name' => 'front_page_info',
              'textarea_rows' => 8,
              'media_buttons' => false,
            )
          );
          ?>
        </div>

        <div class="eg-card">
          <h2><?php esc_html_e( 'Custom CSS', 'eggplant' ); ?></h2>
          <p class="description"><?php esc_html_e( 'Extra CSS appended to the front-end page.', 'eggplant' ); ?></p>
          <textarea name="custom_css" rows="10" class="large-text code"><?php echo esc_textarea( $settings['custom_css'] ); ?></textarea>
        </div>

        <div class="eg-card">
          <h2><?php esc_html_e( 'Staff Quick Links', 'eggplant' ); ?></h2>
          <p class="description"><?php esc_html_e( 'Enter the URL of each staff page. These links appear at the top of the portal only for logged-in administrators.', 'eggplant' ); ?></p>
          <table class="form-table">
            <tr>
              <th><?php esc_html_e( 'Operational Tasks Page URL', 'eggplant' ); ?></th>
              <td>
                <input type="url" name="staff_tasks_url" value="<?php echo esc_attr( $settings['staff_tasks_url'] ); ?>" class="regular-text" placeholder="https://example.com/staff-tasks">
                <p class="description"><?php esc_html_e( 'The page containing the [eggplant_tasks] shortcode.', 'eggplant' ); ?></p>
              </td>
            </tr>
            <tr>
              <th><?php esc_html_e( 'Staff Clock-In Page URL', 'eggplant' ); ?></th>
              <td>
                <input type="url" name="staff_clock_url" value="<?php echo esc_attr( $settings['staff_clock_url'] ); ?>" class="regular-text" placeholder="https://example.com/staff-clock">
                <p class="description"><?php esc_html_e( 'The page containing the [eggplant_staff_clock] shortcode.', 'eggplant' ); ?></p>
              </td>
            </tr>

            <tr>
              <th><?php esc_html_e( 'Box Office Page URL', 'eggplant' ); ?></th>
              <td>
                <input type="url" name="box_office_url" value="<?php echo esc_attr( $settings['box_office_url'] ); ?>" class="regular-text" placeholder="https://example.com/box-office">
                <p class="description"><?php esc_html_e( 'Public page containing the [eggplant_box_office] shortcode.', 'eggplant' ); ?></p>
              </td>
            </tr>
            <tr>
              <th><?php esc_html_e( 'Ticket Scanner Page URL', 'eggplant' ); ?></th>
              <td>
                <input type="url" name="ticket_scanner_url" value="<?php echo esc_attr( $settings['ticket_scanner_url'] ); ?>" class="regular-text" placeholder="https://example.com/ticket-scanner">
                <p class="description"><?php esc_html_e( 'Staff entry page containing the [eggplant_ticket_scanner] shortcode.', 'eggplant' ); ?></p>
              </td>
            </tr>
            <tr>
              <th><?php esc_html_e( 'Point of Sale Page URL', 'eggplant' ); ?></th>
              <td>
                <input type="url" name="pos_url" value="<?php echo esc_attr( $settings['pos_url'] ?? '' ); ?>" class="regular-text" placeholder="https://example.com/pos">
                <p class="description"><?php esc_html_e( 'Page containing the [eggplant_pos] shortcode. Shown as a quick link on the front page for admins.', 'eggplant' ); ?></p>
              </td>
            </tr>
          </table>
        </div>

        <?php submit_button( __( 'Save Settings', 'eggplant' ) ); ?>
      </form>
    </div>
    <?php
  }

  private function save_settings(): void {
    $color_keys = array( 'bg_color', 'primary_color', 'secondary_color', 'text_color', 'available_color', 'booked_color', 'held_color', 'private_color', 'public_color', 'blocked_color' );
    $data = array();

    $data['portal_title']      = sanitize_text_field( wp_unslash( $_POST['portal_title']      ?? '' ) );
    $font_options              = Eggplant_Settings::portal_title_font_options();
    $font_key                  = sanitize_key( wp_unslash( $_POST['portal_title_font'] ?? 'georgia' ) );
    $data['portal_title_font'] = isset( $font_options[ $font_key ] ) ? $font_key : 'georgia';
    $data['home_title_size']   = max( 36, min( 120, absint( wp_unslash( $_POST['home_title_size'] ?? 120 ) ) ) );
    $hero_image_max_height     = sanitize_text_field( wp_unslash( $_POST['hero_image_max_height'] ?? '' ) );
    $data['hero_image_max_height'] = '' === $hero_image_max_height ? 0 : max( 240, min( 1000, absint( $hero_image_max_height ) ) );
    $data['home_tagline']      = sanitize_text_field( wp_unslash( $_POST['home_tagline'] ?? '' ) );
    $data['home_intro']        = sanitize_text_field( wp_unslash( $_POST['home_intro'] ?? '' ) );
    $data['contact_email']     = sanitize_email( wp_unslash( $_POST['contact_email']          ?? '' ) );
    $data['show_booking_form'] = ! empty( $_POST['show_booking_form'] ) ? 1 : 0;
    $data['floor_1_name']      = sanitize_text_field( wp_unslash( $_POST['floor_1_name'] ?? '' ) );
    $data['floor_2_name']      = sanitize_text_field( wp_unslash( $_POST['floor_2_name'] ?? '' ) );
    $data['header_image_url']  = esc_url_raw( wp_unslash( $_POST['header_image_url'] ?? '' ), array( 'http', 'https' ) );
    $data['about_info']        = wp_kses_post( wp_unslash( $_POST['about_info'] ?? '' ) );
    $data['custom_css']        = wp_strip_all_tags( wp_unslash( $_POST['custom_css'] ?? '' ) ); // Admin-only; HTML tags removed; CSS is trusted.
    $data['front_page_info']   = wp_kses_post( wp_unslash( $_POST['front_page_info'] ?? '' ) );
    $data['staff_tasks_url']   = esc_url_raw( wp_unslash( $_POST['staff_tasks_url']  ?? '' ) );
    $data['staff_clock_url']   = esc_url_raw( wp_unslash( $_POST['staff_clock_url']  ?? '' ) );
    $data['box_office_url']   = esc_url_raw( wp_unslash( $_POST['box_office_url']  ?? '' ) );
    $data['ticket_scanner_url']= esc_url_raw( wp_unslash( $_POST['ticket_scanner_url']  ?? '' ) );
    $data['pos_url']           = esc_url_raw( wp_unslash( $_POST['pos_url']             ?? '' ) );

    foreach ( $color_keys as $key ) {
      // Color picker sends hex value; text field is the editable version.
      $raw = sanitize_text_field( wp_unslash( $_POST[ $key . '_text' ] ?? $_POST[ $key ] ?? '' ) );
      if ( preg_match( '/^#[0-9a-fA-F]{3,6}$/', $raw ) ) {
        $data[ $key ] = $raw;
      }
    }

    Eggplant_Settings::update( $data );
  }

  // ------------------------------------------------------------------ AJAX handlers

  public function ajax_add_slot(): void {
    check_ajax_referer( 'eggplant_admin_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
      wp_send_json_error( 'Unauthorized' );
    }

    $id = Eggplant_DB::insert_slot( $this->slot_data_from_request() );
    if ( $id ) {
      $this->maybe_save_slot_event( (int) $id );
      wp_send_json_success( array( 'id' => $id ) );
    } else {
      wp_send_json_error( 'Could not insert slot.' );
    }
  }

  /** @return array<string,string> */
  private function slot_data_from_request(): array {
    $date  = sanitize_text_field( wp_unslash( $_POST['slot_date'] ?? '' ) );
    $start = sanitize_text_field( wp_unslash( $_POST['start_time'] ?? '' ) );
    $end   = sanitize_text_field( wp_unslash( $_POST['end_time'] ?? '' ) );
    $floor = sanitize_key( wp_unslash( $_POST['floor'] ?? '' ) );
    $status = sanitize_key( wp_unslash( $_POST['status'] ?? '' ) );
    $visibility = sanitize_key( wp_unslash( $_POST['visibility'] ?? 'private' ) );
    $image_url  = trim( (string) wp_unslash( $_POST['image_url'] ?? '' ) );
    $ticket_url = trim( (string) wp_unslash( $_POST['ticket_url'] ?? '' ) );
    if ( '' !== $image_url && ! preg_match( '#^https?://#i', $image_url ) ) {
      wp_send_json_error( __( 'The image must be an http(s) URL.', 'eggplant' ) );
    }
    if ( '' !== $ticket_url && ! preg_match( '#^https?://#i', $ticket_url ) ) {
      wp_send_json_error( __( 'The ticket sales URL must be an http(s) URL.', 'eggplant' ) );
    }
    if ( ! Eggplant_Floor_Calendar::is_valid_date( $date )
      || ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $start )
      || ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $end )
      || ! Eggplant_Floor_Calendar::booking_floors( $floor )
      || ! in_array( $status, array( 'available', 'held', 'booked' ), true )
      || ! in_array( $visibility, array( 'private', 'public' ), true ) ) {
      wp_send_json_error( __( 'Please choose a valid date, start and end time, floor, status, and event type.', 'eggplant' ) );
    }

    return array(
      'slot_date'  => $date,
      'start_time' => $start,
      'end_time'   => $end,
      'floor'      => $floor,
      'label'      => sanitize_text_field( wp_unslash( $_POST['label']      ?? '' ) ),
      'notes'      => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ),
      'status'     => $status,
      'visibility' => $visibility,
      'image_url'  => esc_url_raw( $image_url ),
      'ticket_url' => esc_url_raw( $ticket_url ),
    );
  }

  public function ajax_update_slot(): void {
    check_ajax_referer( 'eggplant_admin_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
      wp_send_json_error( 'Unauthorized' );
    }
    $id     = intval( $_POST['id']     ?? 0 );
    if ( ! Eggplant_DB::get_slot( $id ) ) {
      wp_send_json_error( __( 'Time slot not found. Refresh the page and try again.', 'eggplant' ) );
    }
    if ( '1' === (string) ( $_POST['add_event'] ?? '' )
      && ! isset( $_POST['slot_date'] ) && ! isset( $_POST['floor'] )
      && ! isset( $_POST['visibility'] ) && ! isset( $_POST['status'] ) ) {
      $this->maybe_save_slot_event( $id );
      wp_send_json_success();
    }
    $status = sanitize_text_field( wp_unslash( $_POST['status'] ?? '' ) );
    if ( isset( $_POST['slot_date'] ) ) {
      $ok = Eggplant_DB::update_slot( $id, $this->slot_data_from_request() );
    } elseif ( isset( $_POST['floor'] ) ) {
      $ok = Eggplant_DB::update_slot_floor( $id, sanitize_key( wp_unslash( $_POST['floor'] ) ) );
    } elseif ( isset( $_POST['visibility'] ) ) {
      $ok = Eggplant_DB::update_slot_visibility( $id, sanitize_key( wp_unslash( $_POST['visibility'] ) ) );
    } else {
      $ok = Eggplant_DB::update_slot_status( $id, $status );
    }
    if ( ! $ok ) {
      wp_send_json_error( 'Update failed.' );
    }
    $this->maybe_save_slot_event( $id );
    wp_send_json_success();
  }

  private function maybe_save_slot_event( int $id ): void {
    if ( '1' === (string) ( $_POST['add_event'] ?? '' ) && ! Eggplant_DB::save_slot_event( $id ) ) {
      wp_send_json_error( array(
        'message' => __( 'The time slot is saved, but Events / Ads could not be saved. Try Add / Update Events / Ads again.', 'eggplant' ),
        'slot_id' => $id,
      ) );
    }
  }

  public function ajax_delete_slot(): void {
    check_ajax_referer( 'eggplant_admin_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
      wp_send_json_error( 'Unauthorized' );
    }
    $id = intval( $_POST['id'] ?? 0 );
    $ok = Eggplant_DB::delete_slot( $id );
    $ok ? wp_send_json_success() : wp_send_json_error( 'Delete failed.' );
  }

  public function ajax_get_slots(): void {
    check_ajax_referer( 'eggplant_admin_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
      wp_send_json_error( 'Unauthorized' );
    }
    if ( isset( $_GET['id'] ) ) {
      $slot = Eggplant_DB::get_slot( intval( $_GET['id'] ) );
      if ( ! $slot ) {
        wp_send_json_error( __( 'Time slot not found.', 'eggplant' ) );
      }
      wp_send_json_success( $slot );
    }
    wp_send_json_success( Eggplant_DB::get_all_slots() );
  }

  public function ajax_save_event(): void {
    check_ajax_referer( 'eggplant_admin_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
      wp_send_json_error( 'Unauthorized' );
    }

    $id = intval( $_POST['id'] ?? 0 );
    $video = wp_unslash( $_POST['video_id'] ?? '' );
    $video_id = is_scalar( $video ) && ctype_digit( (string) $video ) ? (int) $video : 0;
    if ( ( '' !== $video && ! $video_id ) ||
      ( $video_id && ! in_array( get_post_mime_type( $video_id ), array( 'video/mp4', 'video/webm' ), true ) ) ) {
      wp_send_json_error( __( 'Choose an MP4 or WebM video from the Media Library, or remove the selection.', 'eggplant' ) );
    }
    $data = array(
      'title'       => sanitize_text_field( wp_unslash( $_POST['title']       ?? '' ) ),
      'description' => wp_kses_post( wp_unslash( $_POST['description']        ?? '' ) ),
      'image_url'   => esc_url_raw( wp_unslash( $_POST['image_url']           ?? '' ) ),
      'video_id'    => $video_id,
      'link_url'    => esc_url_raw( wp_unslash( $_POST['link_url']            ?? '' ) ),
      'ticket_url'  => esc_url_raw( wp_unslash( $_POST['ticket_url']          ?? '' ) ),
      'start_date'  => sanitize_text_field( wp_unslash( $_POST['start_date']  ?? '' ) ),
      'end_date'    => sanitize_text_field( wp_unslash( $_POST['end_date']    ?? '' ) ),
      'sort_order'  => intval( $_POST['sort_order'] ?? 0 ),
      'active'      => isset( $_POST['active'] ) ? (int) $_POST['active'] : 1,
    );

    foreach ( array( $data['start_date'], $data['end_date'] ) as $date ) {
      if ( '' !== $date && ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts ) ||
        (int) $parts[1] < 1000 || ! checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ) ) {
        wp_send_json_error( __( 'Enter a valid event date.', 'eggplant' ) );
      }
    }
    if ( $data['end_date'] && ( ! $data['start_date'] || $data['end_date'] < $data['start_date'] ) ) {
      wp_send_json_error( __( 'The end date must be on or after the event date.', 'eggplant' ) );
    }

    if ( $id ) {
      $ok = Eggplant_DB::update_event( $id, $data );
      $ok ? wp_send_json_success( array( 'updated' => true ) ) : wp_send_json_error( 'Update failed.' );
    } else {
      $new_id = Eggplant_DB::insert_event( $data );
      $new_id ? wp_send_json_success( array( 'id' => $new_id ) ) : wp_send_json_error( 'Insert failed.' );
    }
  }

  public function ajax_delete_event(): void {
    check_ajax_referer( 'eggplant_admin_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
      wp_send_json_error( 'Unauthorized' );
    }
    $id = intval( $_POST['id'] ?? 0 );
    $ok = Eggplant_DB::delete_event( $id );
    $ok ? wp_send_json_success() : wp_send_json_error( 'Delete failed.' );
  }

  public function ajax_get_event(): void {
    check_ajax_referer( 'eggplant_admin_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
      wp_send_json_error( 'Unauthorized' );
    }
    $id    = intval( $_POST['id'] ?? 0 );
    $event = Eggplant_DB::get_event( $id );
    if ( ! empty( $event['video_id'] ) ) {
      $event['video_name'] = get_the_title( (int) $event['video_id'] );
    }
    $event ? wp_send_json_success( $event ) : wp_send_json_error( 'Not found.' );
  }

  public function ajax_update_booking(): void {
    check_ajax_referer( 'eggplant_admin_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
      wp_send_json_error( 'Unauthorized' );
    }
    $id     = intval( $_POST['id']     ?? 0 );
    $status = sanitize_text_field( wp_unslash( $_POST['status'] ?? '' ) );
    $ok     = Eggplant_DB::update_booking_status( $id, $status );
    if ( ! $ok ) {
      wp_send_json_error( 'Update failed.' );
    }
    wp_send_json_success( array( 'floor_message' => $this->sync_booking_floor( $id, $status ) ) );
  }

  public function ajax_reply_booking(): void {
    check_ajax_referer( 'eggplant_admin_nonce', 'nonce' );
    if ( ! current_user_can( 'manage_options' ) ) {
      wp_send_json_error( 'Unauthorized' );
    }

    $id      = absint( $_POST['id'] ?? 0 );
    $subject = sanitize_text_field( wp_unslash( $_POST['subject'] ?? '' ) );
    $message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
    $booking = Eggplant_DB::get_booking( $id );

    if ( ! $booking || ! is_email( $booking['email'] ) ) {
      wp_send_json_error( __( 'Could not find a valid email address for this booking.', 'eggplant' ) );
    }
    if ( '' === $subject || '' === $message ) {
      wp_send_json_error( __( 'Please provide an email subject and message.', 'eggplant' ) );
    }

    $headers     = array();
    $admin_email = Eggplant_Settings::get( 'contact_email', get_option( 'admin_email' ) );
    if ( is_email( $admin_email ) ) {
      $headers[] = 'Reply-To: ' . $admin_email;
    }

    if ( ! wp_mail( $booking['email'], $subject, $message, $headers ) ) {
      wp_send_json_error( __( 'The reply could not be sent. Please check your site email configuration and try again.', 'eggplant' ) );
    }

    wp_send_json_success( __( 'Reply sent.', 'eggplant' ) );
  }

  /**
   * Keep the Floor Calendar in sync with a booking request's status.
   *
   * @return string Human-readable result, empty when nothing changed.
   */
  private function sync_booking_floor( int $booking_id, string $status ): string {
    $booking = Eggplant_DB::get_booking( $booking_id );
    if ( ! $booking || empty( $booking['floor'] ) || empty( $booking['event_date'] ) ) {
      return '';
    }
    $date   = $booking['event_date'];
    $floors = Eggplant_Floor_Calendar::booking_floors( $booking['floor'] );

    if ( 'approved' !== $status ) {
      Eggplant_Floor_Calendar::delete_for_booking( $booking_id );
      return '';
    }

    $free_floors = array();
    foreach ( $floors as $floor ) {
      $existing = Eggplant_Floor_Calendar::get_day( $date, $floor );
      if ( ( $existing && (int) ( $existing['booking_id'] ?? 0 ) !== $booking_id )
        || ( ! $existing && ! Eggplant_Floor_Calendar::is_available( $date, $floor ) ) ) {
        return __( 'Note: a requested floor is already booked or blocked on this date, so the Floor Calendar was not changed.', 'eggplant' );
      }
      if ( ! $existing ) {
        $free_floors[] = $floor;
      }
    }

    $claimed_ids = array();
    foreach ( $free_floors as $floor ) {
      $claimed = Eggplant_Floor_Calendar::save_day( $date, $floor, array(
        'status'     => 'booked',
        'visibility' => 'private',
        'title'      => $booking['event_type'] ? $booking['event_type'] : $booking['name'],
        'note'       => $booking['name'] . ' – ' . $booking['email'],
        'booking_id' => $booking_id,
      ), true );
      if ( ! $claimed ) {
        // Roll back only entries created by this attempt, not existing bookings.
        global $wpdb;
        $rollback_failed = false;
        foreach ( $claimed_ids as $claimed_id ) {
          $deleted = $wpdb->delete(
            $wpdb->prefix . 'eggplant_floor_days',
            array( 'id' => $claimed_id, 'booking_id' => $booking_id ),
            array( '%d', '%d' )
          );
          if ( false === $deleted ) {
            $rollback_failed = true;
          }
        }
        if ( $rollback_failed ) {
          return __( 'Note: only part of this booking was saved and could not be undone. Please correct the Floor Calendar manually.', 'eggplant' );
        }
        return __( 'Note: the requested floors could not be booked. Please check their availability on the Floor Calendar.', 'eggplant' );
      }
      $claimed_ids[] = $claimed;
    }
    return $claimed_ids ? __( 'Requested floors booked on the Floor Calendar.', 'eggplant' ) : '';
  }
}
