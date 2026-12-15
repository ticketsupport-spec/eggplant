/* Run with: node tests/time-slots-admin.js */
'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const elements = new Map();
const handlers = new Map();
const document = { getElementById: () => ({ scrollIntoView() {} }) };
let slot = {
  id: '1', slot_date: '2026-11-03', start_time: '18:00:00', end_time: '23:00:00',
  floor: 'floor_1', label: 'Original', notes: 'Original request\nSecond line', status: 'booked', visibility: 'public', image_url: 'https://example.com/a.jpg',
  ticket_url: 'https://example.com/tickets'
};
let calendarRefreshes = 0;
let failSave = false;

function $(selector) {
  if (typeof selector === 'object' && selector !== document) return selector;
  if (selector === '<div>') return {
    text(value) {
      return { html: () => String(value).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c])) };
    }
  };
  if (elements.has(selector)) return elements.get(selector);
  const element = {
    value: '', content: '', properties: {}, classes: new Set(), dataValues: {},
    0: { reset() {
      ['id', 'date', 'start', 'end', 'label', 'notes', 'image', 'ticket-url'].forEach(key => $('#eg-slot-' + key).val(''));
      $('#eg-slot-visibility').val('private');
      $('#eg-slot-floor').val('floor_1');
      $('#eg-slot-status').val('available');
    } },
    on(event, target, callback) {
      handlers.set(event + ':' + (typeof target === 'string' ? target : selector), callback || target);
      return this;
    },
    trigger(event) { if (event === 'eggplant:slots-changed') calendarRefreshes++; return this; },
    val(value) { if (value === undefined) return this.value; this.value = value; return this; },
    text(value) { this.content = value; return this; },
    html(value) { this.content = value; return this; },
    prop(key, value) { if (value === undefined) return this.properties[key]; this.properties[key] = value; return this; },
    data(key) { return this.dataValues[key]; },
    is() { return !!this.properties.checked; },
    show() { return this; },
    hide() { return this; },
    offset() { return { top: 0 }; },
    animate() { return this; },
    hasClass(key) { return this.classes.has(key); },
    addClass() { return this; },
    removeClass() { return this; },
    fadeOut(duration, callback) { callback(); },
    remove() { this.removed = true; }
  };
  elements.set(selector, element);
  return element;
}

function response(result) {
  return { done(callback) { callback(result); return this; }, fail() { return this; }, always(callback) { callback(); return this; } };
}
$.get = (url, payload) => response({ success: true, data: payload.id ? { ...slot } : (slot ? [{ ...slot }] : []) });
$.post = (url, payload) => {
  if (failSave) return response({ success: false, data: failSave === true ? 'Update failed.' : failSave });
  if (payload.action === 'eggplant_admin_delete_slot') slot = null;
  else slot = { ...slot, ...payload };
  return response({ success: true });
};

vm.runInNewContext(fs.readFileSync(__dirname + '/../eggplant/admin/js/admin.js', 'utf8'), {
  jQuery: $, document, EggplantAdmin: {
    ajaxUrl: '/ajax', nonce: 'test', floors: { floor_1: 'Main & Floor', both: 'Both Floors', floor_2: 'Top Floor' }
  },
  alert(message) { throw new Error(message); },
  confirm: () => true
});

const editButton = $('edit-button');
assert.equal(typeof handlers.get('click:.eg-slot-add-event'), 'function', 'Row buttons must work before any form submission.');
editButton.dataValues.id = '1';
handlers.get('click:.eg-edit-slot').call(editButton);
assert.equal($('#eg-slot-id').val(), '1');
assert.equal($('#eg-slot-start').val(), '18:00');
assert.equal($('#eg-slot-submit').content, 'Save Changes');
assert.equal($('#eg-slot-cancel').properties.hidden, false);
assert.equal($('#eg-slot-visibility').val(), 'public');
assert.equal($('#eg-slot-image').val(), 'https://example.com/a.jpg');
assert.equal($('#eg-slot-notes').val(), 'Original request\nSecond line');
assert.equal($('#eg-slot-ticket-url').val(), 'https://example.com/tickets', 'Editing must load the slot ticket URL.');
assert.equal($('.eg-slot-public-fields').properties.hidden, false, 'Public slots must show the image field.');

$('#eg-slot-date').val('2026-11-10');
$('#eg-slot-start').val('09:30');
$('#eg-slot-end').val('12:45');
$('#eg-slot-floor').val('both');
$('#eg-slot-label').val('<Updated>');
$('#eg-slot-notes').val('Special <request> & setup\nSecond line');
$('#eg-slot-status').val('held');
$('#eg-slot-image').val('https://example.com/"b".jpg');
$('#eg-slot-ticket-url').val('https://example.com/new-tickets');
handlers.get('submit:#eg-add-slot-form')({ preventDefault() {} });
assert.equal(slot.visibility, 'public');
assert.equal(slot.notes, 'Special <request> & setup\nSecond line');
assert.equal($('#eg-slot-notes').val(), '', 'Successful saves must reset notes for the next event.');
assert.match($('#eg-slots-table-wrap').content, /Special &lt;request&gt; &amp; setup\nSecond line/, 'Reloaded notes must be escaped and preserve line breaks.');
assert.equal(slot.image_url, 'https://example.com/"b".jpg');
assert.equal(slot.ticket_url, 'https://example.com/new-tickets', 'Saving must submit the slot ticket URL.');
assert.equal($('#eg-slot-ticket-url').val(), '', 'Successful saves must reset the ticket URL.');
assert.equal($('#eg-slot-visibility').val(), 'private', 'Reset must default to private events.');
assert.equal($('.eg-slot-public-fields').properties.hidden, true);
assert.match($('#eg-slots-table-wrap').content, /eg-slot-visibility-select/);
assert.match($('#eg-slots-table-wrap').content, /src="https:\/\/example.com\/&quot;b&quot;.jpg"/, 'Thumbnail src must be attribute-escaped.');
assert.equal(slot.action, 'eggplant_admin_update_slot');
assert.equal(slot.slot_date, '2026-11-10');
assert.equal(slot.start_time, '09:30');
assert.equal(slot.end_time, '12:45');
assert.equal(slot.floor, 'both');
assert.equal(slot.status, 'held');
assert.equal($('#eg-slot-id').val(), '');
assert.equal($('#eg-slot-submit').content, 'Add Slot');
assert.equal($('#eg-slot-submit').properties.disabled, false);
assert.equal($('#eg-slot-cancel').properties.hidden, true);
assert.match($('#eg-slots-table-wrap').content, /eg-edit-slot/);
assert.match($('#eg-slots-table-wrap').content, /eg-slot-add-event/);
assert.match($('#eg-slots-table-wrap').content, /&lt;Updated&gt;/);
assert.match($('#eg-slots-table-wrap').content, /Main &amp; Floor/);
assert.equal(calendarRefreshes, 1);

handlers.get('click:.eg-edit-slot').call(editButton);
failSave = true;
handlers.get('submit:#eg-add-slot-form')({ preventDefault() {} });
assert.equal($('#eg-slot-id').val(), '1', 'Failed saves must retain edit state.');
assert.equal($('#eg-slot-notes').val(), slot.notes, 'Failed saves must retain notes.');
assert.match($('#eg-add-slot-msg').content, /Update failed/);
assert.equal(calendarRefreshes, 1, 'Failed saves must not refresh as if saved.');
handlers.get('click:#eg-slot-cancel')();
assert.equal($('#eg-slot-id').val(), '');
assert.equal($('#eg-slot-notes').val(), '', 'Cancel must clear notes.');

failSave = false;
$('#eg-slot-add-event').prop('checked', true);
handlers.get('change:#eg-slot-add-event')();
assert.equal($('.eg-slot-public-fields').properties.hidden, false, 'Ad checkbox must allow an image even on a private slot.');
$('#eg-slot-date').val('2026-11-12');
$('#eg-slot-start').val('14:00');
$('#eg-slot-end').val('16:00');
handlers.get('submit:#eg-add-slot-form')({ preventDefault() {} });
assert.equal(slot.action, 'eggplant_admin_add_slot', 'Cancel must return the form to adding slots.');
assert.equal(slot.add_event, 1, 'Adding a slot must submit the opt-in.');
assert.equal($('#eg-slot-add-event').prop('checked'), false, 'Successful saves must reset the opt-in.');
$('#eg-slot-notes').val('New event request');
handlers.get('submit:#eg-add-slot-form')({ preventDefault() {} });
assert.equal(slot.notes, 'New event request', 'Adding a slot must submit notes.');
handlers.get('click:.eg-edit-slot').call(editButton);
$('#eg-slot-notes').val('');
handlers.get('submit:#eg-add-slot-form')({ preventDefault() {} });
assert.equal(slot.notes, '', 'Saving empty notes must clear them.');
const visSelect = $('vis-select');
visSelect.dataValues.id = '1';
visSelect.classes.add('eg-slot-visibility-select');
visSelect.val('private');
handlers.get('change:.eg-slot-status-select, .eg-slot-floor-select, .eg-slot-visibility-select').call(visSelect);
assert.equal(slot.visibility, 'private', 'Inline event type changes must be saved.');
const adButton = $('ad-button');
adButton.dataValues.id = '1';
const originalDate = slot.slot_date;
handlers.get('click:.eg-slot-add-event').call(adButton);
assert.equal(slot.add_event, 1, 'Row button must request the advertisement.');
assert.equal(slot.slot_date, originalDate, 'Row button must not replace saved slot data.');
assert.equal(adButton.properties.disabled, false);
assert.equal($('#eg-add-slot-msg').content, 'Events / Ads saved!');
handlers.get('click:.eg-delete-slot').call(editButton);
assert.equal(slot, null);
assert.equal(calendarRefreshes, 6);
failSave = { message: 'Slot saved, advertisement failed.', slot_id: '7' };
$('#eg-slot-date').val('2026-11-12');
$('#eg-slot-add-event').prop('checked', true);
handlers.get('submit:#eg-add-slot-form')({ preventDefault() {} });
assert.equal($('#eg-slot-id').val(), '7', 'Partial failures must retain the saved slot ID to prevent duplicate slots on retry.');
assert.equal($('#eg-slot-submit').content, 'Save Changes');
assert.equal($('#eg-slot-cancel').properties.hidden, false);
assert.equal($('#eg-slot-date').val(), '2026-11-12', 'Partial failures must retain entered details.');
assert.equal($('#eg-slot-add-event').prop('checked'), true, 'Partial failures must retain the opt-in for retry.');
assert.match($('#eg-add-slot-msg').content, /advertisement failed/);
assert.equal(calendarRefreshes, 7, 'A saved slot must refresh the calendar even if the ad failed.');

let eventPayload;
$.post = (url, payload) => {
  if (payload.action === 'eggplant_admin_get_event') return response({ success: true, data: {
    id: '10', title: 'Concert', description: '', image_url: '', link_url: 'https://example.com/info',
    ticket_url: 'https://example.com/tickets', start_date: '', end_date: '', sort_order: 0, active: 1
  } });
  eventPayload = payload;
  return response({ success: false, data: 'Test failure' });
};
const eventButton = $('event-button');
eventButton.dataValues.id = '10';
handlers.get('click:.eg-edit-event').call(eventButton);
assert.equal($('#eg-event-ticket-url').val(), 'https://example.com/tickets', 'Editing must load the ticket URL.');
$('#eg-event-ticket-url').val('https://example.com/new');
handlers.get('submit:#eg-event-form')({ preventDefault() {} });
assert.equal(eventPayload.ticket_url, 'https://example.com/new', 'Saving must submit the edited ticket URL.');
console.log('Time-slot admin interactions passed.');
