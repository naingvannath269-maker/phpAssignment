<?php

require_once __DIR__ . '/validation.php';

if (!empty($_SESSION['user_id']) && file_exists(__DIR__ . '/../dashboard.php')) {
    header('Location: ../dashboard.php');
    exit();
}

$errors = [];
$old = ['username' => '', 'email' => ''];
$generalError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $generalError = 'Your session expired. Please try again.';
    } else {
        $result = validate_signup($_POST);
        $errors = $result['errors'];
        $old['username'] = $result['data']['username'];
        $old['email'] = $result['data']['email'];

        $allowedRoles = ['admin', 'staff'];
        $role = $_POST['role'] ?? 'staff';
        if (!in_array($role, $allowedRoles, true)) {
            $errors['role'] = 'Please choose a valid role.';
        }
        $old['role'] = $role;

        if (empty($errors)) {
            try {
                require __DIR__ . '/../config/db.php';
                $statement = $pdo->prepare(
                    'INSERT INTO users (username, email, password_hash, role)
                     VALUES (:username, :email, :password_hash, :role)'
                );
                $statement->execute([
                    'username' => $result['data']['username'],
                    'email' => $result['data']['email'],
                    'password_hash' => password_hash($result['data']['password'], PASSWORD_DEFAULT),
                    'role' => $role,
                ]);
                header('Location: ./login.php?registered=1');
                exit();
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $generalError = 'That username or email is already registered.';
                } else {
                    error_log('Sign-up database error: ' . $e->getMessage());
                    $generalError = 'We could not create your account right now. Please try again later.';
                }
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

            <div class="field <?= isset($errors['username']) ? 'field--invalid' : '' ?>">
                <label for="username">Username</label>
                <input
                    id="username"
                    name="username"
                    type="text"
                    autocomplete="username"
                    placeholder="jinghub"
                    value="<?= e($old['username']) ?>"
                    minlength="2"
                    maxlength="50"
                    aria-describedby="username-error"
                    <?= isset($errors['username']) ? 'aria-invalid="true"' : '' ?>
                    required
                >
                <p class="field-error" id="username-error"><?= e($errors['username'] ?? '') ?></p>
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

            <?php $oldRole = $old['role'] ?? 'staff'; ?>
<div class="mb-3">
    <label for="role" class="form-label">Role</label>
    <select name="role" id="role" class="form-select">
        <option value="staff" <?= $oldRole === 'staff' ? 'selected' : '' ?>>Staff</option>
        <option value="admin" <?= $oldRole === 'admin' ? 'selected' : '' ?>>Admin</option>
    </select>
    <?php if (!empty($errors['role'])): ?>
        <div class="text-danger small"><?= htmlspecialchars($errors['role']) ?></div>
    <?php endif; ?>
</div>

            <button type="submit" class="btn-primary">Create account</button>
        </form>

        <p class="auth-footer">
            Already have an account? <a href="./login.php">Sign in</a>
        </p>
    </main>
</body>
</html>
