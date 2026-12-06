<?php

require_once __DIR__ . '/validation.php';

if (!empty($_SESSION['user_id']) && file_exists(__DIR__ . '/../dashboard.php')) {
    header('Location: ../dashboard.php');
    exit();
}

$errors = [];
$old = ['name' => '', 'email' => ''];
$generalError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $generalError = 'Your session expired. Please try again.';
    } else {
        $result = validate_signup($_POST);
        $errors = $result['errors'];
        $old['name'] = $result['data']['name'];
        $old['email'] = $result['data']['email'];

        if (empty($errors)) {
            $email = $result['data']['email'];
            $demoUsers = $_SESSION['demo_users'] ?? [];

            if (isset($demoUsers[$email])) {
                $errors['email'] = 'An account with this email already exists.';
            } else {
                // shortcut: stores user in session until a database is connected
                $_SESSION['demo_users'][$email] = [
                    'id' => count($demoUsers) + 1,
                    'name' => $result['data']['name'],
                    'email' => $email,
                    'password_hash' => password_hash($result['data']['password'], PASSWORD_DEFAULT),
                ];

                header('Location: ./login.php?registered=1');
                exit();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create account</title>
    <link rel="stylesheet" href="./auth.css">
</head>
<body>
    <main class="auth-card">
        <header class="auth-header">
            <h1>Create account</h1>
            <p>Fill in your details to get started.</p>
        </header>

        <?php if ($generalError !== ''): ?>
            <div class="alert alert--error" role="alert"><?= e($generalError) ?></div>
        <?php endif; ?>

        <form class="auth-form" method="post" action="./signup.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="field <?= isset($errors['name']) ? 'field--invalid' : '' ?>">
                <label for="name">Full name</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    autocomplete="name"
                    placeholder="Jing Hub"
                    value="<?= e($old['name']) ?>"
                    minlength="2"
                    maxlength="60"
                    aria-describedby="name-error"
                    <?= isset($errors['name']) ? 'aria-invalid="true"' : '' ?>
                    required
                >
                <p class="field-error" id="name-error"><?= e($errors['name'] ?? '') ?></p>
            </div>

            <div class="field <?= isset($errors['email']) ? 'field--invalid' : '' ?>">
                <label for="email">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    autocomplete="email"
                    placeholder="jinghub@example.com"
                    value="<?= e($old['email']) ?>"
                    aria-describedby="email-error"
                    <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>
                    required
                >
                <p class="field-error" id="email-error"><?= e($errors['email'] ?? '') ?></p>
            </div>

            <div class="field <?= isset($errors['password']) ? 'field--invalid' : '' ?>">
                <label for="password">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Create a password"
                    minlength="8"
                    aria-describedby="password-hint password-error"
                    <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>
                    required
                >
                <p class="field-hint" id="password-hint">At least 8 characters, with a letter and a number.</p>
                <p class="field-error" id="password-error"><?= e($errors['password'] ?? '') ?></p>
            </div>

            <div class="field <?= isset($errors['confirm_password']) ? 'field--invalid' : '' ?>">
                <label for="confirm_password">Confirm password</label>
                <input
                    id="confirm_password"
                    name="confirm_password"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Repeat your password"
                    minlength="8"
                    aria-describedby="confirm_password-error"
                    <?= isset($errors['confirm_password']) ? 'aria-invalid="true"' : '' ?>
                    required
                >
                <p class="field-error" id="confirm_password-error"><?= e($errors['confirm_password'] ?? '') ?></p>
            </div>

            <button type="submit" class="btn-primary">Create account</button>
        </form>

        <p class="auth-footer">
            Already have an account? <a href="./login.php">Sign in</a>
        </p>
    </main>
</body>
</html>
