# Eggplant Event Portal

A WordPress plugin that gives your venue a homepage, About page, Upcoming Events listing, facility Gallery, and Bookings page with an availability calendar and request form.

## Public Portal

- In **Event Portal → Settings**, set the **Portal Title**, upload or choose a **Homepage Header Image**, and add copy for **About Page** and **Front Page Info**. **Homepage Title Size (Desktop)** sets the homepage title size on screens wider than 700px; mobile sizing remains responsive. Adjust it if the title wraps, and optionally set **Hero with Image Max Height** (leave blank for the responsive default). Portal navigation works without creating WordPress pages or changing permalinks.
- The **Bookings** page contains the availability calendar and the optional booking request form. The **Staff** quick-links bar appears above public navigation only for logged-in administrators.

## Floor Calendar (Two Floors, One Booking Per Day)

- Administrators can use `/wp-admin/admin.php?page=eggplant-availability` to see the public calendar and click an available or blocked floor to toggle its availability. Past dates, events, and time-slot reservations cannot be changed here; manage those on the Floor Calendar or Time Slots pages.
- Name your two floors in `/wp-admin/admin.php?page=eggplant-settings` (Floor 1 / Floor 2 Name) and choose the Private, Public and Unavailable calendar colors.
- Manage bookings in `/wp-admin/admin.php?page=eggplant-floor-calendar`. Click a floor on any day to mark it **Booked** (as a **PRIVATE EVENT** or **PUBLIC EVENT**), **Unavailable**, or **Available** again.
- Public events can have a title, times, description, image and tickets/info link. Visitors click a PUBLIC EVENT on the Bookings calendar to see these details in a pop-up. Private event details and internal notes are never sent to the public site.
- Use **Block Out Recurring Days** to block every selected weekday (e.g. every Tuesday, or Tue/Wed/Thu) on one or both floors for this week, this month, the month shown, the rest of the year, next year, or any custom range. Days that are already booked are skipped. **Unblock** removes only blocked days.
- Visitors choose the main floor, upstairs, or both floors when requesting a full-day booking; no preferred time is needed. Both floors can only be requested when both are available. Approving a request in Booking Requests books the requested floor(s) as a PRIVATE EVENT, and changing it from Approved frees them again.

## Time Slots

- On `/wp-admin/admin.php?page=eggplant-slots`, keep staff-facing start/end times and select the main floor, upper/top floor, or both (using your configured floor names).
- Use **Edit** to change the date, times, floor, label, and status of an existing slot, then **Save Changes**. **Cancel** returns to adding slots. Floor and status can also be changed directly in the list.
- Add a **Ticket Sales URL** to a slot to include a **Get Tickets** button in its advertisement. Use the **Add / Update Events / Ads** button on a saved slot, or check **Also add / update Events / Ads for this slot** when adding or editing. This publishes the same label, image, ticket sales URL, date, times and floor, even for private slots; admin-only notes are never copied. Repeating the action updates the same advertisement rather than creating duplicates. Leaving the checkbox unchecked, inline slot edits, and deleting a slot leave its advertisement unchanged; manage or delete it separately in **Events / Ads**. The ad's separate Link URL, active status and sorting are preserved when refreshing from a slot. Existing slot-generated ads' ticket URLs are copied to their slots on upgrade.
- Add **Event Notes (admin only)** to record special requests or information for each event/date. Saved notes appear in the slots list; use **Edit** and **Save Changes** to update or clear them. Notes are only available to administrators, never on public calendars, including for public events. Existing slots start with empty notes after the automatic database upgrade.
- A read-only floor calendar on this page refreshes after adding, editing, or deleting a slot. Booked slots color the selected floor(s) as **Private Event** (the default purple blackout) on both calendars; held slots show as **Unavailable**. Available slots do not reserve a floor. Public time-slot details also show the selected floor.
- Set **Event Type** to **PUBLIC EVENT** to show the slot's label and times publicly (click for the pop-up). Use **Upload / Choose Image** (WordPress Media Library) or paste an image URL; when booked, the image covers that day on the public and admin calendars (or just that floor if the other floor differs) and scales with the calendar on desktop and mobile. Event Type can also be changed directly in the list; existing slots stay private on upgrade.
- Availability remains full-day per floor, even when a slot has start/end times. Multiple slots on the same floor/date keep it occupied until all booked/held slots are released or deleted. Existing slots are assigned to **Both Floors** on upgrade; edit their floor if needed.
- Independently managed floor-calendar events and blocks are preserved and take display priority. Releasing a time slot never deletes those entries. To release a time-slot reservation, edit it on **Time Slots**, not **Floor Calendar**.

## Events / Ads

- **Upcoming Events** lists active ads from **Events / Ads** by event date, earliest first. A start date is required for public display; past dates drop off after their last day. **Sort Order** breaks ties for events on the same date.
- Use **Upload / Choose Image** for event artwork and **Upload / Choose Video** for an optional short MP4 or WebM clip from the Media Library. An event image opens its clip on click; without a clip, the image is shown on its own. Video uploads follow WordPress's upload limits.
- **Ticket Sales URL** adds a **Get Tickets** button; **Link URL** remains a separate **Event Details** link. Refreshing an advertisement from a time slot replaces its ticket URL with the slot's URL and keeps its clip.

## Facility Gallery

- Open **Event Portal → Gallery** to upload or select facility photos and MP4, MOV, WebM, or Ogg videos using the WordPress Media Library. Upload limits and allowed file types follow your WordPress settings. Playback depends on the browser and the video's codecs; MP4 is recommended for broad compatibility. MOV files that cannot play can be opened via the original file link.
- Add an optional **Gallery title** and **Section** to each preview. Matching section names group items together; sections appear in the order of their first item. Only gallery titles are displayed publicly, not Media Library filenames or titles; an unlabeled item displays as Photo or Video.
- Mark key photos or videos **Featured**, reorder items with **Move up / Move down**, and click **Save Gallery** to publish. Featured media appears first within its section and uses larger cards. Removing an item from the gallery leaves its original file in the Media Library.
- Edit image alt text and captions in the Media Library. Video featured images are used as preview posters when available; otherwise a styled play card is shown.
- **Gallery** appears in public navigation without creating a WordPress page. Visitors can filter photos, videos, and highlights, and open a keyboard-accessible viewer with Previous / Next controls (or arrow keys) and Escape to close. Images use responsive WordPress thumbnails and native lazy loading; original photos and video files load only when opened. Without JavaScript, media links still open the original files.

Run the standalone regressions with `php tests/front-page.php`, `php tests/gallery.php`, `php tests/time-slots.php` (requires `pdo_sqlite`), `node tests/gallery.js`, `node tests/gallery-admin.js`, `node tests/time-slots-admin.js`, and `node tests/availability-calendar.js`.

## Staff Clock and Payroll

- Use the `[eggplant_staff_clock]` shortcode on any page to show the front-end time clock for staff tablets or kiosks.
- Add employees in `/wp-admin/admin.php?page=eggplant-staff` with their staff ID, name, hourly wage, and overtime multiplier.
- Review and edit recent clock entries in `/wp-admin/admin.php?page=eggplant-staff-clock`.
- Configure payroll settings and process biweekly pay periods in `/wp-admin/admin.php?page=eggplant-payroll`.
- The payroll screen calculates regular hours, weekly Ontario overtime, gross pay, deductions, net pay, and yearly T4-style totals from processed pay periods.
- Ontario deduction defaults are editable in the payroll settings screen and should be reviewed each tax year before use.


## Ticketing System

- Use the `[eggplant_box_office]` shortcode on a public page to sell tickets with optional promo codes.
- Use the `[eggplant_ticket_scanner]` shortcode on a staff-only page to validate ticket barcodes at entry.
- Configure the Box Office and Ticket Scanner page URLs in `/wp-admin/admin.php?page=eggplant-settings`.
- Manage pricing, discounts, scans, orders, and settlements from the new Ticketing admin pages under Event Portal.

## Automatic Database Upgrades

Eggplant manages its own database schema versioning via the `EGGPLANT_DB_VERSION` constant defined in `eggplant.php`.

### How it works

1. **On activation** – `Eggplant_Activator::activate()` creates the three plugin tables (`{prefix}eggplant_time_slots`, `{prefix}eggplant_events`, `{prefix}eggplant_bookings`) using WordPress's `dbDelta()` function and stores the current schema version in the `eggplant_db_version` option.

2. **On every page load** – `Eggplant_DB_Migrator::maybe_upgrade()` runs on the `plugins_loaded` hook and checks two things:
   - Whether the stored `eggplant_db_version` option is older than `EGGPLANT_DB_VERSION`.
   - Whether any of the three tables are physically missing from the database.
   If either condition is true, `dbDelta()` is called automatically to create or upgrade the tables and the stored version is updated.

This means tables are recreated automatically even if the activation hook never fired (e.g. the plugin files were deployed manually, or the site was added to a multisite network after activation).

### Multisite / network activation

When the plugin is network-activated, the activation hook creates the tables for **every site** in the network. The runtime upgrade routine also iterates all sites when running in the network-admin context.

### Forcing a full rebuild

To force the plugin to drop and recreate all tables from scratch:

1. **Deactivate** the plugin in WP Admin → Plugins.
2. **Activate** it again.

> **Warning:** deactivating the plugin does *not* delete existing data. If you need a clean slate, remove the plugin tables manually from the database before reactivating.

### Debugging DB errors

When `WP_DEBUG` is enabled, any error returned by `dbDelta()` is written to the PHP error log via `error_log()` so you can diagnose schema issues without checking the database directly.
