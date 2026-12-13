<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Page not found | <?= e(clinic_name()) ?></title>
  <link rel="stylesheet" href="<?= asset('css/snowwhite/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/public.css') ?>">
</head>
<body class="public">
  <div class="auth-card text-center">
    <img src="<?= asset('uploads/avatars/logo.png') ?>" alt="<?= e(clinic_name()) ?>" style="height:80px">
    <h1 class="mt-4">Page not found</h1>
    <p class="text-muted">The page you are looking for does not exist or has moved.</p>
    <a href="<?= url() ?>" class="btn btn-primary">Back to the home page</a>
  </div>
</body>
</html>
