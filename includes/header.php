<?php
/**
 * Page layout (top). Set $pageTitle and $active before including.
 * Pages must include bootstrap.php first.
 */
require_once __DIR__ . '/bootstrap.php';
require_login();

$user      = current_user();
$pageTitle = $pageTitle ?? 'Dashboard';
$active    = $active ?? '';
$flash     = flash_get();
$initial   = strtoupper(mb_substr($user['username'], 0, 1, 'UTF-8'));

$nav = [
    'dashboard'  => ['Dashboard',  'dashboard.php',        'bi-speedometer2', false],
    'products'   => ['Products',   'products/index.php',   'bi-box-seam',     false],
    'categories' => ['Categories', 'categories/index.php', 'bi-tags',         false],
    'users'      => ['Users',      'users/index.php',      'bi-people',       true],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; AU Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>

<aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1" id="sidebar" aria-label="Main menu">
    <div class="offcanvas-header d-lg-none">
        <span class="brand"><i class="bi bi-box-seam-fill"></i> AU Inventory</span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-0">
        <a href="<?= e(url('dashboard.php')) ?>" class="brand d-none d-lg-flex">
            <i class="bi bi-box-seam-fill"></i> AU Inventory
        </a>
        <nav class="nav flex-column app-nav">
            <?php foreach ($nav as $key => [$label, $href, $icon, $adminOnly]): ?>
                <?php if ($adminOnly && !is_admin()) { continue; } ?>
                <a class="nav-link <?= $active === $key ? 'active' : '' ?>" href="<?= e(url($href)) ?>">
                    <i class="bi <?= e($icon) ?>"></i> <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot mt-auto">
            <a class="nav-link" href="<?= e(url('auth/logout.php')) ?>">
                <i class="bi bi-box-arrow-right"></i> Log out
            </a>
        </div>
    </div>
</aside>

<div class="app-main">
    <header class="topbar">
        <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Open menu">
            <i class="bi bi-list fs-5"></i>
        </button>
        <h1 class="page-title mb-0"><?= e($pageTitle) ?></h1>
        <div class="ms-auto d-flex align-items-center gap-2">
            <span class="badge role-badge role-<?= e($user['role']) ?>"><?= e(ucfirst($user['role'])) ?></span>
            <span class="avatar"><?= e($initial) ?></span>
            <span class="d-none d-sm-inline fw-semibold"><?= e($user['username']) ?></span>
        </div>
    </header>

    <main class="content">
        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>