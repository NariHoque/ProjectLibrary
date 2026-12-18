/**
 * @file Main script: mobile menu, closable messages and the "Open now" badge.
 */

'use strict';

/**
 * Opens and closes the mobile menu.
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
 * Lets the "x" button close a message.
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
 * Turns "HH:MM" into minutes, e.g. "09:30" -> 570.
 *
 * @param {string} time Time.
 * @returns {number}
 */
function toMinutes(time) {
    const [hours, minutes] = time.split(':').map(Number);
    return hours * 60 + minutes;
}

/**
 * Current day and time in the library's time zone.
 *
 * @param {string} timeZone Time zone, e.g. "Europe/Athens".
 * @param {Date} [date=new Date()] Date (default: now).
 * @returns {{isoDay: number, minutes: number}} Day (1 = Mon) and minutes.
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
 * Is the library open, and what should the badge say?
 *
 * @param {Object<string, ?string[]>} schedule Opening hours.
 * @param {number} isoDay Day (1 = Mon).
 * @param {number} minutes Minutes since midnight.
 * @returns {{open: boolean, message: string}}
 */
function getOpeningStatus(schedule, isoDay, minutes) {
    const dayNames = ['', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    const today = schedule[isoDay];

    if (today && minutes >= toMinutes(today[0]) && minutes < toMinutes(today[1])) {
        return { open: true, message: `Open now · closes at ${today[1]}` };
    }

    // Closed: find the next opening time.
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
 * Shows the "Open now / Closed now" badge.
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
