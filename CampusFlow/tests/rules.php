<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../app/QueueRules.php';

$checks = [
    'Ticket label' => QueueRules::label('R', 7) === 'R-007',
    'Large ticket' => QueueRules::label('C', 1000) === 'C-1000',
    'Two people ahead' => QueueRules::minutes(2, 4) === 8,
    'No people ahead' => QueueRules::minutes(0, 5) === 0,
    'Zero ahead triggers alert' => QueueRules::soon(0),
    'One ahead triggers alert' => QueueRules::soon(1),
    'Two ahead stays quiet' => !QueueRules::soon(2)
];
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS  ' : 'FAIL  ').$label.PHP_EOL;
}
$passes = count(array_filter($checks));
echo $passes.'/'.count($checks).' passed'.PHP_EOL;
exit($passes === count($checks) ? 0 : 1);
