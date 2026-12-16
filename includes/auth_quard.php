<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('e')) {
    function e(mixed $value): string {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

function appBasePath(): string {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    foreach (['/auth/', '/products/', '/includes/', '/config/'] as $segment) {
        $pos = strpos($scriptName, $segment);
        if ($pos !== false) {
            return substr($scriptName, 0, $pos);
        }
    }
    return rtrim(dirname($scriptName), '/');
}

function appUrl(string $path): string {
    return appBasePath() . '/' . ltrim($path, '/');
}

function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . appUrl('auth/login.php'));
        exit;
    }
}

function renderAccessDeniedCard(string $requiredRole = ''): never {
    http_response_code(403);
    $currentRole = (string)($_SESSION['user_role'] ?? 'none');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>403 - Access Denied</title>
        <style>
            *, *::before, *::after {
                box-sizing: border-box;
            }
            body {
                margin: 0;
                min-height: 100vh;
                display: grid;
                place-items: center;
                padding: 24px;
                font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
                background: #f8fafc;
                color: #0f172a;
            }
            .guard-card {
                width: 100%;
                max-width: 440px;
                background: #ffffff;
                border: 1px solid #fecaca;
                border-top: 4px solid #dc2626;
                border-radius: 12px;
                padding: 28px 24px;
                box-shadow: 0 10px 25px rgba(15, 23, 42, 0.06);
                text-align: center;
            }
            .guard-badge {
                display: inline-block;
                background: #fef2f2;
                color: #dc2626;
                border: 1px solid #fecaca;
                font-size: 12px;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                padding: 4px 10px;
                border-radius: 999px;
                margin-bottom: 12px;
            }
            .guard-card h1 {
                margin: 0 0 8px;
                font-size: 22px;
                color: #991b1b;
            }
            .guard-khmer {
                margin: 0 0 10px;
                font-size: 15px;
                font-weight: 600;
                color: #1e293b;
            }
            .guard-desc {
                margin: 0 0 18px;
                font-size: 14px;
                line-height: 1.5;
                color: #475569;
            }
            .guard-meta {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 10px 12px;
                font-size: 12px;
                color: #475569;
                margin-bottom: 20px;
                text-align: left;
            }
            .guard-actions {
                display: flex;
                gap: 10px;
                justify-content: center;
                flex-wrap: wrap;
            }
            .guard-btn {
                display: inline-block;
                text-decoration: none;
                padding: 10px 16px;
                border-radius: 8px;
                font-size: 14px;
                font-weight: 600;
            }
            .guard-btn--primary {
                background: #0f172a;
                color: #ffffff;
            }
            .guard-btn--primary:hover {
                background: #1e293b;
            }
            .guard-btn--secondary {
                background: #f1f5f9;
                color: #0f172a;
                border: 1px solid #cbd5e1;
            }
            .guard-btn--secondary:hover {
                background: #e2e8f0;
            }
        </style>
    </head>
    <body>
        <main class="guard-card" role="alert">
            <span class="guard-badge">Error 403</span>
            <h1>Access Denied</h1>
            <p class="guard-khmer">អ្នកមិនមានសិទ្ធិ (Authorization) អនុវត្តមុខងារនេះទេ!</p>
            <p class="guard-desc">
                Your account does not have permission to view this page.
            </p>
            <div class="guard-meta">
                <div><strong>Signed in as:</strong> <?= e($_SESSION['username'] ?? $_SESSION['user_email'] ?? 'Unknown') ?></div>
                <div><strong>Your role:</strong> <?= e($currentRole) ?></div>
                <?php if ($requiredRole !== ''): ?>
                    <div><strong>Required role:</strong> <?= e($requiredRole) ?></div>
                <?php endif; ?>
            </div>
            <div class="guard-actions">
                <a class="guard-btn guard-btn--primary" href="<?= e(appUrl('products/index.php')) ?>">&larr; Back to Products</a>
                <a class="guard-btn guard-btn--secondary" href="<?= e(appUrl('auth/logout.php')) ?>">Log out</a>
            </div>
        </main>
    </body>
    </html>
    <?php
    exit;
}

function requireRole(string $requiredRole): void {
    requireLogin();
    $currentRole = $_SESSION['user_role'] ?? '';
    if ($currentRole !== $requiredRole) {
        renderAccessDeniedCard($requiredRole);
    }
}