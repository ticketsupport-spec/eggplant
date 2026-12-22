/* Run with: node tests/gallery-admin.js */
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function element() {
  let value = '';
  return {
    handlers: {}, textContent: '', hidden: false,
    get value() { return value; },
    set value(next) { value = String(next); },
    addEventListener(name, callback) { this.handlers[name] = callback; }
  };
}
function row() {
  const fields = {
    'input[type="hidden"]': element(),
    'input[type="checkbox"]': element(),
    '[name^="gallery_labels"]': element(),
    '[name^="gallery_sections"]': element(),
    '.eg-gallery-admin__title': element(),
    '.eg-gallery-admin__type': element(),
    '.eg-gallery-admin__preview img': element(),
    '.eg-gallery-admin__thumbnail-controls': {
      ...element(),
      hidden: false,
      querySelector: () => element()
    }
  };
  return { fields, querySelector: selector => fields[selector] };
}
const form = element();
const add = element();
const status = element();
const list = element();
list.rows = [];
list.querySelectorAll = () => list.rows.map(item => item.fields['input[type="hidden"]']);
list.appendChild = item => list.rows.push(item);
const template = { content: { firstElementChild: { cloneNode: row } } };
const elements = { 'eg-gallery-admin': form, 'eg-gallery-add': add, 'eg-gallery-admin-status': status,
  'eg-gallery-items': list, 'eg-gallery-row': template };
let select;
const media = [
  { id: 1, type: 'image', mime: 'image/jpeg', title: 'photo.jpg', url: '/full.jpg', sizes: { thumbnail: { url: '/thumb.jpg' } } },
  { id: 2, type: 'video', mime: 'video/quicktime', title: 'clip.mov', image: { src: '/poster.jpg' } },
  { id: 3, type: 'application', mime: 'application/pdf' }
];
const frame = {
  on(name, callback) { select = callback; },
  state() { return { get() { return { each(callback) { media.forEach(item => callback({ toJSON: () => item })); } }; } }; },
  open() { select(); }
};
vm.runInNewContext(fs.readFileSync(__dirname + '/../eggplant/admin/js/gallery.js', 'utf8'), {
  document: { getElementById: id => elements[id] },
  window: { addEventListener() {} },
  EggplantGalleryAdmin: { title: 'Choose', select: 'Add', untitled: 'Untitled', photo: 'Photo', video: 'Video', unsupported: 'Unsupported', unsaved: 'Unsaved' },
  wp: { media: () => frame }
});
add.handlers.click();
assert.equal(list.rows.length, 2, 'Images and MOV videos are accepted; unsupported files are rejected.');
assert.equal(list.rows[0].fields['.eg-gallery-admin__preview img'].src, '/thumb.jpg');
assert.equal(list.rows[1].fields['.eg-gallery-admin__preview img'].src, '/poster.jpg');
assert.equal(list.rows[0].fields['[name^="gallery_labels"]'].name, 'gallery_labels[1]');
assert.equal(list.rows[1].fields['[name^="gallery_sections"]'].name, 'gallery_sections[2]');
assert.equal(list.rows[1].fields['.eg-gallery-admin__thumbnail-controls'].hidden, false);
assert.match(status.textContent, /Unsupported.*Unsaved/);
add.handlers.click();
assert.equal(list.rows.length, 2, 'Selecting existing media must not duplicate it.');
console.log('Gallery admin interaction tests passed.');
