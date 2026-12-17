<?php
/**
 * "Forbidden Action" page, shown by Auth::forbidden() when a logged-in
 * user opens a page that belongs to another role. Sent with HTTP 403.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forbidden Action | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@1.0.2/css/bulma.min.css">
</head>
<body>
<section class="section">
    <div class="container" style="max-width: 600px;">
        <article class="message is-danger">
            <div class="message-header">
                <p>Forbidden Action</p>
            </div>
            <div class="message-body">
                <p class="mb-4">
                    Your account (<?= e(Role::label((int) Auth::roleId())) ?>) does not have
                    permission to open this page.
                </p>
                <a class="button is-danger is-light" href="<?= e(url('dashboard/index.php')) ?>">
                    Back to my dashboard
                </a>
            </div>
        </article>
    </div>
</section>
</body>
</html>
