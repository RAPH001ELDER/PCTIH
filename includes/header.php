<?php
$user = current_user();
$current = basename($_SERVER['PHP_SELF']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'People\'s Choice Technology & Innovation Hub') ?></title>
  <meta name="description" content="PCTIH provides practical technology education, digital skills training, mentorship and innovation programmes in Freetown, Sierra Leone.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="brand" href="/index.php" aria-label="People's Choice Technology and Innovation Hub home">
      <span class="brand-mark">P</span>
      <span>People's Choice <strong>PCTIH</strong></span>
    </a>
    <button class="nav-toggle" aria-label="Toggle navigation" aria-expanded="false">☰</button>
    <nav class="main-nav" aria-label="Main navigation">
      <a href="/about.php" class="<?= $current==='about.php'?'active':'' ?>">About</a>
      <a href="/programmes.php" class="<?= $current==='programmes.php'?'active':'' ?>">Programmes</a>
      <a href="/events.php" class="<?= $current==='events.php'?'active':'' ?>">Events</a>
      <a href="/resources.php" class="<?= $current==='resources.php'?'active':'' ?>">Resources</a>
      <a href="/community.php" class="<?= $current==='community.php'?'active':'' ?>">Community</a>
      <?php if (is_logged_in()): ?>
        <a class="nav-button" href="/member/dashboard.php">Dashboard</a>
      <?php else: ?>
        <a class="nav-button" href="/auth/login.php">Sign in</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
