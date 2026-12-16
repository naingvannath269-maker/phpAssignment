<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$id     = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];
$old    = ['category_id' => '', 'product_name' => '', 'price' => '', 'stock' => '0'];

try {
    $categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')
        ->fetchAll(PDO::FETCH_ASSOC);

    if ($isEdit && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $stmt = $pdo->prepare('SELECT category_id, product_name, price, stock FROM products WHERE product_id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            flash_set('danger', 'Product not found.');
            redirect('products/index.php');
        }
        $old = array_map('strval', $row);
    }
} catch (PDOException $e) {
    error_log('Product form load error: ' . $e->getMessage());
    flash_set('danger', 'Could not load the form. Please try again.');
    redirect('products/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!app_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['general'] = 'Your session expired. Please try again.';
    } else {
        $old = [
            'category_id'  => (string) ($_POST['category_id'] ?? ''),
            'product_name' => trim($_POST['product_name'] ?? ''),
            'price'        => trim($_POST['price'] ?? ''),
            'stock'        => trim($_POST['stock'] ?? ''),
        ];

        $validCategoryIds = array_map('strval', array_column($categories, 'category_id'));
        if (!in_array($old['category_id'], $validCategoryIds, true)) {
            $errors['category_id'] = 'Please choose a category.';
        }
        $nameLen = mb_strlen($old['product_name'], 'UTF-8');
        if ($nameLen < 2 || $nameLen > 150) {
            $errors['product_name'] = 'Product name must be 2 to 150 characters.';
        }
        if (!is_numeric($old['price']) || (float) $old['price'] < 0 || (float) $old['price'] > 99999999.99) {
            $errors['price'] = 'Enter a valid price (0 or more).';
        }
        if (filter_var($old['stock'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
            $errors['stock'] = 'Stock must be a whole number (0 or more).';
        }

        if (!$errors) {
            try {
                $data = [
                    'category_id'  => (int) $old['category_id'],
                    'product_name' => $old['product_name'],
                    'price'        => round((float) $old['price'], 2),
                    'stock'        => (int) $old['stock'],
                ];
                if ($isEdit) {
                    $data['id'] = $id;
                    $stmt = $pdo->prepare(
                        'UPDATE products
                         SET category_id = :category_id, product_name = :product_name, price = :price, stock = :stock
                         WHERE product_id = :id'
                    );
                    $stmt->execute($data);
                    flash_set('success', 'Product updated.');
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO products (category_id, product_name, price, stock)
                         VALUES (:category_id, :product_name, :price, :stock)'
                    );
                    $stmt->execute($data);
                    flash_set('success', 'Product added.');
                }
                redirect('products/index.php');
            } catch (PDOException $e) {
                error_log('Product save error: ' . $e->getMessage());
                $errors['general'] = 'Could not save the product. Please try again.';
            }
        }
    }
}

$pageTitle = $isEdit ? 'Edit product' : 'Add product';
$active    = 'products';
require __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-lg-7 col-xl-6">
        <div class="card">
            <div class="card-body p-4">
                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
                <?php endif; ?>

                <form method="post" novalidate>
                    <?= app_csrf_field() ?>
                    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

                    <div class="mb-3">
                        <label for="product_name" class="form-label">Product name</label>
                        <input type="text" id="product_name" name="product_name" maxlength="150"
                               class="form-control <?= isset($errors['product_name']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['product_name']) ?>" required>
                        <div class="invalid-feedback"><?= e($errors['product_name'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="category_id" class="form-label">Category</label>
                        <select id="category_id" name="category_id"
                                class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" required>
                            <option value="">Choose a category...</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['category_id'] ?>" <?= $old['category_id'] === (string) $c['category_id'] ? 'selected' : '' ?>>
                                    <?= e($c['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"><?= e($errors['category_id'] ?? '') ?></div>
                        <?php if (!$categories): ?>
                            <div class="form-text">No categories yet. <a href="<?= e(url('categories/form.php')) ?>">Add one first</a>.</div>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-sm-6 mb-3">
                            <label for="price" class="form-label">Price ($)</label>
                            <input type="number" id="price" name="price" step="0.01" min="0"
                                   class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                                   value="<?= e($old['price']) ?>" required>
                            <div class="invalid-feedback"><?= e($errors['price'] ?? '') ?></div>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <label for="stock" class="form-label">Stock</label>
                            <input type="number" id="stock" name="stock" step="1" min="0"
                                   class="form-control <?= isset($errors['stock']) ? 'is-invalid' : '' ?>"
                                   value="<?= e($old['stock']) ?>" required>
                            <div class="invalid-feedback"><?= e($errors['stock'] ?? '') ?></div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= $isEdit ? 'Save changes' : 'Add product' ?></button>
                        <a href="index.php" class="btn btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>