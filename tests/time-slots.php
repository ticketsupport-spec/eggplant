<?php
/**
 * Standalone regression tests: php tests/time-slots.php (requires pdo_sqlite).
 */

define( 'ARRAY_A', 'ARRAY_A' );

function __( $text, $domain = '' ) { return $text; }
function sanitize_text_field( $text ) { return trim( strip_tags( $text ) ); }
function sanitize_textarea_field( $text ) { return trim( strip_tags( $text ) ); }
function sanitize_email( $text ) { return filter_var( $text, FILTER_SANITIZE_EMAIL ); }
function is_email( $text ) { return filter_var( $text, FILTER_VALIDATE_EMAIL ); }
function sanitize_key( $text ) { return preg_replace( '/[^a-z0-9_-]/', '', strtolower( $text ) ); }
function wp_unslash( $value ) { return $value; }
function wp_kses_post( $value ) { return $value; }
function esc_url_raw( $value ) { return $value; }
function esc_url( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function esc_html__( $text, $domain = '' ) { return esc_html( $text ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html( $text ); }
function esc_attr_e( $text, $domain = '' ) { echo esc_attr( $text ); }
function selected( $value, $expected ) { if ( $value === $expected ) echo ' selected'; }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function check_ajax_referer( ...$args ) {}
function current_user_can( $capability ) { return $GLOBALS['slot_test_is_admin'] ?? true; }
function current_time( $format ) { return 'Y-m-d' === $format ? '2026-01-01' : '2026-01'; }
function get_post_mime_type( $id ) { return 12 === $id ? 'video/mp4' : 'image/jpeg'; }
function get_option( $key ) { return 'admin@example.test'; }
function wp_mail( $to, $subject, $body ) { $GLOBALS['booking_mail'] = array( $to, $subject, $body ); return true; }

class Eggplant_Settings {
  public static function get_all(): array {
    return array( 'floor_1_name' => 'Main Floor', 'floor_2_name' => 'Top Floor' );
  }
  public static function get( string $key, $default = null ) { return self::get_all()[ $key ] ?? $default; }
}

class Slot_Test_Response extends Exception {
  public $success;
  public $data;

  public function __construct( bool $success, $data = null ) {
    parent::__construct();
    $this->success = $success;
    $this->data = $data;
  }
}

function wp_send_json_success( $data = null ) { throw new Slot_Test_Response( true, $data ); }
function wp_send_json_error( $data = null ) { throw new Slot_Test_Response( false, $data ); }

class Slot_Test_DB {
  public $prefix = 'wp_';
  public $insert_id = 0;
  public $pdo;
  public $fail_events = false;

  public function __construct() {
    $this->pdo = new PDO( 'sqlite::memory:' );
    $this->pdo->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
  }

  public function prepare( string $sql, ...$args ): string {
    $index = 0;
    return preg_replace_callback( '/%[sd]/', function ( $match ) use ( $args, &$index ) {
      $value = $args[ $index++ ];
      return '%d' === $match[0] ? (string) (int) $value : $this->pdo->quote( $value );
    }, $sql );
  }

  public function get_results( string $sql, $format ): array {
    return $this->pdo->query( $sql )->fetchAll( PDO::FETCH_ASSOC );
  }

  public function get_row( string $sql, $format ) {
    return $this->pdo->query( $sql )->fetch( PDO::FETCH_ASSOC ) ?: null;
  }

  public function get_var( string $sql ) {
    if ( preg_match( "/SHOW COLUMNS FROM (\w+) LIKE '(\w+)'/", $sql, $matches ) ) {
      foreach ( $this->get_results( 'PRAGMA table_info(' . $matches[1] . ')', ARRAY_A ) as $column ) {
        if ( $matches[2] === $column['name'] ) return $column['name'];
      }
      return null;
    }
    return $this->pdo->query( $sql )->fetchColumn();
  }

  public function query( string $sql ) { return $this->pdo->exec( $sql ); }
  public function esc_like( string $value ): string { return addcslashes( $value, '_%\\' ); }

  public function insert( string $table, array $data, array $formats ) {
    if ( $this->fail_events && 'wp_eggplant_events' === $table ) return false;
    $sql = 'INSERT INTO ' . $table . ' (' . implode( ',', array_keys( $data ) ) . ') VALUES ('
      . implode( ',', array_fill( 0, count( $data ), '?' ) ) . ')';
    $ok = $this->pdo->prepare( $sql )->execute( array_values( $data ) );
    $this->insert_id = (int) $this->pdo->lastInsertId();
    return $ok;
  }

  public function update( string $table, array $data, array $where, array $formats, array $where_formats ) {
    if ( $this->fail_events && 'wp_eggplant_events' === $table ) return false;
    $set = implode( ',', array_map( static function ( $key ) { return $key . ' = ?'; }, array_keys( $data ) ) );
    $condition = implode( ' AND ', array_map( static function ( $key ) { return $key . ' = ?'; }, array_keys( $where ) ) );
    $stmt = $this->pdo->prepare( "UPDATE $table SET $set WHERE $condition" );
    $stmt->execute( array_merge( array_values( $data ), array_values( $where ) ) );
    return $stmt->rowCount();
  }

  public function delete( string $table, array $where, array $formats ) {
    $condition = implode( ' AND ', array_map( static function ( $key ) { return $key . ' = ?'; }, array_keys( $where ) ) );
    $stmt = $this->pdo->prepare( "DELETE FROM $table WHERE $condition" );
    $stmt->execute( array_values( $where ) );
    return $stmt->rowCount();
  }
}

require_once __DIR__ . '/../eggplant/includes/class-eggplant-db.php';
require_once __DIR__ . '/../eggplant/includes/class-eggplant-admin.php';
require_once __DIR__ . '/../eggplant/includes/class-eggplant-floor-calendar.php';
require_once __DIR__ . '/../eggplant/includes/class-eggplant-activator.php';
require_once __DIR__ . '/../eggplant/includes/class-eggplant-frontend.php';

function expect( bool $condition, string $message ): void {
  if ( ! $condition ) throw new RuntimeException( $message );
}

function request( $handler, string $method, array $post = array(), array $get = array() ): Slot_Test_Response {
  $_POST = $post;
  $_GET = $get;
  try {
    $handler->$method();
  } catch ( Slot_Test_Response $response ) {
    return $response;
  }
  throw new RuntimeException( 'Expected a JSON response.' );
}

$wpdb = new Slot_Test_DB();
$wpdb->query( "CREATE TABLE wp_eggplant_time_slots (
  id INTEGER PRIMARY KEY AUTOINCREMENT, slot_date TEXT, start_time TEXT, end_time TEXT,
  label TEXT DEFAULT '', status TEXT DEFAULT 'available'
)" );
$wpdb->query( "INSERT INTO wp_eggplant_time_slots (slot_date,start_time,end_time,status)
  VALUES ('2026-11-03','18:00','23:00','booked')" );
$migration = new ReflectionMethod( Eggplant_Activator::class, 'ensure_column' );
if ( PHP_VERSION_ID < 80100 ) $migration->setAccessible( true );
$migration->invoke( null, 'eggplant_time_slots', 'floor', "VARCHAR(20) NOT NULL DEFAULT 'both'" );
$migration->invoke( null, 'eggplant_time_slots', 'floor', "VARCHAR(20) NOT NULL DEFAULT 'both'" );
$migration->invoke( null, 'eggplant_time_slots', 'visibility', "VARCHAR(10) NOT NULL DEFAULT 'private'" );
$migration->invoke( null, 'eggplant_time_slots', 'image_url', 'TEXT' );
$migration->invoke( null, 'eggplant_time_slots', 'notes', 'TEXT' );
$migration->invoke( null, 'eggplant_time_slots', 'notes', 'TEXT' );
$migration->invoke( null, 'eggplant_time_slots', 'ticket_url', 'TEXT' );
$migration->invoke( null, 'eggplant_time_slots', 'ticket_url', 'TEXT' );
expect( 'both' === Eggplant_DB::get_slot( 1 )['floor'], 'Upgrade must preserve existing slots and default to both floors.' );
expect( 'private' === Eggplant_DB::get_slot( 1 )['visibility'], 'Upgraded slots must default to private events.' );
expect( empty( Eggplant_DB::get_slot( 1 )['notes'] ), 'Upgraded slots must start with empty notes.' );
expect( null === Eggplant_DB::get_slot( 1 )['ticket_url'], 'Upgraded slots without ads must have no ticket URL.' );
$wpdb->query( "CREATE TABLE wp_eggplant_floor_days (
  id INTEGER PRIMARY KEY AUTOINCREMENT, day_date TEXT, floor TEXT, status TEXT, visibility TEXT,
  title TEXT, description TEXT, start_time TEXT, end_time TEXT, image_url TEXT, link_url TEXT,
  note TEXT, booking_id INTEGER, UNIQUE(day_date,floor)
)" );

$admin = new Eggplant_Admin();
$slot = array(
  'slot_date' => '2026-11-04', 'start_time' => '18:30', 'end_time' => '23:30',
  'floor' => 'floor_1', 'status' => 'booked', 'label' => 'Client booking',
  'notes' => "Wheelchair access requested.\n<b>Use side entrance.</b>",
);
$result = request( $admin, 'ajax_add_slot', $slot );
expect( $result->success, 'Adding a slot should succeed.' );
$id = $result->data['id'];
expect( "Wheelchair access requested.\nUse side entrance." === Eggplant_DB::get_slot( $id )['notes'], 'Notes must be sanitized and preserve line breaks.' );
expect( '18:30' === Eggplant_DB::get_slot( $id )['start_time'], 'Start time must be retained.' );
expect( ! Eggplant_Floor_Calendar::is_available( '2026-11-04', 'floor_1' ), 'Booked main floor must be unavailable.' );
expect( Eggplant_Floor_Calendar::is_available( '2026-11-04', 'floor_2' ), 'Other floor must stay available.' );
$public = Eggplant_Floor_Calendar::get_public_month( '2026-11' );
expect( array( 'status' => 'booked', 'visibility' => 'private' ) === $public['2026-11-04']['floor_1'], 'Public data must expose only private status, never slot notes/times/labels.' );
expect( isset( $public['2026-11-03']['floor_1'], $public['2026-11-03']['floor_2'] ), 'Legacy bookings must occupy both floors.' );

$wpdb->query( "CREATE TABLE wp_eggplant_bookings (
  id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, email TEXT, phone TEXT, event_type TEXT,
  event_date TEXT, time_slot_id INTEGER, floor TEXT, message TEXT, status TEXT
)" );
$frontend = new Eggplant_Frontend();
$visitor_request = array(
  'name' => 'A Visitor', 'email' => 'visitor@example.test', 'event_type' => 'Private Party',
  'event_date' => '2026-11-04', 'floor' => 'floor_2', 'message' => 'Seating for 40',
);
$GLOBALS['slot_test_is_admin'] = false;
expect( ! request( $frontend, 'ajax_submit_booking', array_merge( $visitor_request, array( 'floor' => 'floor_1' ) ) )->success,
  'Visitors must not be able to request an unavailable floor.' );
expect( request( $frontend, 'ajax_submit_booking', $visitor_request )->success,
  'A signed-out visitor must be able to submit a valid booking request for an available floor.' );
$booking = Eggplant_DB::get_booking( 1 );
expect( 'new' === $booking['status'] && 'floor_2' === $booking['floor'] && '2026-11-04' === $booking['event_date']
  && 'admin@example.test' === $GLOBALS['booking_mail'][0], 'The request must be saved and notify the configured recipient.' );
unset( $GLOBALS['slot_test_is_admin'] );

$edited = array_merge( $slot, array(
  'id' => $id, 'slot_date' => '2026-11-05', 'start_time' => '09:00', 'end_time' => '12:00',
  'floor' => 'floor_2', 'label' => 'Updated', 'status' => 'held',
  'notes' => "Updated special request.\nArrange seating.",
) );
expect( request( $admin, 'ajax_update_slot', $edited )->success, 'Full editing should succeed.' );
$loaded = request( $admin, 'ajax_get_slots', array(), array( 'id' => $id ) );
expect( $loaded->success && 'Updated' === $loaded->data['label'] && '09:00' === $loaded->data['start_time']
  && '12:00' === $loaded->data['end_time'], 'Edit must persist all fields and be loadable.' );
expect( $edited['notes'] === $loaded->data['notes'], 'Edited notes must persist and load in the editor.' );
$public = Eggplant_Floor_Calendar::get_public_month( '2026-11' );
expect( ! isset( $public['2026-11-04'] ), 'Moving a slot must free its old date/floor.' );
expect( array( 'status' => 'blocked' ) === $public['2026-11-05']['floor_2'], 'Holds must show as unavailable.' );
expect( false === Eggplant_Floor_Calendar::save_day( '2026-11-05', 'floor_2', array(), true ), 'Approvals must not claim a floor occupied by a slot.' );
expect( request( $admin, 'ajax_update_slot', array( 'id' => $id, 'floor' => 'both' ) )->success, 'Inline floor editing should succeed.' );
expect( request( $admin, 'ajax_update_slot', array( 'id' => $id, 'status' => 'booked' ) )->success, 'Inline status editing should succeed.' );
expect( $edited['notes'] === Eggplant_DB::get_slot( $id )['notes'], 'Inline edits must not clear notes.' );
expect( ! Eggplant_Floor_Calendar::is_available( '2026-11-05', 'floor_1' ), 'Both floor choice must occupy the main floor too.' );
$calendar = new Eggplant_Floor_Calendar();
$toggle = array( 'date' => '2026-12-10', 'floor' => 'floor_1', 'expected' => 'available' );
$GLOBALS['slot_test_is_admin'] = false;
expect( ! request( $calendar, 'ajax_toggle_availability', $toggle )->success, 'Non-admin users must not toggle availability.' );
$GLOBALS['slot_test_is_admin'] = true;
expect( request( $calendar, 'ajax_toggle_availability', $toggle )->success, 'An available floor should be blocked.' );
expect( 'blocked' === Eggplant_Floor_Calendar::get_public_month( '2026-12' )['2026-12-10']['floor_1']['status'], 'A block must appear on the public calendar.' );
expect( Eggplant_Floor_Calendar::is_available( '2026-12-10', 'floor_2' ), 'Toggling one floor must not affect the other.' );
expect( ! request( $calendar, 'ajax_toggle_availability', $toggle )->success, 'A stale available click must not overwrite an existing block.' );
$toggle['expected'] = 'blocked';
expect( request( $calendar, 'ajax_toggle_availability', $toggle )->success, 'A blocked floor should be made available again.' );
expect( Eggplant_Floor_Calendar::is_available( '2026-12-10', 'floor_1' ), 'Unblocking must restore public availability.' );
expect( ! request( $calendar, 'ajax_toggle_availability', $toggle )->success, 'A stale blocked click must not succeed.' );
expect( ! request( $calendar, 'ajax_toggle_availability', array( 'date' => '2025-12-31', 'floor' => 'floor_1', 'expected' => 'available' ) )->success, 'Past dates must not be changed.' );
expect( ! request( $calendar, 'ajax_toggle_availability', array( 'date' => '2026-02-30', 'floor' => 'floor_1', 'expected' => 'available' ) )->success, 'Invalid dates must be rejected.' );
expect( ! request( $calendar, 'ajax_toggle_availability', array( 'date' => '2026-12-10', 'floor' => 'both', 'expected' => 'available' ) )->success, 'Invalid floors must be rejected.' );
expect( ! request( $calendar, 'ajax_toggle_availability', array( 'date' => '2026-12-10', 'floor' => 'floor_1', 'expected' => 'booked' ) )->success, 'Invalid expected states must be rejected.' );
Eggplant_Floor_Calendar::save_day( '2026-12-10', 'floor_1', array( 'status' => 'booked', 'title' => 'Keep booking' ) );
expect( ! request( $calendar, 'ajax_toggle_availability', $toggle )->success, 'Bookings must not be cleared by a stale blocked click.' );
expect( 'Keep booking' === Eggplant_Floor_Calendar::get_day( '2026-12-10', 'floor_1' )['title'], 'Bookings must remain intact.' );
expect( ! request( $calendar, 'ajax_toggle_availability', array( 'date' => '2026-11-05', 'floor' => 'floor_2', 'expected' => 'blocked' ) )->success, 'Time-slot reservations must not be released here.' );
Eggplant_Floor_Calendar::save_day( '2026-11-05', 'floor_2', array( 'status' => 'blocked', 'note' => 'Keep block' ) );
expect( ! request( $calendar, 'ajax_toggle_availability', array( 'date' => '2026-11-05', 'floor' => 'floor_2', 'expected' => 'blocked' ) )->success, 'A block must not be removed while a time slot also occupies the floor.' );
expect( 'Keep block' === Eggplant_Floor_Calendar::get_day( '2026-11-05', 'floor_2' )['note'], 'A rejected toggle must preserve the block.' );
Eggplant_Floor_Calendar::delete_day( '2026-11-05', 'floor_2' );
$month = request( $calendar, 'ajax_get_month', array( 'month' => '2026-11' ) );
expect( $month->success && $month->data['2026-11-05']['floor_2']['time_slots'], 'Admin calendar must identify slot-owned occupancy.' );
expect( false !== strpos( $month->data['2026-11-05']['floor_2']['note'], '09:00 - 12:00' ), 'Admin calendar must retain staff-facing times.' );
foreach ( array( 'ajax_save_day', 'ajax_clear_day' ) as $method ) {
  expect( ! request( $calendar, $method, array( 'date' => '2026-11-05', 'floor' => 'floor_2', 'status' => 'available' ) )->success,
    'Floor calendar must explicitly reject attempts to clear slot-owned reservations.' );
}
ob_start();
$admin->page_slots();
$html = ob_get_clean();
expect( false !== strpos( $html, 'eg-edit-slot' ) && false !== strpos( $html, 'eg-slot-cancel' ), 'Slots page must render editing controls.' );
expect( false !== strpos( $html, 'id="eg-slot-notes"' ) && false !== strpos( $html, $edited['notes'] ), 'Slots page must render the notes editor and saved multiline notes.' );
expect( false !== strpos( $html, 'Top Floor' ) && false !== strpos( $html, 'Both Floors' ), 'Floor choices must use configured names.' );
expect( false !== strpos( $html, 'id="eg-fc-grid"' ) && false === strpos( $html, 'id="eg-fc-editor"' ), 'Slots page must include a read-only calendar without a duplicate editor.' );

$second = Eggplant_DB::insert_slot( array_merge( $slot, array( 'slot_date' => '2026-11-05' ) ) );
Eggplant_DB::delete_slot( $id );
expect( ! Eggplant_Floor_Calendar::is_available( '2026-11-05', 'floor_1' ), 'Other booked slots must keep the floor occupied after deletion.' );
Eggplant_DB::update_slot_status( $second, 'available' );
expect( Eggplant_Floor_Calendar::is_available( '2026-11-05', 'floor_1' ), 'Releasing the final slot should free the floor.' );
Eggplant_DB::update_slot_status( $second, 'held' );
$bulk = Eggplant_Floor_Calendar::bulk_apply( 'unblock', '2026-11-05', '2026-11-05', array( 4 ), array( 'floor_1' ) );
expect( 0 === $bulk['changed'] && 1 === $bulk['skipped'], 'Bulk unblocking must not claim to release a held slot.' );
$bulk = Eggplant_Floor_Calendar::bulk_apply( 'block', '2026-11-05', '2026-11-05', array( 4 ), array( 'floor_1' ) );
expect( 0 === $bulk['changed'] && 1 === $bulk['skipped'], 'Bulk blocking must skip occupied slots.' );

Eggplant_Floor_Calendar::save_day( '2026-11-05', 'floor_1', array(
  'status' => 'booked', 'visibility' => 'public', 'title' => 'Public concert', 'start_time' => '20:00',
) );
$public = Eggplant_Floor_Calendar::get_public_month( '2026-11' );
expect( 'Public concert' === $public['2026-11-05']['floor_1']['title'], 'Independent public events must retain their details and priority.' );
Eggplant_DB::delete_slot( $second );
expect( ! Eggplant_Floor_Calendar::is_available( '2026-11-05', 'floor_1' ), 'Deleting slots must never delete independent floor events.' );
foreach ( array(
  array( 'slot_date' => '2026-02-30' ), array( 'start_time' => '25:00' ),
  array( 'end_time' => '12:99' ), array( 'floor' => 'invalid' ), array( 'status' => 'invalid' ),
) as $invalid ) {
  expect( ! request( $admin, 'ajax_add_slot', array_merge( $slot, $invalid ) )->success, 'Invalid fields must fail explicitly.' );
}
expect( ! request( $admin, 'ajax_add_slot', array_merge( $slot, array( 'visibility' => 'secret' ) ) )->success, 'Invalid event types must fail.' );
expect( ! request( $admin, 'ajax_add_slot', array_merge( $slot, array( 'image_url' => 'javascript:alert(1)' ) ) )->success, 'Non-http images must fail.' );
expect( ! request( $admin, 'ajax_update_slot', array_merge( $edited, array( 'id' => 999 ) ) )->success, 'Editing a missing slot must fail.' );

// Public events with an image.
$public_slot = array_merge( $slot, array(
  'slot_date' => '2026-11-20', 'floor' => 'both', 'label' => 'Jazz Night', 'status' => 'booked',
  'visibility' => 'public', 'image_url' => 'https://example.com/jazz.jpg',
  'notes' => "ADMIN-ONLY-REQUEST\nBring <chairs> & tables.",
) );
$created = request( $admin, 'ajax_add_slot', $public_slot );
expect( $created->success, 'Adding a public slot should succeed.' );
$public_id = $created->data['id'];
$stored = Eggplant_DB::get_slot( $public_id );
expect( 'public' === $stored['visibility'] && 'https://example.com/jazz.jpg' === $stored['image_url'], 'Event type and image must persist.' );
expect( "ADMIN-ONLY-REQUEST\nBring  & tables." === $stored['notes'], 'Public events must also retain sanitized admin notes.' );
$frontend = new Eggplant_Frontend();
foreach ( array( 'public', 'private' ) as $visibility ) {
  Eggplant_DB::update_slot_visibility( $public_id, $visibility );
  $response = request( $frontend, 'ajax_get_calendar', array(), array( 'month' => '2026-11' ) );
  $json = json_encode( $response->data );
  expect( $response->success && false === strpos( $json, 'ADMIN-ONLY-REQUEST' )
    && false === strpos( $json, '"notes"' ), 'The complete public calendar response must never include admin notes, regardless of event type.' );
}
Eggplant_DB::update_slot_visibility( $public_id, 'public' );
$slot_test_is_admin = false;
foreach ( array( 'ajax_get_slots', 'ajax_add_slot', 'ajax_update_slot' ) as $method ) {
  expect( ! request( $admin, $method, array_merge( $public_slot, array( 'id' => $public_id, 'notes' => 'Unauthorized change' ) ), array( 'id' => $public_id ) )->success,
    'Non-administrators must not read or write event notes.' );
}
$slot_test_is_admin = true;
expect( $stored['notes'] === Eggplant_DB::get_slot( $public_id )['notes'], 'Unauthorized edits must not change notes.' );
$public = Eggplant_Floor_Calendar::get_public_month( '2026-11' );
foreach ( array( 'floor_1', 'floor_2' ) as $floor ) {
  $day = $public['2026-11-20'][ $floor ];
  expect( 'public' === $day['visibility'] && 'Jazz Night' === $day['title'] && 'https://example.com/jazz.jpg' === $day['image_url']
    && '18:30' === $day['start'] && ! isset( $day['note'] ), 'Public slots must expose their title, time and image (never internal notes).' );
}
$month = request( $calendar, 'ajax_get_month', array( 'month' => '2026-11' ) );
expect( 'https://example.com/jazz.jpg' === $month->data['2026-11-20']['floor_1']['image_url'], 'Admin calendar must receive the event image.' );
expect( request( $admin, 'ajax_update_slot', array( 'id' => $public_id, 'visibility' => 'private' ) )->success, 'Inline event type editing should succeed.' );
$public = Eggplant_Floor_Calendar::get_public_month( '2026-11' );
expect( array( 'status' => 'booked', 'visibility' => 'private' ) === $public['2026-11-20']['floor_1'], 'Private slots must hide the image and details.' );
expect( ! request( $admin, 'ajax_update_slot', array( 'id' => $public_id, 'visibility' => 'secret' ) )->success, 'Invalid inline event types must fail.' );
$edited_public = array_merge( $public_slot, array( 'id' => $public_id, 'image_url' => '' ) );
expect( request( $admin, 'ajax_update_slot', $edited_public )->success, 'Full edit of a public slot should succeed.' );
$public = Eggplant_Floor_Calendar::get_public_month( '2026-11' );
expect( 'public' === $public['2026-11-20']['floor_2']['visibility'] && '' === $public['2026-11-20']['floor_2']['image_url'], 'Removing the image must keep the public event without an image.' );
Eggplant_DB::update_slot( $public_id, array( 'image_url' => 'https://example.com/jazz.jpg' ) );
Eggplant_DB::update_slot_status( $public_id, 'held' );
$public = Eggplant_Floor_Calendar::get_public_month( '2026-11' );
expect( array( 'status' => 'blocked' ) === $public['2026-11-20']['floor_1'], 'Held public slots must not reveal details.' );
ob_start();
$admin->page_slots();
$html = ob_get_clean();
expect( false !== strpos( $html, 'id="eg-slot-visibility"' ) && false !== strpos( $html, 'eg-media-pick' )
  && false !== strpos( $html, 'eg-slot-visibility-select' ) && false !== strpos( $html, 'class="eg-slot-thumb" src="https://example.com/jazz.jpg"' ), 'Slots page must render event type and image upload controls.' );
expect( ! request( $admin, 'ajax_get_slots', array(), array( 'id' => 999 ) )->success, 'Loading a missing slot must fail.' );
Eggplant_DB::update_slot( $public_id, array( 'notes' => "Bring <chairs> & tables.\nSecond line." ) );
ob_start();
$admin->page_slots();
$html = ob_get_clean();
expect( false !== strpos( $html, "Bring &lt;chairs&gt; &amp; tables.\nSecond line." ), 'Saved notes must be HTML-escaped in the admin list.' );
expect( request( $admin, 'ajax_update_slot', array_merge( $edited_public, array( 'notes' => '' ) ) )->success, 'Administrators must be able to clear notes.' );
expect( '' === Eggplant_DB::get_slot( $public_id )['notes'], 'Cleared notes must remain empty when reloaded.' );

$wpdb->query( "CREATE TABLE wp_eggplant_events (
  id INTEGER PRIMARY KEY AUTOINCREMENT, source_slot_id INTEGER NULL UNIQUE,
  title TEXT, description TEXT, image_url TEXT, link_url TEXT, start_date TEXT,
  end_date TEXT, sort_order INTEGER, active INTEGER
)" );
$migration->invoke( null, 'eggplant_events', 'ticket_url', 'TEXT' );
$migration->invoke( null, 'eggplant_events', 'ticket_url', 'TEXT' );
expect( $migration->invoke( null, 'eggplant_events', 'video_id', 'BIGINT UNSIGNED NOT NULL DEFAULT 0' )
  && $migration->invoke( null, 'eggplant_events', 'video_id', 'BIGINT UNSIGNED NOT NULL DEFAULT 0' ),
  'Adding the video column to an existing event table must be repeatable.' );
$event_response = request( $admin, 'ajax_save_event', array(
  'title' => 'Ticketed event', 'link_url' => 'https://example.com/info', 'ticket_url' => 'https://example.com/buy', 'video_id' => '12',
) );
expect( $event_response->success, 'Creating an event with a ticket URL must succeed.' );
$event_id = (int) $event_response->data['id'];
expect( 'https://example.com/buy' === Eggplant_DB::get_event( $event_id )['ticket_url'], 'Ticket URL must be saved.' );
expect( 12 === (int) Eggplant_DB::get_event( $event_id )['video_id'], 'The selected video must be saved.' );
expect( ! request( $admin, 'ajax_save_event', array( 'id' => $event_id, 'video_id' => '99' ) )->success,
  'Non-video attachments must not be accepted.' );
expect( ! request( $admin, 'ajax_save_event', array( 'start_date' => '2026-02-30' ) )->success
  && ! request( $admin, 'ajax_save_event', array( 'start_date' => '2026-02-20', 'end_date' => '2026-02-19' ) )->success,
  'Invalid event dates and inverted date ranges must be rejected.' );
expect( request( $admin, 'ajax_save_event', array(
  'id' => $event_id, 'title' => 'Ticketed event', 'ticket_url' => 'https://example.com/new',
) )->success && 'https://example.com/new' === Eggplant_DB::get_event( $event_id )['ticket_url'], 'Ticket URL must be editable.' );
expect( request( $admin, 'ajax_save_event', array(
  'id' => $event_id, 'title' => 'Ticketed event', 'ticket_url' => '', 'video_id' => '',
) )->success && '' === Eggplant_DB::get_event( $event_id )['ticket_url'], 'Ticket URL must be clearable.' );
expect( 0 === (int) Eggplant_DB::get_event( $event_id )['video_id'], 'The event video must be removable.' );
Eggplant_DB::delete_event( $event_id );
$dated_events = array(
  array( 'title' => 'Later', 'start_date' => '2026-01-04', 'sort_order' => 0 ),
  array( 'title' => 'Earlier', 'start_date' => '2026-01-02', 'sort_order' => 5 ),
  array( 'title' => 'Same date', 'start_date' => '2026-01-02', 'sort_order' => 1 ),
  array( 'title' => 'Ongoing', 'start_date' => '2025-12-31', 'end_date' => '2026-01-01' ),
  array( 'title' => 'Today', 'start_date' => '2026-01-01' ),
  array( 'title' => 'Expired', 'start_date' => '2025-12-31' ),
  array( 'title' => 'Undated' ),
  array( 'title' => 'Inactive', 'start_date' => '2026-01-01', 'active' => 0 ),
);
foreach ( $dated_events as $entry ) {
  Eggplant_DB::insert_event( $entry );
}
expect( array( 'Ongoing', 'Today', 'Same date', 'Earlier', 'Later' ) === array_column( Eggplant_DB::get_upcoming_events(), 'title' ),
  'The public listing must order by date and keep ongoing events while excluding expired, undated and inactive ads.' );
foreach ( Eggplant_DB::get_all_events() as $entry ) {
  Eggplant_DB::delete_event( (int) $entry['id'] );
}
ob_start();
$admin->page_events();
$events_html = ob_get_clean();
expect( false !== strpos( $events_html, 'id="eg-event-ticket-url"' ), 'Events / Ads must provide a ticket URL field.' );
$ad_slot = array_merge( $public_slot, array(
  'visibility' => 'private', 'notes' => 'CONFIDENTIAL REQUEST', 'ticket_url' => 'https://example.com/buy', 'add_event' => '1',
) );
expect( ! request( $admin, 'ajax_add_slot', array_merge( $ad_slot, array( 'ticket_url' => 'javascript:alert(1)' ) ) )->success,
  'Unsafe ticket URLs must be rejected.' );
$created = request( $admin, 'ajax_add_slot', $ad_slot );
expect( $created->success, 'Opting in when adding must create an advertisement.' );
$ad_slot_id = (int) $created->data['id'];
$events = Eggplant_DB::get_all_events();
expect( 1 === count( $events ), 'Adding with the checkbox must create exactly one advertisement.' );
$ad = $events[0];
expect( 'https://example.com/buy' === Eggplant_DB::get_slot( $ad_slot_id )['ticket_url']
  && 'https://example.com/buy' === $ad['ticket_url'], 'Slot and new advertisement must retain the ticket URL.' );
expect( $ad['title'] === $ad_slot['label'] && $ad['image_url'] === $ad_slot['image_url']
  && $ad['start_date'] === $ad_slot['slot_date'] && $ad['end_date'] === $ad_slot['slot_date'],
  'Advertisements must copy the label, image and date.' );
expect( false !== strpos( $ad['description'], '18:30 - 23:30' )
  && false !== strpos( $ad['description'], 'Both Floors' )
  && false === strpos( json_encode( $ad ), 'CONFIDENTIAL' ), 'Advertisements must copy times/floor, never internal notes.' );
Eggplant_DB::update_event( (int) $ad['id'], array_merge( $ad, array(
  'link_url' => 'https://example.com/info', 'ticket_url' => 'https://example.com/tickets', 'sort_order' => 5, 'active' => 0, 'video_id' => 12,
) ) );
Eggplant_DB::update_slot( $ad_slot_id, array( 'ticket_url' => null ) );
$migrate_urls = new ReflectionMethod( Eggplant_Activator::class, 'migrate_slot_ticket_urls' );
if ( PHP_VERSION_ID < 80100 ) $migrate_urls->setAccessible( true );
expect( $migrate_urls->invoke( null ) && 'https://example.com/tickets' === Eggplant_DB::get_slot( $ad_slot_id )['ticket_url'],
  'Upgrade must copy existing advertisement ticket URLs to their slots.' );
expect( request( $admin, 'ajax_update_slot', array_merge( $ad_slot, array(
  'id' => $ad_slot_id, 'label' => 'Changed title', 'image_url' => '', 'slot_date' => '2026-11-21', 'ticket_url' => 'https://example.com/new-tickets',
) ) )->success, 'Editing with the checkbox must refresh the advertisement.' );
$events = Eggplant_DB::get_all_events();
expect( 1 === count( $events ) && 'Changed title' === $events[0]['title']
  && '' === $events[0]['image_url'] && '2026-11-21' === $events[0]['start_date'],
  'Repeated opt-ins must update, not duplicate, the advertisement.' );
expect( 'https://example.com/new-tickets' === $events[0]['ticket_url']
  && 'https://example.com/new-tickets' === request( $admin, 'ajax_get_slots', array(), array( 'id' => $ad_slot_id ) )->data['ticket_url'],
  'Editing must save and load the ticket URL and refresh the advertisement.' );
expect( 'https://example.com/info' === $events[0]['link_url']
  && 5 === (int) $events[0]['sort_order']
  && 12 === (int) $events[0]['video_id']
  && 0 === (int) $events[0]['active'], 'Refreshing must preserve ad-only settings.' );
expect( request( $admin, 'ajax_update_slot', array_merge( $ad_slot, array(
  'id' => $ad_slot_id, 'label' => 'Slot only', 'ticket_url' => '', 'add_event' => '0',
) ) )->success, 'Unchecked editing must save the slot normally.' );
expect( 'Changed title' === Eggplant_DB::get_all_events()[0]['title']
  && 'https://example.com/new-tickets' === Eggplant_DB::get_all_events()[0]['ticket_url'], 'Unchecked edits must leave the ad unchanged.' );
expect( $migrate_urls->invoke( null ) && '' === Eggplant_DB::get_slot( $ad_slot_id )['ticket_url'],
  'Repeated upgrades must not restore intentionally cleared URLs.' );
expect( request( $admin, 'ajax_update_slot', array( 'id' => $ad_slot_id, 'add_event' => '1' ) )->success,
  'The row button must refresh from the saved slot.' );
expect( 'Slot only' === Eggplant_DB::get_all_events()[0]['title'] && '' === Eggplant_DB::get_all_events()[0]['ticket_url'],
  'The row button must use saved information, including a cleared ticket URL.' );
Eggplant_DB::delete_event( (int) $ad['id'] );
expect( request( $admin, 'ajax_update_slot', array( 'id' => $ad_slot_id, 'add_event' => '1' ) )->success
  && 1 === count( Eggplant_DB::get_all_events() ), 'A deleted advertisement must be recreatable.' );
$slot_test_is_admin = false;
expect( ! request( $admin, 'ajax_update_slot', array( 'id' => $ad_slot_id, 'add_event' => '1' ) )->success,
  'Only administrators may use the row button.' );
$slot_test_is_admin = true;
expect( ! request( $admin, 'ajax_update_slot', array( 'id' => 999, 'add_event' => '1' ) )->success,
  'Missing slots must not create advertisements.' );
$wpdb->fail_events = true;
$failed = request( $admin, 'ajax_add_slot', $ad_slot );
expect( ! $failed->success && isset( $failed->data['slot_id'] )
  && Eggplant_DB::get_slot( (int) $failed->data['slot_id'] ), 'Ad failures must explicitly report the saved slot ID for safe retries.' );
$wpdb->fail_events = false;
expect( request( $admin, 'ajax_update_slot', array( 'id' => $failed->data['slot_id'], 'add_event' => '1' ) )->success,
  'Failed advertisement creation must be retryable without adding another slot.' );
ob_start();
$admin->page_slots();
$html = ob_get_clean();
expect( false !== strpos( $html, 'id="eg-slot-add-event"' ) && false !== strpos( $html, 'eg-slot-add-event" data-id=' )
  && false !== strpos( $html, 'id="eg-slot-ticket-url"' ),
  'The add/edit form and every saved row must expose the advertisement controls.' );
echo "Time-slot regressions passed.\n";
