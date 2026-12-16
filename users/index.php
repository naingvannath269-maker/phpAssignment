<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$users = [];
$error = null;

try {
    $users = $pdo->query('SELECT user_id, username, email, role, created_at FROM users ORDER BY user_id DESC')
        ->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Users list error: ' . $e->getMessage());
    $error = 'Could not load users.';
}

$me           = (int) current_user()['id'];
$pageTitle    = 'Users';
$active       = 'users';
$deleteAction = url('users/delete.php');
$deleteLabel  = 'user';
require __DIR__ . '/../includes/header.php';
?>

<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <?= count($users) ?> user<?= count($users) === 1 ? '' : 's' ?>
        <a href="form.php" class="btn btn-primary btn-sm"><i class="bi bi-person-plus"></i> Add user</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr><th>#</th><th>Username</th><th>Email</th><th>Role</th><th>Joined</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td class="text-muted"><?= (int) $u['user_id'] ?></td>
                    <td class="fw-semibold">
                        <?= e($u['username']) ?>
                        <?php if ((int) $u['user_id'] === $me): ?><span class="badge text-bg-light border ms-1">You</span><?php endif; ?>
                    </td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge role-badge role-<?= e($u['role']) ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                    <td class="text-muted small"><?= e(substr((string) $u['created_at'], 0, 10)) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="form.php?id=<?= (int) $u['user_id'] ?>" class="btn btn-outline-primary btn-icon" title="Edit" aria-label="Edit <?= e($u['username']) ?>">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <?php if ((int) $u['user_id'] !== $me): ?>
                            <button type="button" class="btn btn-outline-danger btn-icon" title="Delete"
                                    aria-label="Delete <?= e($u['username']) ?>"
                                    data-bs-toggle="modal" data-bs-target="#deleteModal"
                                    data-id="<?= (int) $u['user_id'] ?>" data-name="<?= e($u['username']) ?>">
                                <i class="bi bi-trash"></i>
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?>
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-people"></i>No users yet.</div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>