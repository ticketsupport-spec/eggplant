<?php
/** @package Eggplant */
if ( ! defined( 'WPINC' ) ) {
  die;
}
$gallery_items = Eggplant_Gallery::items();
$featured_items = array_filter( $gallery_items, static function ( $item ) { return $item['featured']; } );
$sections = array();
foreach ( $gallery_items as $item ) {
  $key = 'section:' . $item['section'];
  if ( ! isset( $sections[ $key ] ) ) {
    $sections[ $key ] = array( 'title' => $item['section'], 'items' => array() );
  }
  $sections[ $key ]['items'][] = $item;
}
?>
<?php if ( current_user_can( 'manage_options' ) ) : ?>
  <p class="eg-gallery-manage"><a class="eg-portal-button eg-portal-button--outline" href="<?php echo esc_url( admin_url( 'admin.php?page=eggplant-gallery' ) ); ?>"><?php esc_html_e( 'Manage photos & videos', 'eggplant' ); ?></a></p>
<?php endif; ?>
<?php if ( ! $gallery_items ) : ?>
  <div class="eg-portal-panel">
    <h2><?php esc_html_e( 'A closer look is on its way.', 'eggplant' ); ?></h2>
    <p><?php esc_html_e( 'We are getting our facility photos and videos ready. In the meantime, explore the venue or plan your visit.', 'eggplant' ); ?></p>
    <a class="eg-portal-button" href="<?php echo esc_url( Eggplant_Frontend::portal_url( 'about' ) ); ?>"><?php esc_html_e( 'About the venue', 'eggplant' ); ?></a>
  </div>
<?php else : ?>
  <section id="eg-gallery" aria-label="<?php esc_attr_e( 'Facility photos and videos', 'eggplant' ); ?>">
    <div class="eg-gallery-toolbar" id="eg-gallery-filters" role="group" aria-label="<?php esc_attr_e( 'Filter gallery', 'eggplant' ); ?>" hidden>
      <button type="button" class="eg-portal-button" data-filter="all" aria-pressed="true"><?php esc_html_e( 'All media', 'eggplant' ); ?></button>
      <button type="button" class="eg-portal-button eg-portal-button--outline" data-filter="photo" aria-pressed="false"><?php esc_html_e( 'Photos', 'eggplant' ); ?></button>
      <button type="button" class="eg-portal-button eg-portal-button--outline" data-filter="video" aria-pressed="false"><?php esc_html_e( 'Videos', 'eggplant' ); ?></button>
      <?php if ( $featured_items ) : ?>
        <button type="button" class="eg-portal-button eg-portal-button--outline" data-filter="featured" aria-pressed="false"><?php esc_html_e( 'Highlights', 'eggplant' ); ?></button>
      <?php endif; ?>
    </div>
    <p id="eg-gallery-status" role="status" aria-live="polite" data-count-template="<?php esc_attr_e( '%d items', 'eggplant' ); ?>" data-single="<?php esc_attr_e( '1 item', 'eggplant' ); ?>" data-empty="<?php esc_attr_e( 'No media in this category yet.', 'eggplant' ); ?>"></p>
    <?php foreach ( $sections as $section ) : ?>
      <?php $section_items = array_merge(
        array_filter( $section['items'], static function ( $item ) { return $item['featured']; } ),
        array_filter( $section['items'], static function ( $item ) { return ! $item['featured']; } )
      ); ?>
      <section class="eg-gallery-section">
        <h2><?php echo esc_html( '' !== $section['title'] ? $section['title'] : __( 'Gallery', 'eggplant' ) ); ?></h2>
        <div class="eg-gallery-grid">
      <?php foreach ( $section_items as $item ) : ?>
        <figure class="eg-gallery-card<?php echo $item['featured'] ? ' eg-gallery-card--featured' : ''; ?>" data-type="<?php echo esc_attr( $item['type'] ); ?>" data-featured="<?php echo $item['featured'] ? '1' : '0'; ?>">
          <a class="eg-gallery-card__link" href="<?php echo esc_url( $item['url'] ); ?>" data-title="<?php echo esc_attr( $item['title'] ); ?>" data-caption="<?php echo esc_attr( $item['caption'] ); ?>" data-thumbnail="<?php echo esc_url( $item['poster_url'] ?? '' ); ?>"
             aria-label="<?php echo esc_attr( sprintf( 'video' === $item['type'] ? __( 'Watch video: %s', 'eggplant' ) : __( 'View photo: %s', 'eggplant' ), $item['title'] ) ); ?>">
            <div class="eg-gallery-card__media">
              <?php if ( $item['poster_id'] ) : ?>
                <?php echo wp_get_attachment_image( $item['poster_id'], 'large', false, array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 700px) 100vw, (max-width: 1000px) 50vw, 800px' ) ); ?>
              <?php elseif ( 'video' === $item['type'] ) : ?>
                <video class="eg-gallery-card__video" src="<?php echo esc_url( $item['url'] ); ?>" muted playsinline preload="metadata" aria-hidden="true" tabindex="-1"></video>
              <?php endif; ?>
              <?php if ( 'video' === $item['type'] ) : ?>
                <span class="eg-gallery-card__play"><span aria-hidden="true">&#9654;</span> <?php esc_html_e( 'Watch video', 'eggplant' ); ?></span>
              <?php else : ?>
                <span class="eg-gallery-card__zoom" aria-hidden="true">&nearr;</span>
              <?php endif; ?>
              <?php if ( $item['featured'] ) : ?><span class="eg-gallery-card__badge"><?php esc_html_e( 'Featured', 'eggplant' ); ?></span><?php endif; ?>
              <span class="eg-gallery-card__overlay"><span class="eg-gallery-card__heading"><?php echo esc_html( $item['title'] ); ?></span></span>
            </div>
          </a>
          <?php if ( $item['caption'] ) : ?><figcaption><p><?php echo esc_html( $item['caption'] ); ?></p></figcaption><?php endif; ?>
        </figure>
      <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
    <dialog class="eg-gallery-dialog" id="eg-gallery-dialog" aria-labelledby="eg-gallery-title">
      <div class="eg-gallery-dialog__header">
        <h2 id="eg-gallery-title" aria-live="polite"></h2>
        <form method="dialog"><button class="eg-portal-button eg-portal-button--outline" autofocus><?php esc_html_e( 'Close', 'eggplant' ); ?></button></form>
      </div>
      <div class="eg-gallery-dialog__media">
        <img id="eg-gallery-photo" alt="" hidden>
        <video id="eg-gallery-video" controls playsinline preload="none" hidden></video>
      </div>
      <p id="eg-gallery-caption"></p>
      <p id="eg-gallery-error" role="status" hidden><?php esc_html_e( 'This media could not be played or loaded in your browser. Try the original file link below; MOV videos may need a compatible player.', 'eggplant' ); ?></p>
      <div class="eg-gallery-dialog__footer">
        <button type="button" class="eg-portal-button eg-portal-button--outline" id="eg-gallery-prev"><?php esc_html_e( 'Previous', 'eggplant' ); ?></button>
        <a id="eg-gallery-original"><?php esc_html_e( 'Open original file', 'eggplant' ); ?></a>
        <button type="button" class="eg-portal-button eg-portal-button--outline" id="eg-gallery-next"><?php esc_html_e( 'Next', 'eggplant' ); ?></button>
      </div>
    </dialog>
  </section>
<?php endif; ?>
