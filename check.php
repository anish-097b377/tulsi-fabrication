<?php
/**
 * One-time diagnostic for local XAMPP setup. Open /check.php in the browser,
 * read the report, then DELETE this file. It writes nothing and changes
 * nothing - it only reads.
 */
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');

$rows = [];
$fail = function (string $label, string $detail) use (&$rows) {
    $rows[] = [$label, 'FAIL', $detail];
};
$ok = function (string $label, string $detail) use (&$rows) {
    $rows[] = [$label, 'OK', $detail];
};

// 1. Where are the files actually located?
$ok('Project folder on disk', __DIR__);

// 2. PHP version
$ok('PHP version', PHP_VERSION);

// 3. Required PHP extensions
foreach (['pdo_mysql', 'mbstring', 'fileinfo'] as $ext) {
    extension_loaded($ext) ? $ok("Extension $ext", 'loaded') : $fail("Extension $ext", 'MISSING - enable it in php.ini');
}

// 4. Config file present and readable?
if (!is_file(__DIR__ . '/config/config.php')) {
    $fail('config/config.php', 'file not found in this folder');
} else {
    require_once __DIR__ . '/config/config.php';
    $ok('config/config.php', 'loaded');
    $ok('Configured DB name', DB_NAME);
    $ok('Configured DB user', DB_USER);

    // 5. Can PHP reach MySQL with these credentials?
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $ok('MySQL connection', "connected as " . DB_USER);

        // 6. Which databases exist, and which one has our tables?
        $databases = $pdo->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN);
        $expected = ['users','products','product_images','categories','services','projects','project_images',
                     'pages','settings','contact_messages','leads','lead_notes','lead_activity'];
        $found = null;
        foreach ($databases as $dbname) {
            if (in_array($dbname, ['information_schema', 'mysql', 'performance_schema', 'phpmyadmin', 'sys'])) continue;
            $tables = $pdo->query("SHOW TABLES FROM `" . str_replace('`', '', $dbname) . "`")->fetchAll(PDO::FETCH_COLUMN);
            $missing = array_diff($expected, $tables);
            $rows[] = ['Database `' . $dbname . '`', count($missing) === 0 ? 'OK' : 'WARN',
                        count($tables) . ' tables' . (count($missing) ? '; missing: ' . implode(', ', $missing) : ' - all 13 present')];
            if (count($missing) === 0) $found = $dbname;
        }

        // 7. Does the configured DB match the imported one?
        if ($found !== null) {
            $found === DB_NAME
                ? $ok('DB name match', "`$found` has all 13 tables and matches config.php")
                : $fail('DB name match', "tables live in `$found` but config.php says `" . DB_NAME . "` - edit DB_NAME in config/config.php to '$found'");
        } else {
            $fail('Imported tables', 'no database contains the 13 required tables - import database-xampp.sql');
        }
    } catch (PDOException $e) {
        $fail('MySQL connection', 'failed: ' . $e->getMessage() . ' - is MySQL running in XAMPP? Are DB_USER/DB_PASS correct?');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Setup check</title>
<style>body{font-family:sans-serif;background:#faf9f6;padding:30px}table{border-collapse:collapse;width:100%;max-width:900px;background:#fff}
td,th{border:1px solid #ddd;padding:10px 14px;text-align:left;vertical-align:top}
th{background:#f2f0ea}.OK{color:#0e7a4b;font-weight:700}.FAIL{color:#b4231a;font-weight:700}.WARN{color:#b07d10;font-weight:700}</style>
</head>
<body>
<h1>Tulsi Fabrication - setup check</h1>
<table>
<tr><th>Check</th><th>Status</th><th>Detail</th></tr>
<?php foreach ($rows as [$label, $status, $detail]): ?>
<tr><td><?= htmlspecialchars($label) ?></td><td class="<?= $status ?>"><?= $status ?></td><td><?= htmlspecialchars($detail) ?></td></tr>
<?php endforeach; ?>
</table>
<p><strong>Delete this check.php file after the site works.</strong></p>
</body>
</html>
