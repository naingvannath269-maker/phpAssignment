<?php

require_once __DIR__ . '/validation.php';

if (!empty($_SESSION['user_id'])) {
    if (file_exists(__DIR__ . '/../dashboard.php')) {
        header('Location: ../dashboard.php');
        exit();
    }
}

$errors = [];
$old = ['email' => ''];
$generalError = '';
$successMessage = isset($_GET['registered']) ? 'Account created. You can sign in now.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $generalError = 'Your session expired. Please try again.';
    } else {
        $result = validate_login($_POST);
        $errors = $result['errors'];
        $old['email'] = $result['data']['email'];

        if (empty($errors)) {
            $email = $result['data']['email'];
            $password = $result['data']['password'];

            try {
                require __DIR__ . '/../config/db.php';
                $statement = $pdo->prepare(
                    'SELECT user_id, username, email, password_hash, role
                     FROM users
                     WHERE email = :email
                     LIMIT 1'
                );
                $statement->execute(['email' => $email]);
                $user = $statement->fetch();
            } catch (PDOException $e) {
                error_log('Sign-in database error: ' . $e->getMessage());
                $generalError = 'We could not sign you in right now. Please try again later.';

                // die($e->getMessage());


            }

            if ($generalError === '' && (!$user || !password_verify($password, $user['password_hash']))) {
                $generalError = 'Invalid email or password.';
            } elseif ($generalError === '') {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['role'] = $user['role'];

                if (file_exists(__DIR__ . '/../dashboard.php')) {
                    header('Location: ../dashboard.php');
                    exit();
                }
                $successMessage = 'Signed in as ' . $user['email'] . '.';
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
    <title>Sign in</title>
    <link rel="stylesheet" href="./auth.css">
</head>
<body>
    <main class="auth-card">
        <header class="auth-header">
            <h1>Sign in</h1>
            <p>Enter your email and password to continue.</p>
        </header>

        <?php if ($generalError !== ''): ?>
            <div class="alert alert--error" role="alert"><?= e($generalError) ?></div>
        <?php endif; ?>

        <?php if ($successMessage !== ''): ?>
            <div class="alert alert--success" role="status"><?= e($successMessage) ?></div>
        <?php endif; ?>

        <form class="auth-form" method="post" action="./login.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="field <?= isset($errors['email']) ? 'field--invalid' : '' ?>">
                <label for="email">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    autocomplete="email"
                    placeholder="jinghub@example.com"
                    value="<?= e($old['email']) ?>"
                    maxlength="120"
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
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    aria-describedby="password-error"
                    <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>
                    required
                >
                <p class="field-error" id="password-error"><?= e($errors['password'] ?? '') ?></p>
            </div>

            <button type="submit" class="btn-primary">Sign in</button>
        </form>

        <p class="auth-footer">
            Don't have an account? <a href="./signup.php">Sign up</a>
        </p>
    </main>
</body>
</html>
