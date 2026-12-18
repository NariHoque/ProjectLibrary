<?php
/**
 * Reservations (Librarian only) - Part B placeholder.
 * Members get "Forbidden Action".
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/init.php';
require_once APP_ROOT . '/includes/dashboard.php';

Auth::requireRole(Role::LIBRARIAN);

render_placeholder_page('dashboard/librarian/reservations.php');
