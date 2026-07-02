<?php $appUrl = rtrim($_ENV['APP_URL'] ?? '/kindfund/public', '/'); ?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Kindfund Children's Home ERP — HR, Payroll, and Operations Management">
<meta name="robots" content="noindex, nofollow">
<title>Kindfund ERP — Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $appUrl ?>/assets/css/app.css">
</head>
<body>
<div id="app-root" role="application" aria-label="Kindfund ERP"><!-- SPA renders here --></div>
<script>window.APP_BASE_PATH = '<?= $appUrl ?>';</script>
<script src="<?= $appUrl ?>/assets/js/app.js"></script>
<script src="<?= $appUrl ?>/assets/js/realtime.js" defer></script>
</body>
</html>
