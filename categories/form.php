<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

$id     = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];
$old    = ['category_name' => '', 'description' => ''];

if ($isEdit && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    try {
        $stmt = $pdo->prepare('SELECT category_name, description FROM categories WHERE category_id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            flash_set('danger', 'Category not found.');
            redirect('categories/index.php');
        }
        $old = ['category_name' => (string) $row['category_name'], 'description' => (string) ($row['description'] ?? '')];
    } catch (PDOException $e) {
        error_log('Category form load error: ' . $e->getMessage());
        flash_set('danger', 'Could not load the category.');
        redirect('categories/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!app_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['general'] = 'Your session expired. Please try again.';
    } else {
        $old = [
            'category_name' => trim($_POST['category_name'] ?? ''),
            'description'   => trim($_POST['description'] ?? ''),
        ];
        $nameLen = mb_strlen($old['category_name'], 'UTF-8');
        if ($nameLen < 2 || $nameLen > 100) {
            $errors['category_name'] = 'Category name must be 2 to 100 characters.';
        }
        if (mb_strlen($old['description'], 'UTF-8') > 1000) {
            $errors['description'] = 'Description is too long (max 1000 characters).';
        }

        if (!$errors) {
            try {
                $data = [
                    'name' => $old['category_name'],
                    'desc' => $old['description'] === '' ? null : $old['description'],
                ];
                if ($isEdit) {
                    $data['id'] = $id;
                    $pdo->prepare('UPDATE categories SET category_name = :name, description = :desc WHERE category_id = :id')
                        ->execute($data);
                    flash_set('success', 'Category updated.');
                } else {
                    $pdo->prepare('INSERT INTO categories (category_name, description) VALUES (:name, :desc)')
                        ->execute($data);
                    flash_set('success', 'Category added.');
                }
                redirect('categories/index.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors['category_name'] = 'That category name already exists.';
                } else {
                    error_log('Category save error: ' . $e->getMessage());
                    $errors['general'] = 'Could not save the category. Please try again.';
                }
            }
        }
    }
}

$pageTitle = $isEdit ? 'Edit category' : 'Add category';
$active    = 'categories';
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
                        <label for="category_name" class="form-label">Category name</label>
                        <input type="text" id="category_name" name="category_name" maxlength="100"
                               class="form-control <?= isset($errors['category_name']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['category_name']) ?>" required>
                        <div class="invalid-feedback"><?= e($errors['category_name'] ?? '') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description <span class="text-muted fw-normal">(optional)</span></label>
                        <textarea id="description" name="description" rows="3" maxlength="1000"
                                  class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"><?= e($old['description']) ?></textarea>
                        <div class="invalid-feedback"><?= e($errors['description'] ?? '') ?></div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= $isEdit ? 'Save changes' : 'Add category' ?></button>
                        <a href="index.php" class="btn btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>