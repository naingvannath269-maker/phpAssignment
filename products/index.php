<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

const PER_PAGE = 10;

$q          = trim($_GET['q'] ?? '');
$categoryId = (int) ($_GET['category'] ?? 0);
$page       = max(1, (int) ($_GET['page'] ?? 1));
$error      = null;
$products   = [];
$categories = [];
$total      = 0;

try {
    $categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')
        ->fetchAll(PDO::FETCH_ASSOC);

    $where  = [];
    $params = [];
    if ($q !== '') {
        $where[] = 'p.product_name LIKE :q';
        $params['q'] = '%' . $q . '%';
    }
    if ($categoryId > 0) {
        $where[] = 'p.category_id = :cat';
        $params['cat'] = $categoryId;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products p $whereSql");
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $pages = max(1, (int) ceil($total / PER_PAGE));
    $page  = min($page, $pages);

    $stmt = $pdo->prepare(
        "SELECT p.product_id, p.product_name, p.price, p.stock, p.created_at, c.category_name
         FROM products p
         JOIN categories c ON c.category_id = p.category_id
         $whereSql
         ORDER BY p.product_id DESC
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', PER_PAGE, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * PER_PAGE, PDO::PARAM_INT);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Products list error: ' . $e->getMessage());
    $error = 'Could not load products.';
    $pages = 1;
}

$pageTitle    = 'Products';
$active       = 'products';
$deleteAction = url('products/delete.php');
$deleteLabel  = 'product';
require __DIR__ . '/../includes/header.php';
?>

<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="card">
    <div class="card-header">
        <div class="row g-2 align-items-center">
            <div class="col-lg">
                <form method="get" class="row g-2">
                    <div class="col-sm">
                        <input type="search" name="q" class="form-control" placeholder="Search products..." value="<?= e($q) ?>">
                    </div>
                    <div class="col-sm-4">
                        <select name="category" class="form-select" aria-label="Filter by category">
                            <option value="0">All categories</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['category_id'] ?>" <?= $categoryId === (int) $c['category_id'] ? 'selected' : '' ?>>
                                    <?= e($c['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-auto d-flex gap-2">
                        <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i> Filter</button>
                        <?php if ($q !== '' || $categoryId > 0): ?>
                            <a class="btn btn-light" href="index.php">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <div class="col-lg-auto">
                <a href="form.php" class="btn btn-primary w-100"><i class="bi bi-plus-lg"></i> Add product</a>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>#</th><th>Product</th><th>Category</th>
                    <th class="text-end">Price</th><th class="text-end">Stock</th>
                    <th>Added</th><th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <?php
                $stock = (int) $p['stock'];
                $pill  = $stock === 0 ? 'stock-out' : ($stock <= 5 ? 'stock-low' : 'stock-ok');
                ?>
                <tr>
                    <td class="text-muted"><?= (int) $p['product_id'] ?></td>
                    <td class="fw-semibold"><?= e($p['product_name']) ?></td>
                    <td><?= e($p['category_name']) ?></td>
                    <td class="text-end">$<?= number_format((float) $p['price'], 2) ?></td>
                    <td class="text-end"><span class="stock-pill <?= $pill ?>"><?= $stock ?></span></td>
                    <td class="text-muted small"><?= e(substr((string) $p['created_at'], 0, 10)) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="form.php?id=<?= (int) $p['product_id'] ?>" class="btn btn-outline-primary btn-icon" title="Edit" aria-label="Edit <?= e($p['product_name']) ?>">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <button type="button" class="btn btn-outline-danger btn-icon" title="Delete"
                                aria-label="Delete <?= e($p['product_name']) ?>"
                                data-bs-toggle="modal" data-bs-target="#deleteModal"
                                data-id="<?= (int) $p['product_id'] ?>" data-name="<?= e($p['product_name']) ?>">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$products): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-inbox"></i>No products found.</div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="text-muted small"><?= $total ?> product<?= $total === 1 ? '' : 's' ?></span>
        <?= paginate_links($page, $pages, ['q' => $q, 'category' => $categoryId]) ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>