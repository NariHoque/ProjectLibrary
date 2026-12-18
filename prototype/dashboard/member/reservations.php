<?php
/**
 * My reservations (Member only) - Part B placeholder.
 * Librarians get "Forbidden Action".
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/init.php';
require_once APP_ROOT . '/includes/dashboard.php';

Auth::requireRole(Role::MEMBER);

render_placeholder_page('dashboard/member/reservations.php');
