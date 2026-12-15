<?php

/**
 * Fired during plugin activation
 *
 * @since 1.0.0
 * @package Eggplant
 */

class Eggplant_Activator {

  /**
   * Runs on plugin activation: creates DB tables and default settings.
   *
   * Supports multisite network activation: when $network_wide is true the
   * tables are created for every site in the network.
   *
   * @since 1.0.0
   * @param bool $network_wide Whether the plugin is being activated network-wide.
   */
  public static function activate( bool $network_wide = false ): void {
    if ( $network_wide && function_exists( 'is_multisite' ) && is_multisite() ) {
      $sites = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
      foreach ( $sites as $blog_id ) {
        switch_to_blog( $blog_id );
        self::create_tables();
        self::set_default_settings();
        restore_current_blog();
      }
    } else {
      self::create_tables();
      self::set_default_settings();
    }
    flush_rewrite_rules();
  }

  /**
   * Build the SQL statements and run dbDelta for the plugin tables,
   * then persist the current DB schema version.
   *
   * This method is intentionally public so the DB-migrator can call it
   * without duplicating the schema definitions.
   *
   * @since 1.0.0
   */
  public static function create_tables(): void {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();

    // Time slots table
    $sql_slots = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_time_slots (
      id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      slot_date   DATE NOT NULL,
      start_time  TIME NOT NULL,
      end_time    TIME NOT NULL,
      floor       VARCHAR(20) NOT NULL DEFAULT 'both',
      label       VARCHAR(200) DEFAULT '',
      notes       TEXT,
      status      ENUM('available','booked','held') NOT NULL DEFAULT 'available',
      visibility  VARCHAR(10) NOT NULL DEFAULT 'private',
      image_url   TEXT,
      ticket_url  TEXT,
      created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY slot_date (slot_date),
      KEY status (status)
    ) $charset_collate;";

    // Carousel events table
    $sql_events = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_events (
      id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      source_slot_id BIGINT UNSIGNED NULL,
      video_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
      title       VARCHAR(255) NOT NULL DEFAULT '',
      description TEXT,
      image_url   TEXT,
      link_url    TEXT,
      ticket_url  TEXT,
      start_date  DATE,
      end_date    DATE,
      sort_order              INT NOT NULL DEFAULT 0,
      active                  TINYINT(1) NOT NULL DEFAULT 1,
      organizer_split_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
      box_office_slug         VARCHAR(100) DEFAULT '',
      scanner_slug            VARCHAR(100) DEFAULT '',
      created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY active (active),
      UNIQUE KEY source_slot_id (source_slot_id)
    ) $charset_collate;";

    // Booking requests table
    $sql_bookings = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_bookings (
      id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      name         VARCHAR(200) NOT NULL DEFAULT '',
      email        VARCHAR(200) NOT NULL DEFAULT '',
      phone        VARCHAR(50)  DEFAULT '',
      event_type   VARCHAR(200) DEFAULT '',
      event_date   DATE,
      time_slot_id BIGINT UNSIGNED,
      floor        VARCHAR(20) DEFAULT '',
      message      TEXT,
      status       ENUM('new','reviewed','approved','declined') NOT NULL DEFAULT 'new',
      created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY status (status),
      KEY event_date (event_date)
    ) $charset_collate;";

    // Floor calendar: one row per floor per date (booked event or blocked day).
    $sql_floor_days = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_floor_days (
      id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      day_date    DATE NOT NULL,
      floor       VARCHAR(20) NOT NULL,
      status      ENUM('booked','blocked') NOT NULL DEFAULT 'booked',
      visibility  ENUM('private','public') NOT NULL DEFAULT 'private',
      title       VARCHAR(255) DEFAULT '',
      description TEXT,
      start_time  TIME NULL,
      end_time    TIME NULL,
      image_url   TEXT,
      link_url    TEXT,
      note        VARCHAR(255) DEFAULT '',
      booking_id  BIGINT UNSIGNED NULL,
      created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY day_floor (day_date, floor),
      KEY booking_id (booking_id)
    ) $charset_collate;";

    // Recurring operational tasks table.
    $sql_tasks = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_tasks (
      id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      task_name         VARCHAR(255) NOT NULL DEFAULT '',
      interval_type     VARCHAR(20) NOT NULL DEFAULT 'hours',
      interval_value    INT UNSIGNED NOT NULL DEFAULT 1,
      last_completed_at DATETIME NULL,
      next_due_at       DATETIME NULL,
      active            TINYINT(1) NOT NULL DEFAULT 1,
      created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY active (active),
      KEY next_due_at (next_due_at)
    ) $charset_collate;";

    // Task completion history for attendance / audit tracking.
    $sql_task_completions = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_task_completions (
      id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      task_id           BIGINT UNSIGNED NOT NULL,
      staff_identifier  VARCHAR(200) DEFAULT '',
      completed_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY task_id (task_id),
      KEY completed_at (completed_at)
    ) $charset_collate;";

    // Staff directory.
    $sql_staff = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_staff (
      id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      staff_identifier     VARCHAR(200) NOT NULL DEFAULT '',
      full_name            VARCHAR(200) NOT NULL DEFAULT '',
      email                VARCHAR(200) DEFAULT '',
      hire_date            DATE NULL,
      hourly_wage          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      overtime_multiplier  DECIMAL(5,2) NOT NULL DEFAULT 1.50,
      status               VARCHAR(20) NOT NULL DEFAULT 'active',
      created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY staff_identifier (staff_identifier),
      KEY status (status)
    ) $charset_collate;";

    // Staff clock entries.
    $sql_staff_checkins = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_staff_checkins (
      id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      staff_id          BIGINT UNSIGNED NULL,
      staff_identifier  VARCHAR(200) NOT NULL DEFAULT '',
      clock_in_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      clock_out_at      DATETIME NULL,
      notes             TEXT,
      approved_at       DATETIME NULL,
      approved_by       BIGINT UNSIGNED NULL,
      created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY staff_id (staff_id),
      KEY staff_identifier (staff_identifier),
      KEY clock_in_at (clock_in_at),
      KEY clock_out_at (clock_out_at),
      KEY approved_at (approved_at)
    ) $charset_collate;";

    // Payroll periods.
    $sql_payroll_periods = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_payroll_periods (
      id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      period_start  DATE NOT NULL,
      period_end    DATE NOT NULL,
      pay_date      DATE NOT NULL,
      status        VARCHAR(20) NOT NULL DEFAULT 'draft',
      notes         TEXT,
      created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY period_start (period_start),
      KEY pay_date (pay_date),
      KEY status (status)
    ) $charset_collate;";

    // Payroll entries.
    $sql_payroll_entries = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_payroll_entries (
      id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      payroll_period_id  BIGINT UNSIGNED NOT NULL,
      staff_id           BIGINT UNSIGNED NOT NULL,
      regular_hours      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      overtime_hours     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      hourly_wage        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      gross_pay          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      vacation_pay       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      income_tax         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      cpp_employee       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      ei_employee        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      other_deductions   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      net_pay            DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      deduction_summary  LONGTEXT NULL,
      created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY payroll_period_staff (payroll_period_id, staff_id),
      KEY staff_id (staff_id)
    ) $charset_collate;";


    // Ticket types by event.
    $sql_ticket_types = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_ticket_types (
      id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      event_id        BIGINT UNSIGNED NOT NULL,
      ticket_name     VARCHAR(200) NOT NULL DEFAULT '',
      ticket_price    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      quantity_total  INT UNSIGNED NOT NULL DEFAULT 0,
      quantity_sold   INT UNSIGNED NOT NULL DEFAULT 0,
      active          TINYINT(1) NOT NULL DEFAULT 1,
      created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY event_id (event_id),
      KEY active (active)
    ) $charset_collate;";

    // Ticket orders.
    $sql_ticket_orders = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_ticket_orders (
      id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      event_id         BIGINT UNSIGNED NOT NULL,
      order_number     VARCHAR(100) NOT NULL,
      order_access_key VARCHAR(100) NOT NULL,
      buyer_name       VARCHAR(200) NOT NULL DEFAULT '',
      buyer_email      VARCHAR(200) NOT NULL DEFAULT '',
      gross_amount     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      discount_amount  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      net_amount       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      discount_code    VARCHAR(100) DEFAULT '',
      payment_status   VARCHAR(30) NOT NULL DEFAULT 'paid',
      created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY order_number (order_number),
      KEY order_number_access_key (order_number, order_access_key),
      KEY event_id (event_id),
      KEY created_at (created_at)
    ) $charset_collate;";

    // Individual tickets.
    $sql_tickets = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_tickets (
      id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      order_id       BIGINT UNSIGNED NOT NULL,
      event_id       BIGINT UNSIGNED NOT NULL,
      ticket_type_id BIGINT UNSIGNED NOT NULL,
      ticket_code    VARCHAR(100) NOT NULL,
      barcode_value  VARCHAR(255) NOT NULL,
      ticket_status  VARCHAR(30) NOT NULL DEFAULT 'valid',
      scanned_at     DATETIME NULL,
      scanned_by     BIGINT UNSIGNED NULL,
      created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY ticket_code (ticket_code),
      UNIQUE KEY barcode_value (barcode_value),
      KEY event_id (event_id),
      KEY order_id (order_id),
      KEY ticket_status (ticket_status)
    ) $charset_collate;";

    // Scan log / audit.
    $sql_ticket_scans = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_ticket_scans (
      id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      ticket_id     BIGINT UNSIGNED NULL,
      event_id      BIGINT UNSIGNED NULL,
      barcode_value VARCHAR(255) NOT NULL,
      scan_status   VARCHAR(30) NOT NULL DEFAULT 'invalid',
      scan_message  VARCHAR(255) DEFAULT '',
      scanned_by    BIGINT UNSIGNED NULL,
      created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY ticket_id (ticket_id),
      KEY event_id (event_id),
      KEY scan_status (scan_status),
      KEY created_at (created_at)
    ) $charset_collate;";

    // Discount codes.
    $sql_discount_codes = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_discount_codes (
      id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      code           VARCHAR(100) NOT NULL,
      event_id       BIGINT UNSIGNED NULL,
      discount_type  VARCHAR(30) NOT NULL DEFAULT 'percent',
      discount_value DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      max_uses       INT UNSIGNED NOT NULL DEFAULT 0,
      used_count     INT UNSIGNED NOT NULL DEFAULT 0,
      active         TINYINT(1) NOT NULL DEFAULT 1,
      start_date     DATE NULL,
      end_date       DATE NULL,
      created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY code (code),
      KEY event_id (event_id),
      KEY active (active)
    ) $charset_collate;";

    // Settlement adjustments and overrides.
    $sql_event_settlements = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_event_settlements (
      id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      event_id                 BIGINT UNSIGNED NOT NULL,
      adjustment_amount        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      adjustment_note          VARCHAR(255) DEFAULT '',
      organizer_split_override DECIMAL(5,2) NULL,
      created_by               BIGINT UNSIGNED NULL,
      created_at               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY event_id (event_id),
      KEY created_at (created_at)
    ) $charset_collate;";

    // POS items.
    $sql_pos_items = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_pos_items (
      id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      name           VARCHAR(255) NOT NULL DEFAULT '',
      sku            VARCHAR(100) DEFAULT '',
      category       VARCHAR(100) DEFAULT '',
      price          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      cost_price     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      tax_rate       DECIMAL(6,4) NOT NULL DEFAULT 13.0000,
      stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
      reorder_level  INT UNSIGNED NOT NULL DEFAULT 5,
      active         TINYINT(1) NOT NULL DEFAULT 1,
      created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY active (active),
      KEY category (category)
    ) $charset_collate;";

    // POS sales header.
    $sql_pos_sales = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_pos_sales (
      id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      subtotal       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      tax_total      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      total          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      tender_amount  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      change_amount  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      payment_method VARCHAR(30) NOT NULL DEFAULT 'cash',
      cashier        VARCHAR(200) DEFAULT '',
      sold_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY sold_at (sold_at),
      KEY payment_method (payment_method)
    ) $charset_collate;";

    // POS sale line items.
    $sql_pos_sale_items = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}eggplant_pos_sale_items (
      id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      sale_id     BIGINT UNSIGNED NOT NULL,
      item_id     BIGINT UNSIGNED NOT NULL,
      item_name   VARCHAR(255) NOT NULL DEFAULT '',
      qty         INT UNSIGNED NOT NULL DEFAULT 1,
      unit_price  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      cost_price  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      tax_rate    DECIMAL(6,4) NOT NULL DEFAULT 0.0000,
      line_tax    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      line_total  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
      created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY sale_id (sale_id),
      KEY item_id (item_id)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql_pos_items );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_pos_items): ' . $wpdb->last_error );
    }
    dbDelta( $sql_pos_sales );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_pos_sales): ' . $wpdb->last_error );
    }
    dbDelta( $sql_pos_sale_items );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_pos_sale_items): ' . $wpdb->last_error );
    }
    dbDelta( $sql_slots );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_time_slots): ' . $wpdb->last_error );
    }
    dbDelta( $sql_events );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_events): ' . $wpdb->last_error );
    }
    dbDelta( $sql_bookings );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_bookings): ' . $wpdb->last_error );
    }
    dbDelta( $sql_floor_days );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_floor_days): ' . $wpdb->last_error );
    }
    // dbDelta cannot add columns to tables declared with IF NOT EXISTS, so add new columns explicitly.
    self::ensure_column( 'eggplant_bookings', 'floor', "VARCHAR(20) DEFAULT '' AFTER time_slot_id" );
    self::ensure_column( 'eggplant_time_slots', 'floor', "VARCHAR(20) NOT NULL DEFAULT 'both'" );
    self::ensure_column( 'eggplant_time_slots', 'visibility', "VARCHAR(10) NOT NULL DEFAULT 'private'" );
    self::ensure_column( 'eggplant_time_slots', 'image_url', 'TEXT' );
    self::ensure_column( 'eggplant_time_slots', 'notes', 'TEXT' );
    self::ensure_column( 'eggplant_time_slots', 'ticket_url', 'TEXT' );
    self::ensure_column( 'eggplant_events', 'source_slot_id', 'BIGINT UNSIGNED NULL UNIQUE' );
    self::ensure_column( 'eggplant_events', 'ticket_url', 'TEXT' );
    if ( ! self::ensure_column( 'eggplant_events', 'video_id', 'BIGINT UNSIGNED NOT NULL DEFAULT 0' ) ) {
      return;
    }
    if ( ! self::migrate_slot_ticket_urls() ) {
      return;
    }
    dbDelta( $sql_tasks );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_tasks): ' . $wpdb->last_error );
    }
    dbDelta( $sql_task_completions );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_task_completions): ' . $wpdb->last_error );
    }
    dbDelta( $sql_staff );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_staff): ' . $wpdb->last_error );
    }
    dbDelta( $sql_staff_checkins );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_staff_checkins): ' . $wpdb->last_error );
    }
    dbDelta( $sql_payroll_periods );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_payroll_periods): ' . $wpdb->last_error );
    }
    dbDelta( $sql_payroll_entries );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_payroll_entries): ' . $wpdb->last_error );
    }

    dbDelta( $sql_ticket_types );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_ticket_types): ' . $wpdb->last_error );
    }
    dbDelta( $sql_ticket_orders );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_ticket_orders): ' . $wpdb->last_error );
    }
    dbDelta( $sql_tickets );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_tickets): ' . $wpdb->last_error );
    }
    dbDelta( $sql_ticket_scans );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_ticket_scans): ' . $wpdb->last_error );
    }
    dbDelta( $sql_discount_codes );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_discount_codes): ' . $wpdb->last_error );
    }
    dbDelta( $sql_event_settlements );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ! empty( $wpdb->last_error ) ) {
      error_log( 'Eggplant dbDelta error (eggplant_event_settlements): ' . $wpdb->last_error );
    }

    update_option( 'eggplant_db_version', EGGPLANT_DB_VERSION );
  }

  private static function migrate_slot_ticket_urls(): bool {
    global $wpdb;
    $slots = $wpdb->prefix . 'eggplant_time_slots';
    $events = $wpdb->prefix . 'eggplant_events';
    // Only NULL slots are unmigrated; an empty string is an intentionally cleared URL.
    $result = $wpdb->query(
      "UPDATE {$slots} SET ticket_url = (SELECT ticket_url FROM {$events} WHERE source_slot_id = {$slots}.id)
       WHERE ticket_url IS NULL AND EXISTS (SELECT 1 FROM {$events} WHERE source_slot_id = {$slots}.id AND ticket_url IS NOT NULL)"
    );
    if ( false === $result ) {
      error_log( 'Eggplant could not migrate time-slot ticket URLs: ' . $wpdb->last_error );
      return false;
    }
    return true;
  }

  /**
   * Add a column to an existing plugin table if it is missing.
   *
   * @param string $table      Table name without prefix.
   * @param string $column     Column name.
   * @param string $definition Column definition SQL (internal constant, never user input).
   */
  private static function ensure_column( string $table, string $column, string $definition ): bool {
    global $wpdb;
    $full = $wpdb->prefix . $table;
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal table name.
    $exists = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$full} LIKE %s", $column ) );
    if ( ! $exists ) {
      // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal identifiers.
      if ( false === $wpdb->query( "ALTER TABLE {$full} ADD COLUMN {$column} {$definition}" ) ) {
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
          error_log( "Eggplant schema upgrade error ({$table}.{$column}): " . $wpdb->last_error );
        }
        return false;
      }
    }
    return true;
  }

  private static function set_default_settings(): void {
    require_once EGGPLANT_PLUGIN_DIR . 'includes/class-eggplant-payroll.php';

    $defaults = array(
      'portal_title'         => 'Event Center',
      'bg_color'             => '#000000',
      'primary_color'        => '#e63946',
      'secondary_color'      => '#457b9d',
      'text_color'           => '#f1faee',
      'available_color'      => '#2a9d8f',
      'booked_color'         => '#e63946',
      'held_color'           => '#f4a261',
      'private_color'        => '#7b2cbf',
      'public_color'         => '#1d7ed8',
      'blocked_color'        => '#4a4a4a',
      'floor_1_name'         => 'Main Floor',
      'floor_2_name'         => 'Upper Floor',
      'custom_css'           => '',
      'contact_email'        => get_option( 'admin_email' ),
      'front_page_info'      => '',
      'show_booking_form'    => 1,
      'staff_tasks_url'      => '',
      'staff_clock_url'      => '',
      'box_office_url'       => '',
      'ticket_scanner_url'   => '',
      'pos_url'              => '',
    );
    if ( ! get_option( 'eggplant_settings' ) ) {
      add_option( 'eggplant_settings', $defaults );
    }

    if ( ! get_option( 'eggplant_payroll_settings' ) ) {
      add_option( 'eggplant_payroll_settings', Eggplant_Payroll::get_settings() );
    }
  }

}
