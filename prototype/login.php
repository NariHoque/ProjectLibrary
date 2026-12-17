<?php
/**
 * Login page: shows the form (GET) and checks the credentials (POST).
 *
 * On success Auth::attempt() creates the session (user_id, username,
 * role_id) and the user is sent to the common dashboard.
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once APP_ROOT . '/includes/form_helpers.php';

if (Auth::check()) {
    redirect('dashboard/index.php');
}

$errors   = [];
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors['form'] = 'Your session has expired. Please log in again.';
    } else {
        $input = [
            'email'    => trim(post_string('email')),
            'password' => post_string('password'),
        ];
        $oldEmail = $input['email'];

        $v = new Validator($input);
        $v->required('email', 'Email')->email('email');
        $v->required('password', 'Password');

        if ($v->passes()) {
            if (Auth::attempt($input['email'], $input['password'])) {
                redirect('dashboard/index.php');
            }

            // One message for both cases, so attackers cannot find out
            // which email addresses have accounts.
            $v->addError('form', 'Incorrect email or password.');
        }

        $errors = $v->errors();
    }
}

$pageTitle   = 'Log in';
$pageScripts = ['js/validation.js'];

require APP_ROOT . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="columns is-centered">
            <div class="column is-8-tablet is-5-desktop is-4-widescreen">
                <div class="box auth-box">
                    <h1 class="title is-3">Log in</h1>
                    <p class="subtitle is-6">Welcome back to the <?= e(Library::NAME) ?>.</p>

                    <?= form_error_box($errors) ?>

                    <form action="<?= e(url('login.php')) ?>" method="post" novalidate data-validate="login">
                        <?= csrf_field() ?>

                        <?= input_field('email', 'Email', 'email', $oldEmail, $errors, [
                            'required' => true, 'maxlength' => 255, 'autocomplete' => 'email',
                            'autofocus' => $oldEmail === '',
                        ]) ?>

                        <?= password_field('password', 'Password', $errors, [
                            'required' => true, 'autocomplete' => 'current-password',
                            'autofocus' => $oldEmail !== '',
                        ]) ?>

                        <div class="field mt-5">
                            <button type="submit" class="button is-primary is-fullwidth is-medium">Log in</button>
                        </div>
                    </form>

                    <p class="has-text-centered mt-4">
                        New here? <a href="<?= e(url('register.php')) ?>">Create an account</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
