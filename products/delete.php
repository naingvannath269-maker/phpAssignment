<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
require_post_csrf('products/index.php');

$id = (int) ($_POST['id'] ?? 0);

if ($id > 0) {
    try {
        $stmt = $pdo->prepare('DELETE FROM products WHERE product_id = :id');
        $stmt->execute(['id' => $id]);
        flash_set($stmt->rowCount() ? 'success' : 'danger', $stmt->rowCount() ? 'Product deleted.' : 'Product not found.');
    } catch (PDOException $e) {
        error_log('Product delete error: ' . $e->getMessage());
        flash_set('danger', 'Could not delete the product.');
    }
}

redirect('products/index.php');