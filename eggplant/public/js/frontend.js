/* jshint esversion:6 */
(function ($) {
  'use strict';

  if (typeof EggplantData === 'undefined') return;

  const ajaxUrl = EggplantData.ajaxUrl;
  const nonce   = EggplantData.nonce;

  /* ================================================================
     PORTAL NAVIGATION & EVENT VIDEO
  ================================================================ */
  const menuToggle = document.getElementById('eg-menu-toggle');
  if (menuToggle) {
    const menu = document.getElementById('eg-site-menu');
    const mobile = window.matchMedia('(max-width: 700px)');
    function setMenu(open) {
      menu.hidden = mobile.matches && !open;
      menuToggle.hidden = !mobile.matches;
      menuToggle.setAttribute('aria-expanded', String(open));
    }
    menuToggle.addEventListener('click', function () {
      setMenu(menu.hidden);
    });
    menuToggle.closest('header').addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && mobile.matches && !menu.hidden) {
        setMenu(false);
        menuToggle.focus();
      }
    });
    mobile.addEventListener('change', function () { setMenu(false); });
    setMenu(false);
  }

  const trailerDialog = document.getElementById('eg-trailer-dialog');
  if (trailerDialog && typeof trailerDialog.showModal === 'function') {
    const video = trailerDialog.querySelector('video');
    const title = document.getElementById('eg-trailer-title');
    const file = document.getElementById('eg-trailer-file');
    const error = document.getElementById('eg-trailer-error');
    let trigger;
    document.querySelectorAll('.eg-event-card__trailer').forEach(function (link) {
      link.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        trigger = link;
        title.textContent = link.dataset.title;
        file.href = link.href;
        error.hidden = true;
        video.src = link.href;
        trailerDialog.showModal();
        video.play().catch(function (reason) {
          if (trailerDialog.open && reason.name !== 'NotAllowedError' && reason.name !== 'AbortError') {
            error.hidden = false;
          }
        });
      });
    });
    video.addEventListener('error', function () { if (trailerDialog.open) error.hidden = false; });
    trailerDialog.addEventListener('close', function () {
      video.pause();
      video.removeAttribute('src');
      video.load();
      if (trigger) trigger.focus();
    });
  }

  const gallery = document.getElementById('eg-gallery');
  if (gallery) {
    const cards = Array.from(gallery.querySelectorAll('.eg-gallery-card'));
    const sections = Array.from(gallery.querySelectorAll('.eg-gallery-section'));
    const filters = document.getElementById('eg-gallery-filters');
    const status = document.getElementById('eg-gallery-status');
    const dialog = document.getElementById('eg-gallery-dialog');
    const photo = document.getElementById('eg-gallery-photo');
    const video = document.getElementById('eg-gallery-video');
    const error = document.getElementById('eg-gallery-error');
    const previous = document.getElementById('eg-gallery-prev');
    const next = document.getElementById('eg-gallery-next');
    let activeLink;
    let visibleLinks = [];

    function filterGallery(filter) {
      cards.forEach(function (card) {
        card.hidden = filter !== 'all' && (filter === 'featured' ? card.dataset.featured !== '1' : card.dataset.type !== filter);
      });
      sections.forEach(function (section) {
        section.hidden = !Array.from(section.querySelectorAll('.eg-gallery-card')).some(card => !card.hidden);
      });
      visibleLinks = cards.filter(card => !card.hidden).map(card => card.querySelector('a'));
      status.textContent = visibleLinks.length === 0 ? status.dataset.empty
        : (visibleLinks.length === 1 ? status.dataset.single : status.dataset.countTemplate.replace('%d', visibleLinks.length));
      filters.querySelectorAll('button').forEach(function (button) {
        const selected = button.dataset.filter === filter;
        button.setAttribute('aria-pressed', String(selected));
        button.classList.toggle('eg-portal-button--outline', !selected);
      });
    }

    filters.hidden = false;
    filters.addEventListener('click', function (event) {
      const button = event.target.closest('button');
      if (button) filterGallery(button.dataset.filter);
    });
    filterGallery('all');

    if (typeof dialog.showModal === 'function') {
      function clearMedia() {
        photo.hidden = true;
        photo.removeAttribute('src');
        video.pause();
        video.hidden = true;
        video.removeAttribute('src');
        video.removeAttribute('poster');
        video.load();
      }

      function showMedia(link) {
        clearMedia();
        activeLink = link;
        error.hidden = true;
        document.getElementById('eg-gallery-title').textContent = link.dataset.title;
        document.getElementById('eg-gallery-caption').textContent = link.dataset.caption;
        document.getElementById('eg-gallery-original').href = link.href;
        const preview = link.querySelector('img');
        if (link.closest('figure').dataset.type === 'video') {
          video.hidden = false;
          if (link.dataset.thumbnail) video.poster = link.dataset.thumbnail;
          else if (preview) video.poster = preview.currentSrc || preview.src;
          video.src = link.href;
        } else {
          photo.hidden = false;
          photo.alt = preview ? preview.alt : link.dataset.title;
          photo.src = link.href;
        }
        previous.disabled = next.disabled = visibleLinks.length < 2;
        if (!dialog.open) dialog.showModal();
        document.body.classList.add('eg-gallery-open');
      }

      visibleLinks.forEach(function (link) {
        link.addEventListener('click', function (event) {
          if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
          event.preventDefault();
          showMedia(link);
        });
      });
      function step(direction) {
        const index = visibleLinks.indexOf(activeLink);
        showMedia(visibleLinks[(index + direction + visibleLinks.length) % visibleLinks.length]);
      }
      previous.addEventListener('click', function () { step(-1); });
      next.addEventListener('click', function () { step(1); });
      dialog.addEventListener('keydown', function (event) {
        // Leave arrow keys available to native video playback controls.
        if (event.target === video || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
          event.preventDefault();
          step(event.key === 'ArrowLeft' ? -1 : 1);
        }
      });
      [photo, video].forEach(function (media) {
        media.addEventListener('error', function () {
          if (dialog.open && !media.hidden) error.hidden = false;
        });
      });
      dialog.addEventListener('close', function () {
        clearMedia();
        document.body.classList.remove('eg-gallery-open');
        if (activeLink) activeLink.focus();
      });
    }
  }

  /* ================================================================
     CALENDAR (two floors, one event per floor per day)
  ================================================================ */
  const calGrid    = document.getElementById('eg-calendar-grid');
  const calHeading = document.getElementById('eg-cal-heading');
  const slotDetail = document.getElementById('eg-slot-detail');
  const FLOORS     = EggplantData.floors || {};
  const BOOKING_FLOORS = EggplantData.bookingFloors || FLOORS;
  const TODAY      = EggplantData.today || '';
  const manageAvailability = !!EggplantData.manageAvailability;
  const monthCache = {};

  function padZ(n) { return String(n).padStart(2, '0'); }

  function fetchMonth(ym) {
    if (monthCache[ym]) return $.Deferred().resolve(monthCache[ym]).promise();
    return $.get(ajaxUrl, { action: 'eggplant_get_calendar', nonce: nonce, month: ym })
      .then(function (res) {
        if (!res || !res.success || !res.data) return $.Deferred().reject().promise();
        const data = res.data;
        monthCache[ym] = { slots: data.slots || {}, floors: data.floors || {} };
        return monthCache[ym];
      });
  }

  function floorState(entry, isPast) {
    if (!entry) {
      return isPast
        ? { cls: 'past', text: '', short: '' }
        : { cls: 'available', text: 'Available', short: 'Open' };
    }
    if (entry.status === 'blocked') return { cls: 'blocked', text: 'Unavailable', short: 'N/A' };
    return entry.visibility === 'public'
      ? { cls: 'public',  text: 'PUBLIC EVENT',  short: 'Public' }
      : { cls: 'private', text: 'PRIVATE EVENT', short: 'Private' };
  }

  function cssUrl(url) {
    return /^https?:\/\//i.test(url || '') ? 'url("' + url.replace(/["\\\n\r()']/g, encodeURIComponent) + '")' : '';
  }

  function eventImage(entry) {
    return entry && entry.status === 'booked' && entry.visibility === 'public' ? cssUrl(entry.image_url) : '';
  }

  // Shared image when every floor shows the same public-event image, so it covers the whole day.
  function dayImage(dayFloors) {
    const keys = Object.keys(FLOORS);
    const first = eventImage(dayFloors[keys[0]]);
    return first && keys.every(function (f) { return eventImage(dayFloors[f]) === first; }) ? first : '';
  }

  function formatDate(dateStr) {
    const d = new Date(dateStr + 'T00:00:00');
    return d.toLocaleDateString(undefined, { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
  }

  /* ── Public event pop-up ── */
  const modal = document.getElementById('eg-event-modal');
  let lastFocus = null;

  function openEventModal(dateStr, floor, entry) {
    if (!modal) return;
    const img  = document.getElementById('eg-modal-img');
    const link = document.getElementById('eg-modal-link');
    const time = entry.start ? (entry.start + (entry.end ? ' – ' + entry.end : '')) : '';

    document.getElementById('eg-modal-title').textContent = entry.title || 'Public Event';
    document.getElementById('eg-modal-meta').textContent  =
      formatDate(dateStr) + ' · ' + (FLOORS[floor] || '') + (time ? ' · ' + time : '');
    // Description is sanitized server-side with wp_kses_post().
    document.getElementById('eg-modal-desc').innerHTML = entry.description || '';

    if (entry.image_url) { img.src = entry.image_url; img.alt = entry.title || ''; img.hidden = false; }
    else { img.removeAttribute('src'); img.hidden = true; }

    if (entry.link_url) { link.href = entry.link_url; link.hidden = false; }
    else { link.hidden = true; }

    lastFocus = document.activeElement;
    modal.hidden = false;
    document.body.classList.add('eg-modal-open');
    modal.querySelector('.eg-modal__dialog').focus();
  }

  function closeEventModal() {
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('eg-modal-open');
    if (lastFocus) lastFocus.focus();
  }

  if (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target.closest('[data-eg-close]')) closeEventModal();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeEventModal();
    });
  }

  /* ── Booking form helpers ── */
  function updateFloorOptions(dateStr, floorsForDay) {
    const sel = document.getElementById('eg-floor');
    if (!sel) return;
    Array.prototype.forEach.call(sel.options, function (opt) {
      if (!opt.value) return;
      const requestedFloors = opt.value === 'both' ? Object.keys(FLOORS) : [opt.value];
      const taken = requestedFloors.some(function (floor) {
        return !!(floorsForDay && floorsForDay[floor]);
      });
      opt.disabled = taken;
      opt.textContent = BOOKING_FLOORS[opt.value] + (taken ? ' (not available)' : '');
      if (taken && opt.selected) sel.value = '';
    });
  }

  function prefillBooking(dateStr, floor) {
    const dateInput = document.getElementById('eg-event-date');
    if (!dateInput) return;
    dateInput.value = dateStr;
    const month = monthCache[dateStr.slice(0, 7)] || { slots: {}, floors: {} };
    updateFloorOptions(dateStr, month.floors[dateStr]);
    const floorSel = document.getElementById('eg-floor');
    if (floorSel && floor) floorSel.value = floor;
    const form = document.getElementById('eg-booking-section');
    if (form) form.scrollIntoView({ behavior: 'smooth' });
  }

  if (calGrid && calHeading) {
    const MONTHS = [
      'January','February','March','April','May','June',
      'July','August','September','October','November','December'
    ];

    const todayParts = TODAY ? TODAY.split('-').map(Number) : [new Date().getFullYear(), new Date().getMonth() + 1];
    let calYear  = todayParts[0];
    let calMonth = todayParts[1];
    let selectedDate = null;
    let savingAvailability = false;

    function loadCalendar(year, month) {
      calHeading.textContent = MONTHS[month - 1] + ' ' + year;
      fetchMonth(year + '-' + padZ(month)).done(function (data) {
        if (year === calYear && month === calMonth) renderCalendar(year, month, data);
      }).fail(function () {
        if (year === calYear && month === calMonth) calGrid.textContent = 'Could not load calendar. Please try again.';
      });
    }

    function toggleAvailability(dateStr, floor, state, button) {
      if (savingAvailability) return;
      savingAvailability = true;
      button.disabled = true;
      const message = document.getElementById('eg-availability-message');
      message.textContent = 'Saving availability…';
      $.post(ajaxUrl, {
        action: 'eggplant_fc_toggle_availability',
        nonce: EggplantData.adminNonce,
        date: dateStr,
        floor: floor,
        expected: state
      }).done(function (res) {
        message.textContent = res.success ? 'Availability updated.' : (res.data || 'Could not change availability.');
      }).fail(function () {
        message.textContent = 'Could not change availability. Please try again.';
      }).always(function () {
        savingAvailability = false;
        delete monthCache[dateStr.slice(0, 7)];
        loadCalendar(calYear, calMonth);
      });
    }

    function renderCalendar(year, month, data) {
      calGrid.innerHTML = '';
      const firstDow    = new Date(year, month - 1, 1).getDay();
      const daysInMonth = new Date(year, month, 0).getDate();

      for (let i = 0; i < firstDow; i++) {
        const empty = document.createElement('div');
        empty.className = 'eg-calendar__day eg-day--empty';
        calGrid.appendChild(empty);
      }

      for (let d = 1; d <= daysInMonth; d++) {
        const dateStr = year + '-' + padZ(month) + '-' + padZ(d);
        const isPast  = TODAY && dateStr < TODAY;
        const cell    = document.createElement('div');
        cell.className = 'eg-calendar__day eg-day--floors';
        cell.dataset.date = dateStr;
        if (dateStr === TODAY) cell.classList.add('eg-day--today');
        if (isPast) cell.classList.add('eg-day--past');
        if (selectedDate === dateStr) cell.classList.add('eg-day--selected');

        const slotInfo = data.slots[dateStr];
        const num = document.createElement(slotInfo ? 'button' : 'span');
        num.className = 'eg-day__num';
        num.textContent = d;
        if (slotInfo && slotDetail) {
          num.type = 'button';
          num.classList.add('eg-day__num--slots');
          num.title = 'View time slots';
          num.addEventListener('click', function () { showSlotDetail(dateStr, slotInfo); });
        }
        cell.appendChild(num);

        const dayFloors = data.floors[dateStr] || {};
        const wholeDayImage = dayImage(dayFloors);
        if (wholeDayImage) {
          cell.classList.add('eg-day--image');
          cell.style.backgroundImage = wholeDayImage;
        }
        Object.keys(FLOORS).forEach(function (floor) {
          const entry = dayFloors[floor];
          const state = floorState(entry, isPast);
          const canToggle = manageAvailability && !isPast && (state.cls === 'available' || state.cls === 'blocked');
          const clickable = canToggle || state.cls === 'public' || (state.cls === 'available' && EggplantData.showBookingForm);
          const el = document.createElement(clickable ? 'button' : 'div');
          el.className = 'eg-floor eg-floor--' + state.cls;
          if (clickable) el.type = 'button';
          const floorImage = eventImage(entry);
          if (wholeDayImage) {
            el.classList.add('eg-floor--on-image');
          } else if (floorImage) {
            el.classList.add('eg-floor--image');
            el.style.backgroundImage = floorImage;
          }

          let label = FLOORS[floor] + ': ' + (state.text || 'Past date');
          if (state.cls === 'public' && entry.title) label += ' – ' + entry.title + ' (click for details)';
          if (canToggle) label += state.cls === 'available' ? ' (click to mark unavailable)' : ' (click to make available)';
          else if (state.cls === 'available' && clickable) label += ' (click to request this floor)';
          el.title = label;
          el.setAttribute('aria-label', formatDate(dateStr) + ', ' + label);

          const longTxt = document.createElement('span');
          longTxt.className = 'eg-floor__text';
          longTxt.textContent = state.text;
          const shortTxt = document.createElement('span');
          shortTxt.className = 'eg-floor__short';
          shortTxt.textContent = state.short;
          el.appendChild(longTxt);
          el.appendChild(shortTxt);

          if (canToggle) {
            el.addEventListener('click', function () { toggleAvailability(dateStr, floor, state.cls, el); });
          } else if (state.cls === 'public') {
            el.addEventListener('click', function () { openEventModal(dateStr, floor, entry); });
          } else if (clickable) {
            el.addEventListener('click', function () { prefillBooking(dateStr, floor); });
          }
          cell.appendChild(el);
        });

        calGrid.appendChild(cell);
      }
    }

    function showSlotDetail(dateStr, info) {
      selectedDate = dateStr;
      calGrid.querySelectorAll('.eg-calendar__day').forEach(function (c) {
        c.classList.toggle('eg-day--selected', c.dataset.date === dateStr);
      });

      document.getElementById('eg-slot-detail-date').textContent = formatDate(dateStr);
      const list = document.getElementById('eg-slot-detail-list');
      list.innerHTML = '';

      (info.slots || []).forEach(function (s) {
        const li    = document.createElement('li');
        const badge = document.createElement('span');
        badge.className = 'eg-slot-badge eg-slot-badge--' + s.status;
        badge.textContent = s.status.charAt(0).toUpperCase() + s.status.slice(1);
        li.appendChild(badge);
        li.appendChild(document.createTextNode(' ' + s.start.slice(0,5) + ' – ' + s.end.slice(0,5) +
          (BOOKING_FLOORS[s.floor] ? ' · ' + BOOKING_FLOORS[s.floor] : '') + (s.label ? ' (' + s.label + ')' : '')));
        li.dataset.slotId = s.id;
        list.appendChild(li);
      });

      slotDetail.hidden = false;

      const bookBtn = document.getElementById('eg-slot-book-btn');
      if (bookBtn) {
        bookBtn.onclick = function () { prefillBooking(dateStr, ''); };
      }
    }

    document.getElementById('eg-cal-prev') && document.getElementById('eg-cal-prev').addEventListener('click', function () {
      calMonth--;
      if (calMonth < 1) { calMonth = 12; calYear--; }
      loadCalendar(calYear, calMonth);
    });
    document.getElementById('eg-cal-next') && document.getElementById('eg-cal-next').addEventListener('click', function () {
      calMonth++;
      if (calMonth > 12) { calMonth = 1; calYear++; }
      loadCalendar(calYear, calMonth);
    });

    loadCalendar(calYear, calMonth);
  }

  // Watch the booking-form date input to refresh floor availability.
  const dateInputEl = document.getElementById('eg-event-date');
  if (dateInputEl) {
    if (TODAY) dateInputEl.min = TODAY;
    dateInputEl.addEventListener('click', function () {
      if (typeof this.showPicker === 'function') this.showPicker();
    });
    dateInputEl.addEventListener('change', function () {
      const v = this.value;
      if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) {
        updateFloorOptions('', null);
        return;
      }
      fetchMonth(v.slice(0, 7)).done(function (data) {
        if (dateInputEl.value !== v) return;
        updateFloorOptions(v, data.floors[v]);
      });
    });
  }

  /* ================================================================
     BOOKING FORM
  ================================================================ */
  const bookingForm = document.getElementById('eg-booking-form');
  if (bookingForm) {
    bookingForm.addEventListener('submit', function (e) {
      e.preventDefault();

      const btn = document.getElementById('eg-booking-submit');
      const res = document.getElementById('eg-booking-response');

      btn.disabled = true;
      btn.innerHTML = '<span class="eg-spinner"></span> Sending…';
      res.className = '';
      res.style.display = 'none';

      $.post(ajaxUrl, {
        action:       'eggplant_submit_booking',
        nonce:        nonce,
        name:         $('#eg-name').val(),
        email:        $('#eg-email').val(),
        phone:        $('#eg-phone').val(),
        event_type:   $('#eg-event-type').val(),
        event_date:   $('#eg-event-date').val(),
        floor:        $('#eg-floor').val(),
        message:      $('#eg-message').val()
      }).done(function (response) {
        btn.disabled = false;
        btn.textContent = 'Send Booking Request';
        if (response.success) {
          res.className = 'eg-response--success';
          res.textContent = response.data;
          bookingForm.reset();
          updateFloorOptions('', null);
        } else {
          res.className = 'eg-response--error';
          res.textContent = response.data || 'An error occurred. Please try again.';
        }
      }).fail(function () {
        btn.disabled = false;
        btn.textContent = 'Send Booking Request';
        res.className = 'eg-response--error';
        res.textContent = 'Network error. Please try again.';
      });
    });
  }

  /* ================================================================
     OPERATIONAL SHORTCODES
  ================================================================ */
  const staffField = document.getElementById('eg-ops-staff-identifier');
  if (staffField) {
    function syncStaffIdentifier() {
      document.querySelectorAll('.eg-ops-staff-mirror').forEach(function (input) {
        input.value = staffField.value;
      });
    }

    staffField.addEventListener('input', syncStaffIdentifier);
    syncStaffIdentifier();
  }

  /* ── Tasks auto-refresh every 15 minutes ── */
  const tasksList = document.getElementById('eg-ops-tasks-list');
  if (tasksList) {
    var tasksRefreshNonce = tasksList.dataset.nonce || '';

    function refreshTasks() {
      $.post(ajaxUrl, {
        action:   'eggplant_refresh_tasks',
        nonce:    tasksRefreshNonce,
        page_url: window.location.href
      }).done(function (res) {
        if (res.success && res.data) {
          tasksList.innerHTML = res.data;
          // Re-sync staff identifier into any newly rendered hidden fields.
          if (staffField) {
            document.querySelectorAll('.eg-ops-staff-mirror').forEach(function (input) {
              input.value = staffField.value;
            });
          }
        }
      });
    }

    setInterval(refreshTasks, 15 * 60 * 1000);
  }

}(jQuery));
