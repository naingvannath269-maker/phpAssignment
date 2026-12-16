<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
require_post_csrf('categories/index.php');

$id = (int) ($_POST['id'] ?? 0);

if ($id > 0) {
    try {
        $stmt = $pdo->prepare('DELETE FROM categories WHERE category_id = :id');
        $stmt->execute(['id' => $id]);
        flash_set($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Category deleted.' : 'Category not found.');
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            // Foreign key (ON DELETE RESTRICT): the category still has products.
            flash_set('danger', 'This category still has products. Move or delete them first.');
        } else {
            error_log('Category delete error: ' . $e->getMessage());
            flash_set('danger', 'Could not delete the category.');
        }
    }
}

redirect('categories/index.php');