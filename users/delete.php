<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
require_post_csrf('users/index.php');

$id = (int) ($_POST['id'] ?? 0);

if ($id > 0 && $id === (int) current_user()['id']) {
    flash_set('danger', 'You cannot delete your own account.');
    redirect('users/index.php');
}

if ($id > 0) {
    try {
        $stmt = $pdo->prepare('DELETE FROM users WHERE user_id = :id');
        $stmt->execute(['id' => $id]);
        flash_set($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'User deleted.' : 'User not found.');
    } catch (PDOException $e) {
        error_log('User delete error: ' . $e->getMessage());
        flash_set('danger', 'Could not delete the user.');
    }
}

redirect('users/index.php');