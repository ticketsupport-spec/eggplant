<?php
/** Standalone gallery regressions: php tests/gallery.php. */

ob_start();
require __DIR__ . '/front-page.php';
ob_end_clean();
require __DIR__ . '/../eggplant/includes/class-eggplant-gallery.php';

class Gallery_Test_Redirect extends RuntimeException {}
class Gallery_Test_Error extends RuntimeException {}

function get_post( $id ) { return isset( $GLOBALS['attachments'][ $id ] ) ? (object) $GLOBALS['attachments'][ $id ] : null; }
function get_post_mime_type( $id ) { return $GLOBALS['attachments'][ $id ]['mime']; }
function wp_attachment_is_image( $id ) { return 0 === strpos( get_post_mime_type( $id ), 'image/' ); }
function get_the_title( $id ) { return $GLOBALS['attachments'][ $id ]['title']; }
function wp_get_attachment_caption( $id ) { return $GLOBALS['attachments'][ $id ]['caption'] ?? ''; }
function get_post_thumbnail_id( $id ) { return $GLOBALS['attachments'][ $id ]['poster_id'] ?? 0; }
function wp_get_attachment_image( $id, $size, $icon, $attributes ) {
  $html = '<img src="' . esc_url( wp_get_attachment_url( $id ) ) . '" alt="Venue image" width="1200" height="800"';
  foreach ( $attributes as $key => $value ) { $html .= ' ' . $key . '="' . esc_attr( $value ) . '"'; }
  return $html . '>';
}
function update_option( $key, $value, $autoload = null ) {
  if ( ! empty( $GLOBALS['fail_save'] ) ) { return false; }
  $unchanged = isset( $GLOBALS['options'][ $key ] ) && $GLOBALS['options'][ $key ] === $value;
  $GLOBALS['options'][ $key ] = $value;
  return ! $unchanged;
}
function check_admin_referer( $action ) {
  expect( 'eggplant_save_gallery' === $action, 'Saves must verify the gallery-specific nonce.' );
  if ( empty( $GLOBALS['valid_nonce'] ) ) { throw new Gallery_Test_Error( 'Invalid nonce' ); }
}
function wp_die( $message, $title = '', $args = array() ) { throw new Gallery_Test_Error( $message, $args['response'] ?? 0 ); }
function wp_safe_redirect( $url ) { throw new Gallery_Test_Redirect( $url ); }

function gallery_save( array $post, string $expected_error = '' ): void {
  $before = get_option( 'eggplant_gallery' );
  $_POST = $post;
  try {
    Eggplant_Gallery::save();
    throw new RuntimeException( 'Save must redirect or report an error.' );
  } catch ( Gallery_Test_Redirect $redirect ) {
    expect( '' === $expected_error, 'Invalid changes must not redirect as success.' );
    expect( false !== strpos( $redirect->getMessage(), 'page=eggplant-gallery&saved=1' ), 'Successful saves return to Gallery.' );
  } catch ( Gallery_Test_Error $error ) {
    expect( '' !== $expected_error && false !== strpos( $error->getMessage(), $expected_error ), 'Expected explicit save error: ' . $expected_error );
    expect( get_option( 'eggplant_gallery' ) === $before, 'Rejected saves must leave the published gallery unchanged.' );
  }
}

$GLOBALS['attachments'] = array(
  21 => array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'mime' => 'image/jpeg', 'url' => 'https://example.test/hall.jpg', 'title' => 'Hall <&>', 'caption' => 'A <em>beautiful</em> space.' ),
  22 => array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'mime' => 'video/mp4', 'url' => 'https://example.test/tour.mp4', 'title' => 'Facility tour', 'poster_id' => 21 ),
  23 => array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'mime' => 'application/pdf', 'url' => 'https://example.test/guide.pdf', 'title' => 'Not gallery media' ),
  24 => array( 'post_type' => 'attachment', 'post_status' => 'trash', 'mime' => 'image/jpeg', 'url' => 'https://example.test/deleted.jpg', 'title' => 'Deleted' ),
  25 => array( 'post_type' => 'post', 'post_status' => 'publish', 'mime' => 'image/jpeg', 'url' => 'https://example.test/post', 'title' => 'Not an attachment' ),
  26 => array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'mime' => 'video/webm', 'url' => 'https://example.test/stage.webm', 'title' => 'Stage in motion' ),
);
$GLOBALS['is_admin'] = true;
$GLOBALS['valid_nonce'] = true;

gallery_save( array( 'gallery_ids' => array( '22', '21', '22', '26' ), 'featured_ids' => array( '21' ) ) );
expect( array_column( Eggplant_Gallery::items(), 'id' ) === array( 22, 21, 26 ), 'Saving must preserve order and deduplicate media.' );
expect( Eggplant_Gallery::items()[1]['featured'] && ! Eggplant_Gallery::items()[0]['featured'], 'Only selected highlights should be featured.' );
gallery_save( $_POST ); // An unchanged save is also successful.
foreach ( array( '23', '24', '25', '999', '-21', '21x', array( '21' ) ) as $invalid ) {
  gallery_save( array( 'gallery_ids' => array( '21', $invalid ) ), 'missing or unsupported' );
}
gallery_save( array( 'gallery_ids' => '21' ), 'Invalid gallery selection' );
gallery_save( array( 'gallery_ids' => array( '21' ), 'featured_ids' => '21' ), 'Invalid gallery selection' );
$GLOBALS['is_admin'] = false;
gallery_save( array(), 'permission' );
$GLOBALS['is_admin'] = true;
$GLOBALS['valid_nonce'] = false;
gallery_save( array(), 'Invalid nonce' );
$GLOBALS['valid_nonce'] = true;
$GLOBALS['fail_save'] = true;
gallery_save( array(), 'could not be saved' );
$GLOBALS['fail_save'] = false;

$page = render_front_page( false, array(), 'gallery' );
expect( false !== strpos( $page, '<h1>Gallery</h1>' ) && false !== strpos( $page, 'aria-current="page">Gallery' ), 'Gallery must be a routable portal page with active navigation.' );
expect( strpos( $page, 'Hall &lt;&amp;&gt;</h2>' ) < strpos( $page, 'Facility tour</h2>' ), 'Featured media must appear before the other media.' );
expect( false !== strpos( $page, 'A beautiful space.' ) && false === strpos( $page, '<em>' ), 'Media captions must be plain, escaped text.' );
expect( 2 === substr_count( $page, 'loading="lazy"' ) && 2 === substr_count( $page, 'sizes="' ), 'Photo and poster previews must be responsive and lazy loaded.' );
expect( false !== strpos( $page, 'href="https://example.test/tour.mp4"' ) && false === strpos( $page, 'src="https://example.test/tour.mp4"' ), 'Video files must not be fetched on the listing, and must have a no-JavaScript fallback.' );
expect( false !== strpos( $page, 'preload="none"' ) && false === strpos( $page, 'Manage photos &amp; videos' ), 'Visitors must not see admin controls or preload video.' );
expect( false !== strpos( render_front_page( true, array(), 'gallery' ), 'href="https://example.test/wordpress/wp-admin/admin.php?page=eggplant-gallery">Manage photos &amp; videos</a>' ), 'Administrators must be able to reach media management from Gallery.' );

$GLOBALS['options']['eggplant_gallery'][] = array( 'id' => 24, 'featured' => false );
$GLOBALS['options']['eggplant_gallery'][] = array( 'id' => 999, 'featured' => false );
expect( count( Eggplant_Gallery::items() ) === 3, 'Removed or trashed attachments must not break the public gallery.' );
gallery_save( array() );
expect( array() === Eggplant_Gallery::items(), 'Administrators must be able to remove every item.' );
expect( false !== strpos( render_front_page( false, array(), 'gallery' ), 'A closer look is on its way.' ), 'An empty gallery must explain its state.' );

echo "Gallery persistence and rendering tests passed.\n";
