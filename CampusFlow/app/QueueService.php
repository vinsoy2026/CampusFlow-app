<?php
require_once __DIR__.'/QueueRules.php';

final class QueueService
{
    public function __construct(private PDO $db) {}

    private function run(string $sql, array $values = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($values);
        return $statement;
    }

    public function offices(): array
    {
        return $this->run("SELECT o.*, (SELECT COUNT(*) FROM tickets
            WHERE office_id=o.id AND state IN ('waiting','called')) AS ahead
            FROM offices o ORDER BY o.id")->fetchAll();
    }

    public function ticket(int $id): ?array
    {
        return $this->run("SELECT t.*, o.name, o.prefix, o.paused, o.minutes_each,
            (SELECT COUNT(*) FROM tickets a WHERE a.office_id=t.office_id
                AND a.number<t.number AND a.state IN ('waiting','called')) AS ahead,
            (SELECT MAX(number) FROM tickets b WHERE b.office_id=t.office_id
                AND b.state='called') AS serving
            FROM tickets t JOIN offices o ON o.id=t.office_id WHERE t.id=?", [$id])->fetch() ?: null;
    }

    // Every change to the same office first takes the same database lock.
    private function change(int $id, callable $operation): mixed
    {
        $this->db->beginTransaction();
        try {
            $office = $this->run('SELECT * FROM offices WHERE id=? FOR UPDATE', [$id])->fetch();
            if (!$office) throw new DomainException('Choose a valid office.');
            $result = $operation($office);
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function join(int $id): int
    {
        return $this->change($id, function ($office) use ($id) {
            if ($office['paused']) throw new DomainException('Check-in is paused. Try again later.');
            $next = $office['last_number'] + 1;
            $this->run('UPDATE offices SET last_number=? WHERE id=?', [$next, $id]);
            $this->run('INSERT INTO tickets (office_id,number) VALUES (?,?)', [$id, $next]);
            return (int)$this->db->lastInsertId();
        });
    }

    public function cancel(int $id, int $ticketId): void
    {
        $this->change($id, function () use ($id, $ticketId) {
            $rows = $this->run("UPDATE tickets SET state='cancelled', ended_at=NOW()
                WHERE id=? AND office_id=? AND state='waiting'", [$ticketId, $id])->rowCount();
            if (!$rows) throw new DomainException('Only a waiting ticket can be cancelled.');
        });
    }

    public function staffAction(int $id, string $action, int $expected): void
    {
        $this->change($id, function ($office) use ($id, $action, $expected) {
            if (in_array($action, ['pause','resume'], true)) {
                $this->run('UPDATE offices SET paused=? WHERE id=?', [(int)($action==='pause'), $id]);
                return;
            }
            $current = $this->run("SELECT id FROM tickets WHERE office_id=? AND state='called'",
                [$id])->fetchColumn();
            if ($action === 'call') {
                if ($office['paused']) throw new DomainException('Resume the queue first.');
                if ($current) throw new DomainException('Finish the current ticket first.');
                $first = $this->run("SELECT id FROM tickets WHERE office_id=? AND state='waiting'
                    ORDER BY number LIMIT 1", [$id])->fetchColumn();
                if (!$first) throw new DomainException('Nobody is waiting.');
                if ((int)$first !== $expected) throw new DomainException('The line changed. Check the next ticket.');
                $this->run("UPDATE tickets SET state='called', called_at=NOW() WHERE id=?", [$first]);
                return;
            }
            if (!in_array($action, ['finish','missed'], true)) throw new DomainException('Unknown action.');
            if (!$current || (int)$current !== $expected) throw new DomainException('The counter changed. Check the ticket.');
            $state = $action === 'finish' ? 'done' : 'missed';
            $this->run('UPDATE tickets SET state=?, ended_at=NOW() WHERE id=?', [$state, $current]);
        });
    }

    public function board(int $id): array
    {
        $office = $this->run('SELECT * FROM offices WHERE id=?', [$id])->fetch();
        if (!$office) throw new DomainException('Invalid office.');
        $waiting = $this->run("SELECT id,number FROM tickets WHERE office_id=? AND state='waiting'
            ORDER BY number", [$id])->fetchAll();
        $current = $this->run("SELECT id,number FROM tickets WHERE office_id=? AND state='called'",
            [$id])->fetch();
        $stats = $this->run("SELECT COUNT(*) AS served,
            ROUND(AVG(TIMESTAMPDIFF(SECOND,joined_at,called_at))) AS seconds_waited
            FROM tickets WHERE office_id=? AND state='done' AND ended_at>=CURDATE()", [$id])->fetch();
        $peak = $this->run("SELECT HOUR(joined_at) AS hr FROM tickets
            WHERE office_id=? AND joined_at>=CURDATE() GROUP BY hr ORDER BY COUNT(*) DESC, hr LIMIT 1",
            [$id])->fetchColumn();
        return compact('office', 'waiting', 'current', 'stats', 'peak');
    }
}
