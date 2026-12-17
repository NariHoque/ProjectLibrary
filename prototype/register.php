<?php
/**
 * Registration page: shows the form (GET) and creates the account (POST).
 *
 * Flow on submit:
 *   1. Check the CSRF token.
 *   2. Validate every field on the server (the same rules js/validation.js
 *      checks in the browser, because browser checks can be bypassed).
 *   3. Check the registration code matches the chosen role.
 *   4. Check username and email are not already taken.
 *   5. Save the user with a hashed password, then redirect to the login
 *      page (Post/Redirect/Get, so refreshing cannot submit twice).
 *
 * @package MunicipalLibrary
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once APP_ROOT . '/includes/form_helpers.php';

// Logged-in users have no reason to register again.
if (Auth::check()) {
    redirect('dashboard/index.php');
}

/**
 * Validate the registration form and run the database checks.
 *
 * @param array<string, string> $input Prepared form values.
 * @param User                  $users User data access object.
 * @return array<string, string> Errors keyed by field (empty array = valid).
 */
function validate_registration(array $input, User $users): array
{
    $v = new Validator($input);

    $v->required('username', 'Username')
      ->length('username', 3, 50, 'Username')
      ->pattern('username', '/^[A-Za-z0-9_]+$/', 'Username may only contain letters, numbers and underscores.');

    $v->required('email', 'Email')
      ->length('email', 3, 255, 'Email')
      ->email('email');

    // 72 is bcrypt's limit: longer passwords would be silently cut short.
    $v->required('password', 'Password')
      ->length('password', 8, 72, 'Password')
      ->pattern('password', '/^(?=.*[A-Za-z])(?=.*\d).+$/', 'Password must contain at least one letter and one number.');

    $v->required('confirm_password', 'Password confirmation')
      ->matches('confirm_password', 'password', 'The two passwords do not match.');

    $v->required('role_id', 'Role')
      ->inList('role_id', [(string) Role::MEMBER, (string) Role::LIBRARIAN], 'Choose Member or Librarian.');

    $v->required('registration_code', 'Registration code');

    // The code must be the one for the CHOSEN role (MEMB2026 cannot create a librarian).
    if (!$v->hasError('role_id') && !$v->hasError('registration_code')
        && !Role::registrationCodeMatches((int) $input['role_id'], $input['registration_code'])) {
        $v->addError('registration_code', 'This registration code is not valid for the selected role.');
    }

    // Database checks run last, only for fields that are otherwise valid.
    if (!$v->hasError('username') && $users->usernameExists($input['username'])) {
        $v->addError('username', 'This username is already taken.');
    }

    if (!$v->hasError('email') && $users->emailExists($input['email'])) {
        $v->addError('email', 'An account with this email already exists.');
    }

    return $v->errors();
}

$errors = [];
$old    = ['username' => '', 'email' => '', 'role_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors['form'] = 'Your session has expired. Please submit the form again.';
    } else {
        // Trim text fields, but never passwords (spaces may be part of them).
        $input = [
            'username'          => trim(post_string('username')),
            'email'             => trim(post_string('email')),
            'password'          => post_string('password'),
            'confirm_password'  => post_string('confirm_password'),
            'role_id'           => trim(post_string('role_id')),
            'registration_code' => strtoupper(trim(post_string('registration_code'))),
        ];

        // Values to put back into the form if there are errors (never passwords or the code).
        $old = [
            'username' => $input['username'],
            'email'    => $input['email'],
            'role_id'  => $input['role_id'],
        ];

        $users  = new User(Database::getConnection());
        $errors = validate_registration($input, $users);

        if ($errors === []) {
            try {
                $users->create($input['username'], $input['email'], $input['password'], (int) $input['role_id']);

                set_flash('success', 'Your ' . Role::label((int) $input['role_id'])
                    . ' account has been created. You can now log in.');
                redirect('login.php');
            } catch (PDOException $exception) {
                // 23000 = UNIQUE constraint: someone took the name between our check and the insert.
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
                $errors['form'] = 'That username or email was registered a moment ago. Please choose another.';
            }
        }
    }
}

$pageTitle   = 'Register';
$pageScripts = ['js/validation.js'];

require APP_ROOT . '/includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="columns is-centered">
            <div class="column is-8-tablet is-6-desktop is-5-widescreen">
                <div class="box auth-box">
                    <h1 class="title is-3">Create an account</h1>
                    <p class="subtitle is-6">
                        You need the registration code given to you by the library.
                    </p>

                    <?= form_error_box($errors) ?>

                    <!-- novalidate: turn off the browser's own pop-up messages so our
                         JavaScript shows consistent messages under each field instead. -->
                    <form action="<?= e(url('register.php')) ?>" method="post" novalidate data-validate="register">
                        <?= csrf_field() ?>

                        <?= input_field('username', 'Username', 'text', $old['username'], $errors, [
                            'required' => true, 'maxlength' => 50, 'autocomplete' => 'username',
                        ], '3–50 characters: letters, numbers and underscores.') ?>

                        <?= input_field('email', 'Email', 'email', $old['email'], $errors, [
                            'required' => true, 'maxlength' => 255, 'autocomplete' => 'email',
                        ]) ?>

                        <?= password_field('password', 'Password', $errors, [
                            'required' => true, 'maxlength' => 72, 'autocomplete' => 'new-password',
                        ], 'At least 8 characters, including a letter and a number.') ?>

                        <!-- Live checklist, updated by js/validation.js as the user types -->
                        <ul class="password-checklist is-size-7 mb-3" data-password-checklist="password" hidden>
                            <li data-check="length">At least 8 characters</li>
                            <li data-check="letter">At least one letter</li>
                            <li data-check="number">At least one number</li>
                        </ul>

                        <?= password_field('confirm_password', 'Confirm password', $errors, [
                            'required' => true, 'maxlength' => 72, 'autocomplete' => 'new-password',
                        ]) ?>

                        <div class="field">
                            <label class="label" for="role_id">I am registering as</label>
                            <div class="control">
                                <div class="select is-fullwidth<?= isset($errors['role_id']) ? ' is-danger' : '' ?>">
                                    <select id="role_id" name="role_id" required
                                            aria-describedby="role_id-error"
                                            aria-invalid="<?= isset($errors['role_id']) ? 'true' : 'false' ?>">
                                        <option value="">Choose a role…</option>
                                        <option value="<?= Role::MEMBER ?>"
                                            <?= $old['role_id'] === (string) Role::MEMBER ? 'selected' : '' ?>>
                                            Member
                                        </option>
                                        <option value="<?= Role::LIBRARIAN ?>"
                                            <?= $old['role_id'] === (string) Role::LIBRARIAN ? 'selected' : '' ?>>
                                            Librarian
                                        </option>
                                    </select>
                                </div>
                            </div>
                            <?= field_error('role_id', $errors) ?>
                        </div>

                        <?= input_field('registration_code', 'Registration code', 'text', '', $errors, [
                            'required' => true, 'maxlength' => 20, 'autocomplete' => 'off',
                            'spellcheck' => 'false',
                        ], 'Provided by the library management for your role.') ?>

                        <div class="field mt-5">
                            <button type="submit" class="button is-primary is-fullwidth is-medium">
                                Create account
                            </button>
                        </div>
                    </form>

                    <p class="has-text-centered mt-4">
                        Already have an account? <a href="<?= e(url('login.php')) ?>">Log in</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
