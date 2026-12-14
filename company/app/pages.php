<?php
// Screens. Each entry lists who may open it (empty = everyone).
declare(strict_types=1);

function pages(): array
{
    return [
        'home' => [], 'login' => [], 'register' => [],
        'pay' => ['crew', 'foreman'], 'requests' => ['crew', 'foreman'],
        'inbox' => ['crew', 'foreman', 'boss'], 'profile' => ['crew', 'foreman', 'boss'],
        'crew' => ['foreman'], 'equipment' => ['foreman'], 'projects' => ['foreman', 'boss'], 'inventory' => ['foreman', 'boss'],
        'dashboard' => ['boss'], 'people' => ['boss'], 'person' => ['boss'], 'teams' => ['boss'], 'attendance' => ['boss'],
        'approvals' => ['boss'], 'payroll' => ['boss'], 'inquiries' => ['boss'], 'website' => ['boss'], 'logs' => ['boss'],
        'system' => ['developer'],
    ];
}
function get_str(string $k, string $default = ''): string { return isset($_GET[$k]) && is_string($_GET[$k]) ? $_GET[$k] : $default; }
function picked_week(): string { $d = get_str('week'); return week_start(valid_date($d) ? $d : today()); }
function picked_date(string $k, string $default): string { $d = get_str($k); return valid_date($d) ? $d : $default; }
function hm($t): string { return $t ? substr((string)$t, 0, 5) : '-'; }
function num($v): string { return (string)(float)$v; }
function filter_form(string $page, string $inner): string { return '<form method="get" action="index.php" class="filter"><input type="hidden" name="p" value="' . h($page) . '">' . $inner . '<button>Show</button></form>'; }
function material_rows(array $p): string
{
    $out = '';
    foreach (json_decode($p['materials'], true) ?: [] as [$name, $used, $planned, $unit]) {
        $pct = $planned > 0 ? min(100, $used / $planned * 100) : 0;
        $out .= '<div class="row"><span>' . h($name) . '</span><span>' . h(number_format($used) . ' / ' . number_format($planned) . ' ' . $unit) . '</span></div><div class="bar"><i style="width:' . round($pct) . '%"></i></div>';
    }
    return $out;
}

// ---------- public ----------
function page_login(): string
{
    $o = '<h2>Log in</h2><div class="grid">' . form_open('login') . select('Role', 'role', ROLES) . field('Username', 'username', '', 'text', 'required autocomplete="username"')
        . field('Password', 'password', '', 'password', 'required autocomplete="current-password"') . '<button>Log in</button>';
    if (feature('registration')) $o .= '<a href="index.php?p=register">New crew member? Create an account</a>';
    return $o . '<p class="muted">Forgot your password? Ask the boss or the developer to set a new one.</p></form></div>';
}
function page_register(): string
{
    need_feature('registration');
    return '<h2>Crew sign-up</h2><div class="grid">' . form_open('register') . field('Full name', 'name') . field('Position or trade', 'position') . field('Phone', 'phone', '', 'tel')
        . field('Username', 'username') . field('Password (8 or more characters)', 'password', '', 'password', 'required minlength="8"')
        . field('Repeat password', 'password_again', '', 'password') . '<button>Create account</button></form></div>';
}

// ---------- own pages ----------
function page_pay(): string
{
    $u = me();
    if (!in_array($u['role'], ['crew', 'foreman'], true)) return '<h2>My pay</h2><p>Only crew and 4man have pay records. Open a person from People to see theirs.</p>';
    $monthly = get_str('view') === 'month';
    $monday = picked_week();
    $pay = feature('payslips');
    $o = '<h2>My attendance and pay</h2>' . sheet_picker('pay', $monday);
    $show = $pay ? null : [];
    $o .= $monthly ? month_sheets([$u], picked_month(), $show) : sheet([$u], $monday, $show);
    if ($pay) {
        $t = thirteenth_month((int)$u['id'], (int)substr($monday, 0, 4));
        $p = week_pay($u, $monday);
        $o .= '<div class="grid stats"><div class="card">Net pay, week of ' . h($monday) . '<strong>' . money($p['net']) . '</strong>' . badge($p['released'] ? 'released' : 'estimate') . '</div>'
            . '<div class="card">13th month, ' . substr($monday, 0, 4) . ' so far<strong>' . money($t['amount']) . '</strong><small>Basic pay ' . money($t['basic']) . ' &divide; 12</small></div></div>'
            . payslip_picker($monday) . (gcash_text($u) !== '' ? '<p><b>GCash:</b> ' . h(gcash_text($u)) . '</p>' : '<p class="muted">Add your GCash number on your <a href="index.php?p=profile">Profile</a>.</p>') . table(['Item', 'Amount'], [
                ['Days attended', num($p['days'])], ['OT hours', num($p['ot_hours'])], ['Basic pay', money($p['basic'])], ['OT pay', money($p['ot_pay'])], ['PLUS', money($p['plus_pay'])],
                ['<b>Gross pay</b>', '<b>' . money($p['gross']) . '</b>'],
                ['SSS', money($p['ded_sss'])], ['PhilHealth', money($p['ded_philhealth'])], ['Pag-IBIG', money($p['ded_pagibig'])], ['Tax', money($p['ded_tax'])], ['Other', money($p['ded_other'])], ['<b>Total benefits</b>', '<b>' . money($p['total_ded']) . '</b>'], ['Cash advance deduction', money($p['ca_deduct'])],
                ['<b>Net pay</b>', '<b>' . money($p['net']) . '</b>']]);
        if (feature('pdf')) $o .= '<p data-btn="ui:pdf"><a class="btn" href="index.php?pdf=payslip&amp;week=' . h($monday) . '">Download payslip (PDF)</a></p>';
        $o .= '<h3>Salary audit: rate changes</h3>' . salary_history_table((int)$u['id']);
        $o .= '<h3>Released payslips</h3>' . table(['Week', 'Gross', 'Benefits', 'Cash advance deduction', 'Net', ''], array_map(fn($s) => [h($s['week_start']), money($s['gross']), money($s['total_ded']), money($s['ca_deduct']), money($s['net']),
            '<a href="index.php?p=pay&amp;week=' . h($s['week_start']) . '">Open</a>'], rows('SELECT * FROM payslips WHERE user_id = ? ORDER BY week_start DESC LIMIT 60', [$u['id']])));
    }
    return $o;
}
function gcash_text(array $u): string
{
    $number = open_seal($u['gcash']);
    return $number === '' ? '' : $number . ($u['gcash_name'] !== '' ? ' (' . $u['gcash_name'] . ')' : '');
}
// Previous and next week buttons for the payslip, like on the attendance sheet.
function payslip_picker(string $week): string
{
    $keep = get_str('view') === 'month' ? '&amp;view=month&amp;month=' . h(picked_month()) : '';
    $nav = fn($d, $label) => '<a class="btn quiet" href="index.php?p=pay' . $keep . '&amp;week=' . $d . '#payslip">' . $label . '</a>';
    return '<h3 id="payslip">Payslip breakdown</h3><p class="muted">Week ' . h($week) . ' to ' . h(add_days($week, 6)) . '</p><div class="actions">'
        . $nav(add_days($week, -7), '&larr; Previous week') . ($week < week_start(today()) ? $nav(add_days($week, 7), 'Next week &rarr;') . $nav(week_start(today()), 'This week') : '') . '</div>';
}
function salary_history_table(int $id): string
{
    return table(['From', 'Daily rate', 'OT per hour', 'Reason', 'Changed by', 'Changed on'], array_map(fn($s) => [h($s['effective']), money($s['daily_rate']), money($s['ot_rate']),
        h($s['reason']), h(name_of($s['by_id'])), h($s['created_at'])], rows('SELECT * FROM salary_history WHERE user_id = ? ORDER BY effective DESC, id DESC', [$id])), 'No salary has been set yet.');
}
function request_detail(array $r): string
{
    if ($r['type'] === 'salary') return 'Asks for ' . money($r['amount']) . ' per day';
    if ($r['type'] === 'advance') return 'Cash advance of ' . money($r['amount']) . ' from ' . h(name_of($r['boss_id']));
    if ($r['type'] === 'name') return 'New name: ' . h($r['new_name']);
    if ($r['type'] === 'ot') return num($r['hours']) . ' OT hours on ' . h($r['work_date']);
    return 'Check ' . h($r['work_date']);
}
const REQUEST_NAMES = ['advance' => 'Cash advance', 'salary' => 'Salary increase', 'ot' => 'Overtime', 'recheck' => 'Attendance recheck', 'name' => 'Name change'];
function page_requests(): string
{
    $u = me();
    $o = '<h2>Requests</h2><div class="grid">';
    if (feature('salary_requests')) $o .= form_open('request', ['type' => 'salary']) . '<h3>Ask for a salary increase</h3>' . field('Daily rate you ask for (₱)', 'amount', '', 'number', 'required min="1" step="0.01"') . field('Reason', 'reason', '', 'textarea') . '<button>Send request</button></form>';
    if (feature('ot_requests')) $o .= form_open('request', ['type' => 'ot']) . '<h3>Request OT pay</h3>' . field('Date worked', 'work_date', today(), 'date') . field('OT hours', 'hours', '', 'number', 'required min="0.25" max="16" step="0.25"') . field('Work done', 'reason', '', 'textarea') . '<button>Send request</button></form>';
    if (feature('recheck_requests')) $o .= form_open('request', ['type' => 'recheck']) . '<h3>Ask to recheck attendance</h3>' . field('Date', 'work_date', today(), 'date') . field('What is wrong?', 'reason', '', 'textarea') . '<button>Send request</button></form>';
    if (feature('advance_requests')) $o .= advance_request_form();
    $o .= '</div><h3>My requests</h3>';
    return $o . table(['Sent', 'Type', 'Details', 'Reason', 'Status', 'Boss note', ''], array_map(fn($r) => [h(substr($r['created_at'], 0, 10)), h(REQUEST_NAMES[$r['type']]), request_detail($r),
        h($r['reason']), badge($r['status']), h($r['decision_note']), $r['status'] === 'pending' ? button('Cancel', 'cancel_request', ['id' => $r['id']], 'quiet') : ''],
        rows('SELECT * FROM requests WHERE user_id = ? ORDER BY id DESC LIMIT 100', [$u['id']])));
}
function page_profile(): string
{
    $u = me();
    $o = '<h2>My profile</h2><div class="grid"><div class="card">' . avatar($u) . '<h3>' . h($u['name']) . '</h3><p>' . h(ROLES[$u['role']]) . ($u['position'] ? ' · ' . h($u['position']) : '') . '</p><p class="muted">Date hired: ' . h($u['date_hired'] ?: 'not set') . '</p>';
    $teams = rows('SELECT t.* FROM teams t JOIN team_members m ON m.team_id = t.id WHERE m.user_id = ?', [$u['id']]);
    foreach ($teams as $t) $o .= '<p><b>Team:</b> ' . h($t['name']) . ($t['site'] ? ' (' . h($t['site']) . ')' : '') . '</p>';
    $o .= '</div>';
    $waiting = val("SELECT new_name FROM requests WHERE user_id = ? AND type = 'name' AND status = 'pending'", [$u['id']]);
    $o .= form_open('name') . '<h3>My name</h3>' . field('Full name', 'name', $u['name']) . (in_array($u['role'], ['crew', 'foreman'], true)
        ? '<p class="muted">' . ($waiting ? 'Waiting for approval: ' . h($waiting) : 'The boss or a 4man must approve a new name.') . '</p><button>Ask to change name</button></form>' : '<button>Change name</button></form>');
    if (feature('photos')) $o .= form_open('photo', [], true) . '<h3>Profile photo</h3>' . field('Choose a picture, then move and zoom it', 'photo', '', 'file', 'required accept="image/jpeg,image/png" data-crop="profile"') . '<button>Upload photo</button></form>';
    $worker = in_array($u['role'], ['crew', 'foreman'], true);
    if ($worker && feature('advance_requests')) $o .= advance_request_form();
    $o .= form_open('profile') . '<h3>My details, GCash and benefit numbers</h3>' . profile_inputs($u) . '<button>Save details</button></form>';
    return $o . password_form() . '</div>' . ($worker ? '<h3>My cash advance</h3>' . advance_history((int)$u['id']) : '');
}
function profile_inputs(array $u): string
{
    return field('GCash number', 'gcash', open_seal($u['gcash']), 'tel', 'maxlength="30"') . field('GCash account name', 'gcash_name', $u['gcash_name'], 'text', 'maxlength="100"')
        . field('Phone', 'phone', $u['phone'], 'tel', '') . field('Address', 'address', $u['address'], 'text', '')
        . field('SSS number', 'sss', open_seal($u['sss']), 'text', '') . field('Pag-IBIG number', 'pagibig', open_seal($u['pagibig']), 'text', '')
        . field('TIN number', 'tin', open_seal($u['tin']), 'text', '') . field('PhilHealth number', 'philhealth', open_seal($u['philhealth']), 'text', '');
}
function password_form(): string
{
    return form_open('password') . '<h3>Change password</h3>' . field('Current password', 'current', '', 'password') . field('New password', 'password', '', 'password', 'required minlength="8"') . '<button>Change password</button></form>';
}
function page_inbox(): string
{
    $u = me();
    $o = '<h2>Messages</h2><div class="grid">';
    if (feature('messaging')) {
        if ($u['role'] === 'foreman') $o .= form_open('update') . '<h3>Send an update to the boss</h3>' . field('Update', 'body', '', 'textarea') . '<button>Send update</button></form>';
        if (has_role('boss')) {
            $to = ['all' => 'All 4man'] + array_column(staff("status = 'active' AND role = 'foreman'"), 'name', 'id');
            $o .= form_open('message') . '<h3>Message a 4man</h3>' . select('To', 'to', $to) . field('Message', 'body', '', 'textarea') . '<button>Send message</button></form>';
        }
    }
    if (is_dev()) $o .= form_open('broadcast') . '<h3>Message all users</h3>' . field('Message', 'body', '', 'textarea') . '<button>Send to everyone</button></form>';
    $o .= '</div><h3>Inbox and sent</h3>';
    $sql = 'SELECT * FROM messages';
    $args = [];
    if (!is_dev()) {
        $groups = "'all'" . ($u['role'] === 'foreman' ? ",'foremen'" : '') . ($u['role'] === 'boss' ? ",'boss'" : '');
        $sql .= " WHERE from_id = ? OR to_id = ? OR audience IN ($groups)";
        $args = [$u['id'], $u['id']];
    }
    $label = fn($m) => ['all' => 'Everyone', 'foremen' => 'All 4man', 'boss' => 'Boss'][$m['audience']] ?? h(name_of($m['to_id']));
    return $o . table(['When', 'From', 'To', 'Message'], array_map(fn($m) => [h($m['created_at']), h(name_of($m['from_id'])), $label($m), nl2br(h($m['body']))], rows("$sql ORDER BY id DESC LIMIT 100", $args)), 'No messages yet.');
}

// ---------- 4man ----------
function attendance_table(array $people, string $from, string $to, bool $withPay, bool $canDelete = false): string
{
    if (!$people) return '<p class="muted">No people to show.</p>';
    $names = array_column($people, 'name', 'id');
    $in = implode(',', array_fill(0, count($names), '?'));
    $body = [];
    foreach (rows("SELECT * FROM attendance WHERE user_id IN ($in) AND work_date BETWEEN ? AND ? ORDER BY work_date DESC, user_id LIMIT 1000", [...array_keys($names), $from, $to]) as $a) {
        $r = [h($a['work_date']), h($names[$a['user_id']]), h(hm($a['time_in'])), h(hm($a['time_out'])), num($a['hours']), num($a['ot_hours'])];
        if ($withPay) array_push($r, money($a['daily_rate']), money($a['ot_rate']), money(day_basic($a) + day_ot($a)) . ((int)($a['mult'] ?? 1) > 1 ? ' <span class="badge">×' . (int)$a['mult'] . '</span>' : ''));
        array_push($r, h($a['note']), h(name_of($a['updated_by'])));
        if ($canDelete) $r[] = button('Delete', 'attendance_delete', ['id' => $a['id']], 'quiet', 'Delete?');
        $body[] = $r;
    }
    return table(array_merge(['Date', 'Name', 'In', 'Out', 'Hours', 'OT'], $withPay ? ['Daily rate', 'OT rate', 'Pay'] : [], ['Note', 'Saved by'], $canDelete ? [''] : []), $body, 'No attendance in this period.');
}
function attendance_inputs(array $people): string
{
    return select('Person', 'user_id', array_column($people, 'name', 'id')) . field('Date', 'work_date', today(), 'date', 'required max="' . today() . '"')
        . field('Time in (empty = absent)', 'time_in', '', 'time', '') . field('Time out', 'time_out', '', 'time', '')
        . field('OT hours (empty = keep as is)', 'ot_hours', '', 'number', 'min="0" max="16" step="0.25"')
        . select('Day pay', 'mult', ['' => 'Keep as is', 1 => 'Normal', 2 => 'Double pay', 3 => 'Triple pay']) . field('Note', 'note', '', 'text', 'maxlength="200"');
}
function range_filter(string $page, string $from, string $to): string
{
    return filter_form($page, '<label>From<input type="date" name="from" value="' . h($from) . '"></label><label>To<input type="date" name="to" value="' . h($to) . '"></label>');
}
function page_crew(): string
{
    $me = (int)me()['id'];
    $mine = team_crew_ids($me);
    $teams = is_dev() ? rows('SELECT * FROM teams ORDER BY name') : rows('SELECT t.* FROM teams t JOIN team_members m ON m.team_id = t.id WHERE m.user_id = ? ORDER BY t.name', [$me]);
    $pick = get_str('team', $teams ? (string)$teams[0]['id'] : 'all');
    $team = null;
    foreach ($teams as $t) if ((string)$t['id'] === $pick) $team = $t;
    $people = staff();
    if ($team) { $ids = team_member_ids((int)$team['id']); $people = array_values(array_filter($people, fn($u) => in_array((int)$u['id'], $ids, true))); }
    else $people = array_values(array_filter($people, fn($u) => $u['role'] === 'crew'));
    // A 4man always sees his or her own row here, also without a team.
    if (me()['role'] === 'foreman' && !in_array($me, array_map(fn($u) => (int)$u['id'], $people), true)) array_unshift($people, me());
    $monday = picked_week();
    $options = array_column($teams, 'name', 'id') + ['all' => 'All crew'];
    $o = '<h2>Team attendance</h2>' . sheet_picker('crew', $monday, $options, $team ? $team['id'] : 'all');
    // A 4man sees salary only for the crew in his or her own teams.
    $salary = !feature('payslips') ? [] : (is_dev() ? null : array_merge($mine, [$me]));
    $edit = feature('foreman_attendance') ? 'foreman' : '';
    $title = $team ? $team['name'] . ($team['site'] ? ' / ' . $team['site'] : '') : 'All crew';
    $o .= get_str('view') === 'month' ? month_sheets($people, picked_month(), $salary, $title) : sheet($people, $monday, $salary, $edit, $title);
    if (feature('pdf') && me()['role'] === 'foreman') $o .= '<p data-btn="ui:pdf"><a class="btn" href="index.php?pdf=team&amp;week=' . h($monday) . '">Salary of my crew (PDF)</a></p>';

    $names = rows("SELECT r.* FROM requests r JOIN users u ON u.id = r.user_id WHERE r.type = 'name' AND r.status = 'pending' AND u.role = 'crew' ORDER BY r.id");
    if ($names) $o .= '<h3>Name changes to approve</h3>' . table(['Now', 'New name', 'Decision'], array_map(fn($r) => [h(name_of($r['user_id'])), h($r['new_name']),
        button('Approve', 'decide_name', ['id' => $r['id'], 'decision' => 'approve']) . button('Reject', 'decide_name', ['id' => $r['id'], 'decision' => 'reject'], 'quiet')], $names));
    $sql = 'SELECT * FROM att_changes' . (is_dev() ? '' : ' WHERE requested_by = ?') . ' ORDER BY id DESC LIMIT 30';
    return $o . '<h3>Sent for approval</h3>' . table(['Name', 'Date', 'Day', 'OT', 'Status'], array_map(fn($c) => [h(name_of($c['user_id'])), h($c['work_date']), h(change_mark($c)),
        $c['ot_hours'] === null ? 'keep' : num($c['ot_hours']), badge($c['status'])], rows($sql, is_dev() ? [] : [$me])));
}
function change_mark(array $c): string
{
    if ($c['time_in']) return hm($c['time_in']) . ' to ' . hm($c['time_out']);
    return $c['day_value'] === null ? 'keep' : ((float)$c['day_value'] > 0 ? num($c['day_value']) : 'X');
}

function equipment_table(array $list, bool $decide): string
{
    return table(['Sent', 'By', 'Site', 'Item', 'Qty', 'Needed by', 'Note', 'Status', ''], array_map(fn($e) => [h(substr($e['created_at'], 0, 10)), h(name_of($e['user_id'])), h($e['site']), h($e['item']), (int)$e['qty'],
        h($e['needed_by'] ?: '-'), h($e['note']), badge($e['status']),
        $decide ? match ($e['status']) {
            'pending' => button('Approve', 'decide_equipment', ['id' => $e['id'], 'decision' => 'approved']) . button('Reject', 'decide_equipment', ['id' => $e['id'], 'decision' => 'rejected'], 'quiet'),
            'approved' => button('Delivered', 'decide_equipment', ['id' => $e['id'], 'decision' => 'delivered']),
            default => '',
        } : ''], $list), 'No equipment requests.');
}
function page_equipment(): string
{
    need_feature('equipment');
    $o = '<h2>Equipment on site</h2><div class="grid">';
    if (me()['role'] === 'foreman') $o .= form_open('equipment') . '<h3>Request equipment</h3>' . field('Site', 'site') . field('Equipment', 'item') . field('Quantity', 'quantity', '1', 'number', 'required min="1"')
        . field('Needed by', 'needed_by', '', 'date', '') . field('Note', 'note', '', 'text', '') . '<button>Send request</button></form>';
    $list = me()['role'] === 'foreman' ? rows('SELECT * FROM equipment WHERE user_id = ? ORDER BY id DESC LIMIT 100', [me()['id']]) : rows('SELECT * FROM equipment ORDER BY id DESC LIMIT 200');
    return $o . '</div><h3>Requests</h3>' . equipment_table($list, has_role('boss'));
}

function active_bosses(): array { return array_column(rows("SELECT id, name FROM users WHERE role = 'boss' AND status = 'active' ORDER BY name"), 'name', 'id'); }
function advance_request_form(): string
{
    return form_open('request', ['type' => 'advance']) . '<h3>Ask for a cash advance</h3>' . select('From which boss', 'boss_id', active_bosses())
        . field('Amount (₱)', 'amount', '', 'number', 'required min="1" step="0.01"') . field('Reason', 'reason', '', 'textarea') . '<button>Send request</button></form>';
}
// What one person has taken, kept apart for each boss.
function advance_history(int $userId, bool $canDelete = false): string
{
    $o = '<div class="grid stats">';
    $summary = ca_summary($userId);
    foreach ($summary as $boss => $s) $o .= '<div class="card">From ' . h(name_of($boss)) . '<strong>' . money($s['balance']) . '</strong><small>still to pay · taken ' . money($s['taken']) . ' · deducted ' . money($s['paid']) . '</small></div>';
    $o .= ($summary ? '' : '<p class="muted">No cash advance.</p>') . '</div>';
    $list = rows('SELECT * FROM cash_advances WHERE user_id = ? ORDER BY advance_date DESC, id DESC LIMIT 100', [$userId]);
    if (!$list) return $o;
    return $o . table(array_merge(['Date', 'Boss', 'Amount', 'Note'], $canDelete ? [''] : []), array_map(function ($a) use ($canDelete) {
        $r = [h($a['advance_date']), h(name_of($a['boss_id'])), money($a['amount']), h($a['note'])];
        if ($canDelete) $r[] = is_dev() || (int)$a['boss_id'] === (int)me()['id'] ? button('Delete', 'advance_delete', ['id' => $a['id']], 'quiet', 'Delete this cash advance?') : '';
        return $r;
    }, $list));
}
