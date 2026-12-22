<?php
/** Facility gallery backed by curated WordPress Media Library attachments. */
class Eggplant_Gallery {

  public static function init(): void {
    add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 11 );
    add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
    add_action( 'admin_post_eggplant_save_gallery', array( __CLASS__, 'save' ) );
  }

  public static function add_menu(): void {
    add_submenu_page( 'eggplant', __( 'Gallery', 'eggplant' ), __( 'Gallery', 'eggplant' ),
      'manage_options', 'eggplant-gallery', array( __CLASS__, 'render_admin' ) );
  }

  public static function enqueue_admin_assets( string $hook ): void {
    if ( 'event-portal_page_eggplant-gallery' !== $hook ) {
      return;
    }
    wp_enqueue_media();
    wp_enqueue_style( 'eggplant-gallery-admin', EGGPLANT_PLUGIN_URL . 'admin/css/gallery.css', array(), EGGPLANT_VERSION );
    wp_enqueue_script( 'eggplant-gallery-admin', EGGPLANT_PLUGIN_URL . 'admin/js/gallery.js', array( 'media-views' ), EGGPLANT_VERSION, true );
    wp_localize_script( 'eggplant-gallery-admin', 'EggplantGalleryAdmin', array(
      'title' => __( 'Choose facility photos and videos', 'eggplant' ),
      'select' => __( 'Add to gallery', 'eggplant' ),
      'untitled' => __( 'Untitled media', 'eggplant' ),
      'photo' => __( 'Photo', 'eggplant' ),
      'video' => __( 'Video', 'eggplant' ),
      'chooseThumbnail' => __( 'Choose thumbnail', 'eggplant' ),
      'removeThumbnail' => __( 'Remove thumbnail', 'eggplant' ),
      'unsupported' => __( 'Only images and MP4, MOV, WebM, or Ogg videos can be added.', 'eggplant' ),
      'unsaved' => __( 'Unsaved changes. Save Gallery to publish your changes.', 'eggplant' ),
    ) );
  }

  public static function attachment( int $id ): ?array {
    $post = get_post( $id );
    if ( ! $post || 'attachment' !== $post->post_type || 'trash' === $post->post_status ) {
      return null;
    }
    $mime = get_post_mime_type( $id );
    $type = wp_attachment_is_image( $id ) ? 'photo'
      : ( in_array( $mime, array( 'video/mp4', 'video/quicktime', 'video/webm', 'video/ogg' ), true ) ? 'video' : '' );
    $url = wp_get_attachment_url( $id );
    if ( ! $type || ! $url ) {
      return null;
    }
    $poster_id = 'video' === $type ? get_post_thumbnail_id( $id ) : $id;
    $poster_url = $poster_id ? wp_get_attachment_image_url( $poster_id, 'large' ) : '';
    if ( ! $poster_url && 'video' === $type ) {
      $metadata = wp_get_attachment_metadata( $id );
      if ( is_array( $metadata ) ) {
        if ( ! empty( $metadata['poster'] ) ) {
          $poster_url = wp_get_attachment_url( $id );
          $poster_url = trailingslashit( dirname( $poster_url ) ) . ltrim( $metadata['poster'], '/' );
        } elseif ( ! empty( $metadata['thumbnail'] ) ) {
          $poster_url = wp_get_attachment_url( $id );
          $poster_url = trailingslashit( dirname( $poster_url ) ) . ltrim( $metadata['thumbnail'], '/' );
        }
      }
    }
    return array(
      'id' => $id,
      'type' => $type,
      'url' => $url,
      'title' => get_the_title( $id ) ?: __( 'Untitled media', 'eggplant' ),
      'caption' => wp_strip_all_tags( (string) wp_get_attachment_caption( $id ) ),
      'poster_id' => $poster_id,
      'poster_url' => $poster_url ?: '',
    );
  }

  public static function items(): array {
    $items = array();
    foreach ( (array) get_option( 'eggplant_gallery', array() ) as $entry ) {
      $item = self::attachment( (int) $entry['id'] );
      if ( $item ) {
        $item['featured'] = ! empty( $entry['featured'] );
        $item['label'] = $entry['label'] ?? '';
        $item['section'] = $entry['section'] ?? '';
        $thumbnail_id = isset( $entry['thumbnail_id'] ) ? (int) $entry['thumbnail_id'] : 0;
        if ( 'video' === $item['type'] && -1 === $thumbnail_id ) {
          $item['poster_id'] = 0;
          $item['poster_url'] = '';
        } elseif ( 'video' === $item['type'] && $thumbnail_id && wp_attachment_is_image( $thumbnail_id ) ) {
          $item['poster_id'] = $thumbnail_id;
          $item['poster_url'] = wp_get_attachment_image_url( $thumbnail_id, 'large' ) ?: '';
        }
        $item['media_title'] = $item['title'];
        $item['title'] = '' !== $item['label'] ? $item['label']
          : ( 'video' === $item['type'] ? __( 'Video', 'eggplant' ) : __( 'Photo', 'eggplant' ) );
        $items[] = $item;
      }
    }
    return $items;
  }

  public static function save(): void {
    if ( ! current_user_can( 'manage_options' ) ) {
      wp_die( esc_html__( 'You do not have permission to manage the gallery.', 'eggplant' ), '', array( 'response' => 403 ) );
    }
    check_admin_referer( 'eggplant_save_gallery' );
    $ids = $_POST['gallery_ids'] ?? array();
    $featured = $_POST['featured_ids'] ?? array();
    $labels = $_POST['gallery_labels'] ?? array();
    $sections = $_POST['gallery_sections'] ?? array();
    $thumbnails = $_POST['thumbnail_ids'] ?? array();
    if ( ! is_array( $ids ) || ! is_array( $featured ) || ! is_array( $labels ) || ! is_array( $sections ) || ! is_array( $thumbnails ) ) {
      wp_die( esc_html__( 'Invalid gallery selection.', 'eggplant' ), '', array( 'response' => 400 ) );
    }
    $entries = array();
    foreach ( $ids as $id ) {
      if ( ! is_scalar( $id ) || ! ctype_digit( (string) $id ) || ! self::attachment( (int) $id ) ) {
        wp_die( esc_html__( 'A selected file is missing or unsupported. Choose images or MP4, MOV, WebM, or Ogg videos.', 'eggplant' ), '', array( 'response' => 400 ) );
      }
      $id = (int) $id;
      $label = $labels[ $id ] ?? '';
      $section = $sections[ $id ] ?? '';
      $thumbnail_id = isset( $thumbnails[ $id ] ) ? (int) $thumbnails[ $id ] : 0;
      if ( ! is_string( $label ) || ! is_string( $section ) ) {
        wp_die( esc_html__( 'Invalid gallery labels or sections.', 'eggplant' ), '', array( 'response' => 400 ) );
      }
      if ( $thumbnail_id && -1 !== $thumbnail_id && ! wp_attachment_is_image( $thumbnail_id ) ) {
        wp_die( esc_html__( 'A selected thumbnail is not an image.', 'eggplant' ), '', array( 'response' => 400 ) );
      }
      $entries[ $id ] = array(
        'id' => $id,
        'featured' => in_array( (string) $id, $featured, true ),
        'label' => sanitize_text_field( wp_unslash( $label ) ),
        'section' => sanitize_text_field( wp_unslash( $section ) ),
        'thumbnail_id' => $thumbnail_id,
      );
    }
    $entries = array_values( $entries );
    if ( ! update_option( 'eggplant_gallery', $entries, false ) && get_option( 'eggplant_gallery' ) !== $entries ) {
      wp_die( esc_html__( 'The gallery could not be saved. Please try again.', 'eggplant' ), '', array( 'response' => 500 ) );
    }
    wp_safe_redirect( admin_url( 'admin.php?page=eggplant-gallery&saved=1' ) );
    exit;
  }

  private static function admin_row( ?array $item = null ): void {
    $id = $item['id'] ?? '';
    ?>
    <li class="eg-gallery-admin__item">
      <input type="hidden" name="gallery_ids[]" value="<?php echo esc_attr( $id ); ?>">
      <div class="eg-gallery-admin__preview">
        <?php if ( ! empty( $item['poster_id'] ) ) : ?>
          <?php echo wp_get_attachment_image( $item['poster_id'], 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
        <?php else : ?>
          <img alt="" hidden>
        <?php endif; ?>
      </div>
      <div class="eg-gallery-admin__details">
        <strong class="eg-gallery-admin__title"><?php echo esc_html( $item['media_title'] ?? '' ); ?></strong>
        <span class="eg-gallery-admin__type"><?php echo esc_html( isset( $item['type'] ) && 'video' === $item['type'] ? __( 'Video', 'eggplant' ) : __( 'Photo', 'eggplant' ) ); ?></span>
        <div class="eg-gallery-admin__thumbnail-controls" <?php echo isset( $item['type'] ) && 'video' === $item['type'] ? '' : 'hidden'; ?>>
          <input type="hidden" name="thumbnail_ids[<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( 'video' === ( $item['type'] ?? '' ) ? ( $item['poster_id'] ?? '' ) : '' ); ?>">
          <button type="button" class="button eg-gallery-admin__thumbnail"><?php esc_html_e( 'Choose thumbnail', 'eggplant' ); ?></button>
          <button type="button" class="button eg-gallery-admin__thumbnail-remove"><?php esc_html_e( 'Remove thumbnail', 'eggplant' ); ?></button>
        </div>
        <label><?php esc_html_e( 'Gallery title', 'eggplant' ); ?>
          <input type="text" name="gallery_labels[<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $item['label'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Optional public title', 'eggplant' ); ?>">
        </label>
        <label><?php esc_html_e( 'Section', 'eggplant' ); ?>
          <input type="text" name="gallery_sections[<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $item['section'] ?? '' ); ?>" list="eg-gallery-sections" placeholder="<?php esc_attr_e( 'e.g. Upstairs', 'eggplant' ); ?>">
        </label>
      </div>
      <label><input type="checkbox" name="featured_ids[]" value="<?php echo esc_attr( $id ); ?>" <?php checked( ! empty( $item['featured'] ) ); ?>> <?php esc_html_e( 'Featured', 'eggplant' ); ?></label>
      <div class="eg-gallery-admin__actions">
        <button type="button" class="button" data-move="-1"><?php esc_html_e( 'Move up', 'eggplant' ); ?></button>
        <button type="button" class="button" data-move="1"><?php esc_html_e( 'Move down', 'eggplant' ); ?></button>
        <button type="button" class="button" data-remove><?php esc_html_e( 'Remove', 'eggplant' ); ?></button>
      </div>
    </li>
    <?php
  }

  public static function render_admin(): void {
    if ( ! current_user_can( 'manage_options' ) ) {
      wp_die( esc_html__( 'You do not have permission to manage the gallery.', 'eggplant' ), '', array( 'response' => 403 ) );
    }
    ?>
    <div class="wrap">
      <h1><?php esc_html_e( 'Facility Gallery', 'eggplant' ); ?></h1>
      <?php if ( isset( $_GET['saved'] ) && '1' === $_GET['saved'] ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Gallery saved.', 'eggplant' ); ?></p></div>
      <?php endif; ?>
      <p><?php esc_html_e( 'Add titles and matching section names to organize your gallery. Sections appear in the order of their first item; featured items appear first within each section. Removing an item does not delete its Media Library file.', 'eggplant' ); ?></p>
      <p><?php esc_html_e( 'Only gallery titles are shown publicly; blank titles display as Photo or Video. Edit image alt text and captions in the Media Library. Videos support MP4, MOV, WebM, and Ogg, subject to browser codec support and WordPress upload settings. MP4 is recommended for broadest playback. A video uses its featured image as a preview when available.', 'eggplant' ); ?></p>
      <p><a href="<?php echo esc_url( Eggplant_Frontend::portal_url( 'gallery' ) ); ?>"><?php esc_html_e( 'View public gallery', 'eggplant' ); ?></a></p>
      <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="eg-gallery-admin">
        <input type="hidden" name="action" value="eggplant_save_gallery">
        <?php wp_nonce_field( 'eggplant_save_gallery' ); ?>
        <button type="button" class="button button-secondary" id="eg-gallery-add"><?php esc_html_e( 'Upload / Choose Photos & Videos', 'eggplant' ); ?></button>
        <p id="eg-gallery-admin-status" role="status" aria-live="polite"></p>
        <datalist id="eg-gallery-sections">
          <?php foreach ( array_unique( array_filter( array_column( self::items(), 'section' ) ) ) as $section ) : ?>
            <option value="<?php echo esc_attr( $section ); ?>"></option>
          <?php endforeach; ?>
        </datalist>
        <ul class="eg-gallery-admin__list" id="eg-gallery-items">
          <?php foreach ( self::items() as $item ) { self::admin_row( $item ); } ?>
        </ul>
        <?php submit_button( __( 'Save Gallery', 'eggplant' ) ); ?>
      </form>
      <template id="eg-gallery-row"><?php self::admin_row(); ?></template>
    </div>
    <?php
  }
}
