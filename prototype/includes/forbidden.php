<?php
/**
 * "Forbidden Action" page, shown when a user opens another role's page.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

$pageTitle = 'Forbidden Action';

require APP_ROOT . '/includes/header.php';
?>
<section class="section">
    <div class="container" style="max-width: 640px;">
        <article class="message is-danger">
            <div class="message-header">
                <p>Forbidden Action</p>
            </div>
            <div class="message-body">
                <p class="mb-4">
                    Your account (<?= e(Role::label((int) Auth::roleId())) ?>) does not have
                    permission to open this page.
                </p>
                <a class="button is-danger" href="<?= e(url('dashboard/index.php')) ?>">
                    Back to my dashboard
                </a>
            </div>
        </article>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
