<?php
// One-time setup. It refuses to run once config.php exists. Delete this file afterwards.
declare(strict_types=1);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Manila');
if (is_file(__DIR__ . '/config.php')) { http_response_code(403); exit('Already installed. Delete install.php. <a href="index.php">Open the website</a>'); }
require __DIR__ . '/app/core.php';
require __DIR__ . '/app/schema.php';

$problems = [];
foreach (['pdo_mysql', 'openssl', 'mbstring', 'gd'] as $ext) if (!extension_loaded($ext)) $problems[] = "PHP extension '$ext' is missing.";
if (PHP_VERSION_ID < 80000) $problems[] = 'PHP 8.0 or newer is needed.';
if (!is_writable(__DIR__)) $problems[] = 'The website folder is not writable.';

$v = fn(string $k) => trim(is_string($_POST[$k] ?? null) ? $_POST[$k] : '');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$problems) {
    try {
        $accounts = [];
        foreach (['developer' => 'dev', 'boss' => 'boss'] as $role => $p) {
            $user = strtolower($v("{$p}_user"));
            $pass = (string)($_POST["{$p}_pass"] ?? '');
            if (!preg_match('/^[a-z0-9_.-]{3,30}$/', $user)) throw new AppError("The $role username needs 3 to 30 letters or numbers.");
            if (strlen($pass) < 8 || strlen($pass) > 72) throw new AppError("The $role password needs 8 to 72 characters.");
            $accounts[$role] = [$user, password_hash($pass, PASSWORD_DEFAULT)];
        }
        if ($accounts['developer'][0] === $accounts['boss'][0]) throw new AppError('The two usernames must be different.');
        $config = ['db_host' => $v('db_host'), 'db_name' => $v('db_name'), 'db_user' => $v('db_user'), 'db_pass' => (string)($_POST['db_pass'] ?? ''), 'key' => bin2hex(random_bytes(32))];
        $db = pdo_connect($config);
        foreach (schema() as $sql) $db->exec($sql);
        if ((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0)
            throw new AppError('This database already has accounts. Restore your old config.php, or use an empty database.');
        $db->beginTransaction();
        $add = $db->prepare('INSERT INTO users (username, pass, role, status, name, created_at) VALUES (?,?,?,?,?,?)');
        foreach ($accounts as $role => [$user, $hash]) $add->execute([$user, $hash, $role, 'active', ucfirst($role), date('Y-m-d H:i:s')]);
        if (file_put_contents(__DIR__ . '/config.php', "<?php\n// Keep a private backup of this file. The key unlocks the government numbers.\nreturn " . var_export($config, true) . ";\n", LOCK_EX) === false)
            throw new AppError('Could not write config.php.');
        $db->commit();
        exit('<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font-family:sans-serif;padding:30px"><h1>Installed</h1><p><b>Now delete install.php</b> and download a backup copy of config.php.</p><p><a href="index.php?p=login">Go to log in</a></p>');
    } catch (AppError $e) { $error = $e->getMessage(); }
    catch (PDOException $e) { $error = 'Database error: ' . $e->getMessage(); }
}
$in = fn($label, $name, $type = 'text', $value = '') => '<label>' . $label . '<input type="' . $type . '" name="' . $name . '" value="' . h($value) . '"' . ($name === 'db_pass' ? '' : ' required') . '></label>';
echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup</title><link rel="stylesheet" href="assets/style.css"><body><main class="wrap"><h1>Setup</h1>';
foreach (array_merge($problems, $error ? [$error] : []) as $p) echo '<p class="flash bad">' . h($p) . '</p>';
echo '<div class="grid"><form method="post" class="card"><h3>Database (from your hosting control panel)</h3>'
    . $in('MySQL host name', 'db_host', 'text', $v('db_host')) . $in('Database name', 'db_name', 'text', $v('db_name')) . $in('Database username', 'db_user', 'text', $v('db_user')) . $in('Database password', 'db_pass', 'password')
    . '<h3>Developer account</h3>' . $in('Username', 'dev_user', 'text', $v('dev_user')) . $in('Password (8+ characters)', 'dev_pass', 'password')
    . '<h3>Boss account</h3>' . $in('Username', 'boss_user', 'text', $v('boss_user')) . $in('Password (8+ characters)', 'boss_pass', 'password')
    . '<button>Install</button></form></div></main>';
