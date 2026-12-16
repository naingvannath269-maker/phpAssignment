<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

const LOW_STOCK_LIMIT = 5;
$error = null;

try {
    $totalProducts   = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $totalCategories = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
    $totalStock      = (int) $pdo->query('SELECT COALESCE(SUM(stock), 0) FROM products')->fetchColumn();
    $stockValue      = (float) $pdo->query('SELECT COALESCE(SUM(price * stock), 0) FROM products')->fetchColumn();
    $totalUsers      = is_admin() ? (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() : null;

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE stock <= :limit');
    $stmt->execute(['limit' => LOW_STOCK_LIMIT]);
    $lowStockCount = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        'SELECT p.product_id, p.product_name, c.category_name, p.stock
         FROM products p
         JOIN categories c ON c.category_id = p.category_id
         WHERE p.stock <= :limit
         ORDER BY p.stock ASC, p.product_name ASC
         LIMIT 8'
    );
    $stmt->execute(['limit' => LOW_STOCK_LIMIT]);
    $lowStock = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $recent = $pdo->query(
        'SELECT p.product_id, p.product_name, c.category_name, p.price, p.stock, p.created_at
         FROM products p
         JOIN categories c ON c.category_id = p.category_id
         ORDER BY p.created_at DESC, p.product_id DESC
         LIMIT 6'
    )->fetchAll(PDO::FETCH_ASSOC);

    $perCategory = $pdo->query(
        'SELECT c.category_name, COUNT(p.product_id) AS total
         FROM categories c
         LEFT JOIN products p ON p.category_id = c.category_id
         GROUP BY c.category_id, c.category_name
         ORDER BY total DESC, c.category_name ASC'
    )->fetchAll(PDO::FETCH_ASSOC);
    $maxPerCategory = max(1, ...array_map('intval', array_column($perCategory, 'total') ?: [1]));
} catch (PDOException $e) {
    error_log('Dashboard error: ' . $e->getMessage());
    $error = 'Could not load dashboard data. Please try again later.';
}

$pageTitle = 'Dashboard';
$active    = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php else: ?>

<p class="text-muted mb-4">Hello, <strong><?= e(current_user()['username']) ?></strong>. Here is what is happening in your inventory.</p>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card stat-card"><div class="card-body">
            <span class="stat-icon stat-blue"><i class="bi bi-box-seam"></i></span>
            <div><div class="stat-label">Products</div><div class="stat-value"><?= $totalProducts ?></div></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card"><div class="card-body">
            <span class="stat-icon stat-violet"><i class="bi bi-tags"></i></span>
            <div><div class="stat-label">Categories</div><div class="stat-value"><?= $totalCategories ?></div></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card"><div class="card-body">
            <span class="stat-icon stat-green"><i class="bi bi-stack"></i></span>
            <div><div class="stat-label">Total stock</div><div class="stat-value"><?= number_format($totalStock) ?></div></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card"><div class="card-body">
            <span class="stat-icon stat-red"><i class="bi bi-exclamation-triangle"></i></span>
            <div><div class="stat-label">Low stock (&le; <?= LOW_STOCK_LIMIT ?>)</div><div class="stat-value"><?= $lowStockCount ?></div></div>
        </div></div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card stat-card"><div class="card-body">
            <span class="stat-icon stat-amber"><i class="bi bi-currency-dollar"></i></span>
            <div><div class="stat-label">Inventory value</div><div class="stat-value">$<?= number_format($stockValue, 2) ?></div></div>
        </div></div>
    </div>
    <?php if ($totalUsers !== null): ?>
    <div class="col-12 col-lg-6">
        <div class="card stat-card"><div class="card-body">
            <span class="stat-icon stat-blue"><i class="bi bi-people"></i></span>
            <div><div class="stat-label">Users</div><div class="stat-value"><?= $totalUsers ?></div></div>
        </div></div>
    </div>
    <?php endif; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                Latest products
                <a href="<?= e(url('products/form.php')) ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Add product</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Product</th><th>Category</th><th class="text-end">Price</th><th class="text-end">Stock</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($row['product_name']) ?></td>
                            <td><?= e($row['category_name']) ?></td>
                            <td class="text-end">$<?= number_format((float) $row['price'], 2) ?></td>
                            <td class="text-end"><?= (int) $row['stock'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recent): ?>
                        <tr><td colspan="4"><div class="empty-state"><i class="bi bi-inbox"></i>No products yet.</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Products per category</div>
            <div class="card-body">
                <?php foreach ($perCategory as $row): ?>
                    <div class="bar-row">
                        <span class="text-truncate"><?= e($row['category_name']) ?></span>
                        <div class="bar-track"><div class="bar-fill" style="width: <?= round(((int) $row['total'] / $maxPerCategory) * 100) ?>%"></div></div>
                        <strong><?= (int) $row['total'] ?></strong>
                    </div>
                <?php endforeach; ?>
                <?php if (!$perCategory): ?>
                    <div class="empty-state"><i class="bi bi-tags"></i>No categories yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header">Low stock alert</div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Product</th><th>Category</th><th class="text-end">Stock</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($lowStock as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($row['product_name']) ?></td>
                            <td><?= e($row['category_name']) ?></td>
                            <td class="text-end">
                                <span class="stock-pill <?= (int) $row['stock'] === 0 ? 'stock-out' : 'stock-low' ?>"><?= (int) $row['stock'] ?></span>
                            </td>
                            <td class="text-end">
                                <a class="btn btn-outline-primary btn-sm" href="<?= e(url('products/form.php?id=' . (int) $row['product_id'])) ?>">Restock</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$lowStock): ?>
                        <tr><td colspan="4"><div class="empty-state"><i class="bi bi-check-circle"></i>All products are well stocked.</div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>