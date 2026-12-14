<?php
declare(strict_types=1);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/app/error.log');
date_default_timezone_set('Asia/Manila');

if (!is_file(__DIR__ . '/config.php')) { header('Location: install.php'); exit; }
foreach (['core', 'payroll', 'pdf', 'actions', 'sheet', 'pages', 'pages_boss', 'site', 'inventory'] as $f) require __DIR__ . "/app/$f.php";

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_name('company');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https, 'path' => '/']);
ini_set('session.use_strict_mode', '1');
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

function error_page(string $title, string $message, int $code): void
{
    http_response_code($code);
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . htmlspecialchars($title) . '</title>'
        . '<body style="font-family:sans-serif;text-align:center;padding:15vh 20px"><h1>' . htmlspecialchars($title) . '</h1><p>' . htmlspecialchars($message) . '</p>';
}

try {
    if (setting('schema') !== '5') {
        require __DIR__ . '/app/schema.php';
        upgrade(db());
        set_setting('schema', '5');
    }
    $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
    $page = is_string($_GET['p'] ?? null) ? $_GET['p'] : (me() ? home_page(me()['role']) : 'home');
    $action = $isPost && is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    // Lock: only the developer (also while logged in as someone) gets past. The login form stays reachable.
    if (setting('locked') === '1' && !is_dev() && empty($_SESSION['dev_id'])) {
        if ($isPost ? !in_array($action, ['login', 'logout'], true) : ($page !== 'login' || isset($_GET['pdf']) || isset($_GET['csv']) || isset($_GET['file']))) {
            error_page('System locked', 'The system is closed for now. Please try again later.', 503);
            exit;
        }
    }

    if ($isPost) {
        $back = is_string($_POST['back'] ?? null) && preg_match('/^[A-Za-z0-9_=&%.\-]*$/', $_POST['back']) ? $_POST['back'] : '';
        // The website editor saves in the background and wants a short answer instead of a new page.
        $ajax = !empty($_POST['ajax']);
        $answer = function (bool $ok, string $message = ''): void {
            unset($_SESSION['flash']);
            header('Content-Type: application/json');
            echo json_encode(['ok' => $ok, 'message' => $message]);
            exit;
        };
        try {
            // An upload larger than the server allows arrives as an empty form.
            if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) throw new AppError('The file is too large.');
            if (!is_string($_POST['csrf'] ?? null) || !hash_equals(csrf(), $_POST['csrf'])) throw new AppError('The page expired. Please try again.');
            $all = actions();
            if (!isset($all[$action])) throw new AppError('Unknown action.');
            [$who, $switch, $handler] = $all[$action];
            if ($who) need_role(...$who);
            if ($switch) need_feature($switch);
            if (is_hidden('act:' . $action . ($action === 'account' ? ':' . (is_string($_POST['do'] ?? null) ? $_POST['do'] : '') : ''))) throw new AppError('That button is turned off for your account.');
            $next = $handler();
            if ($ajax) $answer(true);
            redirect($next ?? $back);
        } catch (AppError $e) {
            if (db()->inTransaction()) db()->rollBack();
            if ($ajax) $answer(false, $e->getMessage());
            flash($e->getMessage(), 'bad');
            redirect($back);
        }
    }

    // Private pictures and spreadsheet downloads
    if (isset($_GET['file'])) { need_role('foreman', 'boss'); send_file(get_str('file')); }
    if (get_str('csv') === 'users') {                          // example file for the user import
        need_role('developer');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="users-example.csv"');
        echo "\xEF\xBB\xBFname/username,password,role,salary\r\nJuan Cruz,juan1234,crew,600\r\nPedro Santos,pedro1234,4man,700\r\n";
        exit;
    }
    if (isset($_GET['csv'])) { need_role('foreman', 'boss'); inventory_csv(get_str('csv') === 'receipts' ? 'receipts' : 'inventory'); }

    // PDF downloads
    if (isset($_GET['pdf'])) {
        if (is_hidden('ui:pdf')) throw new AppError('PDF downloads are turned off for your account.');
        need_role('crew', 'foreman', 'boss');
        need_feature('pdf');
        need_feature('payslips');
        $monday = picked_week();
        $kind = get_str('pdf');
        if ($kind === 'payslip') {
            $id = (int)get_str('user', (string)me()['id']);
            if ($id !== (int)me()['id']) need_role('boss');
            $u = person($id);
            pdf_send("payslip-$monday.pdf", pdf_payslip($u, $monday));
        }
        if ($kind === 'team') {
            need_role('foreman');
            $ids = team_crew_ids((int)me()['id']);
            $team = array_filter(staff(), fn($u) => in_array((int)$u['id'], $ids, true));
            pdf_send("team-salary-$monday.pdf", pdf_salary($team, $monday, 'Salary of crew under ' . me()['name']));
        }
        need_role('boss');
        $team = row('SELECT * FROM teams WHERE id = ?', [(int)get_str('team')]);
        $people = staff("status IN ('active','inactive')");
        if ($team) {
            $ids = team_member_ids((int)$team['id']);
            $people = array_filter($people, fn($u) => in_array((int)$u['id'], $ids, true));
        }
        pdf_send("salary-$monday.pdf", pdf_salary($people, $monday, $team ? 'Salary of team ' . $team['name'] : 'Salary of all crew and 4man'));
    }

    $pages = pages();
    if (!isset($pages[$page])) { error_page('Page not found', 'Go back to the home page.', 404); exit; }
    if ($pages[$page]) need_role(...$pages[$page]);
    // A hidden menu page cannot be opened by its address either. The public home page always can.
    if ($page !== 'home' && is_hidden("page:$page")) {
        // If the usual start page is hidden, open the first page that is still allowed.
        if ($page === home_page(me()['role']))
            foreach (array_keys(menu_links()) as $other) if (!is_hidden("page:$other")) redirect("p=$other");
        throw new AppError('This page is turned off for your account.');
    }
    if ($page === 'home') { site_page(); exit; }
    if (in_array($page, ['login', 'register'], true) && me()) redirect('p=' . home_page(me()['role']));
    $titles = ['website' => 'Edit website', 'login' => 'Log in', 'register' => 'Sign up', 'pay' => 'My pay'];
    $content = ('page_' . $page)();
    layout($titles[$page] ?? ucfirst($page), $content, $page === 'website' ? ['site'] : [], $page === 'website' ? ['editor'] : []);
} catch (AppError $e) {
    error_page('Not available', $e->getMessage(), 403);
} catch (Throwable $e) {
    error_log((string)$e);
    error_page('Something went wrong', 'Please try again. If it keeps happening, tell the developer to check app/error.log.', 500);
}
