/**
 * @file Leaflet map on the home page. Reads the position from the data-* attributes.
 */

'use strict';

/**
 * Makes the marker popup (with textContent, so it's safe).
 *
 * @param {string} name    Library name.
 * @param {string} address Address.
 * @returns {HTMLElement}
 */
function buildPopupContent(name, address) {
    const wrapper = document.createElement('div');
    const title = document.createElement('strong');

    title.textContent = name;
    wrapper.append(title, document.createElement('br'), document.createTextNode(address));

    return wrapper;
}

/**
 * Shows a message if the map can't load.
 *
 * @param {HTMLElement} container Map element.
 * @param {string} message Message.
 * @returns {void}
 */
function showMapError(container, message) {
    container.classList.add('map-error');
    container.textContent = message;
}

/**
 * Creates the map with a marker on the library.
 *
 * @param {HTMLElement} container Map element.
 * @returns {?L.Map} The map, or null.
 */
function initLibraryMap(container) {
    // Leaflet didn't load.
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

    // No scroll zoom, so scrolling the page doesn't zoom the map.
    const map = L.map(container, { scrollWheelZoom: false }).setView([lat, lng], zoom);

    // OpenStreetMap tiles (attribution required).
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    L.marker([lat, lng], { title: container.dataset.name, alt: container.dataset.name })
        .addTo(map)
        .bindPopup(buildPopupContent(container.dataset.name, container.dataset.address))
        .openPopup();

    // Scroll zoom only after clicking the map.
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
