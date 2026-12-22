<?php
/** Standalone admin menu regression: php tests/admin-menu.php. */

define( 'EGGPLANT_PLUGIN_DIR', __DIR__ . '/../eggplant/' );

$GLOBALS['actions'] = array();
$GLOBALS['menu'] = array();
$GLOBALS['submenu'] = array();
$GLOBALS['page_callbacks'] = array();

function add_action( $hook, $callback, $priority = 10 ): void {
  $GLOBALS['actions'][ $hook ][ $priority ][] = $callback;
}
function add_filter( ...$args ): void {}
function add_shortcode( ...$args ): void {}
function is_admin(): bool { return true; }
function __( $text, $domain = '' ) { return $text; }
function add_menu_page( $title, $label, $capability, $slug, $callback, ...$args ): void {
  $GLOBALS['menu'][ $slug ] = array( $label, $capability, $slug );
  $GLOBALS['page_callbacks'][ $slug ] = $callback;
}
function add_submenu_page( $parent, $title, $label, $capability, $slug, $callback, ...$args ): void {
  if ( ! isset( $GLOBALS['submenu'][ $parent ] ) && $slug !== $parent && isset( $GLOBALS['menu'][ $parent ] ) ) {
    $GLOBALS['submenu'][ $parent ][] = $GLOBALS['menu'][ $parent ];
  }
  $GLOBALS['submenu'][ $parent ][] = array( $label, $capability, $slug );
  $GLOBALS['page_callbacks'][ $slug ] = $callback;
}
function expect( bool $condition, string $message ): void {
  if ( ! $condition ) {
    throw new RuntimeException( $message );
  }
}

require EGGPLANT_PLUGIN_DIR . 'includes/class-eggplant.php';
( new Eggplant() )->run();

// Include callbacks registered at later priorities during admin_menu itself.
foreach ( array( 10, 11, 12 ) as $priority ) {
  foreach ( $GLOBALS['actions']['admin_menu'][ $priority ] ?? array() as $callback ) {
    call_user_func( $callback );
  }
}

$slugs = array_column( $GLOBALS['submenu']['eggplant'], 2 );
expect( 'eggplant' === $slugs[0], 'The Event Portal menu must open its dashboard, not a submenu.' );
expect( in_array( 'eggplant-gallery', $slugs, true ), 'Gallery must remain available as a submenu.' );
expect( 'page_dashboard' === $GLOBALS['page_callbacks']['eggplant'][1], 'The parent menu must render the dashboard.' );
expect( array( 'Eggplant_Gallery', 'render_admin' ) === $GLOBALS['page_callbacks']['eggplant-gallery'], 'The Gallery submenu must render its management page.' );

echo "Admin menu regression tests passed.\n";
