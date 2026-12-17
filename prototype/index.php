<?php
/**
 * Public home page of the library.
 *
 * Shows the library information, services, an interactive Leaflet map
 * and the Login / Register buttons. Accessible to everyone.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pageTitle   = 'Welcome';
$loadLeaflet = true;
$pageScripts = ['js/map.js'];

/** Service cards shown in the "Services" section. */
$services = [
    [
        'image' => 'pictures/lending.svg',
        'alt'   => 'A stack of colourful books',
        'title' => 'Book lending',
        'text'  => 'Borrow books from our catalogue and take them home for up to three weeks.',
    ],
    [
        'image' => 'pictures/reservations.svg',
        'alt'   => 'An open book next to a calendar',
        'title' => 'Online reservations',
        'text'  => 'Members can reserve an available copy online and collect it at the desk.',
    ],
    [
        'image' => 'pictures/reading-room.svg',
        'alt'   => 'A desk with a reading lamp and an open book',
        'title' => 'Quiet reading room',
        'text'  => 'A calm space with desks and free Wi-Fi for studying and reading.',
    ],
    [
        'image' => 'pictures/childrens-corner.svg',
        'alt'   => 'Colourful alphabet blocks',
        'title' => "Children's corner",
        'text'  => 'Picture books and weekly story time for our youngest readers.',
    ],
];

require APP_ROOT . '/includes/header.php';
?>

<!-- ===================== HERO ===================== -->
<section class="hero is-medium hero-library">
    <div class="hero-body">
        <div class="container">
            <div class="columns is-vcentered is-variable is-8-desktop">
                <div class="column is-7">
                    <p class="mb-3">
                        <!-- Filled in by js/main.js using the opening hours below -->
                        <span id="open-status" class="tag is-medium is-hidden"
                              data-schedule="<?= e(Library::openingHoursJson()) ?>"
                              data-timezone="<?= e(Library::TIMEZONE) ?>"></span>
                    </p>
                    <h1 class="title is-1 has-text-white">
                        Welcome to the <?= e(Library::NAME) ?>
                    </h1>
                    <p class="subtitle is-4 has-text-white">
                        <?= e(Library::TAGLINE) ?>
                    </p>

                    <div class="buttons mt-5">
                        <?php if (Auth::check()): ?>
                            <a class="button is-warning is-medium" href="<?= e(url('dashboard/index.php')) ?>">
                                Go to my dashboard
                            </a>
                        <?php else: ?>
                            <a class="button is-warning is-medium" href="<?= e(url('register.php')) ?>">
                                <strong>Become a member</strong>
                            </a>
                            <a class="button is-white is-outlined is-medium" href="<?= e(url('login.php')) ?>">
                                Log in
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="column is-5 is-hidden-mobile">
                    <figure class="image hero-image">
                        <img src="<?= e(url('pictures/bookshelves.svg')) ?>"
                             alt="Illustration of library bookshelves full of books" width="800" height="600">
                    </figure>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===================== ABOUT ===================== -->
<section id="about" class="section">
    <div class="container">
        <div class="columns is-variable is-8-desktop">
            <div class="column is-7 content is-medium">
                <h2 class="title is-2">About the library</h2>
                <p>
                    The <?= e(Library::NAME) ?> is a public library for residents and visitors of all ages.
                    Our collection covers fiction, non-fiction, Greek literature, children's books and
                    study material, and every copy on our shelves can be found in the online catalogue.
                </p>
                <p>
                    Registered <strong>members</strong> can search the catalogue, reserve available copies
                    and follow their loans online. Our <strong>librarians</strong> manage the collection
                    and record loans and returns at the desk.
                </p>
            </div>

            <div class="column is-5">
                <div class="box">
                    <h3 class="title is-5">Membership is free</h3>
                    <ol class="ml-5">
                        <li>Get your registration code at the front desk.</li>
                        <li>Create your account online.</li>
                        <li>Start reserving books.</li>
                    </ol>
                    <?php if (!Auth::check()): ?>
                        <a class="button is-primary is-fullwidth mt-4" href="<?= e(url('register.php')) ?>">
                            Register now
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===================== SERVICES ===================== -->
<section id="services" class="section has-background-light">
    <div class="container">
        <h2 class="title is-2 has-text-centered">Our services</h2>
        <p class="subtitle has-text-centered">Everything you need to read, learn and study.</p>

        <!-- is-multiline lets the cards wrap: 1 per row on mobile, 2 on tablet, 4 on desktop -->
        <div class="columns is-multiline">
            <?php foreach ($services as $service): ?>
                <div class="column is-12-mobile is-6-tablet is-3-desktop">
                    <div class="card service-card">
                        <div class="card-image">
                            <figure class="image is-4by3">
                                <img src="<?= e(url($service['image'])) ?>" alt="<?= e($service['alt']) ?>"
                                     loading="lazy" width="800" height="600">
                            </figure>
                        </div>
                        <div class="card-content">
                            <h3 class="title is-5"><?= e($service['title']) ?></h3>
                            <p><?= e($service['text']) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===================== VISIT US / MAP ===================== -->
<section id="visit" class="section">
    <div class="container">
        <h2 class="title is-2">Visit us</h2>

        <div class="columns is-variable is-6-desktop">
            <div class="column is-7">
                <!-- js/map.js turns this empty div into a Leaflet map.
                     PHP writes the data-* attributes; JavaScript reads them. -->
                <div id="library-map" class="library-map"
                     role="region" aria-label="Map showing the location of the library"
                     data-lat="<?= e(Library::LATITUDE) ?>"
                     data-lng="<?= e(Library::LONGITUDE) ?>"
                     data-zoom="<?= e(Library::MAP_ZOOM) ?>"
                     data-name="<?= e(Library::NAME) ?>"
                     data-address="<?= e(Library::ADDRESS) ?>">
                    <noscript>Turn on JavaScript to see the map. Address: <?= e(Library::ADDRESS) ?></noscript>
                </div>
            </div>

            <div class="column is-5">
                <div class="box">
                    <h3 class="title is-5">Address</h3>
                    <p class="mb-4"><?= e(Library::ADDRESS) ?></p>

                    <h3 class="title is-5">Opening hours</h3>
                    <table class="table is-fullwidth is-narrow">
                        <tbody>
                        <?php foreach (Library::groupedOpeningHours() as $row): ?>
                            <tr>
                                <th scope="row"><?= e($row['days']) ?></th>
                                <td class="has-text-right"><?= e($row['hours']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>

                    <a class="button is-primary is-fullwidth" href="<?= e(Library::directionsUrl()) ?>"
                       target="_blank" rel="noopener">
                        Get directions
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require APP_ROOT . '/includes/footer.php'; ?>
