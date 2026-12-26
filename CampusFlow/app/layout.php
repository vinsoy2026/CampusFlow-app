<?php
function pageStart(string $view): void { ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($view) ?> | CampusFlow</title>
<link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>">
<script src="assets/live.js?v=<?= filemtime(__DIR__.'/../assets/live.js') ?>" defer></script>
</head>
<body>
<header><nav>
<a href="index.php" class="brand"><svg width="34" height="34" viewBox="0 0 34 34" aria-hidden="true"><rect width="34" height="34" rx="10" fill="#1261d3"/><path d="M9 11h16M9 17h11M9 23h6" stroke="white" stroke-width="3" stroke-linecap="round"/><circle cx="25" cy="23" r="3" fill="#89f1d8"/></svg>CampusFlow</a>
<div class="tabs"><a class="<?= $view==='Student'?'active':'' ?>" href="index.php">Student</a><a class="<?= $view==='Staff'?'active':'' ?>" href="staff.php">Staff</a></div>
</nav></header>
<main>
<div class="school">Buenavista Community College</div>
<div id="connection" role="alert"></div>
<?php if (isset($_SESSION['notice'])): ?><p class="warning" role="alert"><?= h($_SESSION['notice']) ?></p><?php unset($_SESSION['notice']); endif;
}
function pageEnd(): void { ?>
</main><footer>CampusFlow &nbsp; / &nbsp; Local classroom demo &nbsp; / &nbsp; Philippine time</footer>
</body></html>
<?php }
function actionButton(string $action, string $label, string $class='', bool $disabled=false, int $id=0): void { ?>
<form method="post">
<?= tokenField() ?><input type="hidden" name="action" value="<?= h($action) ?>">
<input type="hidden" name="expected" value="<?= $id ?>">
<button class="<?= h($class) ?>" <?= $disabled?'disabled':'' ?>><?= h($label) ?></button>
</form>
<?php }
