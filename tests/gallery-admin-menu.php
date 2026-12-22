<?php
/** Standalone admin menu regression: php tests/gallery-admin-menu.php. */

define( 'EGGPLANT_PLUGIN_URL', 'https://example.test/wp-content/plugins/eggplant/' );
define( 'EGGPLANT_VERSION', 'test' );

$GLOBALS['actions'] = array();
$GLOBALS['menu_titles'] = array();
$GLOBALS['registered_pages'] = array();
$GLOBALS['enqueued'] = array();

function add_action( $hook, $callback, $priority = 10 ): void {
  $GLOBALS['actions'][ $hook ][ $priority ][] = $callback;
}
function do_action( $hook, ...$args ): void {
  $callbacks = $GLOBALS['actions'][ $hook ] ?? array();
  ksort( $callbacks );
  foreach ( $callbacks as $group ) {
    foreach ( $group as $callback ) {
      call_user_func_array( $callback, $args );
    }
  }
}
function __( $text, $domain = '' ) { return $text; }
function add_menu_page( $title, $menu_title, $capability, $slug, $callback, $icon, $position ): void {
  $GLOBALS['menu_titles'][ $slug ] = strtolower( str_replace( ' ', '-', $menu_title ) );
}
function add_submenu_page( $parent, $title, $menu_title, $capability, $slug, $callback ): void {
  $prefix = $GLOBALS['menu_titles'][ $parent ] ?? 'admin';
  $hook = $prefix . '_page_' . $slug;
  $GLOBALS['registered_pages'][ $hook ] = array( 'capability' => $capability, 'callback' => $callback );
}
function wp_enqueue_media(): void { $GLOBALS['enqueued'][] = 'media'; }
function wp_enqueue_style( $handle, ...$args ): void { $GLOBALS['enqueued'][] = $handle; }
function wp_enqueue_script( $handle, ...$args ): void { $GLOBALS['enqueued'][] = $handle; }
function wp_localize_script( $handle, $name, $data ): void { $GLOBALS['enqueued'][] = $name; }
function expect( bool $condition, string $message ): void {
  if ( ! $condition ) {
    throw new RuntimeException( $message );
  }
}

require __DIR__ . '/../eggplant/includes/class-eggplant-gallery.php';
require __DIR__ . '/../eggplant/includes/class-eggplant-admin.php';

// Match the order in Eggplant::init_features().
Eggplant_Gallery::init();
new Eggplant_Admin();
do_action( 'admin_menu' );

$hook = 'event-portal_page_eggplant-gallery';
expect( isset( $GLOBALS['registered_pages'][ $hook ] ), 'The gallery must register under the existing Event Portal parent.' );
expect( 'manage_options' === $GLOBALS['registered_pages'][ $hook ]['capability'], 'Gallery management must remain restricted to administrators.' );
expect( array( 'Eggplant_Gallery', 'render_admin' ) === $GLOBALS['registered_pages'][ $hook ]['callback'], 'The gallery page must invoke the gallery renderer.' );

Eggplant_Gallery::enqueue_admin_assets( $hook );
expect( in_array( 'media', $GLOBALS['enqueued'], true )
  && in_array( 'eggplant-gallery-admin', $GLOBALS['enqueued'], true )
  && in_array( 'EggplantGalleryAdmin', $GLOBALS['enqueued'], true ), 'The gallery page must load its media picker and admin assets.' );

echo "Gallery admin menu tests passed.\n";
