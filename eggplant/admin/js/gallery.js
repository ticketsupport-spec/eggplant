/* jshint esversion:6 */
(function () {
  'use strict';
  const form = document.getElementById('eg-gallery-admin');
  if (!form) return;
  const list = document.getElementById('eg-gallery-items');
  const status = document.getElementById('eg-gallery-admin-status');
  const strings = EggplantGalleryAdmin;
  let dirty = false;

  function changed() {
    dirty = true;
    status.textContent = strings.unsaved;
  }

  document.getElementById('eg-gallery-add').addEventListener('click', function () {
    const frame = wp.media({
      title: strings.title,
      button: { text: strings.select },
      library: { type: ['image', 'video'] },
      multiple: true
    });
    frame.on('select', function () {
      let unsupported = false;
      frame.state().get('selection').each(function (attachment) {
        const media = attachment.toJSON();
        if (media.type !== 'image' && !['video/mp4', 'video/quicktime', 'video/webm', 'video/ogg'].includes(media.mime)) {
          unsupported = true;
          return;
        }
        if (Array.from(list.querySelectorAll('input[type="hidden"]')).some(input => input.value === String(media.id))) return;
        const row = document.getElementById('eg-gallery-row').content.firstElementChild.cloneNode(true);
        row.querySelector('input[type="hidden"]').value = media.id;
        row.querySelector('input[type="checkbox"]').value = media.id;
        row.querySelector('[name^="gallery_labels"]').name = 'gallery_labels[' + media.id + ']';
        row.querySelector('[name^="gallery_sections"]').name = 'gallery_sections[' + media.id + ']';
        row.querySelector('.eg-gallery-admin__title').textContent = media.title || strings.untitled;
        row.querySelector('.eg-gallery-admin__type').textContent = media.type === 'image' ? strings.photo : strings.video;
        const thumbnailControls = row.querySelector('.eg-gallery-admin__thumbnail-controls');
        const thumbnailInput = thumbnailControls.querySelector('input[type="hidden"]');
        thumbnailControls.hidden = media.type !== 'video';
        thumbnailInput.name = 'thumbnail_ids[' + media.id + ']';
        thumbnailInput.value = '';
        const preview = media.type === 'image' ? ((media.sizes && (media.sizes.thumbnail || media.sizes.medium)) || {}).url || media.url
          : (media.image && media.image.src);
        if (preview) {
          const image = row.querySelector('.eg-gallery-admin__preview img');
          image.src = preview;
          image.hidden = false;
        }
        list.appendChild(row);
        changed();
      });
      if (unsupported) status.textContent = strings.unsupported + (dirty ? ' ' + strings.unsaved : '');
    });
    frame.open();
  });

  list.addEventListener('change', changed);
  list.addEventListener('input', changed);
  list.addEventListener('click', function (event) {
    const thumbnailButton = event.target.closest('.eg-gallery-admin__thumbnail');
    const removeButton = event.target.closest('.eg-gallery-admin__thumbnail-remove');
    if (!thumbnailButton && !removeButton) return;
    const row = (thumbnailButton || removeButton).closest('li');
    const input = row.querySelector('.eg-gallery-admin__thumbnail-controls input[type="hidden"]');
    if (removeButton) {
      input.value = '-1';
      const preview = row.querySelector('.eg-gallery-admin__preview img');
      preview.removeAttribute('src');
      preview.hidden = true;
      changed();
      return;
    }
    const frame = wp.media({
      title: strings.chooseThumbnail,
      button: { text: strings.chooseThumbnail },
      library: { type: 'image' },
      multiple: false
    });
    frame.on('select', function () {
      const selection = frame.state().get('selection').first();
      if (!selection) return;
      const media = selection.toJSON();
      input.value = String(media.id);
      const preview = row.querySelector('.eg-gallery-admin__preview img');
      const url = ((media.sizes && (media.sizes.thumbnail || media.sizes.medium)) || {}).url || media.url;
      if (url) {
        preview.src = url;
        preview.hidden = false;
      }
      changed();
    });
    frame.open();
  });
  list.addEventListener('click', function (event) {
    const button = event.target.closest('button');
    if (!button) return;
    if (button.classList.contains('eg-gallery-admin__thumbnail') || button.classList.contains('eg-gallery-admin__thumbnail-remove')) return;
    const row = button.closest('li');
    if (button.hasAttribute('data-remove')) {
      const next = row.nextElementSibling || row.previousElementSibling;
      row.remove();
      (next ? next.querySelector('button') : document.getElementById('eg-gallery-add')).focus();
    } else {
      const up = button.dataset.move === '-1';
      const sibling = up ? row.previousElementSibling : row.nextElementSibling;
      if (!sibling) return;
      list.insertBefore(up ? row : sibling, up ? sibling : row);
      button.focus();
    }
    changed();
  });
  form.addEventListener('submit', function () { dirty = false; });
  window.addEventListener('beforeunload', function (event) {
    if (!dirty) return;
    event.preventDefault();
    event.returnValue = '';
  });
})();
