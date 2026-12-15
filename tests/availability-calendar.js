/* Run with: node tests/availability-calendar.js */
'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

class Element {
  constructor(tag = 'div') {
    this.tagName = tag;
    this.children = [];
    this.dataset = {};
    this.style = {};
    this.attributes = {};
    this.handlers = {};
    this.classList = { add() {}, toggle() {} };
  }
  set innerHTML(value) { this.children = []; }
  appendChild(child) { this.children.push(child); }
  setAttribute(name, value) { this.attributes[name] = value; }
  addEventListener(event, handler) { this.handlers[event] = handler; }
  click() { this.handlers.click(); }
}

const elements = Object.fromEntries(
  ['eg-calendar-grid', 'eg-cal-heading', 'eg-cal-prev', 'eg-cal-next', 'eg-availability-message']
    .map(id => [id, new Element()])
);
const document = {
  getElementById: id => elements[id] || null,
  querySelectorAll: () => [],
  createElement: tag => new Element(tag)
};
const floors = { '2026-12-11': { floor_1: { status: 'booked', visibility: 'private' } } };
let lastPost;
let failPost = false;
let fetches = 0;
function result(value, failed = false) {
  return {
    then(fn) { return failed ? this : result(fn(value)); },
    done(fn) { if (!failed) fn(value); return this; },
    fail(fn) { if (failed) fn(); return this; },
    always(fn) { fn(); return this; },
    promise() { return this; }
  };
}
const $ = () => { throw new Error('Unexpected jQuery selector'); };
$.Deferred = () => ({ resolve: value => result(value), reject: () => result(null, true) });
$.get = () => {
  fetches++;
  return result({ success: true, data: { slots: {}, floors: structuredClone(floors) } });
};
$.post = (url, data) => {
  lastPost = data;
  if (failPost) return result(null, true);
  if (data.expected === 'available') {
    floors[data.date] = floors[data.date] || {};
    floors[data.date][data.floor] = { status: 'blocked' };
  } else {
    delete floors[data.date][data.floor];
  }
  return result({ success: true });
};

vm.runInNewContext(fs.readFileSync(__dirname + '/../eggplant/public/js/frontend.js', 'utf8'), {
  jQuery: $, document, EggplantData: {
    ajaxUrl: '/ajax', nonce: 'public', adminNonce: 'admin', manageAvailability: '1',
    floors: { floor_1: 'Main', floor_2: 'Upstairs' }, today: '2026-12-10'
  }
});

function floor(date, index) {
  return elements['eg-calendar-grid'].children.find(day => day.dataset.date === date).children[index + 1];
}
assert.equal(floor('2026-12-09', 0).tagName, 'div', 'Past dates cannot be toggled.');
assert.equal(floor('2026-12-11', 0).tagName, 'div', 'Bookings cannot be toggled.');
floor('2026-12-10', 0).click();
assert.equal(lastPost.nonce, 'admin');
assert.equal(lastPost.expected, 'available');
assert.equal(floors['2026-12-10'].floor_1.status, 'blocked');
assert.match(floor('2026-12-10', 0).attributes['aria-label'], /click to make available/);
floor('2026-12-10', 0).click();
assert.equal(lastPost.expected, 'blocked');
assert.equal(floors['2026-12-10'].floor_1, undefined);
assert.match(floor('2026-12-10', 0).attributes['aria-label'], /click to mark unavailable/);
assert.equal(fetches, 3, 'Each change must refresh cached public availability.');
failPost = true;
floor('2026-12-10', 0).click();
assert.match(elements['eg-availability-message'].textContent, /Could not change/);
assert.match(floor('2026-12-10', 0).attributes['aria-label'], /click to mark unavailable/);
console.log('Availability calendar interactions passed.');
