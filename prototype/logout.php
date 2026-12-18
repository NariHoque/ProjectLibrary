<?php
/**
 * Logout: destroys the session and goes back to the home page.
 * Only works with POST and a valid CSRF token.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    redirect('index.php');
}

// Clear the session, delete the cookie, destroy the session.
Auth::logout();

// New empty session just for the "logged out" message.
Auth::startSession();
set_flash('success', 'You have been logged out.');

redirect('index.php');
