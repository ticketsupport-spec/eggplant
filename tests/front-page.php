<?php
/**
 * Standalone regression tests: php tests/front-page.php.
 */

define( 'WPINC', 'wp-includes' );

function language_attributes() {}
function bloginfo( $name ) {}
function wp_head() {}
function wp_footer() {}
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function esc_url( $value ) { return esc_html( $value ); }
function esc_html__( $text, $domain = '' ) { return esc_html( $text ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html( $text ); }
function esc_attr_e( $text, $domain = '' ) { echo esc_attr( $text ); }
function __( $text, $domain = '' ) { return $text; }
function current_user_can( $capability ) { return $GLOBALS['is_admin']; }
function admin_url( $path ) { return 'https://example.test/wordpress/wp-admin/' . $path; }

class Eggplant_Settings {
  public static function get_all(): array { return $GLOBALS['settings']; }
}
class Eggplant_DB {
  public static function get_active_events(): array { return array(); }
}
class Eggplant_Floor_Calendar {
  public static function floor_names(): array { return array( 'floor_1' => 'Main', 'floor_2' => 'Upstairs' ); }
}

function render_front_page( bool $is_admin, array $settings ): string {
  $GLOBALS['is_admin'] = $is_admin;
  $GLOBALS['settings'] = $settings;
  ob_start();
  include __DIR__ . '/../eggplant/public/templates/front-page.php';
  return ob_get_clean();
}

function expect( bool $condition, string $message ): void {
  if ( ! $condition ) {
    throw new RuntimeException( $message );
  }
}

$booking_link = 'href="https://example.test/wordpress/wp-admin/admin.php?page=eggplant-bookings" class="eg-admin-links__link">Booking Requests</a>';
$admin_page = render_front_page( true, array() );
expect( false !== strpos( $admin_page, $booking_link ), 'Admin should see the booking link even without configured quick links.' );
expect( false !== strpos( $admin_page, 'admin.php?page=eggplant-availability' ), 'Admin should see the availability calendar link.' );

$settings = array( 'staff_tasks_url' => 'https://example.test/tasks' );
$admin_page = render_front_page( true, $settings );
expect( false !== strpos( $admin_page, $booking_link ), 'Admin should see the booking link alongside configured links.' );
expect( false !== strpos( $admin_page, 'https://example.test/tasks' ), 'Existing configured links should remain visible.' );

$public_page = render_front_page( false, $settings );
expect( false === strpos( $public_page, 'eg-admin-links' ), 'Non-admin users should not see the staff menu.' );

echo "Front page tests passed.\n";
