<?php
// Database, login, security and page helpers.
declare(strict_types=1);

class AppError extends Exception {}

const ROLES = ['crew' => 'Crew', 'foreman' => '4man', 'boss' => 'Boss', 'developer' => 'Developer'];
const FEATURES = [
    'inquiries' => 'Visitor inquiry form', 'registration' => 'Crew sign-up', 'salary_requests' => 'Salary increase requests',
    'ot_requests' => 'OT requests', 'recheck_requests' => 'Attendance recheck requests', 'advance_requests' => 'Cash advance requests', 'equipment' => 'Equipment requests',
    'messaging' => '4man updates and boss messages', 'photos' => 'Profile photo upload', 'payslips' => 'Weekly salary and payslips',
    'pdf' => 'PDF export', 'foreman_attendance' => '4man can edit attendance', 'news' => 'News on landing page', 'projects' => 'Projects on landing page',
];
const DEFAULTS = [
    'company' => "D' ESQUALADOS", 'hero_title' => 'Built on site. Tracked to the last brick.',
    'hero_text' => 'We build homes, warehouses and public buildings.', 'phone' => '+63 000 000 0000', 'email' => 'hello@example.com', 'address' => 'Your office address',
    'accent' => '#c40f1b', 'night_bg' => '#0b0b0c', 'day_bg' => '#d9dadd', 'std_hours' => '8', 'break_hours' => '1', 'locked' => '0',
    'logo' => '', 'facebook' => '', 'youtube' => '', 'tiktok' => '', 'sections' => '', 'hidden' => '',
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
function save_upload(array $f, int $maxSide, bool $private = false, bool $png = false): string
{
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 3 * 1024 * 1024) throw new AppError('Each picture must be smaller than 3 MB.');
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) throw new AppError('Please upload JPG or PNG pictures.');
    [$w, $hgt] = $info;
    if ($w * $hgt > 16000000) throw new AppError('The picture is too large. Use one under 16 megapixels.');
    $src = $info[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($f['tmp_name']) : @imagecreatefrompng($f['tmp_name']);
    if (!$src) throw new AppError('That picture could not be read.');
    $scale = min(1, $maxSide / max($w, $hgt));
    $dst = imagecreatetruecolor(max(1, (int)($w * $scale)), max(1, (int)($hgt * $scale)));
    if ($png) { imagealphablending($dst, false); imagesavealpha($dst, true); }      // a logo keeps its transparency
    else imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $hgt);
    $name = bin2hex(random_bytes(16)) . ($png ? '.png' : '.jpg');
    $path = upload_dir($private) . "/$name";
    if (!($png ? imagepng($dst, $path) : imagejpeg($dst, $path, 85))) throw new AppError('Could not save the picture. Check the uploads folder.');
    return $name;
}
// Private pictures (inventory, receipts, progress reports) cannot be opened by address; index.php?file= checks who asks.
function upload_dir(bool $private): string
{
    $dir = __DIR__ . '/../uploads' . ($private ? '/private' : '');
    if ($private && !is_file("$dir/.htaccess")) { if (!is_dir($dir)) mkdir($dir, 0755); file_put_contents("$dir/.htaccess", "Require all denied\n"); }
    return $dir;
}
function save_image(string $field, int $maxSide, bool $png = false): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    return save_upload($f, $maxSide, false, $png);
}
function drop_image(string $name): void
{
    if (!preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $name)) return;
    foreach ([false, true] as $private) if (is_file($p = upload_dir($private) . "/$name")) @unlink($p);
}

const PRIVATE_PHOTOS = ['item', 'receipt', 'update'];
const MAX_PHOTOS = 20;
function photos(string $kind, int $ref): array { return rows('SELECT * FROM photos WHERE kind = ? AND ref_id = ? ORDER BY sort, id', [$kind, $ref]); }
function photo_url(array $p): string { return (in_array($p['kind'], PRIVATE_PHOTOS, true) ? 'index.php?file=' : 'uploads/') . $p['name']; }
function uploaded_files(string $field): array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_array($f['name'])) return [];
    $out = [];
    foreach ($f['error'] as $i => $error) if ($error !== UPLOAD_ERR_NO_FILE) $out[] = ['error' => $error, 'size' => $f['size'][$i], 'tmp_name' => $f['tmp_name'][$i]];
    return $out;
}
function add_photos(string $kind, int $ref, string $field = 'photos'): int
{
    $files = uploaded_files($field);
    if (!$files) return 0;
    if (count($files) + (int)val('SELECT COUNT(*) FROM photos WHERE kind = ? AND ref_id = ?', [$kind, $ref]) > MAX_PHOTOS)
        throw new AppError('At most ' . MAX_PHOTOS . ' pictures for one entry.');
    $sort = (int)val('SELECT COALESCE(MAX(sort), 0) FROM photos WHERE kind = ? AND ref_id = ?', [$kind, $ref]);
    $saved = [];
    try {
        foreach ($files as $f) $saved[] = save_upload($f, 1600, in_array($kind, PRIVATE_PHOTOS, true));
    } catch (AppError $e) { foreach ($saved as $name) drop_image($name); throw $e; }
    foreach ($saved as $name) q('INSERT INTO photos (kind, ref_id, name, sort) VALUES (?,?,?,?)', [$kind, $ref, $name, ++$sort]);
    return count($saved);
}
function drop_photos(string $kind, int $ref): void
{
    foreach (photos($kind, $ref) as $p) drop_image($p['name']);
    q('DELETE FROM photos WHERE kind = ? AND ref_id = ?', [$kind, $ref]);
}

// Web addresses typed in a text become links that open in a new tab.
function linkify(string $text): string
{
    $out = '';
    foreach (preg_split('~(\b(?:https?://|www\.)[^\s<>"]+)~iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $i => $part) {
        if ($i % 2 === 0) { $out .= h($part); continue; }
        $tail = '';
        if (preg_match('/[.,;:!?)\]]+$/', $part, $m)) { $tail = $m[0]; $part = substr($part, 0, -strlen($tail)); }
        $out .= '<a href="' . h(web_url($part)) . '" target="_blank" rel="noopener noreferrer">' . h($part) . '</a>' . h($tail);
    }
    return nl2br($out);
}
// Only http and https addresses are ever used as links. Returns '' for anything else.
function web_url(string $v): string
{
    $v = trim($v);
    if ($v === '') return '';
    if (!preg_match('~^[a-z][a-z0-9+.-]*:~i', $v)) $v = "https://$v";
    return preg_match('~^https?://[^\s<>"\']+\.[^\s<>"\']+$~i', $v) ? $v : '';
}
function logo_url(): string { $l = setting('logo'); return preg_match('/^[a-f0-9]{32}\.png$/', $l) ? "uploads/$l" : 'assets/logo.svg'; }

// ---------- buttons the developer can hide, per role ----------
const HIDE_ROLES = ['crew' => 'Crew', 'foreman' => '4man', 'boss' => 'Boss'];
function hidden_map(bool $reload = false): array { return json_decode(setting('hidden', $reload), true) ?: []; }
function is_hidden(string $key): bool
{
    $u = me();
    return $u && $u['role'] !== 'developer' && in_array($key, hidden_map()[$u['role']] ?? [], true);
}
function hidden_css(): string
{
    $u = me();
    if (!$u || $u['role'] === 'developer') return '';
    $sel = [];
    foreach (hidden_map()[$u['role']] ?? [] as $key) if (preg_match('/^[a-z_:]+$/', $key)) $sel[] = "[data-btn=\"$key\"]";
    return $sel ? '<style>' . implode(',', $sel) . '{display:none!important}</style>' : '';
}

// ---------- output ----------
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function redirect(string $query = ''): void { header('Location: index.php' . ($query ? "?$query" : '')); exit; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function form_open(string $action, array $hidden = [], bool $files = false, string $class = 'card'): string
{
    $back = http_build_query(array_filter($_GET, 'is_string'));
    $key = 'act:' . $action . ($action === 'account' ? ':' . ($hidden['do'] ?? '') : '');
    // The attendance sheet stays visible when hidden; only its save button goes.
    $out = '<form method="post" action="index.php" class="' . $class . '"' . ($files ? ' enctype="multipart/form-data"' : '') . ($action === 'sheet' ? '' : ' data-btn="' . h($key) . '"') . '>';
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

function color(string $k): string { return preg_match('/^#[0-9a-f]{6}$/i', setting($k)) ? setting($k) : DEFAULTS[$k]; }
function page_head(string $title, array $css = [], array $js = []): string
{
    $o = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . h($title . ' | ' . setting('company')) . '</title><link rel="icon" href="' . h(logo_url()) . '">';
    foreach (array_merge(['style'], $css) as $f) $o .= '<link rel="stylesheet" href="assets/' . $f . '.css?v=6">';
    $o .= '<style>:root{--red:' . color('accent') . ';--nightbg:' . color('night_bg') . ';--daybg:' . color('day_bg') . '}</style>' . hidden_css();
    foreach (array_merge(['app'], $js) as $f) $o .= '<script src="assets/' . $f . '.js?v=6"></script>';
    return $o . '</head>';
}
// Sun and moon: the day / night switch.
function theme_button(): string
{
    return '<button type="button" id="theme" class="iconbtn" aria-label="Switch day or night mode" title="Day / night mode">'
        . '<svg class="sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4.5"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9 7 7M17 17l2.1 2.1M19.1 4.9 17 7M7 17l-2.1 2.1"/></svg>'
        . '<svg class="moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/></svg></button>';
}
function brand(): string { return '<a class="brand" href="index.php?p=home"><img src="' . h(logo_url()) . '" alt=""><span>' . h(setting('company')) . '</span></a>'; }
function menu_links(): array
{
    $u = me();
    if (!$u) return ['home' => 'Home', 'login' => 'Log in'];
    $links = [];
    if (in_array($u['role'], ['crew', 'foreman'], true)) $links += ['pay' => 'My pay', 'requests' => 'Requests'];
    if ($u['role'] === 'foreman' || is_dev()) $links += ['crew' => 'Crew', 'projects' => 'Projects', 'inventory' => 'Inventory', 'equipment' => 'Equipment'];
    if (has_role('boss')) $links += ['dashboard' => 'Dashboard', 'people' => 'People', 'teams' => 'Teams', 'attendance' => 'Attendance', 'projects' => 'Projects', 'inventory' => 'Inventory',
        'approvals' => 'Approvals', 'payroll' => 'Payroll', 'inquiries' => 'Inquiries', 'website' => 'Edit website', 'logs' => 'History'];
    $links += ['inbox' => 'Messages', 'profile' => 'Profile'];
    if (is_dev()) $links += ['system' => 'System'];
    $links += ['home' => 'View website'];
    return $links;
}

function layout(string $title, string $content, array $css = [], array $js = []): void
{
    $u = me();
    $current = $_GET['p'] ?? ($u ? home_page($u['role']) : 'home');
    if ($current === 'person') $current = 'people';
    echo page_head($title, $css, $js) . '<body class="app"><header class="side">' . '<div class="sidetop">' . brand() . theme_button()
        . '<button type="button" class="iconbtn menubtn" aria-label="Menu" aria-expanded="false" data-menu>&#9776;</button></div><nav>';
    foreach (menu_links() as $p => $label)
        echo '<a href="index.php?p=' . $p . '" data-btn="page:' . $p . '"' . ($current === $p ? ' aria-current="page"' : '') . '>' . h($label) . '</a>';
    if ($u) echo button('Log out', 'logout', [], 'light');
    echo '</nav></header><div class="page"><main class="wrap">';
    if (!empty($_SESSION['dev_id'])) echo '<div class="notice">You are using the system as ' . h($u['name'] ?? '') . '. ' . button('Return to developer', 'stop_impersonate', []) . '</div>';
    if (setting('locked') === '1' && is_dev()) echo '<div class="notice">The system is LOCKED. Only you can use it.</div>';
    echo flashes() . $content . '</main><footer><div class="wrap">' . h(setting('company')) . '</div></footer></div></body></html>';
}
function flashes(): string
{
    $o = '';
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg]) $o .= '<p class="flash ' . h($type) . '" role="status">' . h($msg) . '</p>';
    unset($_SESSION['flash']);
    return $o;
}
