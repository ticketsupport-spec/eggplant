/* Run with: node tests/gallery.js */
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

class Element {
  constructor(dataset = {}) {
    this.dataset = dataset;
    this.handlers = {};
    this.hidden = false;
    this.attributes = {};
    this.classList = { add() {}, remove() {}, toggle() {} };
  }
  addEventListener(name, handler) { this.handlers[name] = handler; }
  setAttribute(name, value) { this.attributes[name] = value; }
  removeAttribute(name) { delete this[name]; }
  focus() { this.focused = true; }
  pause() { this.paused = true; }
  load() { this.loaded = true; }
}

function setup(supportsDialog = true) {
  const ids = ['eg-gallery', 'eg-gallery-filters', 'eg-gallery-status', 'eg-gallery-dialog',
    'eg-gallery-photo', 'eg-gallery-video', 'eg-gallery-error', 'eg-gallery-prev',
    'eg-gallery-next', 'eg-gallery-title', 'eg-gallery-caption', 'eg-gallery-original'];
  const elements = Object.fromEntries(ids.map(id => [id, new Element()]));
  const status = elements['eg-gallery-status'];
  status.dataset = { empty: 'No media in this category yet.', single: '1 item', countTemplate: '%d items' };
  const cards = ['photo', 'video', 'photo'].map((type, index) => {
    const card = new Element({ type, featured: index === 0 ? '1' : '0' });
    const link = new Element({ title: 'Media ' + index, caption: '<not HTML>' });
    link.href = '/media-' + index;
    link.closest = () => card;
    link.querySelector = () => ({ src: '/thumb-' + index, alt: 'Photo alt text' });
    card.querySelector = () => link;
    return card;
  });
  const filters = ['all', 'photo', 'video', 'featured'].map(filter => {
    const button = new Element({ filter });
    button.closest = () => button;
    return button;
  });
  const sections = [new Element(), new Element()];
  sections[0].querySelectorAll = () => cards.slice(0, 2);
  sections[1].querySelectorAll = () => cards.slice(2);
  elements['eg-gallery'].querySelectorAll = selector => selector === '.eg-gallery-section' ? sections : cards;
  elements['eg-gallery-filters'].querySelectorAll = () => filters;
  const dialog = elements['eg-gallery-dialog'];
  if (supportsDialog) dialog.showModal = () => { dialog.open = true; };
  vm.runInNewContext(fs.readFileSync(__dirname + '/../eggplant/public/js/frontend.js', 'utf8'), {
    document: { getElementById: id => elements[id] || null, body: new Element() },
    EggplantData: {}, jQuery: () => { throw new Error('Unexpected AJAX or jQuery call'); }
  });
  return {
    elements, cards, filters, sections,
    filter: index => elements['eg-gallery-filters'].handlers.click({ target: filters[index] }),
    open: index => cards[index].querySelector().handlers.click({ preventDefault() {} })
  };
}

const { elements, cards, filters, sections, filter, open } = setup();
const dialog = elements['eg-gallery-dialog'];
const photo = elements['eg-gallery-photo'];
const video = elements['eg-gallery-video'];
const status = elements['eg-gallery-status'];
assert.equal(video.src, undefined, 'Video data must not be loaded during gallery initialization.');
assert.equal(status.textContent, '3 items');
filter(1);
assert.deepEqual(cards.map(card => card.hidden), [false, true, false]);
assert.equal(filters[1].attributes['aria-pressed'], 'true');
open(0);
assert.equal(dialog.open, true);
assert.equal(photo.src, '/media-0');
assert.equal(photo.alt, 'Photo alt text');
assert.equal(elements['eg-gallery-caption'].textContent, '<not HTML>');
elements['eg-gallery-next'].handlers.click();
assert.equal(photo.src, '/media-2', 'Viewer navigation must respect the current media filter.');
dialog.handlers.keydown({ key: 'ArrowLeft', target: dialog, preventDefault() {} });
assert.equal(photo.src, '/media-0');
dialog.open = false;
dialog.handlers.close();
assert.equal(photo.src, undefined);
assert.equal(cards[0].querySelector().focused, true, 'Closing must restore focus to the displayed media link.');
filter(2);
assert.equal(status.textContent, '1 item');
assert.equal(sections[1].hidden, true, 'Sections without matching items must be hidden.');
open(1);
assert.equal(video.src, '/media-1');
assert.equal(photo.hidden, true);
assert.equal(elements['eg-gallery-next'].disabled, true);
video.handlers.error();
assert.equal(elements['eg-gallery-error'].hidden, false, 'Playback errors must show a useful fallback.');
dialog.handlers.keydown({ key: 'ArrowLeft', target: video, preventDefault() { throw new Error('Video arrow controls were intercepted'); } });
dialog.open = false;
dialog.handlers.close();
assert.equal(video.src, undefined);
assert.equal(video.paused, true);
filter(3);
assert.deepEqual(cards.map(card => card.hidden), [false, true, true]);
cards[0].querySelector().handlers.click({ ctrlKey: true, preventDefault() { throw new Error('Modified links must preserve native navigation'); } });
assert.equal(dialog.open, false);

const fallback = setup(false);
assert.equal(fallback.cards[0].querySelector().handlers.click, undefined, 'Browsers without dialog support must retain direct file links.');
fallback.filter(2);
assert.equal(fallback.elements['eg-gallery-status'].textContent, '1 item');
fallback.cards.forEach(card => { card.dataset.type = 'photo'; });
fallback.filter(2);
assert.equal(fallback.elements['eg-gallery-status'].textContent, 'No media in this category yet.');
console.log('Gallery interaction tests passed.');
