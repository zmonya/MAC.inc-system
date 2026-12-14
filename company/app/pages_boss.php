<?php
// Screens for the boss and developer.
declare(strict_types=1);

function page_dashboard(): string
{
    $count = fn($sql) => (int)val($sql);
    $cards = [
        ['people', 'Accounts waiting', $count("SELECT COUNT(*) FROM users WHERE status = 'pending'")],
        ['approvals', 'Requests waiting', $count("SELECT COUNT(*) FROM requests WHERE status = 'pending'")],
        ['approvals', 'Attendance changes waiting', $count("SELECT COUNT(*) FROM att_changes WHERE status = 'pending'")],
        ['approvals', 'Equipment requests', $count("SELECT COUNT(*) FROM equipment WHERE status = 'pending'")],
        ['inquiries', 'New inquiries', $count("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")],
        ['people', 'Active crew and 4man', $count("SELECT COUNT(*) FROM users WHERE status = 'active' AND role IN ('crew','foreman')")],
    ];
    $o = '<h2>Dashboard</h2><div class="grid stats">';
    foreach ($cards as [$p, $label, $n]) $o .= '<a class="card" href="index.php?p=' . $p . '">' . h($label) . '<strong>' . $n . '</strong></a>';
    $updates = rows("SELECT * FROM messages WHERE audience = 'boss' ORDER BY id DESC LIMIT 5");
    return $o . '</div><h3>Latest updates from 4man</h3>' . table(['When', 'From', 'Update'], array_map(fn($m) => [h($m['created_at']), h(name_of($m['from_id'])), nl2br(h($m['body']))], $updates), 'No updates yet.');
}
function page_people(): string
{
    $sql = 'SELECT * FROM users' . (is_dev() ? '' : " WHERE role IN ('crew','foreman')") . " ORDER BY status = 'pending' DESC, role, name";
    $o = '<h2>People</h2><p class="muted">' . (is_dev() ? 'Open a person to edit their account or set a new password.' : 'Open a person to edit their profile or set a new password.') . '</p>';
    if (is_dev()) $o .= '<div class="grid">' . form_open('create_user') . '<h3>Create an account</h3>' . select('Role', 'role', ROLES) . field('Full name', 'name') . field('Position', 'position', '', 'text', '')
        . field('Phone', 'phone', '', 'tel', '') . field('Username', 'username') . field('Password', 'password', '', 'password', 'required minlength="8"') . '<button>Create account</button></form>'
        . form_open('import_users', [], true) . '<h3>Import users from Excel</h3><p class="muted">One person per row with these columns: <b>name/username</b>, <b>password</b>, <b>role</b> (crew or 4man), <b>salary</b> (pay per day, may be empty).</p>'
        . '<p><a href="index.php?csv=users">Download the example file</a></p>' . field('Excel (.xlsx) or CSV file', 'sheet', '', 'file', 'required accept=".xlsx,.csv"')
        . field('Salary starts on', 'effective', substr(today(), 0, 8) . '01', 'date') . '<button>Import users</button></form></div>';
    return $o . table(['', 'Name', 'Username', 'Role', 'Status', 'Actions'], array_map(function ($u) {
        $actions = '<a class="btn" href="index.php?p=person&amp;id=' . $u['id'] . '">Open</a>';
        if ($u['status'] === 'pending') $actions .= button('Approve', 'account', ['id' => $u['id'], 'do' => 'approve']) . button('Reject', 'account', ['id' => $u['id'], 'do' => 'reject'], 'quiet', 'Reject?');
        $login = h($u['username']);
        if (is_dev()) $login .= ' ' . popup('rename-' . $u['id'], 'Change', form_open('rename_user', ['id' => $u['id']]) . '<h3>Username of ' . h($u['name']) . '</h3>'
            . field('New username', 'username', $u['username'], 'text', 'required minlength="3" maxlength="30" pattern="[A-Za-z0-9_.\-]+" autocomplete="off"')
            . '<div class="actions"><button>Save username</button><button type="button" class="quiet" data-close>Cancel</button></div></form>', 'quiet');
        return [avatar($u), h($u['name']), $login, h(ROLES[$u['role']]), badge($u['status']), $actions];
    }, rows($sql)));
}
function page_person(): string
{
    $u = manageable((int)get_str('id'));
    $id = (int)$u['id'];
    $worker = in_array($u['role'], ['crew', 'foreman'], true);
    $o = '<p><a href="index.php?p=people">&larr; All people</a></p><h2>' . h($u['name']) . '</h2><p>' . h(ROLES[$u['role']]) . ' ' . badge($u['status']) . '</p><div class="actions">';
    $act = fn($label, $do, $confirm = '') => button($label, 'account', ['id' => $id, 'do' => $do], '', $confirm);
    if ($id !== (int)me()['id']) {
        if ($u['status'] === 'pending') $o .= $act('Approve account', 'approve');
        if ($u['status'] === 'active') $o .= $act('Disable account', 'disable', 'Disable?');
        if ($u['status'] === 'inactive') $o .= $act('Enable account', 'enable');
        if ($u['role'] === 'crew' && $u['status'] === 'active') $o .= $act('Promote to 4man', 'promote', 'Promote?');
        if ($u['role'] === 'foreman') $o .= $act('Change back to crew', 'demote', 'Change?');
        if (is_dev() && $u['role'] !== 'developer' && $u['status'] === 'active') $o .= button('Log in as this person', 'impersonate', ['id' => $id]);
    }
    $o .= '</div><div class="grid"><div class="card">' . avatar($u) . '<p><b>Username:</b> ' . h($u['username']) . '</p></div>';
    $grades = [0 => 'No grade'] + array_column(rows('SELECT id, name FROM grades ORDER BY name'), 'name', 'id');
    if (is_dev()) $o .= form_open('user_edit', ['id' => $id]) . '<h3>Account (developer)</h3>' . field('Full name', 'name', $u['name']) . field('Username', 'username', $u['username'])
        . select('Role', 'role', ROLES, $u['role']) . field('Phone', 'phone', $u['phone'], 'tel', '') . '<button>Save account</button></form>';
    $o .= form_open('person_save', ['id' => $id]) . '<h3>Profile</h3>' . field('Full name', 'name', $u['name']) . field('Position', 'position', $u['position'], 'text', '') . field('Date hired', 'date_hired', $u['date_hired'], 'date', '')
        . select('Salary grade (label)', 'grade_id', $grades, $u['grade_id'] ?? 0) . profile_inputs($u) . '<h3>Benefits per month (₱)</h3><p class="muted">Type the monthly amounts. They are split over the pay weeks of each month (4 or 5 weeks).</p>';
    foreach (['ded_sss' => 'SSS', 'ded_philhealth' => 'PhilHealth', 'ded_pagibig' => 'Pag-IBIG', 'ded_tax' => 'Tax', 'ded_other' => 'Other'] as $k => $label)
        $o .= field($label . ' (per month)', $k, $u[$k], 'number', 'required min="0" step="0.01"');
    $o .= field('PLUS per full day (₱), 0 = none', 'plus_day', $u['plus_day'], 'number', 'min="0" step="0.01"');
    $o .= '<button>Save profile</button></form>';
    if ($worker) {
        $r = rate_for($id, today());
        $o .= form_open('salary', ['id' => $id]) . '<h3>Salary</h3><p>Today: ' . ($r ? money($r['daily_rate']) . ' per day, OT ' . money($r['ot_rate']) . ' per hour' : 'not set') . '</p>'
            . select('Use a salary grade', 'grade_id', [0 => 'No, use the rates below'] + array_slice($grades, 1, null, true))
            . field('Daily rate (₱)', 'daily_rate', $r['daily_rate'] ?? '', 'number', 'min="1" step="0.01"') . field('OT rate per hour (₱), empty = daily rate ÷ 9', 'ot_rate', '', 'number', 'min="0" step="0.01"')
            . field('Starts on', 'effective', today(), 'date') . field('Reason', 'reason', '', 'text', '') . '<button>Save salary</button></form>';
    }
    $o .= form_open('account', ['id' => $id, 'do' => 'reset']) . '<h3>Reset password</h3>' . field('New password', 'password', '', 'password', 'required minlength="8"') . '<button>Set new password</button></form></div>';
    if ($worker) {
        $t = thirteenth_month($id, (int)date('Y'));
        $o .= '<h3>Cash advance</h3>' . advance_history($id, true);
        $o .= '<h3>13th month ' . date('Y') . ': ' . money($t['amount']) . '</h3><h3>Salary history</h3>' . salary_history_table($id)
            . '<h3>Attendance, last 60 days</h3>' . attendance_table([$u], add_days(today(), -60), today(), true)
            . '<h3>Released payslips</h3>' . table(['Week', 'Gross', 'Net', ''], array_map(fn($s) => [h($s['week_start']), money($s['gross']), money($s['net']),
                feature('pdf') ? '<a href="index.php?pdf=payslip&amp;user=' . $id . '&amp;week=' . h($s['week_start']) . '">PDF</a>' : ''], rows('SELECT * FROM payslips WHERE user_id = ? ORDER BY week_start DESC LIMIT 60', [$id])));
    }
    return $o;
}
function team_form(?array $team): string
{
    $members = $team ? team_member_ids((int)$team['id']) : [];
    $o = form_open('team_save', ['id' => $team['id'] ?? 0]) . '<h3>' . ($team ? 'Edit team' : 'New team') . '</h3>' . field('Team name', 'name', $team['name'] ?? '') . field('Site or project', 'site', $team['site'] ?? '', 'text', '');
    foreach (['foreman' => '4man (at least 1)', 'crew' => 'Crew (at least 1)'] as $role => $label) {
        $o .= '<fieldset><legend>' . $label . '</legend>';
        foreach (staff("status = 'active' AND role = '$role'") as $u) $o .= '<label class="check"><input type="checkbox" name="members[]" value="' . $u['id'] . '"' . (in_array((int)$u['id'], $members, true) ? ' checked' : '') . '> ' . h($u['name']) . '</label>';
        $o .= '</fieldset>';
    }
    return $o . '<div class="actions"><button>Save team</button><button type="button" class="quiet" data-close>Cancel</button></div></form>';
}
function popup(string $id, string $label, string $content, string $class = '', string $btn = ''): string
{
    return '<button type="button" class="' . $class . '" data-open="' . $id . '"' . ($btn ? ' data-btn="' . $btn . '"' : '') . '>' . h($label) . '</button><dialog id="' . $id . '">' . $content . '</dialog>';
}
function page_teams(): string
{
    $o = '<h2>Teams</h2><div class="actions">' . popup('team-new', '+ Create new team', team_form(null), '', 'act:team_save') . '</div><div class="grid">';
    $teams = rows('SELECT * FROM teams ORDER BY name');
    foreach ($teams as $t) {
        $names = fn($role) => h(implode(', ', array_column(rows('SELECT u.name FROM team_members m JOIN users u ON u.id = m.user_id WHERE m.team_id = ? AND u.role = ? ORDER BY u.name', [$t['id'], $role]), 'name')) ?: 'none');
        $o .= '<div class="card"><h3>' . h($t['name']) . '</h3><p class="muted">' . h($t['site']) . '</p><p><b>4man:</b> ' . $names('foreman') . '</p><p><b>Crew:</b> ' . $names('crew') . '</p><div class="actions">'
            . '<a class="btn" href="index.php?p=attendance&amp;team=' . $t['id'] . '">Attendance and salary</a>' . popup('team-' . $t['id'], 'Edit', team_form($t), 'quiet', 'act:team_save')
            . button('Delete', 'team_delete', ['id' => $t['id']], 'quiet', 'Delete this team?') . '</div></div>';
    }
    return $o . ($teams ? '' : '<p class="muted">No teams yet.</p>') . '</div>';
}
function page_attendance(): string
{
    $teams = rows('SELECT * FROM teams ORDER BY name');
    $pick = get_str('team', 'all');
    $team = null;
    foreach ($teams as $t) if ((string)$t['id'] === $pick) $team = $t;
    $people = staff("status IN ('active','inactive')");
    if ($team) { $ids = team_member_ids((int)$team['id']); $people = array_values(array_filter($people, fn($u) => in_array((int)$u['id'], $ids, true))); }
    $monday = picked_week();
    $title = $team ? $team['name'] . ($team['site'] ? ' / ' . $team['site'] : '') : 'All crew and 4man';
    $o = '<h2>Attendance and salary</h2>' . sheet_picker('attendance', $monday, ['all' => 'Everyone'] + array_column($teams, 'name', 'id'), $team['id'] ?? 'all');
    $salary = feature('payslips') ? null : [];
    $o .= get_str('view') === 'month' ? month_sheets($people, picked_month(), $salary, $title) : sheet($people, $monday, $salary, 'boss', $title);
    if (feature('pdf') && feature('payslips')) $o .= '<p data-btn="ui:pdf"><a class="btn" href="index.php?pdf=all&amp;week=' . h($monday) . ($team ? '&amp;team=' . $team['id'] : '') . '">Salary of this sheet (PDF)</a></p>';
    $active = array_values(array_filter($people, fn($u) => $u['status'] === 'active'));
    if (get_str('view') !== 'month' && $salary === null) $o .= advance_panel($people, $active, $monday);
    $o .= '<div class="grid">';
    if ($active) $o .= '<details class="card"><summary><b>Edit one day with time in and time out</b></summary>' . form_open('attendance', [], false, 'stack') . attendance_inputs($active)
        . field('Daily rate for this day (empty = normal)', 'daily_rate', '', 'number', 'min="0" step="0.01"') . field('OT rate for this day (empty = normal)', 'ot_rate', '', 'number', 'min="0" step="0.01"') . '<button>Save day</button></form></details>';
    $o .= '<details class="card"><summary><b>Working hours</b></summary>' . form_open('work_rules', [], false, 'stack') . field('Regular hours per day', 'std_hours', setting('std_hours'), 'number', 'required min="1" max="16" step="0.25"')
        . field('Unpaid break (hours), taken off days over 5 hours', 'break_hours', setting('break_hours'), 'number', 'required min="0" max="4" step="0.25"') . '<button>Save working hours</button></form></details></div>';
    return $o;
}
function page_approvals(): string
{
    $o = '<h2>Approvals</h2>';
    // The 4man now saves directly; this list only shows changes sent before that.
    if (val("SELECT 1 FROM att_changes WHERE status = 'pending'")) $o .= '<h3>Attendance changes from 4man</h3>' . table(['Name', 'Date', 'Now recorded', 'New', 'Note', 'Sent by', 'Decision'], array_map(function ($c) {
        $old = row('SELECT * FROM attendance WHERE user_id = ? AND work_date = ?', [$c['user_id'], $c['work_date']]);
        $now = $old ? (day_value($old) > 0 ? num(day_value($old)) : 'X') . ', OT ' . num($old['ot_hours']) : 'nothing';
        return [h(name_of($c['user_id'])), h($c['work_date']), h($now), h(change_mark($c)) . ', OT ' . ($c['ot_hours'] === null ? 'keep' : num($c['ot_hours'])), h($c['note']), h(name_of($c['requested_by'])),
            button('Approve', 'decide_change', ['id' => $c['id'], 'decision' => 'approve']) . button('Reject', 'decide_change', ['id' => $c['id'], 'decision' => 'reject'], 'quiet')];
    }, rows("SELECT * FROM att_changes WHERE status = 'pending' ORDER BY id")), 'No attendance changes waiting.');
    $o .= '<h3>Crew requests</h3><div class="grid">';
    $pending = rows("SELECT * FROM requests WHERE status = 'pending' ORDER BY id");
    foreach ($pending as $r) {
        $o .= form_open('decide_request', ['id' => $r['id']]) . '<h3>' . h(name_of($r['user_id'])) . ': ' . h(REQUEST_NAMES[$r['type']]) . '</h3><p>' . request_detail($r) . '</p><p>' . nl2br(h($r['reason'])) . '</p>';
        if ($r['type'] === 'salary') {
            $rate = rate_for((int)$r['user_id'], today());
            $o .= '<p class="muted">Now: ' . ($rate ? money($rate['daily_rate']) : 'not set') . '</p>' . field('New daily rate (₱)', 'daily_rate', $r['amount'], 'number', 'min="1" step="0.01"')
                . field('New OT rate (₱), empty = daily rate ÷ 9', 'ot_rate', '', 'number', 'min="0" step="0.01"') . field('Starts on', 'effective', today(), 'date', '');
        }
        if ($r['type'] === 'advance') $o .= '<p class="muted">Only ' . h(name_of($r['boss_id'])) . ' can decide this.</p>' . field('Amount to give (₱)', 'amount', $r['amount'], 'number', 'min="1" step="0.01"');
        if ($r['type'] === 'ot') $o .= field('OT hours to pay', 'hours', num($r['hours']), 'number', 'min="0.25" max="16" step="0.25"');
        if ($r['type'] === 'recheck') $o .= '<p class="muted">Correct the day on the Attendance page first, then mark this approved.</p>';
        $o .= field('Note to the person', 'note', '', 'text', '') . '<div class="actions"><button name="decision" value="approve">Approve</button><button name="decision" value="reject" class="quiet">Reject</button></div></form>';
    }
    if (!$pending) $o .= '<p class="muted">No requests waiting.</p>';
    $o .= '</div>';
    if (feature('equipment')) $o .= '<h3>Equipment requests</h3>' . equipment_table(rows("SELECT * FROM equipment WHERE status IN ('pending','approved') ORDER BY id"), true);
    return $o;
}
function page_payroll(): string
{
    need_feature('payslips');
    $monday = picked_week();
    $body = [];
    $total = 0;
    foreach (staff("status IN ('active','inactive')") as $u) {
        $p = week_pay($u, $monday);
        if ($u['status'] !== 'active' && $p['gross'] <= 0) continue;
        $total += $p['net'];
        $body[] = ['<a href="index.php?p=person&amp;id=' . $u['id'] . '">' . h($u['name']) . '</a>', num($p['days']), num($p['hours']), num($p['ot_hours']), money($p['basic']), money($p['ot_pay']), money($p['plus_pay']), money($p['gross']), money($p['total_ded']), money(array_sum(week_given((int)$u['id'], $monday))), money($p['ca_deduct']), money($p['net']), h(gcash_text($u)) ?: '-', badge($p['released'] ? 'released' : 'estimate')];
    }
    $o = '<h2>Payroll</h2>' . filter_form('payroll', '<label>Week of<input type="date" name="week" value="' . h($monday) . '"></label>')
        . '<p>Week ' . h($monday) . ' to ' . h(add_days($monday, 6)) . '. Total net pay: <b>' . money($total) . '</b></p><div class="actions">'
        . button('Release payslips', 'release', ['week' => $monday], '', 'Release?') . button('Reopen week', 'reopen', ['week' => $monday], 'quiet', 'Reopen?');
    if (feature('pdf')) $o .= '<a class="btn" data-btn="ui:pdf" href="index.php?pdf=all&amp;week=' . h($monday) . '">Salary of everyone (PDF)</a>';
    $o .= '</div><p class="muted">Releasing saves the payslips and locks the attendance for that week.</p>'
        . table(['Name', 'Days', 'Hours', 'OT', 'Basic', 'OT pay', 'Plus', 'Gross', 'Benefits', 'Cash advance', 'Cash advance deduction', 'Net', 'GCash', 'Status'], $body);
    $year = (int)substr($monday, 0, 4);
    $o .= "<h3>13th month pay, $year</h3>" . table(['Name', 'Basic pay earned', '13th month'], array_map(function ($u) use ($year) {
        $t = thirteenth_month((int)$u['id'], $year);
        return [h($u['name']), money($t['basic']), money($t['amount'])];
    }, staff("status IN ('active','inactive')")));
    $o .= '<h3>Salary grades</h3><div class="grid">';
    foreach ([...rows('SELECT * FROM grades ORDER BY name'), null] as $g)
        $o .= form_open('grade', ['id' => $g['id'] ?? 0]) . '<h3>' . h($g['name'] ?? 'New grade') . '</h3>' . field('Grade name', 'name', $g['name'] ?? '') . field('Daily rate (₱)', 'daily_rate', $g['daily_rate'] ?? '', 'number', 'required min="1" step="0.01"')
            . field('OT rate per hour (₱)', 'ot_rate', $g['ot_rate'] ?? '', 'number', 'required min="0" step="0.01"') . '<button>Save grade</button></form>';
    return $o . '</div>';
}
function page_inquiries(): string
{
    return '<h2>Project inquiries</h2>' . table(['Date', 'Name', 'Phone', 'Email', 'Address', 'Message', 'Status', ''], array_map(fn($i) => [h(substr($i['created_at'], 0, 10)), h($i['name']), h($i['phone']), h($i['email']), h($i['address']), nl2br(h($i['message'])), badge($i['status']),
        ($i['status'] === 'new' ? button('Handled', 'inquiry_done', ['id' => $i['id']]) : '') . button('Delete', 'inquiry_delete', ['id' => $i['id']], 'quiet', 'Delete?')], rows('SELECT * FROM inquiries ORDER BY id DESC LIMIT 300')), 'No inquiries yet.');
}
function page_logs(): string
{
    $sql = 'SELECT * FROM logs' . (is_dev() ? '' : " WHERE user_id NOT IN (SELECT id FROM users WHERE role = 'developer')") . ' ORDER BY id DESC LIMIT 300';
    return '<h2>History</h2>' . table(['When', 'What happened'], array_map(fn($l) => [h($l['created_at']), h($l['detail'])], rows($sql)));
}
function page_system(): string
{
    $o = '<h2>System</h2><div class="grid">' . form_open('system') . '<h3>Functions on or off</h3>';
    foreach (FEATURES as $k => $label) $o .= '<label class="check"><input type="checkbox" name="f_' . $k . '" value="1"' . (setting("f_$k") !== '0' ? ' checked' : '') . '> ' . h($label) . '</label>';
    $o .= '<h3>Colors</h3>' . field('Main color', 'accent', setting('accent'), 'color') . field('Night background', 'night_bg', setting('night_bg'), 'color') . field('Day background', 'day_bg', setting('day_bg'), 'color')
        . '<p class="muted">Keep the night background dark and the day background light so text stays readable.</p>'
        . '<h3>Lock</h3><label class="check"><input type="checkbox" name="locked" value="1"' . (setting('locked') === '1' ? ' checked' : '') . '> Lock the whole system (only the developer can use it)</label><button>Save system settings</button></form>';
    return $o . '<div class="card"><h3>All users</h3><p><a class="btn" href="index.php?p=people">See, create and manage all accounts</a></p><p class="muted">Use "Log in as" on a person to do anything they can do.</p></div>'
        . '<div class="card"><h3>Home page</h3><p><a class="btn" href="index.php?p=home">View the home page</a></p><p><a class="btn quiet" href="index.php?p=website">Edit the website</a></p></div></div>' . button_form();
}

function button_form(): string
{
    $map = hidden_map();
    $o = '<h3>Hide buttons</h3><p class="muted">Tick a box to hide that button for that role. Hidden buttons also stop working for that role. The developer always sees everything.</p>'
        . form_open('hide_buttons') . '<div class="scroll"><table class="hide"><thead><tr><th>Button</th>';
    foreach (HIDE_ROLES as $label) $o .= '<th>' . $label . '</th>';
    $o .= '</tr></thead><tbody>';
    foreach (BUTTON_LIST as $group => $buttons) {
        $o .= '<tr><th colspan="4">' . h($group) . '</th></tr>';
        foreach ($buttons as $key => $label) {
            $o .= '<tr><td>' . h($label) . '</td>';
            foreach (HIDE_ROLES as $role => $name) $o .= '<td><input type="checkbox" name="hide[' . $role . '][]" value="' . $key . '" aria-label="Hide ' . h($label) . ' for ' . $name . '"' . (in_array($key, $map[$role] ?? [], true) ? ' checked' : '') . '></td>';
            $o .= '</tr>';
        }
    }
    return $o . '</tbody></table></div><button>Save buttons</button></form>';
}

function advance_panel(array $people, array $active, string $week): string
{
    $bosses = active_bosses();
    $o = '<h3>Cash advance</h3>';
    if (!$bosses) return $o . '<p class="muted">Create a boss account first.</p>';
    if ($active) $o .= '<div class="actions">' . popup('advance-new', '+ Add cash advance', form_open('advance') . '<h3>New cash advance</h3>' . select('Who takes it', 'user_id', array_column($active, 'name', 'id'))
        . select('From which boss', 'boss_id', $bosses, me()['id']) . field('Amount (₱)', 'amount', '', 'number', 'required min="1" step="0.01"') . field('Date given', 'advance_date', today(), 'date', 'required max="' . today() . '"')
        . field('Note', 'note', '', 'text', 'maxlength="200"') . '<div class="actions"><button>Save</button><button type="button" class="quiet" data-close>Cancel</button></div></form>', '', 'act:advance') . '</div>';
    $body = [];
    $totals = [];
    foreach ($people as $u) {
        $p = week_pay($u, $week);
        if ($p['released']) {
            foreach (rows('SELECT * FROM ca_payments WHERE user_id = ? AND week_start = ?', [$u['id'], $week]) as $r) {
                $totals[$r['boss_id']] = ($totals[$r['boss_id']] ?? 0) + (float)$r['amount'];
                $body[] = [h($u['name']), h(name_of($r['boss_id'])), '-', money($r['amount']) . ' ' . badge('released'), '-'];
            }
            continue;
        }
        foreach ($p['ca'] as $boss => $c) {
            $totals[$boss] = ($totals[$boss] ?? 0) + $c['take'];
            $chosen = val('SELECT amount FROM ca_plan WHERE user_id = ? AND week_start = ? AND boss_id = ?', [$u['id'], $week, $boss]);
            $form = form_open('advance_plan', ['user_id' => $u['id'], 'boss_id' => $boss, 'week' => $week], false, 'plan')
                . '<input type="number" name="amount" min="0" step="0.01" value="' . h($chosen === null ? '' : num($chosen)) . '" placeholder="all" aria-label="Deduct this week for ' . h($u['name']) . '"><button>Set</button></form>';
            $body[] = [h($u['name']), h(name_of($boss)), money($c['before']), '<b>' . money($c['take']) . '</b>' . $form, money($c['before'] - $c['take'])];
        }
    }
    $o .= '<p class="muted">Week of ' . h($week) . '. The whole balance comes out of the salary. To take less, type the amount and press Set (0 = nothing this week, empty = all). What is left goes to the next week.</p>'
        . table(['Name', 'Boss', 'Owes before', 'Deducted this week', 'Left after'], $body, 'No cash advance to deduct this week.');
    if ($totals) $o .= '<p>Deducted this week, per boss: ' . implode(' · ', array_map(fn($b) => '<b>' . h(name_of($b)) . ':</b> ' . money($totals[$b]), array_keys($totals))) . '</p>';
    return $o;
}
