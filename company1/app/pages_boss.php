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
        . field('Phone', 'phone', '', 'tel', '') . field('Username', 'username') . field('Password', 'password', '', 'password', 'required minlength="8"') . '<button>Create account</button></form></div>';
    return $o . table(['', 'Name', 'Username', 'Role', 'Status', 'Actions'], array_map(function ($u) {
        $actions = '<a class="btn" href="index.php?p=person&amp;id=' . $u['id'] . '">Open</a>';
        if ($u['status'] === 'pending') $actions .= button('Approve', 'account', ['id' => $u['id'], 'do' => 'approve']) . button('Reject', 'account', ['id' => $u['id'], 'do' => 'reject'], 'quiet', 'Reject?');
        return [avatar($u), h($u['name']), h($u['username']), h(ROLES[$u['role']]), badge($u['status']), $actions];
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
        . select('Salary grade (label)', 'grade_id', $grades, $u['grade_id'] ?? 0) . profile_inputs($u) . '<h3>Weekly deductions (₱)</h3>';
    foreach (['ded_sss' => 'SSS', 'ded_philhealth' => 'PhilHealth', 'ded_pagibig' => 'Pag-IBIG', 'ded_tax' => 'Tax', 'ded_other' => 'Other'] as $k => $label)
        $o .= field($label, $k, $u[$k], 'number', 'required min="0" step="0.01"');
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
function popup(string $id, string $label, string $content, string $class = ''): string
{
    return '<button type="button" class="' . $class . '" data-open="' . $id . '">' . h($label) . '</button><dialog id="' . $id . '">' . $content . '</dialog>';
}
function page_teams(): string
{
    $o = '<h2>Teams</h2><div class="actions">' . popup('team-new', '+ Create new team', team_form(null)) . '</div><div class="grid">';
    $teams = rows('SELECT * FROM teams ORDER BY name');
    foreach ($teams as $t) {
        $names = fn($role) => h(implode(', ', array_column(rows('SELECT u.name FROM team_members m JOIN users u ON u.id = m.user_id WHERE m.team_id = ? AND u.role = ? ORDER BY u.name', [$t['id'], $role]), 'name')) ?: 'none');
        $o .= '<div class="card"><h3>' . h($t['name']) . '</h3><p class="muted">' . h($t['site']) . '</p><p><b>4man:</b> ' . $names('foreman') . '</p><p><b>Crew:</b> ' . $names('crew') . '</p><div class="actions">'
            . '<a class="btn" href="index.php?p=attendance&amp;team=' . $t['id'] . '">Attendance and salary</a>' . popup('team-' . $t['id'], 'Edit', team_form($t), 'quiet')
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
    if (feature('pdf') && feature('payslips')) $o .= '<p><a class="btn" href="index.php?pdf=all&amp;week=' . h($monday) . ($team ? '&amp;team=' . $team['id'] : '') . '">Salary of this sheet (PDF)</a></p>';
    $active = array_values(array_filter($people, fn($u) => $u['status'] === 'active'));
    $o .= '<div class="grid">';
    if ($active) $o .= '<details class="card"><summary><b>Edit one day with time in and time out</b></summary>' . form_open('attendance', [], false, 'stack') . attendance_inputs($active)
        . field('Daily rate for this day (empty = normal)', 'daily_rate', '', 'number', 'min="0" step="0.01"') . field('OT rate for this day (empty = normal)', 'ot_rate', '', 'number', 'min="0" step="0.01"') . '<button>Save day</button></form></details>';
    $o .= '<details class="card"><summary><b>Working hours</b></summary>' . form_open('work_rules', [], false, 'stack') . field('Regular hours per day', 'std_hours', setting('std_hours'), 'number', 'required min="1" max="16" step="0.25"')
        . field('Unpaid break (hours), taken off days over 5 hours', 'break_hours', setting('break_hours'), 'number', 'required min="0" max="4" step="0.25"') . '<button>Save working hours</button></form></details></div>';
    return $o;
}
function page_approvals(): string
{
    $o = '<h2>Approvals</h2><h3>Attendance changes from 4man</h3>';
    $o .= table(['Name', 'Date', 'Now recorded', 'New', 'Note', 'Sent by', 'Decision'], array_map(function ($c) {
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
        $body[] = ['<a href="index.php?p=person&amp;id=' . $u['id'] . '">' . h($u['name']) . '</a>', num($p['days']), num($p['hours']), num($p['ot_hours']), money($p['basic']), money($p['ot_pay']), money($p['plus_pay']), money($p['gross']), money($p['total_ded']), money($p['net']), badge($p['released'] ? 'released' : 'estimate')];
    }
    $o = '<h2>Payroll</h2>' . filter_form('payroll', '<label>Week of<input type="date" name="week" value="' . h($monday) . '"></label>')
        . '<p>Week ' . h($monday) . ' to ' . h(add_days($monday, 6)) . '. Total net pay: <b>' . money($total) . '</b></p><div class="actions">'
        . button('Release payslips', 'release', ['week' => $monday], '', 'Release?') . button('Reopen week', 'reopen', ['week' => $monday], 'quiet', 'Reopen?');
    if (feature('pdf')) $o .= '<a class="btn" href="index.php?pdf=all&amp;week=' . h($monday) . '">Salary of everyone (PDF)</a>';
    $o .= '</div><p class="muted">Releasing saves the payslips and locks the attendance for that week.</p>'
        . table(['Name', 'Days', 'Hours', 'OT', 'Basic', 'OT pay', 'Plus', 'Gross', 'Deductions', 'Net', 'Status'], $body);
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
function project_form(?array $p): string
{
    $lines = implode("\n", array_map(fn($m) => implode(', ', $m), json_decode($p['materials'] ?? '[]', true) ?: []));
    return form_open('project', ['id' => $p['id'] ?? 0]) . '<h3>' . h($p['name'] ?? 'New project') . '</h3>' . field('Name', 'name', $p['name'] ?? '') . field('Location', 'location', $p['location'] ?? '') . field('Stage', 'stage', $p['stage'] ?? '')
        . field('Progress %', 'progress', $p['progress'] ?? 0, 'number', 'required min="0" max="100"') . field('Materials, one per line: name, used, planned, unit', 'materials', $lines, 'textarea', '') . '<button>Save project</button></form>';
}
function page_website(): string
{
    $o = '<h2>Website</h2><div class="grid">' . form_open('site_text') . '<h3>Landing page text</h3>' . field('Company name', 'company', setting('company')) . field('Headline', 'hero_title', setting('hero_title'))
        . field('Introduction', 'hero_text', setting('hero_text'), 'textarea') . field('Phone', 'phone', setting('phone')) . field('Email', 'email', setting('email')) . field('Address', 'address', setting('address')) . '<button>Save page</button></form>';
    $o .= form_open('news', [], true) . '<h3>Post an update</h3>' . field('Title', 'title') . field('Text', 'body', '', 'textarea') . field('Picture (optional)', 'image', '', 'file', 'accept="image/jpeg,image/png"') . '<button>Publish</button></form></div>';
    $o .= '<h3>Published updates</h3>' . table(['Date', 'Title', ''], array_map(fn($n) => [h(substr($n['created_at'], 0, 10)), h($n['title']), button('Remove', 'news_delete', ['id' => $n['id']], 'quiet', 'Remove?')], rows('SELECT * FROM news ORDER BY id DESC')));
    $o .= '<h3>Projects</h3><div class="grid">';
    foreach (rows('SELECT * FROM projects ORDER BY id') as $p) $o .= '<div>' . project_form($p) . button('Delete project', 'project_delete', ['id' => $p['id']], 'quiet', 'Delete?') . '</div>';
    return $o . '<div>' . project_form(null) . '</div></div>';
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
    return $o . '<div class="card"><h3>All users</h3><p><a class="btn" href="index.php?p=people">See, create and manage all accounts</a></p><p class="muted">Use "Log in as" on a person to do anything they can do.</p></div></div>';
}
