<!-- PUBLIC EVENT POP-UP -->
<div class="eg-modal" id="eg-event-modal" hidden>
  <div class="eg-modal__overlay" data-eg-close></div>
  <div class="eg-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="eg-modal-title" tabindex="-1">
    <button type="button" class="eg-modal__close" data-eg-close aria-label="<?php esc_attr_e( 'Close', 'eggplant' ); ?>">&times;</button>
    <img class="eg-modal__img" id="eg-modal-img" alt="" hidden>
    <span class="eg-modal__badge"><?php esc_html_e( 'Public Event', 'eggplant' ); ?></span>
    <h3 class="eg-modal__title" id="eg-modal-title"></h3>
    <p class="eg-modal__meta" id="eg-modal-meta"></p>
    <div class="eg-modal__desc" id="eg-modal-desc"></div>
    <a class="eg-btn eg-btn--primary eg-modal__link" id="eg-modal-link" href="#" target="_blank" rel="noopener noreferrer" hidden><?php esc_html_e( 'Tickets & More Info', 'eggplant' ); ?></a>
  </div>
</div>
