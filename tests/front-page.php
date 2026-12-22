<?php
/**
 * Standalone regression tests: php tests/front-page.php.
 */

define( 'WPINC', 'wp-includes' );

function language_attributes() {}
function bloginfo( $name ) {}
function wp_head() {}
function wp_body_open() {}
function wp_footer() {}
function current_theme_supports( $feature ) { return false; }
function wp_get_document_title() { return ( new Eggplant_Frontend() )->filter_page_title( '' ); }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function is_front_page() { return true; }
function is_home() { return false; }
function home_url( $path ) { return 'https://example.test/wordpress' . $path; }
function add_query_arg( $key, $value, $url ) { return $url . '?' . $key . '=' . $value; }
function get_option( $key, $default = false ) { return $GLOBALS['options'][ $key ] ?? ( 'date_format' === $key ? 'F j, Y' : $default ); }
function wp_timezone() { return new DateTimeZone( 'America/Toronto' ); }
function wp_date( $format, $timestamp, $timezone ) { return ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( $timezone )->format( $format ); }
function wp_get_attachment_url( $id ) { return $GLOBALS['attachments'][ $id ]['url'] ?? ( 12 === $id ? 'https://example.test/clip.mp4' : false ); }
function wp_kses_post( $value ) { return $value; }
function wpautop( $value ) { return '<p>' . $value . '</p>'; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function absint( $value ) { return abs( (int) $value ); }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function esc_url( $value ) { return esc_html( $value ); }
function esc_html__( $text, $domain = '' ) { return esc_html( $text ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html( $text ); }
function esc_attr_e( $text, $domain = '' ) { echo esc_attr( $text ); }
function __( $text, $domain = '' ) { return $text; }
function current_user_can( $capability ) { return $GLOBALS['is_admin']; }
function admin_url( $path ) { return 'https://example.test/wordpress/wp-admin/' . $path; }

class Eggplant_Settings {
  public static function get_all(): array { return $GLOBALS['settings']; }
  public static function get( string $name ) { return self::get_all()[ $name ] ?? null; }
}
class Eggplant_DB {
  public static function get_upcoming_events(): array { return $GLOBALS['events'] ?? array(); }
}
class Eggplant_Floor_Calendar {
  public static function floor_names(): array { return array( 'floor_1' => 'Main', 'floor_2' => 'Upstairs' ); }
  public static function booking_floor_names(): array { return self::floor_names(); }
}

require_once __DIR__ . '/../eggplant/includes/class-eggplant-frontend.php';

function render_front_page( bool $is_admin, array $settings, $view = 'home' ): string {
  $GLOBALS['is_admin'] = $is_admin;
  $GLOBALS['settings'] = $settings;
  $_GET['eggplant_view'] = $view;
  ob_start();
  include __DIR__ . '/../eggplant/public/templates/front-page.php';
  return ob_get_clean();
}

function expect( bool $condition, string $message ): void {
  if ( ! $condition ) {
    throw new RuntimeException( $message );
  }
}

foreach ( array( 36, 80, 120 ) as $size ) {
  expect( false !== strpos( Eggplant_Frontend::build_dynamic_css( array( 'home_title_size' => $size ) ), "--eg-home-title-size:{$size}px;" ),
    'The saved homepage title size must be emitted as a CSS variable.' );
}

$booking_link = 'href="https://example.test/wordpress/wp-admin/admin.php?page=eggplant-bookings" class="eg-admin-links__link">Booking Requests</a>';
$admin_page = render_front_page( true, array() );
expect( false !== strpos( $admin_page, $booking_link ), 'Admin should see the booking link even without configured quick links.' );
expect( false !== strpos( $admin_page, 'admin.php?page=eggplant-availability' ), 'Admin should see the availability calendar link.' );
expect( strpos( $admin_page, 'class="eg-admin-links"' ) < strpos( $admin_page, '<header' ), 'Staff links must precede public navigation.' );

$settings = array( 'staff_tasks_url' => 'https://example.test/tasks' );
$admin_page = render_front_page( true, $settings );
expect( false !== strpos( $admin_page, $booking_link ), 'Admin should see the booking link alongside configured links.' );
expect( false !== strpos( $admin_page, 'https://example.test/tasks' ), 'Existing configured links should remain visible.' );

$public_page = render_front_page( false, $settings );
expect( false === strpos( $public_page, 'eg-admin-links' ), 'Non-admin users should not see the staff menu.' );
$home = render_front_page( false, array( 'portal_title' => 'Stage & Hall', 'header_image_url' => 'https://example.test/venue.jpg' ) );
expect( false !== strpos( $home, '<h1 id="eg-home-title">Stage &amp; Hall</h1>' ) && false !== strpos( $home, 'src="https://example.test/venue.jpg"' ),
  'Home must render the configured title and header image.' );
expect( false !== strpos( $home, 'class="eg-hero eg-hero--with-image"' )
  && false === strpos( render_front_page( false, array() ), 'eg-hero--with-image' ),
  'Only a home hero with an image should use the image layout.' );
expect( false === strpos( $home, 'eg-calendar-grid' ), 'The availability calendar belongs on Bookings.' );
$about = render_front_page( false, array( 'about_info' => 'Venue details' ), 'about' );
expect( false !== strpos( $about, '<h1>About</h1>' ) && false !== strpos( $about, '<p>Venue details</p>' ), 'About must show its configured content.' );
$bookings = render_front_page( true, array( 'show_booking_form' => true ), 'bookings' );
expect( false !== strpos( $bookings, 'id="eg-calendar-grid"' ) && false !== strpos( $bookings, 'id="eg-booking-form"' )
  && false !== strpos( $bookings, $booking_link ), 'Bookings must keep the original controls and admin bar.' );
expect( false === strpos( render_front_page( false, array(), 'bookings' ), 'id="eg-booking-form"' ), 'The booking form setting must still apply.' );
expect( false !== strpos( render_front_page( false, array(), array( 'events' ) ), 'id="eg-home-title"' ), 'An invalid view must resolve to Home.' );
expect( false !== strpos( render_front_page( false, array(), 'events' ), 'Nothing on the calendar' ), 'An empty listing should explain that there are no dates.' );

$GLOBALS['events'] = array(
  array( 'title' => 'Concert', 'description' => '', 'image_url' => 'https://example.test/concert.jpg', 'link_url' => 'https://example.test/info',
    'ticket_url' => 'https://example.test/tickets?a=1&b=2', 'start_date' => '2026-12-20', 'end_date' => '2026-12-21', 'video_id' => 12 ),
  array( 'title' => 'No tickets', 'description' => '', 'image_url' => 'https://example.test/poster.jpg', 'link_url' => '',
    'ticket_url' => '', 'start_date' => '2026-12-28', 'end_date' => '', 'video_id' => 0 ),
  array( 'title' => 'Removed clip', 'description' => '', 'image_url' => 'https://example.test/removed.jpg', 'link_url' => '',
    'ticket_url' => '', 'start_date' => '2026-12-29', 'end_date' => '', 'video_id' => 99 ),
);
$page = render_front_page( false, array(), 'events' );
expect( 1 === substr_count( $page, '>Get Tickets</a>' ), 'Only events with ticket URLs should show a Get Tickets button.' );
expect( false !== strpos( $page, 'href="https://example.test/tickets?a=1&amp;b=2"' ), 'Ticket URL must be escaped in the button.' );
expect( false !== strpos( $page, 'href="https://example.test/info"' ), 'The separate event details link must remain available.' );
expect( 1 === substr_count( $page, 'eg-event-card__trailer' ) && 3 === substr_count( $page, '<img ' )
  && false !== strpos( $page, 'href="https://example.test/clip.mp4"' ), 'Only an available clip should make the event image a video link.' );
expect( false !== strpos( $page, 'datetime="2026-12-21"' ) && false !== strpos( $page, 'December 20, 2026' ), 'Date ranges must use the site timezone and date format.' );

echo "Front page tests passed.\n";
