# Build CampusFlow from an empty folder

Keep the supplied CampusFlow folder as a reference. This walkthrough builds a second copy in **C:\xampp\htdocs\FlowLab**. Keep only one copy running in your browser while testing. Both copies use the same database and PHP session by default. For an independent practice database, see README.md.

In VS Code, open the new FlowLab folder. Create five folders named **app**, **assets**, **practice**, **sql**, and **tests**. Copy the reference .htaccess files to the same locations in FlowLab, including the root file. Also copy .gitignore. Use the VS Code Explorer to see files whose names begin with a dot.

Each stage below has a stopping point. Type the short examples. For longer files, use the named reference file beside your editor and read each method before adding it. When a section shows only an excerpt, use the full file for the running app.

## 1. Get one PHP result

Create practice/first.php. Predict the answer before opening the browser.

**practice/first.php**

```php
<?php
// Change these two inputs, save and refresh in your browser.
$ahead = 2;
$minutesEach = 4;
$wait = $ahead * $minutesEach;
echo "Estimated wait: $wait minutes";
```

Save with Ctrl+S and visit [the practice page](http://localhost/FlowLab/practice/first.php). Change 2 to 3 and refresh. The new result should be 12 minutes.

## 2. Create the database

Create sql/campusflow.sql. Offices store service settings, tickets store individual visits, and staff stores one password hash. An office can have many tickets. The unique office and number pair prevents duplicate numbers within one line.

**sql/campusflow.sql**

```sql
-- In phpMyAdmin, import this file from the Home screen.
-- Use a new database name if campusflow_demo already belongs to another project.
CREATE DATABASE IF NOT EXISTS campusflow_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campusflow_demo;

CREATE TABLE IF NOT EXISTS offices (
    id INT UNSIGNED PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    prefix CHAR(1) NOT NULL UNIQUE,
    minutes_each SMALLINT UNSIGNED NOT NULL,
    paused TINYINT(1) NOT NULL DEFAULT 0,
    last_number INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

INSERT IGNORE INTO offices (id,name,prefix,minutes_each) VALUES
    (1, 'Registrar', 'R', 4), (2, 'Cashier', 'C', 3),
    (3, 'Clinic', 'H', 8), (4, 'Document requests', 'D', 5);

CREATE TABLE IF NOT EXISTS tickets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    office_id INT UNSIGNED NOT NULL,
    number INT UNSIGNED NOT NULL,
    state ENUM('waiting','called','done','cancelled','missed') NOT NULL DEFAULT 'waiting',
    joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    called_at DATETIME NULL,
    ended_at DATETIME NULL,
    UNIQUE KEY office_number (office_id, number),
    KEY line_order (office_id, state, number),
    FOREIGN KEY (office_id) REFERENCES offices(id)
) ENGINE=InnoDB;

-- One local staff account for the teaching demo.
CREATE TABLE IF NOT EXISTS staff (
    id TINYINT UNSIGNED PRIMARY KEY,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
```

Use the Import tab on [phpMyAdmin Home](http://localhost/phpmyadmin/) to run the file once. Select campusflow_demo and check the offices table. You should see four records.

## 3. Connect to MariaDB

Create app/database.php. The function returns one PDO object. Read the local settings instructions in README.md if your login or port differs.

**app/database.php**

```php
<?php
// Defaults for a fresh, local XAMPP installation. Keep overrides out of Git.
function database(): PDO {
    $settings = [
        'host' => '127.0.0.1', 'port' => 3306, 'name' => 'campusflow_demo',
        'user' => 'root', 'password' => ''
    ];
    if (is_file(__DIR__.'/local.php')) {
        $settings = array_replace($settings, require __DIR__.'/local.php');
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $settings['host'], $settings['port'], $settings['name']);
    $db = new PDO($dsn, $settings['user'], $settings['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    $db->exec("SET time_zone = '+08:00'");
    return $db;
}
```

Create a small page that reads the offices. The SELECT statement requests two columns. The foreach loop displays a row for each office.

**practice/offices.php**

```php
<?php
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)) exit;
require __DIR__.'/../app/database.php';
try {
    $db = database();
    $rows = $db->query('SELECT name, minutes_each FROM offices ORDER BY id');
    foreach ($rows as $office) {
        echo htmlspecialchars($office['name']).' : '.(int)$office['minutes_each'].' min<br>';
    }
} catch (PDOException $error) {
    echo 'Check the database import and local connection settings.';
}
```

Open [the office list](http://localhost/FlowLab/practice/offices.php). Check that Registrar shows 4 minutes. Stop here if the query fails.

## 4. Write the first class and test it

Create app/QueueRules.php. Give each method one job. The label formats the number. The minutes method calculates the estimate. The soon method decides whether to show a nearby-turn reminder.

**app/QueueRules.php**

```php
<?php
final class QueueRules
{
    public static function label(string $prefix, int $number): string
    {
        return sprintf('%s-%03d', $prefix, $number);
    }

    public static function minutes(int $ahead, int $perPerson): int
    {
        return $ahead * $perPerson;
    }

    public static function soon(int $ahead): bool
    {
        return $ahead <= 1;
    }
}
```

Copy tests/rules.php into your tests folder. In the VS Code PowerShell terminal, run the following.

```powershell
& "C:\xampp\php\php.exe" tests\rules.php
```

Expect 7/7 passed. Change the alert threshold from 1 to 2, rerun, and identify the failed test. Restore the original threshold and check again.

## 5. Implement the queue service

Open the reference app/QueueService.php and create the same file in your project. Begin with the class declaration, constructor and run method. Add the remaining methods in file order inside the class. Use the check below once the file is complete.

- **run** takes SQL plus values and executes a prepared statement.
- **offices** counts unfinished tickets per service. **ticket** gets one student's position. A called ticket counts as ahead until it leaves the counter.
- **change** locks one office while a transaction is in progress. This keeps two check-ins from using the same counter value.
- **join** reads the last number, increments it, then saves the ticket. The returned database ID identifies the row. Its displayed number belongs to the selected office.
- **cancel** changes only a ticket that is still waiting.
- **staffAction** implements pause, resume, call, finish and missed. The smallest waiting number goes first. Checking the expected ID prevents a stale button from serving a different student.
- **board** prepares the waiting list, current number and today's statistics.

Study this excerpt in the full class. It is the critical section that issues a number.

**app/QueueService.php**

```php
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
```

```powershell
& "C:\xampp\php\php.exe" -l app\QueueService.php
```

Expect "No syntax errors detected". This checks the syntax. The browser test below checks the behavior.

## 6. Connect the student and staff pages

Add the following complete files from the reference copy, in order. Each line explains what to look for before continuing.

1. **app/bootstrap.php** starts a local session, checks the form token, opens the database and creates QueueService.
2. **app/layout.php** supplies the navigation, hidden tokens and shared buttons. Add **assets/style.css** for the mobile layout.
3. **index.php** reads the active ticket from the session. Study the form handler below. Then add the rendering block below it from the reference. Use [the student page](http://localhost/FlowLab/) to get one ticket.

**index.php**

```php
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
```

4. **staff.php** creates a hashed password on the first visit, verifies later logins and passes the selected office and action to QueueService. Open [Staff](http://localhost/FlowLab/staff.php) in another tab. Click Call next and manually refresh the student page. Look for the message that it is your turn.
5. **assets/live.js** makes refresh automatic. It requests the changing section every 3 seconds and uses the optional Notifications API after permission. Refresh both pages once after adding the script.

## 7. Demonstrate, change and explain

1. Use two browser profiles to join the same office. Explain why two ordinary tabs show the same ticket.
2. Pause the line. Verify that check-in stops. Resume, call and finish the first ticket. The second student should move from one person ahead to zero.
3. Look at today's report. Compare a completed ticket to a missed ticket. Only the completed one increases the served count.
4. In phpMyAdmin, use the Browse tab on offices, edit the Registrar minutes_each to 5, and save. Check that two ahead now gives 10 minutes. Restore 4.
5. Explain which PHP method calculates the estimate and which SQL query determines the position. Record your own test results and screenshots.

## 8. Prepare your repository

Use a new private repository if your course requires one. Keep passwords, app/local.php, exported database rows and personal information out of Git. Write your own explanation of design choices and disclose assistance according to your course rules. Copy README.md only after adapting its folder name and setup instructions to your actual project.
