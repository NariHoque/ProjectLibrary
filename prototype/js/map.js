/**
 * @file Creates the interactive Leaflet map on the home page.
 *
 * PHP writes the library's position into data-* attributes on
 * <div id="library-map">, and this script reads them. Keeping the
 * values in the HTML means this file never needs editing when the
 * address changes.
 *
 * Requires the Leaflet library (global "L"), loaded before this file.
 */

'use strict';

/**
 * Build the popup content with DOM methods instead of an HTML string,
 * so text can never be interpreted as HTML (safe against XSS).
 *
 * @param {string} name    Library name.
 * @param {string} address Library address.
 * @returns {HTMLElement} Element to show inside the marker popup.
 */
function buildPopupContent(name, address) {
    const wrapper = document.createElement('div');
    const title = document.createElement('strong');

    title.textContent = name;
    wrapper.append(title, document.createElement('br'), document.createTextNode(address));

    return wrapper;
}

/**
 * Show a readable message in place of the map when it cannot load.
 *
 * @param {HTMLElement} container The map element.
 * @param {string} message Text to show.
 * @returns {void}
 */
function showMapError(container, message) {
    container.classList.add('map-error');
    container.textContent = message;
}

/**
 * Turn the given element into a Leaflet map with a marker on the library.
 *
 * @param {HTMLElement} container Element with data-lat, data-lng, data-zoom, data-name, data-address.
 * @returns {?L.Map} The created map, or null if it could not be created.
 */
function initLibraryMap(container) {
    // If the CDN was unreachable, Leaflet's global "L" will not exist.
    if (typeof L === 'undefined') {
        showMapError(container, `The map could not be loaded. Address: ${container.dataset.address}`);
        return null;
    }

    const lat = Number.parseFloat(container.dataset.lat);
    const lng = Number.parseFloat(container.dataset.lng);
    const zoom = Number.parseInt(container.dataset.zoom, 10) || 16;

    if (Number.isNaN(lat) || Number.isNaN(lng)) {
        showMapError(container, 'The library location is not set.');
        return null;
    }

    // scrollWheelZoom off: scrolling down the page should not zoom the map by accident.
    const map = L.map(container, { scrollWheelZoom: false }).setView([lat, lng], zoom);

    // Map images ("tiles") from OpenStreetMap. Attribution is required by their licence.
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    L.marker([lat, lng], { title: container.dataset.name, alt: container.dataset.name })
        .addTo(map)
        .bindPopup(buildPopupContent(container.dataset.name, container.dataset.address))
        .openPopup();

    // Allow wheel zoom only after the user clicks the map, and stop again when they leave it.
    map.on('click', () => map.scrollWheelZoom.enable());
    map.on('mouseout', () => map.scrollWheelZoom.disable());

    return map;
}

document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('library-map');

    if (container) {
        initLibraryMap(container);
    }
});
