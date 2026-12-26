<?php
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/layout.php';
$id = (int)($_GET['office'] ?? 1);
$offices = $queue->offices();
if (!in_array($id, array_column($offices,'id'))) $id = 1;
$hash = $db->query('SELECT password_hash FROM staff WHERE id=1')->fetchColumn();
$staff = !empty($_SESSION['staff']);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action==='logout') {
            unset($_SESSION['staff']);
            session_regenerate_id(true);
        } elseif (!$staff && $action==='login') {
            $password = (string)($_POST['password'] ?? '');
            if (!$hash) {
                if (strlen($password)<12 || strlen($password)>72 || $password !== ($_POST['confirm'] ?? ''))
                    throw new DomainException('Use 12 to 72 bytes and enter the same password twice.');
                $stmt = $db->prepare('INSERT INTO staff (id,password_hash) VALUES (1,?)');
                $stmt->execute([password_hash($password, PASSWORD_DEFAULT)]);
            } elseif (!password_verify($password,$hash)) {
                throw new DomainException('Incorrect password. Try again.');
            }
            session_regenerate_id(true);
            $_SESSION['staff'] = true;
        } elseif ($staff) {
            $queue->staffAction($id, $action, (int)($_POST['expected'] ?? 0));
        }
    } catch (DomainException $e) { $_SESSION['notice'] = $e->getMessage(); }
    redirectTo('staff.php?office='.$id);
}
$partial = isset($_GET['partial']);
if (!$staff) {
    if ($partial) { http_response_code(401); exit; }
    pageStart('Staff'); ?>
    <div class="narrow"><h1><?= $hash?'Staff sign-in':'Set up staff access' ?></h1>
    <p><?= $hash?'Enter the local staff password.':'Create the one staff password for this local demo. Use a unique practice password.' ?></p>
    <article><form method="post"><?= tokenField() ?><input type="hidden" name="action" value="login">
    <label>Password<input name="password" type="password" required minlength="12" maxlength="72" autocomplete="<?= $hash?'current-password':'new-password' ?>"></label>
    <?php if (!$hash): ?><label>Confirm password<input name="confirm" type="password" required minlength="12" maxlength="72" autocomplete="new-password"></label><?php endif; ?>
    <button><?= $hash?'Sign in':'Create staff password' ?></button></form></article></div>
    <?php pageEnd(); exit;
}
if (!$partial) {
    pageStart('Staff'); ?>
    <div class="row"><h1>Service counter</h1><?php actionButton('logout','Sign out','link'); ?></div>
    <div class="tabs offices">
    <?php foreach ($offices as $o): ?>
    <a class="<?= $o['id']==$id?'active':'' ?>" href="?office=<?= (int)$o['id'] ?>"><?= h($o['name']) ?></a>
    <?php endforeach; ?>
    </div>
<?php }
$board = $queue->board($id);
$o = $board['office'];
$line = $board['waiting'];
$current = $board['current'];
$stats = $board['stats'];
$seconds = $stats['seconds_waited'];
$paused = (bool)$o['paused'];
$ticketName = fn($item) => h(QueueRules::label($o['prefix'],$item['number']));
?>
<section id="live">
<div class="grid">
<article>
<div class="row"><small>NOW SERVING</small><span class="pill <?= $paused?'paused':'' ?>"><?= $paused?'Paused':'Open' ?></span></div>
<strong class="number"><?= $current?$ticketName($current):'&mdash;' ?></strong>
<?php if ($current):
 actionButton('finish','Finish service','',false,$current['id']);
 actionButton('missed','Mark as missed','light',false,$current['id']);
else:
 actionButton('call','Call next'.($line?' · '.$ticketName($line[0]):''),'',$paused || !$line,$line[0]['id'] ?? 0);
endif;
actionButton($paused?'resume':'pause',$paused?'Resume queue':'Pause queue','link'); ?>
</article>
<article>
<div class="row"><h2>Waiting</h2><span class="symbol"><?= count($line) ?></span></div>
<?php if (!$line): ?><p>No tickets in line.</p><?php endif; ?>
<ol><?php foreach ($line as $k=>$item): ?>
<li><b><?= $ticketName($item) ?></b><span><?= $k===0?'Next':'Position '.($k+1) ?></span></li>
<?php endforeach; ?></ol>
</article></div>
<h2>Today at <?= h($o['name']) ?></h2>
<div class="stats">
<div><small>Completed</small><b><?= (int)$stats['served'] ?></b></div>
<div><small>Average wait</small><b><?= $seconds===null?'&mdash;':intdiv((int)$seconds,60).'m '.($seconds%60).'s' ?></b></div>
<div><small>Peak check-in hour</small><b><?= $board['peak']===false?'&mdash;':sprintf('%02d:00',$board['peak']) ?></b></div>
</div>
<p class="note">Average wait covers check-in to call for completed tickets. Peak hour uses all arrivals.</p>
</section>
<?php if (!$partial) pageEnd(); ?>
