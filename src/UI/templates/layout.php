<!doctype html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Library Management System') ?></title>
<link rel="stylesheet" href="/assets/style.css">
</head><body>
<header>
  <div class="brand">&#128218; Library Management System</div>
  <?php if (!empty($session['role'])): ?>
  <nav>
    <a href="/menu">Main Menu</a>
    <a href="/borrow">Borrow</a>
    <a href="/logout">Logout (<?= e($session['user_name']) ?>)</a>
  </nav>
  <?php endif; ?>
</header>
<main>
  <?php foreach ($flashes as [$category, $message]): ?>
    <div class="flash <?= e($category) ?>" id="flash-<?= e($category) ?>"><?= e($message) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
</body></html>
