<?php
/**
 * Shared page header: <head>, navigation bar and flash message.
 *
 * Every page includes this file, so the navbar is written once and looks
 * the same everywhere. Set these variables BEFORE including it:
 *
 *   $pageTitle   (string, optional) Text shown in the browser tab.
 *   $loadLeaflet (bool, optional)   true on pages that show the map.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

$pageTitle   = isset($pageTitle) ? $pageTitle . ' | ' . APP_NAME : APP_NAME;
$loadLeaflet = $loadLeaflet ?? false;
$flash       = get_flash();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e(Library::NAME . ': ' . Library::TAGLINE) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="<?= e(url('pictures/logo.svg')) ?>" type="image/svg+xml">

    <!-- Bulma CSS framework (loaded from a CDN) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@1.0.4/css/bulma.min.css">

    <?php if ($loadLeaflet): ?>
    <!-- Leaflet map library CSS. "integrity" makes the browser refuse a tampered file. -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <?php endif; ?>

    <!-- Our own styles come LAST so they can override Bulma's defaults -->
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>

<nav class="navbar is-primary" role="navigation" aria-label="Main navigation">
    <div class="container">
        <div class="navbar-brand">
            <a class="navbar-item" href="<?= e(url('index.php')) ?>">
                <img src="<?= e(url('pictures/logo.svg')) ?>" alt="" width="32" height="32">
                <strong class="ml-2"><?= e(APP_NAME) ?></strong>
            </a>

            <!-- Hamburger button: only visible on mobile/tablet, toggled by js/main.js -->
            <a role="button" class="navbar-burger" aria-label="Open menu"
               aria-expanded="false" aria-controls="main-navbar" data-target="main-navbar">
                <span aria-hidden="true"></span>
                <span aria-hidden="true"></span>
                <span aria-hidden="true"></span>
                <span aria-hidden="true"></span>
            </a>
        </div>

        <div id="main-navbar" class="navbar-menu">
            <div class="navbar-start">
                <a class="navbar-item" href="<?= e(url('index.php')) ?>">Home</a>
                <a class="navbar-item" href="<?= e(url('index.php#about')) ?>">About</a>
                <a class="navbar-item" href="<?= e(url('index.php#services')) ?>">Services</a>
                <a class="navbar-item" href="<?= e(url('index.php#visit')) ?>">Visit us</a>
            </div>

            <div class="navbar-end">
                <div class="navbar-item">
                    <?php if (Auth::check()): ?>
                        <div class="buttons">
                            <a class="button is-light" href="<?= e(url('dashboard/index.php')) ?>">
                                My dashboard
                            </a>
                            <!-- Logout is a POST form with a CSRF token, so another site
                                 cannot log the user out with a hidden link or image. -->
                            <form action="<?= e(url('logout.php')) ?>" method="post" class="is-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="button is-primary is-inverted is-outlined">
                                    Log out
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="buttons">
                            <a class="button is-warning" href="<?= e(url('register.php')) ?>">
                                <strong>Register</strong>
                            </a>
                            <a class="button is-light" href="<?= e(url('login.php')) ?>">Log in</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</nav>

<?php if ($flash !== null): ?>
<div class="container px-3 mt-4">
    <div class="notification is-<?= e($flash['type']) ?> is-light" role="status">
        <button class="delete" aria-label="Dismiss message"></button>
        <?= e($flash['message']) ?>
    </div>
</div>
<?php endif; ?>

<main id="main-content">
