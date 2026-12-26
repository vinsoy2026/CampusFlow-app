# CampusFlow • Smart student service queue

A local PHP 8.2+ and MariaDB teaching project for Visual Studio Code and XAMPP. It uses ordinary PHP, PDO, HTML, CSS and JavaScript. No Composer, Node, Java or separate MySQL server is required.

## First run on Windows

1. Install [XAMPP for Windows](https://www.apachefriends.org/download.html). Start Apache and MySQL in XAMPP Control Panel. The MySQL button runs MariaDB.
2. Extract the archive into `C:\xampp\htdocs`. The file should be `C:\xampp\htdocs\CampusFlow\index.php`. In VS Code, select File > Open Folder and open that CampusFlow folder. On an existing installation, keep your previous project separate.
3. Try [the first exercise](http://localhost/CampusFlow/practice/first.php). Expect 8 minutes. Edit the number of people and refresh to see your own result.
4. In [phpMyAdmin](http://localhost/phpmyadmin/), use the home screen's Import tab. Choose `sql/campusflow.sql`, scroll down and click Import or Go. It creates the **campusflow_demo** database. If this name is already used by another project, change both database names at the top of the SQL file and set the matching name in app/local.php before importing. Reimporting the supplied SQL preserves the demo data.
5. Open [the offices exercise](http://localhost/CampusFlow/practice/offices.php) to check your connection. It should show four offices.
6. Open [Staff](http://localhost/CampusFlow/staff.php) on your own computer. The first visitor creates a local staff password. Use 12–72 ASCII characters and a unique practice password. On later visits use the same password. This demo has one staff account.
7. Open [Student](http://localhost/CampusFlow/) in a second tab and join Registrar. Use a separate browser profile or an Incognito window for a second student. Another ordinary tab in the same browser shares a session. Return to Staff, choose Registrar, call the next ticket, and finish the service. The pages check for updates every three seconds.

### Connection settings

A fresh local XAMPP setup typically accepts root with a blank database password. For a different database account, password or port, create **app/local.php**. Edit the example to match your installation. Omit settings that already work. Keep this file private. The staff password is separate from the database password.

```php
<?php
return [
    'user' => 'your_local_database_user',
    'password' => 'your_local_database_password',
    'port' => 3306,
    'name' => 'campusflow_demo'
];
```

## Build it in stages

Open **BUILD.md** in VS Code and press Ctrl+Shift+V to see a formatted guide. Work through one stage at a time. To check PHP rules in the PowerShell terminal, run the command below.

```powershell
& "C:\xampp\php\php.exe" tests\rules.php
```

## Demo limits

- Localhost only. Keep XAMPP private. Use test data and a practice password. The app has one service counter per office, one local staff login, and anonymous student sessions. Closing or clearing a session can lose access to its ticket. Staff can call and mark abandoned tickets as missed.
- No student names or phone numbers are needed. Tickets stay in the database. Numbers continue across days. Reports use Philippine time. The peak hour counts all joins today, choosing the earliest hour on a tie. Average wait measures join-to-call time for tickets completed today.
- Each office uses a fixed number of minutes per person. This is an estimate, not a prediction based on history. A called student counts as ahead until the staff finishes or marks the ticket as missed.
- On-screen alerts work while the page is open. Optional desktop notifications require browser support and permission. Background tabs may update slowly. No SMS, closed-tab push, cloud hosting or multi-device access is included.
- This is a starter for learning and demonstration. Before a real campus rollout, plan authentication and permissions, supervised staff provisioning, HTTPS, data protection, recovery, accessibility, workload tests and an approved notification provider. Do not expose a development XAMPP installation to the internet.

## References

[Windows XAMPP FAQ](https://www.apachefriends.org/faq_windows.html) · [VS Code PHP setup](https://code.visualstudio.com/docs/languages/php) · [phpMyAdmin import guide](https://docs.phpmyadmin.net/en/latest/import_export.html) · [Desktop notifications](https://developer.mozilla.org/en-US/docs/Web/API/Notifications_API/Using_the_Notifications_API)
