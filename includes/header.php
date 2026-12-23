<?php
/**
 * Shared semantic HTML5 header & navigation.
 * Expects $pageTitle (string) and $activePage ('form'|'table'|'analytics').
 */
$pageTitle  = $pageTitle ?? 'To-Do List Task Manager';
$activePage = $activePage ?? '';
$flash      = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="header-inner">
      <h1><?= e($pageTitle) ?></h1>
      <nav aria-label="Primary navigation" class="main-nav">
        <a href="index.php" class="<?= $activePage === 'form' ? 'active' : '' ?>">Add Task</a>
        <a href="table.php" class="<?= $activePage === 'table' ? 'active' : '' ?>">Task Dashboard</a>
        <a href="analytics.php" class="<?= $activePage === 'analytics' ? 'active' : '' ?>">Analytics &amp; Charts</a>
      </nav>
    </div>
  </header>

  <main class="site-main">
    <?php if ($flash !== null): ?>
      <div class="alert alert-<?= e($flash['type']) ?>" role="status">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>
