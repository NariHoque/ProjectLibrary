<?php
/**
 * Logout: destroys the session and returns the user to the public page.
 *
 * Only accepts POST with a valid CSRF token (the navbar's "Log out" button
 * is a small form). A plain link could be triggered by another website,
 * e.g. with <img src=".../logout.php">, logging users out against their will.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    redirect('index.php');
}

// 1) empty $_SESSION  2) delete the session cookie  3) destroy the server-side session
Auth::logout();

// Start a brand-new, empty session only to carry the "logged out" message.
// None of the old data (user_id, username, role_id) exists in it.
Auth::startSession();
set_flash('success', 'You have been logged out.');

redirect('index.php');
