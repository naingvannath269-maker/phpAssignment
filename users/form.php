<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$id     = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];
$old    = ['username' => '', 'email' => '', 'role' => 'staff'];
$roles  = ['admin', 'staff'];

if ($isEdit && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    try {
        $stmt = $pdo->prepare('SELECT username, email, role FROM users WHERE user_id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            flash_set('danger', 'User not found.');
            redirect('users/index.php');
        }
        $old = array_map('strval', $row);
    } catch (PDOException $e) {
        error_log('User form load error: ' . $e->getMessage());
        flash_set('danger', 'Could not load the user.');
        redirect('users/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!app_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['general'] = 'Your session expired. Please try again.';
    } else {
        $old = [
            'username' => trim($_POST['username'] ?? ''),
            'email'    => strtolower(trim($_POST['email'] ?? '')),
            'role'     => (string) ($_POST['role'] ?? ''),
        ];
        $password = (string) ($_POST['password'] ?? '');

        if (!preg_match('/^[A-Za-z0-9_.\- ]{3,50}$/', $old['username'])) {
            $errors['username'] = 'Username must be 3 to 50 characters (letters, numbers, space, . _ -).';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email'], 'UTF-8') > 120) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (!in_array($old['role'], $roles, true)) {
            $errors['role'] = 'Please choose a valid role.';
        }
        if (!$isEdit || $password !== '') {
            if (strlen($password) < 8) {
                $errors['password'] = 'Password must be at least 8 characters.';
            }
        }
        // Do not let an admin remove their own admin role by accident.
        if ($isEdit && $id === (int) current_user()['id'] && $old['role'] !== 'admin') {
            $errors['role'] = 'You cannot remove your own admin role.';
        }

        if (!$errors) {
            try {
                if ($isEdit) {
                    $sql  = 'UPDATE users SET username = :username, email = :email, role = :role';
                    $data = ['username' => $old['username'], 'email' => $old['email'], 'role' => $old['role'], 'id' => $id];
                    if ($password !== '') {
                        $sql .= ', password_hash = :hash';
                        $data['hash'] = password_hash($password, PASSWORD_DEFAULT);
                    }
                    $pdo->prepare($sql . ' WHERE user_id = :id')->execute($data);
                    if ($id === (int) current_user()['id']) {
                        $_SESSION['username'] = $old['username'];
                    }
                    flash_set('success', 'User updated.');
                } else {
                    $pdo->prepare(
                        'INSERT INTO users (username, email, password_hash, role)
                         VALUES (:username, :email, :hash, :role)'
                    )->execute([
                        'username' => $old['username'],
                        'email'    => $old['email'],
                        'hash'     => password_hash($password, PASSWORD_DEFAULT),
                        'role'     => $old['role'],
                    ]);
                    flash_set('success', 'User added.');
                }
                redirect('users/index.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors['general'] = 'That username or email is already registered.';
                } else {
                    error_log('User save error: ' . $e->getMessage());
                    $errors['general'] = 'Could not save the user. Please try again.';
                }
            }
        }
    }
}

$pageTitle = $isEdit ? 'Edit user' : 'Add user';
$active    = 'users';
require __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-lg-7 col-xl-6">
        <div class="card">
            <div class="card-body p-4">
                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
                <?php endif; ?>

                <form method="post" novalidate autocomplete="off">
                    <?= app_csrf_field() ?>
                    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" id="username" name="username" maxlength="50"
                               class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['username']) ?>" required>
                        <div class="invalid-feedback"><?= e($errors['username'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" maxlength="120"
                               class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['email']) ?>" required>
                        <div class="invalid-feedback"><?= e($errors['email'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select id="role" name="role" class="form-select <?= isset($errors['role']) ? 'is-invalid' : '' ?>">
                            <?php foreach ($roles as $r): ?>
                                <option value="<?= e($r) ?>" <?= $old['role'] === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"><?= e($errors['role'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">
                            Password <?php if ($isEdit): ?><span class="text-muted fw-normal">(leave empty to keep the current one)</span><?php endif; ?>
                        </label>
                        <input type="password" id="password" name="password" autocomplete="new-password"
                               class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                               <?= $isEdit ? '' : 'required' ?>>
                        <div class="invalid-feedback"><?= e($errors['password'] ?? '') ?></div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= $isEdit ? 'Save changes' : 'Add user' ?></button>
                        <a href="index.php" class="btn btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>