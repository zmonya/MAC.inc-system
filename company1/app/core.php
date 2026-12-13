<?php
// Database, login, security and page helpers.
declare(strict_types=1);

class AppError extends Exception {}

const ROLES = ['crew' => 'Crew', 'foreman' => '4man', 'boss' => 'Boss', 'developer' => 'Developer'];
const FEATURES = [
    'inquiries' => 'Visitor inquiry form', 'registration' => 'Crew sign-up', 'salary_requests' => 'Salary increase requests',
    'ot_requests' => 'OT requests', 'recheck_requests' => 'Attendance recheck requests', 'equipment' => 'Equipment requests',
    'messaging' => '4man updates and boss messages', 'photos' => 'Profile photo upload', 'payslips' => 'Weekly salary and payslips',
    'pdf' => 'PDF export', 'foreman_attendance' => '4man can edit attendance', 'news' => 'News on landing page', 'projects' => 'Projects on landing page',
];
const DEFAULTS = [
    'company' => "D' ESQUALADOS", 'hero_title' => 'Built on site. Tracked to the last brick.',
    'hero_text' => 'We build homes, warehouses and public buildings.', 'phone' => '+63 000 000 0000', 'email' => 'hello@example.com', 'address' => 'Your office address',
    'accent' => '#c40f1b', 'night_bg' => '#0b0b0c', 'day_bg' => '#d9dadd', 'std_hours' => '8', 'break_hours' => '1', 'locked' => '0',
];

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money($v): string { return '₱' . number_format((float)$v, 2); }
function now(): string { return date('Y-m-d H:i:s'); }
function today(): string { return date('Y-m-d'); }

function config(): array
{
    static $c;
    return $c ??= require __DIR__ . '/../config.php';
}
function pdo_connect(array $c): PDO
{
    return new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
function db(): PDO { static $d; return $d ??= pdo_connect(config()); }
function q(string $sql, array $args = []): PDOStatement { $s = db()->prepare($sql); $s->execute($args); return $s; }
function rows(string $sql, array $args = []): array { return q($sql, $args)->fetchAll(); }
function row(string $sql, array $args = []): ?array { return q($sql, $args)->fetch() ?: null; }
function val(string $sql, array $args = []) { $r = q($sql, $args)->fetch(PDO::FETCH_NUM); return $r ? $r[0] : null; }

function setting(string $k, bool $reload = false): string
{
    static $all;
    if ($all === null || $reload) $all = array_column(rows('SELECT k, v FROM settings'), 'v', 'k');
    return (string)($all[$k] ?? DEFAULTS[$k] ?? '');
}
function set_setting(string $k, string $v): void
{
    q('REPLACE INTO settings (k, v) VALUES (?, ?)', [$k, $v]);
    setting($k, true);
}
function feature(string $f): bool { return is_dev() || setting("f_$f") !== '0'; }
function need_feature(string $f): void { if (!feature($f)) throw new AppError('This function is turned off.'); }

// ---------- people and permissions ----------
function me(bool $reload = false): ?array
{
    static $u = false;
    if ($u === false || $reload) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = row('SELECT * FROM users WHERE id = ? AND status = ?', [$_SESSION['uid'], 'active']);
            // Changing a password signs that account out everywhere else.
            if ($u && ($_SESSION['stamp'] ?? '') !== substr(hash('sha256', $u['pass']), 0, 16)) $u = null;
            if (!$u) unset($_SESSION['uid'], $_SESSION['dev_id']);
        }
    }
    return $u;
}
function sign_in(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['stamp'] = substr(hash('sha256', $u['pass']), 0, 16);
}
function is_dev(): bool { return (me()['role'] ?? '') === 'developer'; }
// The developer passes every role check.
function has_role(string ...$roles): bool { $u = me(); return $u && ($u['role'] === 'developer' || in_array($u['role'], $roles, true)); }
function need_role(string ...$roles): void
{
    if (!me()) { flash('Please log in.'); redirect('p=login'); }
    if (!has_role(...$roles)) throw new AppError('You do not have permission to do that.');
}
function person(int $id): array
{
    $u = row('SELECT * FROM users WHERE id = ?', [$id]);
    if (!$u || ($u['role'] === 'developer' && !is_dev())) throw new AppError('Person not found.');
    return $u;
}
// Boss manages crew and 4man. Only the developer manages boss and developer accounts.
function manageable(int $id): array
{
    $u = person($id);
    if (!is_dev() && !in_array($u['role'], ['crew', 'foreman'], true)) throw new AppError('Only the developer can change that account.');
    return $u;
}
function staff(string $extra = "status = 'active'"): array
{
    return rows("SELECT * FROM users WHERE role IN ('crew','foreman') AND $extra ORDER BY name");
}
function team_crew_ids(int $foremanId): array
{
    return array_map('intval', array_column(rows(
        "SELECT DISTINCT u.id FROM team_members a JOIN team_members b ON a.team_id = b.team_id JOIN users u ON u.id = b.user_id
         WHERE a.user_id = ? AND u.role = 'crew' AND u.status = 'active'", [$foremanId]), 'id'));
}
function team_member_ids(int $teamId): array
{
    return array_map('intval', array_column(rows('SELECT user_id FROM team_members WHERE team_id = ?', [$teamId]), 'user_id'));
}
function name_of($id): string
{
    static $names;
    $names ??= array_column(rows('SELECT id, name FROM users'), 'name', 'id');
    return (string)($names[$id] ?? 'Unknown');
}
function log_action(string $action, string $detail = ''): void
{
    $who = me()['name'] ?? 'visitor';
    if (!empty($_SESSION['dev_id'])) $detail .= ' [by developer]';
    q('INSERT INTO logs (user_id, action, detail, created_at) VALUES (?,?,?,?)', [me()['id'] ?? 0, $action, mb_substr(trim("$who $detail"), 0, 300), now()]);
}

// ---------- encryption for government numbers ----------
function seal(string $plain): string
{
    if ($plain === '') return '';
    $iv = random_bytes(12);
    $enc = openssl_encrypt($plain, 'aes-256-gcm', hex2bin(config()['key']), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $enc);
}
function open_seal(string $stored): string
{
    if ($stored === '') return '';
    $raw = base64_decode($stored);
    $out = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', hex2bin(config()['key']), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $out === false ? '(cannot read: wrong key)' : $out;
}

// ---------- input ----------
function in_text(string $k, int $max = 200, bool $required = true): string
{
    $v = $_POST[$k] ?? '';
    $v = trim(is_string($v) ? $v : '');
    if ($required && $v === '') throw new AppError('Please fill in all required fields (' . str_replace('_', ' ', $k) . ').');
    if (mb_strlen($v) > $max) throw new AppError(ucfirst(str_replace('_', ' ', $k)) . " is too long (maximum $max characters).");
    return $v;
}
function in_num(string $k, float $min, float $max): float
{
    $v = in_text($k, 20);
    if (!is_numeric($v) || $v < $min || $v > $max) throw new AppError(ucfirst(str_replace('_', ' ', $k)) . " must be a number from $min to $max.");
    return round((float)$v, 2);
}
function in_int(string $k): int { return (int)in_text($k, 12); }
function valid_date(string $v): bool { $d = DateTime::createFromFormat('!Y-m-d', $v); return $d && $d->format('Y-m-d') === $v && $v >= '2000-01-01' && $v <= '2100-12-31'; }
function in_date(string $k, bool $required = true): ?string
{
    $v = in_text($k, 10, $required);
    if ($v === '') return null;
    if (!valid_date($v)) throw new AppError('Please choose a valid date.');
    return $v;
}
function in_time(string $k): ?string
{
    $v = in_text($k, 8, false);
    if ($v === '') return null;
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $v)) throw new AppError('Please enter a valid time.');
    return substr($v, 0, 5);
}
function throttle(string $what, int $max, int $seconds = 600): void
{
    $key = substr($what . ':' . ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 100);
    q('DELETE FROM throttle WHERE at < ?', [time() - 3600]);
    if ((int)val('SELECT COUNT(*) FROM throttle WHERE k = ? AND at > ?', [$key, time() - $seconds]) >= $max)
        throw new AppError('Too many attempts. Please wait 10 minutes.');
    q('INSERT INTO throttle (k, at) VALUES (?, ?)', [$key, time()]);
}
// Images are re-drawn with GD so that hidden code in an upload is removed.
function save_image(string $field, int $maxSide): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 3 * 1024 * 1024) throw new AppError('The picture must be smaller than 3 MB.');
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) throw new AppError('Please upload a JPG or PNG picture.');
    [$w, $hgt] = $info;
    if ($w * $hgt > 16000000) throw new AppError('The picture is too large. Use one under 16 megapixels.');
    $src = $info[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($f['tmp_name']) : @imagecreatefrompng($f['tmp_name']);
    if (!$src) throw new AppError('That picture could not be read.');
    $scale = min(1, $maxSide / max($w, $hgt));
    $dst = imagecreatetruecolor(max(1, (int)($w * $scale)), max(1, (int)($hgt * $scale)));
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $hgt);
    $name = bin2hex(random_bytes(16)) . '.jpg';
    if (!imagejpeg($dst, __DIR__ . "/../uploads/$name", 85)) throw new AppError('Could not save the picture. Check the uploads folder.');
    return $name;
}
function drop_image(string $name): void { if (preg_match('/^[a-f0-9]{32}\.jpg$/', $name)) @unlink(__DIR__ . "/../uploads/$name"); }

// ---------- output ----------
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function redirect(string $query = ''): void { header('Location: index.php' . ($query ? "?$query" : '')); exit; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function form_open(string $action, array $hidden = [], bool $files = false, string $class = 'card'): string
{
    $back = http_build_query(array_filter($_GET, 'is_string'));
    $out = '<form method="post" action="index.php" class="' . $class . '"' . ($files ? ' enctype="multipart/form-data"' : '') . '>';
    foreach (['csrf' => csrf(), 'action' => $action, 'back' => $back] + $hidden as $k => $v) $out .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    return $out;
}
function field(string $label, string $name, $value = '', string $type = 'text', string $attr = 'required'): string
{
    if ($type === 'textarea') return "<label>" . h($label) . "<textarea name=\"$name\" rows=\"4\" $attr>" . h($value) . "</textarea></label>";
    return "<label>" . h($label) . "<input type=\"$type\" name=\"$name\" value=\"" . h($value) . "\" $attr></label>";
}
function select(string $label, string $name, array $options, $selected = '', string $attr = ''): string
{
    $out = '<label>' . h($label) . "<select name=\"$name\" $attr>";
    foreach ($options as $k => $v) $out .= '<option value="' . h($k) . '"' . ((string)$k === (string)$selected ? ' selected' : '') . '>' . h($v) . '</option>';
    return $out . '</select></label>';
}
// A small form holding one button, for row actions.
function button(string $label, string $action, array $hidden, string $class = '', string $confirm = ''): string
{
    return form_open($action, $hidden, false, 'inline') . '<button class="' . $class . '"' . ($confirm ? ' data-confirm="' . h($confirm) . '"' : '') . '>' . h($label) . '</button></form>';
}
// Cells are HTML. Escape data with h() before passing it in.
function table(array $head, array $body, string $empty = 'Nothing here yet.'): string
{
    if (!$body) return '<p class="muted">' . h($empty) . '</p>';
    $out = '<div class="card scroll"><table><thead><tr>';
    foreach ($head as $c) $out .= '<th>' . h($c) . '</th>';
    $out .= '</tr></thead><tbody>';
    foreach ($body as $r) {
        $out .= '<tr>';
        foreach (array_values($r) as $i => $c) $out .= '<td data-label="' . h($head[$i] ?? '') . '">' . $c . '</td>';
        $out .= '</tr>';
    }
    return $out . '</tbody></table></div>';
}
function badge(string $status): string { return '<span class="badge ' . h($status) . '">' . h(ucfirst($status)) . '</span>'; }
function avatar(array $u): string
{
    return $u['photo'] ? '<img class="avatar" src="uploads/' . h($u['photo']) . '" alt="">' : '<span class="avatar">' . h(mb_strtoupper(mb_substr($u['name'], 0, 1))) . '</span>';
}

function layout(string $title, string $content): void
{
    $u = me();
    $links = [];
    if (!$u) $links = ['home' => 'Home', 'login' => 'Log in'];
    else {
        if (in_array($u['role'], ['crew', 'foreman'], true)) $links += ['pay' => 'My pay', 'requests' => 'Requests'];
        if ($u['role'] === 'foreman') $links += ['crew' => 'Crew', 'equipment' => 'Equipment'];
        if ($u['role'] === 'developer') $links += ['crew' => 'Crew', 'equipment' => 'Equipment'];
        if (has_role('boss')) $links += ['dashboard' => 'Dashboard', 'people' => 'People', 'teams' => 'Teams', 'attendance' => 'Attendance', 'approvals' => 'Approvals', 'payroll' => 'Payroll', 'inquiries' => 'Inquiries', 'website' => 'Website', 'logs' => 'History'];
        $links += ['inbox' => 'Messages', 'profile' => 'Profile'];
        if (is_dev()) $links += ['system' => 'System'];
    }
    $color = fn($k) => preg_match('/^#[0-9a-f]{6}$/i', setting($k)) ? setting($k) : DEFAULTS[$k];
    $current = $_GET['p'] ?? '';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . h($title . ' | ' . setting('company')) . '</title><link rel="stylesheet" href="assets/style.css">';
    echo '<style>:root{--red:' . $color('accent') . ';--nightbg:' . $color('night_bg') . ';--daybg:' . $color('day_bg') . '}</style>';
    echo '<script src="assets/app.js"></script></head><body><header><div class="wrap">';
    echo '<a class="brand" href="index.php">' . h(setting('company')) . '</a><nav>';
    foreach ($links as $p => $label) echo '<a href="index.php?p=' . $p . '"' . ($current === $p ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    if ($u) echo button('Log out', 'logout', [], 'light');
    echo '<button type="button" id="theme" class="light">Day mode</button></nav></div></header><main class="wrap">';
    if (!empty($_SESSION['dev_id'])) echo '<div class="notice">You are using the system as ' . h($u['name'] ?? '') . '. ' . button('Return to developer', 'stop_impersonate', []) . '</div>';
    if (setting('locked') === '1' && is_dev()) echo '<div class="notice">The system is LOCKED. Only you can use it.</div>';
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg]) echo '<p class="flash ' . h($type) . '" role="status">' . h($msg) . '</p>';
    unset($_SESSION['flash']);
    echo $content . '</main><footer><div class="wrap">' . h(setting('company')) . '</div></footer></body></html>';
}
