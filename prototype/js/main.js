/**
 * @file Shared JavaScript loaded on every page.
 *
 * - Opens/closes the Bulma navbar on mobile (Bulma ships CSS only, no JS).
 * - Lets users close notification messages.
 * - Shows the live "Open now / Closed now" badge on the home page.
 */

'use strict';

/**
 * Make every Bulma hamburger button toggle its menu.
 *
 * Bulma shows the menu when BOTH the burger and the menu have the
 * "is-active" class, so we toggle that class on click.
 *
 * @returns {void}
 */
function initNavbarBurgers() {
    document.querySelectorAll('.navbar-burger').forEach((burger) => {
        burger.addEventListener('click', () => {
            const menu = document.getElementById(burger.dataset.target);
            const isOpen = burger.classList.toggle('is-active');

            menu.classList.toggle('is-active', isOpen);
            burger.setAttribute('aria-expanded', String(isOpen));
        });
    });
}

/**
 * Make the small "x" button inside notifications remove the message.
 *
 * @returns {void}
 */
function initDismissibleNotifications() {
    document.querySelectorAll('.notification .delete').forEach((button) => {
        button.addEventListener('click', () => {
            button.closest('.notification').remove();
        });
    });
}

/**
 * Convert "HH:MM" into minutes after midnight, e.g. "09:30" -> 570.
 *
 * @param {string} time Time in 24-hour "HH:MM" format.
 * @returns {number} Minutes since midnight.
 */
function toMinutes(time) {
    const [hours, minutes] = time.split(':').map(Number);
    return hours * 60 + minutes;
}

/**
 * Get the current day and time in the LIBRARY'S time zone, so a visitor
 * abroad still sees whether the library is open in its own city.
 *
 * @param {string} timeZone IANA time zone, e.g. "Europe/Athens".
 * @param {Date} [date=new Date()] Moment to convert (defaults to now).
 * @returns {{isoDay: number, minutes: number}} ISO weekday (1 = Mon ... 7 = Sun) and minutes since midnight.
 */
function getLibraryTime(timeZone, date = new Date()) {
    const parts = new Intl.DateTimeFormat('en-GB', {
        timeZone,
        weekday: 'short',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    }).formatToParts(date);

    const get = (type) => parts.find((part) => part.type === type).value;
    const isoDays = { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6, Sun: 7 };

    return {
        isoDay: isoDays[get('weekday')],
        minutes: Number(get('hour')) * 60 + Number(get('minute')),
    };
}

/**
 * Work out the opening status from the weekly schedule.
 *
 * @param {Object<string, ?string[]>} schedule Keys "1"-"7", values ["HH:MM", "HH:MM"] or null.
 * @param {number} isoDay Current ISO weekday.
 * @param {number} minutes Current minutes since midnight.
 * @returns {{open: boolean, message: string}} Status for the badge.
 */
function getOpeningStatus(schedule, isoDay, minutes) {
    const dayNames = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    const today = schedule[isoDay];

    if (today && minutes >= toMinutes(today[0]) && minutes < toMinutes(today[1])) {
        return { open: true, message: `Open now · closes at ${today[1]}` };
    }

    // Closed: find the next opening time, starting later today.
    for (let offset = 0; offset <= 7; offset += 1) {
        const day = ((isoDay - 1 + offset) % 7) + 1;
        const hours = schedule[day];

        if (hours && (offset > 0 || minutes < toMinutes(hours[0]))) {
            const when = offset === 0 ? 'today' : offset === 1 ? 'tomorrow' : dayNames[day];
            return { open: false, message: `Closed now · opens ${when} at ${hours[0]}` };
        }
    }

    return { open: false, message: 'Closed now' };
}

/**
 * Fill in the "Open now / Closed now" badge on the home page.
 * If anything fails the badge simply stays hidden.
 *
 * @returns {void}
 */
function initOpenStatus() {
    const badge = document.getElementById('open-status');

    if (!badge) {
        return;
    }

    try {
        const schedule = JSON.parse(badge.dataset.schedule);
        const { isoDay, minutes } = getLibraryTime(badge.dataset.timezone);
        const status = getOpeningStatus(schedule, isoDay, minutes);

        badge.textContent = status.message;
        badge.classList.add(status.open ? 'is-success' : 'is-danger');
        badge.classList.remove('is-hidden');
    } catch (error) {
        console.error('Could not work out opening status:', error);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initNavbarBurgers();
    initDismissibleNotifications();
    initOpenStatus();
});
