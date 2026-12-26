<?php
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/layout.php';

$ticket = isset($_SESSION['ticket']) ? $queue->ticket($_SESSION['ticket']) : null;
$active = $ticket && in_array($ticket['state'], ['waiting','called'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'join' && !$active) {
            $_SESSION['ticket'] = $queue->join((int)($_POST['office'] ?? 0));
        } elseif ($action === 'cancel' && $active && $ticket['id'] == ($_POST['expected'] ?? 0)) {
            $queue->cancel($ticket['office_id'], $ticket['id']);
        } elseif ($action === 'again' && !$active) {
            unset($_SESSION['ticket']);
        }
    } catch (DomainException $e) { $_SESSION['notice'] = $e->getMessage(); }
    redirectTo('index.php');
}

$partial = isset($_GET['partial']);
if (!$partial) pageStart('Student');
?>
<section id="live">
<?php if (!$ticket): ?>
<h1>Where do you need to go?</h1>
<p>Choose an office to get a ticket. Keep this tab open to see your turn.</p>
<div class="grid">
<?php foreach ($queue->offices() as $office):
    $ahead = (int)$office['ahead'];
    $estimate = QueueRules::minutes($ahead, $office['minutes_each']);
?>
<article>
<div class="row"><span class="symbol"><?= h($office['prefix']) ?></span>
<span class="pill <?= $office['paused']?'paused':'' ?>"><?= $office['paused']?'Paused':'Open' ?></span></div>
<h2><?= h($office['name']) ?></h2>
<p><?= $ahead ?> ahead &nbsp; &middot; &nbsp; <?= $office['paused']?'Check back later':($ahead?"About $estimate min":'Ready for check-in') ?></p>
<form method="post"><?= tokenField() ?>
<input type="hidden" name="office" value="<?= (int)$office['id'] ?>">
<input type="hidden" name="action" value="join">
<button <?= $office['paused']?'disabled':'' ?>>Join queue <span aria-hidden="true"> &rarr;</span></button>
</form>
</article>
<?php endforeach; ?>
</div>
<?php else:
    $state = $ticket['state'];
    $label = QueueRules::label($ticket['prefix'], $ticket['number']);
    $ahead = (int)$ticket['ahead'];
    $paused = $ticket['paused'] && $state==='waiting';
    $message = match ($state) {
        'called' => 'Your turn! Go to the counter now.',
        'done' => 'Service completed. Thank you!',
        'missed' => 'You missed your turn. Get a new ticket.',
        'cancelled' => 'You left the queue.',
        default => $paused ? 'Queue paused. Your place is saved.' :
            ($ahead===0 ? 'You are next. Stay near the counter.' :
            (QueueRules::soon($ahead) ? 'Your turn is near. Head to the counter.' : 'You have time. Check back here.'))
    };
    $alert = $state==='called' || ($state==='waiting' && !$paused && QueueRules::soon($ahead));
?>
<div class="narrow">
<h1><?= h($ticket['name']) ?></h1>
<article class="ticket">
<div class="hero"><small>YOUR TICKET</small><strong><?= h($label) ?></strong>
<span><?= $ticket['serving'] && $active ? 'Now serving '.h(QueueRules::label($ticket['prefix'],$ticket['serving'])) :
    ($active?'Waiting for the next call':'Ticket closed') ?></span></div>
<?php if ($active): ?>
<div class="metrics"><div><b><?= $ahead ?></b>People ahead</div>
<div><b><?= $paused?'&mdash;':QueueRules::minutes($ahead,$ticket['minutes_each']).' min' ?></b>Estimated wait</div></div>
<?php endif; ?>
<div class="message <?= $paused?'paused':'' ?>" role="status" data-signal="<?= $alert?h($label.' | '.$message):'' ?>"><?= h($message) ?></div>
<?php if ($active): ?>
<button type="button" class="light" id="alerts">Enable desktop alerts</button>
<?php if ($state==='waiting') actionButton('cancel','Leave queue','link',false,$ticket['id']); ?>
<?php else: actionButton('again','Choose another office'); endif; ?>
</article>
<p class="note"><?= $active?'Updates every 3 seconds. Estimates use a fixed time per person.':'You can start a new check-in.' ?></p>
</div>
<?php endif; ?>
</section>
<?php if (!$partial) pageEnd(); ?>
