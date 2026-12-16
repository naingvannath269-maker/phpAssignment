<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$categories = [];
$error      = null;

try {
    $categories = $pdo->query(
        'SELECT c.category_id, c.category_name, c.description, COUNT(p.product_id) AS product_count
         FROM categories c
         LEFT JOIN products p ON p.category_id = c.category_id
         GROUP BY c.category_id, c.category_name, c.description
         ORDER BY c.category_name'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Categories list error: ' . $e->getMessage());
    $error = 'Could not load categories.';
}

$pageTitle    = 'Categories';
$active       = 'categories';
$deleteAction = url('categories/delete.php');
$deleteLabel  = 'category';
require __DIR__ . '/../includes/header.php';
?>

<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <?= count($categories) ?> categor<?= count($categories) === 1 ? 'y' : 'ies' ?>
        <a href="form.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add category</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr><th>#</th><th>Name</th><th>Description</th><th class="text-end">Products</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td class="text-muted"><?= (int) $c['category_id'] ?></td>
                    <td class="fw-semibold"><?= e($c['category_name']) ?></td>
                    <td class="text-muted"><?= e($c['description'] ?? '') ?></td>
                    <td class="text-end"><span class="badge text-bg-light border"><?= (int) $c['product_count'] ?></span></td>
                    <td class="text-end text-nowrap">
                        <a href="form.php?id=<?= (int) $c['category_id'] ?>" class="btn btn-outline-primary btn-icon" title="Edit" aria-label="Edit <?= e($c['category_name']) ?>">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <button type="button" class="btn btn-outline-danger btn-icon" title="Delete"
                                aria-label="Delete <?= e($c['category_name']) ?>"
                                data-bs-toggle="modal" data-bs-target="#deleteModal"
                                data-id="<?= (int) $c['category_id'] ?>" data-name="<?= e($c['category_name']) ?>">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$categories): ?>
                <tr><td colspan="5"><div class="empty-state"><i class="bi bi-tags"></i>No categories yet.</div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>