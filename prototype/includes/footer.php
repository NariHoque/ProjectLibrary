<?php
/**
 * Shared page footer: library contact details, opening hours and scripts.
 *
 * Optional variables set by the page BEFORE including the header:
 *
 *   $loadLeaflet (bool)     true to load the Leaflet JavaScript library.
 *   $pageScripts (string[]) extra scripts for this page, e.g. ['js/map.js'].
 *
 * Scripts are placed at the end of <body> so the HTML is already on the
 * page when they run, and the page appears without waiting for them.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

$pageScripts = $pageScripts ?? [];
?>
</main>

<footer class="footer site-footer">
    <div class="container">
        <div class="columns is-variable is-6-desktop">
            <div class="column is-4">
                <p class="title is-5"><?= e(Library::NAME) ?></p>
                <p><?= e(Library::TAGLINE) ?></p>
            </div>

            <div class="column is-4">
                <p class="title is-6">Contact</p>
                <address class="is-normal">
                    <?= e(Library::ADDRESS) ?><br>
                    Phone: <a href="tel:<?= e(str_replace(' ', '', Library::PHONE)) ?>"><?= e(Library::PHONE) ?></a><br>
                    Email: <a href="mailto:<?= e(Library::EMAIL) ?>"><?= e(Library::EMAIL) ?></a>
                </address>
            </div>

            <div class="column is-4">
                <p class="title is-6">Opening hours</p>
                <ul>
                    <?php foreach (Library::groupedOpeningHours() as $row): ?>
                        <li><strong><?= e($row['days']) ?>:</strong> <?= e($row['hours']) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <p class="has-text-centered is-size-7 mt-5">
            &copy; <?= date('Y') ?> <?= e(Library::NAME) ?>. CN5006 coursework prototype.
        </p>
    </div>
</footer>

<?php if ($loadLeaflet ?? false): ?>
<!-- Leaflet map library (external JS loaded from a CDN, with an integrity check) -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<?php endif; ?>

<!-- Our scripts used on every page (navbar menu, dismissible messages, "Open now" badge) -->
<script src="<?= e(url('js/main.js')) ?>"></script>

<?php foreach ($pageScripts as $script): ?>
<script src="<?= e(url($script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
