<?php
/**
 * Common dashboard for both roles (menu depends on the role).
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once APP_ROOT . '/includes/dashboard.php';

Auth::requireLogin();

// If the account was deleted, log out.
$account = (new User(Database::getConnection()))->findById((int) Auth::id());

if ($account === null) {
    Auth::logout();
    Auth::startSession();
    set_flash('warning', 'Your account no longer exists. Please register again.');
    redirect('login.php');
}

$roleId    = (int) Auth::roleId();
$menu      = Navigation::forRole($roleId);
$roleLabel = Role::label($roleId);

dashboard_start('Dashboard');
?>
<h1 class="title is-3">Welcome, <?= e(Auth::username()) ?></h1>
<p class="subtitle is-6">
    You are signed in as a
    <span class="tag <?= $roleId === Role::LIBRARIAN ? 'is-warning' : 'is-info' ?> is-light">
        <?= e($roleLabel) ?>
    </span>
</p>

<!-- Menu cards for the user's role -->
<div class="columns is-multiline">
    <?php foreach ($menu as $item): ?>
        <div class="column is-12-mobile is-6-tablet is-4-desktop">
            <a class="box dashboard-card" href="<?= e(url($item['path'])) ?>">
                <h2 class="title is-5 mb-2"><?= e($item['label']) ?></h2>
                <p class="is-size-6"><?= e($item['description']) ?></p>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="box">
    <h2 class="title is-5">My account</h2>
    <table class="table is-fullwidth is-narrow">
        <tbody>
            <tr><th scope="row">Username</th><td><?= e($account['username']) ?></td></tr>
            <tr><th scope="row">Email</th><td><?= e($account['email']) ?></td></tr>
            <tr><th scope="row">Role</th><td><?= e($roleLabel) ?></td></tr>
            <tr>
                <th scope="row">Member since</th>
                <td><?= e(date('j F Y', strtotime((string) $account['created_at']))) ?></td>
            </tr>
        </tbody>
    </table>
</div>
<?php dashboard_end(); ?>
