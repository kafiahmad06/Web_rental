<?php
/**
 * Frontend Header Template
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';

$page_title = isset($page_title) ? $page_title . ' - ' . get_setting('nama_rental') : get_setting('nama_rental') . ' | Solusi Sewa Mobil Terpercaya';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?></title>
    
    <!-- Meta SEO & Favicon -->
    <meta name="description" content="<?= e(get_setting('slogan')) ?>. Layanan sewa mobil lepas kunci dan dengan sopir harga terbaik.">
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/images/logo.svg">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: '2' ?>">
    <script>window.BASE_URL = '<?= BASE_URL ?>';</script>
</head>
<body class="d-flex flex-column min-vh-100">

<?php include __DIR__ . '/navbar.php'; ?>

<?php $flashHtml = render_flash(); ?>
<?php if (!empty($flashHtml)): ?>
<!-- Flash Message Container -->
<div class="container mt-3">
    <?= $flashHtml ?>
</div>
<?php endif; ?>
