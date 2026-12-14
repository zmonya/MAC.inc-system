<?php
// Every change to data goes through here. Each entry lists who may do it and which switch controls it.
declare(strict_types=1);

const GUEST = [];                                  // no login needed
const ALL = ['crew', 'foreman', 'boss'];           // developer is always allowed
const WORKERS = ['crew', 'foreman'];
const BOSS = ['boss'];
const FOREMAN = ['foreman'];
const DEV = ['developer'];

function actions(): array
{
    return [
        // name => [who, feature switch, handler]
        'login' => [GUEST, null, 'act_login'], 'register' => [GUEST, 'registration', 'act_register'], 'inquiry' => [GUEST, 'inquiries', 'act_inquiry'],
        'logout' => [ALL, null, 'act_logout'], 'stop_impersonate' => [ALL, null, 'act_stop_impersonate'],
        'profile' => [ALL, null, 'act_profile'], 'photo' => [ALL, 'photos', 'act_photo'], 'password' => [ALL, null, 'act_password'],
        'request' => [WORKERS, null, 'act_request'], 'cancel_request' => [WORKERS, null, 'act_cancel_request'],
        'sheet' => [['foreman', 'boss'], null, 'act_sheet'],
        'name' => [ALL, null, 'act_name'], 'decide_name' => [['foreman', 'boss'], null, 'act_decide_name'],
        'user_edit' => [DEV, null, 'act_user_edit'], 'rename_user' => [DEV, null, 'act_rename_user'],
        'advance' => [BOSS, null, 'act_advance'], 'advance_delete' => [BOSS, null, 'act_advance_delete'], 'advance_plan' => [BOSS, null, 'act_advance_plan'],
        'equipment' => [FOREMAN, 'equipment', 'act_equipment'],
        'update' => [FOREMAN, 'messaging', 'act_update'], 'message' => [BOSS, 'messaging', 'act_message'],
        'account' => [BOSS, null, 'act_account'], 'person_save' => [BOSS, null, 'act_person_save'], 'salary' => [BOSS, null, 'act_salary'],
        'grade' => [BOSS, null, 'act_grade'], 'team_save' => [BOSS, null, 'act_team_save'], 'team_delete' => [BOSS, null, 'act_team_delete'],
        'attendance' => [BOSS, null, 'act_attendance'], 'attendance_delete' => [BOSS, null, 'act_attendance_delete'], 'work_rules' => [BOSS, null, 'act_work_rules'],
        'decide_change' => [BOSS, null, 'act_decide_change'], 'decide_request' => [BOSS, null, 'act_decide_request'], 'decide_equipment' => [BOSS, 'equipment', 'act_decide_equipment'],
        'release' => [BOSS, 'payslips', 'act_release'], 'reopen' => [BOSS, 'payslips', 'act_reopen'],
        'inquiry_done' => [BOSS, null, 'act_inquiry_done'], 'inquiry_delete' => [BOSS, null, 'act_inquiry_delete'],
        // website editor
        'edit_text' => [BOSS, null, 'act_edit_text'], 'post_add' => [BOSS, null, 'act_post_add'], 'post_delete' => [BOSS, null, 'act_post_delete'],
        'project_add' => [BOSS, null, 'act_project_add'], 'pin' => [BOSS, null, 'act_pin'], 'reorder' => [BOSS, null, 'act_reorder'],
        'section_add' => [BOSS, null, 'act_section_add'], 'section_toggle' => [BOSS, null, 'act_section_toggle'], 'section_delete' => [BOSS, null, 'act_section_delete'],
        'photo_add' => [BOSS, null, 'act_photo_add'], 'logo_remove' => [BOSS, null, 'act_logo_remove'], 'photo_delete' => [['foreman', 'boss'], null, 'act_photo_delete'],
        // projects, inventory, receipts
        'project' => [BOSS, null, 'act_project'], 'project_delete' => [BOSS, null, 'act_project_delete'], 'project_update' => [['foreman', 'boss'], null, 'act_project_update'],
        'item_save' => [['foreman', 'boss'], null, 'act_item_save'], 'item_move' => [['foreman', 'boss'], null, 'act_item_move'], 'item_delete' => [BOSS, null, 'act_item_delete'],
        'inv_request' => [['foreman', 'boss'], null, 'act_inv_request'], 'inv_cancel' => [['foreman', 'boss'], null, 'act_inv_cancel'],
        'inv_decide' => [BOSS, null, 'act_inv_decide'], 'inv_deliver' => [BOSS, null, 'act_inv_deliver'],
        'receipt_save' => [['foreman', 'boss'], null, 'act_receipt_save'], 'receipt_delete' => [BOSS, null, 'act_receipt_delete'],
        'hide_buttons' => [DEV, null, 'act_hide_buttons'],
        'system' => [DEV, null, 'act_system'], 'create_user' => [DEV, null, 'act_create_user'], 'import_users' => [DEV, null, 'act_import_users'], 'impersonate' => [DEV, null, 'act_impersonate'],
        'broadcast' => [DEV, null, 'act_broadcast'],
    ];
}

// ---------- visitors ----------
function act_login(): string
{
    $username = strtolower(in_text('username', 30));
    throttle('login-all', 40);                     // per address, never reset
    throttle("login-$username", 8);                 // per account
    $password = $_POST['password'] ?? '';
    $u = row('SELECT * FROM users WHERE username = ?', [$username]);
    if (!$u || !is_string($password) || !password_verify($password, $u['pass']) || ($_POST['role'] ?? '') !== $u['role'])
        throw new AppError('Wrong role, username or password.');
    if ($u['status'] === 'pending') throw new AppError('Your account is still waiting for the boss to approve it.');
    if ($u['status'] !== 'active') throw new AppError('This account is no longer active.');
    if (setting('locked') === '1' && $u['role'] !== 'developer') throw new AppError('The system is locked at the moment.');
    q('DELETE FROM throttle WHERE k = ?', [substr("login-$username:" . ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 100)]);
    unset($_SESSION['dev_id']);
    sign_in($u);
    me(true);
    log_action('login', 'logged in');
    return 'p=' . home_page($u['role']);
}
function home_page(string $role): string { return ['crew' => 'pay', 'foreman' => 'pay', 'boss' => 'dashboard', 'developer' => 'system'][$role]; }

function new_password(string $k = 'password'): string
{
    $p = $_POST[$k] ?? '';
    if (!is_string($p) || strlen($p) < 8 || strlen($p) > 72) throw new AppError('The password must have 8 to 72 characters.');
    return password_hash($p, PASSWORD_DEFAULT);
}
function insert_user(string $role, string $status): int
{
    $username = strtolower(in_text('username', 30));
    if (!preg_match('/^[a-z0-9_.-]{3,30}$/', $username)) throw new AppError('Username: 3 to 30 letters, numbers, dot, dash or underscore.');
    if (val('SELECT 1 FROM users WHERE username = ?', [$username])) throw new AppError('That username is already taken.');
    q('INSERT INTO users (username, pass, role, status, name, position, phone, created_at) VALUES (?,?,?,?,?,?,?,?)',
        [$username, new_password(), $role, $status, in_text('name', 100), in_text('position', 80, false), in_text('phone', 40, false), now()]);
    return (int)db()->lastInsertId();
}
function act_register(): string
{
    throttle('register', 5);
    if (($_POST['password'] ?? '') !== ($_POST['password_again'] ?? null)) throw new AppError('The two passwords are not the same.');
    insert_user('crew', 'pending');
    flash('Account created. You can log in after the boss approves it.');
    return 'p=login';
}
function act_inquiry(): string
{
    throttle('inquiry', 5);
    $email = in_text('email', 120);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new AppError('Please enter a valid email address.');
    q('INSERT INTO inquiries (name, phone, email, address, message, status, created_at) VALUES (?,?,?,?,?,?,?)',
        [in_text('name', 100), in_text('phone', 40), $email, in_text('address', 200), in_text('message', 2000), 'new', now()]);
    flash('Thank you. Your inquiry was sent.');
    return 'p=home';
}

// ---------- own account ----------
function act_logout(): string { $_SESSION = []; session_regenerate_id(true); return 'p=login'; }
function act_stop_impersonate(): ?string
{
    $dev = row("SELECT * FROM users WHERE id = ? AND role = 'developer' AND status = 'active'", [$_SESSION['dev_id'] ?? 0]);
    unset($_SESSION['dev_id']);
    if (!$dev) return act_logout();
    sign_in($dev);
    return 'p=people';
}
function profile_fields(int $id): void
{
    q('UPDATE users SET gcash=?, gcash_name=?, phone=?, address=?, sss=?, pagibig=?, tin=?, philhealth=? WHERE id=?', [seal(in_text('gcash', 30, false)), in_text('gcash_name', 100, false), in_text('phone', 40, false), in_text('address', 200, false),
        seal(in_text('sss', 30, false)), seal(in_text('pagibig', 30, false)), seal(in_text('tin', 30, false)), seal(in_text('philhealth', 30, false)), $id]);
}
function act_profile(): void { profile_fields((int)me()['id']); log_action('profile', 'updated own details'); flash('Your details were saved.'); }
function act_photo(): void
{
    $name = save_image('photo', 500);
    if (!$name) throw new AppError('Choose a picture first.');
    drop_image(me()['photo']);
    q('UPDATE users SET photo = ? WHERE id = ?', [$name, me()['id']]);
    flash('Photo updated.');
}
function act_password(): void
{
    throttle('password', 10);
    if (!password_verify((string)($_POST['current'] ?? ''), me()['pass'])) throw new AppError('Your current password is wrong.');
    $hash = new_password();
    q('UPDATE users SET pass = ? WHERE id = ?', [$hash, me()['id']]);
    $_SESSION['stamp'] = substr(hash('sha256', $hash), 0, 16);
    log_action('password', 'changed own password');
    flash('Password changed.');
}

// ---------- crew and 4man ----------
function own_worker(): array
{
    if (!in_array(me()['role'], WORKERS, true)) throw new AppError('Only crew and 4man have requests. Use "Log in as" to act for a person.');
    return me();
}
function act_request(): void
{
    $u = own_worker();
    $type = in_text('type', 10);
    if (!in_array($type, ['salary', 'ot', 'recheck', 'advance'], true)) throw new AppError('Unknown request.');
    need_feature($type . '_requests');
    $date = null; $amount = null; $hours = null; $boss = null;
    if ($type === 'salary') $amount = in_num('amount', 1, 100000);
    elseif ($type === 'advance') { $amount = in_num('amount', 1, 100000); $boss = boss_id(in_int('boss_id')); }
    else {
        $date = in_date('work_date');
        if ($date > today()) throw new AppError('Choose today or a past date.');
    }
    if ($type === 'ot') { $hours = in_num('hours', 0.25, 16); ensure_open((int)$u['id'], $date); }
    if (val("SELECT 1 FROM requests WHERE user_id = ? AND type = ? AND status = 'pending' AND (work_date <=> ?) AND (boss_id <=> ?)", [$u['id'], $type, $date, $boss]))
        throw new AppError('You already have a pending request like this.');
    q('INSERT INTO requests (user_id, type, work_date, amount, hours, boss_id, reason, status, created_at) VALUES (?,?,?,?,?,?,?,?,?)',
        [$u['id'], $type, $date, $amount, $hours, $boss, in_text('reason', 500), 'pending', now()]);
    log_action('request', "sent a $type request");
    flash('Request sent to the boss.');
}
function act_cancel_request(): void
{
    q("DELETE FROM requests WHERE id = ? AND user_id = ? AND status = 'pending'", [in_int('id'), me()['id']]);
    flash('Request cancelled.');
}

// ---------- 4man ----------
// Saves the changed cells of the attendance sheet. Keys are "person|field|date".
function act_sheet(): void
{
    $changes = json_decode(in_text('changes', 200000), true);
    if (!is_array($changes) || !$changes) throw new AppError('Nothing was changed.');
    // A 4man edits attendance like a boss. Money boxes stay with the boss.
    $boss = has_role('boss');
    if (!$boss) need_feature('foreman_attendance');
    $days = []; $weeks = []; $advances = []; $given = [];
    foreach ($changes as $key => $v) {
        $parts = explode('|', (string)$key);
        if (count($parts) !== 3 || !is_string($v) || !valid_date($parts[2])) throw new AppError('The sheet data is not valid. Reload the page.');
        [$uid, $field, $date] = $parts;
        if ($field === 'day') {
            if (!preg_match('/^(|X|(1|0\.5)(x[23])?)$/', $v)) throw new AppError('A day can only be 1, 0.5, X or empty.');
            [$mark, $mult] = explode('x', $v . (str_contains($v, 'x') ? '' : 'x1'), 2) + [1 => '1'];
            if ($v === 'X') { $mark = 'X'; $mult = 1; }
            $days[$uid][$date]['value'] = $v === '' ? 'clear' : ($mark === 'X' ? 0.0 : (float)$mark);
            $days[$uid][$date]['mult'] = (int)$mult;
        } elseif ($field === 'ot') {
            if ($v !== '' && (!is_numeric($v) || $v < 0 || $v > 16)) throw new AppError('OT hours must be from 0 to 16.');
            $days[$uid][$date]['ot'] = round((float)$v, 2);
        } elseif (in_array($field, ['plus', 'ded'], true) && $boss) {
            if ($v !== '' && (!is_numeric($v) || $v < 0 || $v > 100000)) throw new AppError('PLUS and deduction must be 0 or more.');
            $weeks[$uid][week_start($date)][$field] = $v === '' ? null : round((float)$v, 2);
        } elseif (preg_match('/^adv(\d+)$/', $field, $m) && $boss && !is_hidden('act:advance') && (is_dev() || (int)$m[1] === (int)me()['id'])) {
            if ($v !== '' && (!is_numeric($v) || $v < 0 || $v > 100000)) throw new AppError('The cash advance must be 0 or more.');
            $given[] = [(int)$uid, (int)$m[1], week_start($date), round((float)$v, 2)];
        } elseif (preg_match('/^ca(\d+)$/', $field, $m) && $boss && !is_hidden('act:advance_plan')) {
            if ($v !== '' && (!is_numeric($v) || $v < 0 || $v > 100000)) throw new AppError('The cash advance deduction must be 0 or more.');
            $advances[] = [(int)$uid, (int)$m[1], week_start($date), $v === '' ? null : round((float)$v, 2)];
        } else throw new AppError('You do not have permission to change that.');
    }
    db()->beginTransaction();
    foreach ($days as $uid => $dates) {
        $u = person((int)$uid);
        if (!$boss && $u['role'] !== 'crew' && (int)$u['id'] !== (int)me()['id']) throw new AppError('A 4man can only edit crew attendance and their own.');
        foreach ($dates as $date => $c) {
            apply_cell((int)$uid, $date, $c['value'] ?? null, $c['ot'] ?? null, $c['mult'] ?? null);
            if (!$boss) {
                q("UPDATE att_changes SET status = 'replaced' WHERE user_id = ? AND work_date = ? AND status = 'pending'", [$uid, $date]);
                log_action('attendance', "4man changed $date of {$u['name']}");
            }
        }
    }
    foreach ($weeks as $uid => $list) {
        $u = manageable((int)$uid);
        foreach ($list as $start => $c) {
            ensure_open((int)$uid, $start);
            q('INSERT IGNORE INTO week_extras (user_id, week_start) VALUES (?,?)', [$uid, $start]);
            foreach (['plus' => 'plus_pay', 'ded' => 'deduction'] as $f => $col)
                if (array_key_exists($f, $c)) q("UPDATE week_extras SET $col = ? WHERE user_id = ? AND week_start = ?", [$c[$f], $uid, $start]);
            log_action('payroll', "changed PLUS/deduction of {$u['name']} for week $start");
        }
    }
    foreach ($given as [$uid, $from, $week, $amount]) set_week_advance($uid, $from, $week, $amount);
    foreach ($advances as [$uid, $from, $week, $amount]) plan_advance($uid, $from, $week, $amount);
    db()->commit();
    flash('Sheet saved.');
}

// ---------- names ----------
function act_name(): void
{
    $name = in_text('name', 100);
    $u = me();
    if ($name === $u['name']) throw new AppError('That is already your name.');
    if (!in_array($u['role'], WORKERS, true)) {
        q('UPDATE users SET name = ? WHERE id = ?', [$name, $u['id']]);
        log_action('name', "changed own name to $name");
        flash('Name changed.');
        return;
    }
    q("UPDATE requests SET status = 'replaced' WHERE user_id = ? AND type = 'name' AND status = 'pending'", [$u['id']]);
    q('INSERT INTO requests (user_id, type, reason, new_name, status, created_at) VALUES (?,?,?,?,?,?)', [$u['id'], 'name', 'Name change', $name, 'pending', now()]);
    log_action('request', "asked to change name to $name");
    flash('Sent for approval. Your name changes after the boss or a 4man approves it.');
}
function act_decide_name(): void
{
    $r = row("SELECT * FROM requests WHERE id = ? AND type = 'name' AND status = 'pending'", [in_int('id')]);
    if (!$r) throw new AppError('This was already decided.');
    $u = person((int)$r['user_id']);
    if (!has_role('boss') && ($u['role'] !== 'crew' || (int)$u['id'] === (int)me()['id'])) throw new AppError('A 4man can only approve the names of crew.');
    $ok = in_text('decision', 10) === 'approve';
    if ($ok) q('UPDATE users SET name = ? WHERE id = ?', [$r['new_name'], $u['id']]);
    q('UPDATE requests SET status = ?, decided_by = ?, decided_at = ? WHERE id = ?', [$ok ? 'approved' : 'rejected', me()['id'], now(), $r['id']]);
    log_action('request', ($ok ? 'approved' : 'rejected') . " name change of {$u['name']} to {$r['new_name']}");
    flash($ok ? 'Name changed.' : 'Name change rejected.');
}

// ---------- developer: account details ----------
function act_user_edit(): void
{
    $u = person(in_int('id'));
    $username = free_username((int)$u['id']);
    $role = in_text('role', 10);
    if (!isset(ROLES[$role])) throw new AppError('Choose a role.');
    if ((int)$u['id'] === (int)me()['id'] && $role !== $u['role']) throw new AppError('You cannot change your own role.');
    q('UPDATE users SET username = ?, name = ?, role = ?, phone = ? WHERE id = ?', [$username, in_text('name', 100), $role, in_text('phone', 40, false), $u['id']]);
    log_action('account', "edited account of {$u['name']}");
    flash('Account updated.');
}

function act_equipment(): void
{
    q('INSERT INTO equipment (user_id, site, item, qty, needed_by, note, status, created_at) VALUES (?,?,?,?,?,?,?,?)',
        [me()['id'], in_text('site', 100), in_text('item', 150), (int)in_num('quantity', 1, 100000), in_date('needed_by', false), in_text('note', 300, false), 'pending', now()]);
    flash('Equipment request sent.');
}
function send_message(?int $to, string $audience): void
{
    q('INSERT INTO messages (from_id, to_id, audience, body, created_at) VALUES (?,?,?,?,?)', [me()['id'], $to, $audience, in_text('body', 2000), now()]);
    flash('Message sent.');
}
function act_update(): void { send_message(null, 'boss'); }
function act_message(): void
{
    if (($_POST['to'] ?? '') === 'all') { send_message(null, 'foremen'); return; }
    $u = person(in_int('to'));
    if ($u['role'] !== 'foreman') throw new AppError('Choose a 4man.');
    send_message((int)$u['id'], 'user');
}
function act_broadcast(): void { send_message(null, 'all'); }

// ---------- boss: people ----------
function act_account(): string
{
    $u = manageable(in_int('id'));
    if ((int)$u['id'] === (int)me()['id']) throw new AppError('You cannot do this to your own account.');
    $do = in_text('do', 12);
    $set = fn(string $col, string $v) => q("UPDATE users SET $col = ? WHERE id = ?", [$v, $u['id']]);
    if ($do === 'approve' && $u['status'] === 'pending') $set('status', 'active');
    elseif ($do === 'reject' && $u['status'] === 'pending') q('DELETE FROM users WHERE id = ?', [$u['id']]);
    elseif ($do === 'disable') $set('status', 'inactive');
    elseif ($do === 'enable') $set('status', 'active');
    elseif ($do === 'promote' && $u['role'] === 'crew' && $u['status'] === 'active') $set('role', 'foreman');
    elseif ($do === 'demote' && $u['role'] === 'foreman') $set('role', 'crew');
    elseif ($do === 'reset') { q('UPDATE users SET pass = ? WHERE id = ?', [new_password(), $u['id']]); }
    else throw new AppError('That is not possible for this account.');
    log_action('account', "$do: {$u['name']}");
    flash('Done.');
    return $do === 'reject' ? 'p=people' : "p=person&id={$u['id']}";
}
function act_person_save(): void
{
    $u = manageable(in_int('id'));
    $grade = (int)($_POST['grade_id'] ?? 0);
    q('UPDATE users SET name=?, position=?, date_hired=?, grade_id=?, ded_sss=?, ded_philhealth=?, ded_pagibig=?, ded_tax=?, ded_other=? WHERE id=?', [
        in_text('name', 100), in_text('position', 80, false), in_date('date_hired', false), $grade && val('SELECT 1 FROM grades WHERE id = ?', [$grade]) ? $grade : null,
        in_num('ded_sss', 0, 100000), in_num('ded_philhealth', 0, 100000), in_num('ded_pagibig', 0, 100000), in_num('ded_tax', 0, 100000), in_num('ded_other', 0, 100000), $u['id']]);
    if (in_text('plus_day', 12, false) !== '') q('UPDATE users SET plus_day = ? WHERE id = ?', [in_num('plus_day', 0, 10000), $u['id']]);
    profile_fields((int)$u['id']);
    log_action('person', "edited profile of {$u['name']}");
    flash('Profile saved.');
}
function act_salary(): void
{
    $u = manageable(in_int('id'));
    $grade = (int)($_POST['grade_id'] ?? 0);
    $g = $grade ? row('SELECT * FROM grades WHERE id = ?', [$grade]) : null;
    // A chosen grade fills in the rates; otherwise the typed rates are used.
    $daily = $g ? (float)$g['daily_rate'] : in_num('daily_rate', 1, 100000);
    $ot = $g ? (float)$g['ot_rate'] : (in_text('ot_rate', 12, false) === '' ? ot_default($daily) : in_num('ot_rate', 0, 20000));
    if ($g) q('UPDATE users SET grade_id = ? WHERE id = ?', [$g['id'], $u['id']]);
    else q('UPDATE users SET grade_id = NULL WHERE id = ?', [$u['id']]);
    set_salary((int)$u['id'], $daily, $ot, in_date('effective'), in_text('reason', 200, false));
    flash('Salary saved.');
}
function act_grade(): void
{
    $args = [in_text('name', 60), in_num('daily_rate', 1, 100000), in_num('ot_rate', 0, 20000)];
    $id = (int)($_POST['id'] ?? 0);
    if ($id) q('UPDATE grades SET name=?, daily_rate=?, ot_rate=? WHERE id=?', [...$args, $id]);
    else q('INSERT INTO grades (name, daily_rate, ot_rate) VALUES (?,?,?)', $args);
    flash('Salary grade saved. It applies when you next give the grade to a person.');
}

// ---------- boss: teams ----------
function act_team_save(): string
{
    $name = in_text('name', 80);
    $site = in_text('site', 100, false);
    $ids = array_unique(array_map('intval', (array)($_POST['members'] ?? [])));
    $roles = array_column(staff(), 'role', 'id');
    $ids = array_values(array_filter($ids, fn($i) => isset($roles[$i])));
    $count = array_count_values(array_map(fn($i) => $roles[$i], $ids));
    if (empty($count['foreman']) || empty($count['crew'])) throw new AppError('A team needs at least 1 4man and 1 crew.');
    $id = (int)($_POST['id'] ?? 0);
    db()->beginTransaction();
    if ($id && val('SELECT 1 FROM teams WHERE id = ?', [$id])) q('UPDATE teams SET name=?, site=? WHERE id=?', [$name, $site, $id]);
    else { q('INSERT INTO teams (name, site) VALUES (?,?)', [$name, $site]); $id = (int)db()->lastInsertId(); }
    q('DELETE FROM team_members WHERE team_id = ?', [$id]);
    foreach ($ids as $uid) q('INSERT INTO team_members (team_id, user_id) VALUES (?,?)', [$id, $uid]);
    db()->commit();
    log_action('team', "saved team $name");
    flash('Team saved.');
    return 'p=teams';
}
function act_team_delete(): void
{
    $id = in_int('id');
    q('DELETE FROM team_members WHERE team_id = ?', [$id]);
    q('DELETE FROM teams WHERE id = ?', [$id]);
    flash('Team deleted.');
}

// ---------- boss: attendance and requests ----------
function act_attendance(): void
{
    $uid = in_int('user_id');
    $date = in_date('work_date');
    $rates = null;
    if (in_text('daily_rate', 12, false) !== '' || in_text('ot_rate', 12, false) !== '') {
        $current = row('SELECT daily_rate, ot_rate FROM attendance WHERE user_id = ? AND work_date = ?', [$uid, $date]) ?? rate_for($uid, $date);
        $rates = [
            'daily_rate' => in_text('daily_rate', 12, false) !== '' ? in_num('daily_rate', 0, 100000) : ($current['daily_rate'] ?? 0),
            'ot_rate' => in_text('ot_rate', 12, false) !== '' ? in_num('ot_rate', 0, 20000) : ($current['ot_rate'] ?? 0),
        ];
    }
    $ot = in_text('ot_hours', 6, false) === '' ? null : in_num('ot_hours', 0, 16);
    $mult = in_text('mult', 2, false) === '' ? null : (int)in_num('mult', 1, 3);
    save_attendance($uid, $date, in_time('time_in'), in_time('time_out'), $ot, in_text('note', 200, false), $rates, $mult);
    flash('Attendance saved.');
}
function act_attendance_delete(): void
{
    $a = row('SELECT * FROM attendance WHERE id = ?', [in_int('id')]);
    if (!$a) throw new AppError('Record not found.');
    person((int)$a['user_id']);
    ensure_open((int)$a['user_id'], $a['work_date']);
    q('DELETE FROM attendance WHERE id = ?', [$a['id']]);
    log_action('attendance', "deleted {$a['work_date']} for " . name_of($a['user_id']));
    flash('Attendance deleted.');
}
function act_work_rules(): void
{
    $std = in_num('std_hours', 1, 16);
    $break = in_num('break_hours', 0, 4);
    set_setting('std_hours', (string)$std);
    set_setting('break_hours', (string)$break);
    log_action('rules', "work hours $std, break $break");
    flash('Working hours saved. They apply to attendance saved from now on.');
}
function act_decide_change(): void
{
    $c = row("SELECT * FROM att_changes WHERE id = ? AND status = 'pending'", [in_int('id')]);
    if (!$c) throw new AppError('This was already decided.');
    $ok = in_text('decision', 10) === 'approve';
    // Requests made with the earlier version carry times; sheet requests carry a day value.
    if ($ok && $c['time_in']) save_attendance((int)$c['user_id'], $c['work_date'], substr($c['time_in'], 0, 5), substr($c['time_out'], 0, 5), $c['ot_hours'] === null ? null : (float)$c['ot_hours'], $c['note']);
    elseif ($ok) apply_cell((int)$c['user_id'], $c['work_date'], $c['day_value'] === null ? null : (float)$c['day_value'], $c['ot_hours'] === null ? null : (float)$c['ot_hours']);
    q('UPDATE att_changes SET status=?, decided_by=?, decided_at=? WHERE id=?', [$ok ? 'approved' : 'rejected', me()['id'], now(), $c['id']]);
    flash($ok ? 'Attendance approved.' : 'Attendance change rejected.');
}
function act_decide_request(): void
{
    $r = row("SELECT * FROM requests WHERE id = ? AND status = 'pending'", [in_int('id')]);
    if (!$r) throw new AppError('This was already decided.');
    person((int)$r['user_id']);
    if ($r['type'] === 'name') { act_decide_name(); return; }
    // Cash advance belongs to one boss, so only that boss (or the developer) decides.
    if ($r['type'] === 'advance' && !is_dev() && (int)$r['boss_id'] !== (int)me()['id']) throw new AppError('Only ' . name_of($r['boss_id']) . ' can decide this cash advance.');
    $ok = in_text('decision', 10) === 'approve';
    $note = in_text('note', 200, false);
    db()->beginTransaction();
    // Claim the request first, so that two clicks cannot pay it twice.
    if (!q("UPDATE requests SET status=?, decided_by=?, decision_note=?, decided_at=? WHERE id=? AND status='pending'", [$ok ? 'approved' : 'rejected', me()['id'], $note, now(), $r['id']])->rowCount())
        throw new AppError('This was already decided.');
    if ($ok && $r['type'] === 'advance')
        record_advance((int)$r['user_id'], boss_id((int)$r['boss_id']), in_num('amount', 1, 100000), today(), mb_substr($r['reason'], 0, 200));
    if ($ok && $r['type'] === 'salary')
        set_salary((int)$r['user_id'], $d = in_num('daily_rate', 1, 100000), in_text('ot_rate', 12, false) === '' ? ot_default($d) : in_num('ot_rate', 0, 20000), in_date('effective'), 'Approved salary increase request');
    if ($ok && $r['type'] === 'salary') q('UPDATE users SET grade_id = NULL WHERE id = ?', [$r['user_id']]);
    if ($ok && $r['type'] === 'ot') set_ot((int)$r['user_id'], $r['work_date'], in_num('hours', 0.25, 16));
    db()->commit();
    log_action('request', ($ok ? 'approved' : 'rejected') . " {$r['type']} request of " . name_of($r['user_id']));
    flash($ok ? 'Request approved.' : 'Request rejected.');
}
function act_decide_equipment(): void
{
    $status = in_text('decision', 10);
    if (!in_array($status, ['approved', 'rejected', 'delivered'], true)) throw new AppError('Unknown choice.');
    q('UPDATE equipment SET status = ? WHERE id = ?', [$status, in_int('id')]);
    flash('Equipment request updated.');
}

// ---------- boss: payroll ----------
function posted_week(): string
{
    $monday = week_start(in_date('week'));
    return $monday;
}
function act_release(): void
{
    $monday = posted_week();
    if (today() < add_days($monday, 6)) throw new AppError('A week can be released from its Saturday onwards.');
    if (val("SELECT 1 FROM att_changes WHERE status = 'pending' AND work_date BETWEEN ? AND ?", [$monday, add_days($monday, 6)]))
        throw new AppError('Approve or reject the pending attendance changes for this week first.');
    $count = 0;
    db()->beginTransaction();
    foreach (staff("status IN ('active','inactive')") as $u) {
        $p = week_pay($u, $monday);
        if ($p['released'] || $p['gross'] <= 0) continue;
        q('INSERT INTO payslips (ca_deduct, plus_pay, user_id, week_start, days, hours, ot_hours, basic, ot_pay, gross, ded_sss, ded_philhealth, ded_pagibig, ded_tax, ded_other, total_ded, net, released_by, released_at)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [$p['ca_deduct'], $p['plus_pay'], $u['id'], $monday, $p['days'], $p['hours'], $p['ot_hours'], $p['basic'], $p['ot_pay'], $p['gross'],
            $p['ded_sss'], $p['ded_philhealth'], $p['ded_pagibig'], $p['ded_tax'], $p['ded_other'], $p['total_ded'], $p['net'], me()['id'], now()]);
        foreach ($p['ca'] as $boss => $c)
            if ($c['take'] > 0) q('INSERT INTO ca_payments (user_id, week_start, boss_id, amount) VALUES (?,?,?,?)', [$u['id'], $monday, $boss, $c['take']]);
        $count++;
    }
    db()->commit();
    log_action('payroll', "released $count payslips for week $monday");
    flash($count ? "$count payslips released." : 'There was nothing new to release.');
}
function act_reopen(): void
{
    $monday = posted_week();
    q('DELETE FROM payslips WHERE week_start = ?', [$monday]);
    q('DELETE FROM ca_payments WHERE week_start = ?', [$monday]);
    log_action('payroll', "reopened week $monday");
    flash('Week reopened. Release it again after your corrections.');
}

// ---------- boss: inquiries and website ----------
function act_inquiry_done(): void { q("UPDATE inquiries SET status = 'done' WHERE id = ?", [in_int('id')]); flash('Marked as handled.'); }
function act_inquiry_delete(): void { q('DELETE FROM inquiries WHERE id = ?', [in_int('id')]); flash('Inquiry deleted.'); }
// ---------- developer ----------
function act_system(): void
{
    foreach (FEATURES as $k => $_) set_setting("f_$k", empty($_POST["f_$k"]) ? '0' : '1');
    foreach (['accent', 'night_bg', 'day_bg'] as $k) {
        $v = in_text($k, 7);
        if (!preg_match('/^#[0-9a-f]{6}$/i', $v)) throw new AppError('Choose a valid color.');
        set_setting($k, $v);
    }
    set_setting('locked', empty($_POST['locked']) ? '0' : '1');
    log_action('system', 'changed system settings' . (empty($_POST['locked']) ? '' : ' (system locked)'));
    flash('System settings saved.');
}
function act_create_user(): string
{
    $role = in_text('role', 10);
    if (!isset(ROLES[$role])) throw new AppError('Choose a role.');
    $id = insert_user($role, 'active');
    log_action('account', "created $role account #$id");
    flash('Account created.');
    return "p=person&id=$id";
}
// Rows of the first sheet of an .xlsx file, or of a .csv file, as arrays of text.
function sheet_rows(array $f): array
{
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 1024 * 1024) throw new AppError('The file must be smaller than 1 MB.');
    $data = (string)file_get_contents($f['tmp_name']);
    if (strncmp($data, "PK", 2) !== 0) {                       // CSV
        if (strncmp($data, "\xEF\xBB\xBF", 3) === 0) $data = substr($data, 3);
        if (!mb_check_encoding($data, 'UTF-8')) $data = mb_convert_encoding($data, 'UTF-8', 'Windows-1252');
        if (str_contains($data, "\0")) throw new AppError('Choose an Excel (.xlsx) or CSV file.');
        $lines = preg_split('/\r\n|\n|\r/', $data);
        $sep = ','; foreach ([';', "\t"] as $s) if (substr_count($lines[0], $s) > substr_count($lines[0], $sep)) $sep = $s;
        return array_map(fn($line) => array_map('strval', str_getcsv($line, $sep, '"', '')), $lines);
    }
    if (!class_exists('ZipArchive') || !function_exists('simplexml_load_string')) throw new AppError('This server cannot open .xlsx. In Excel use "Save as" CSV and upload that.');
    $zip = new ZipArchive();
    if ($zip->open($f['tmp_name']) !== true) throw new AppError('That Excel file could not be opened.');
    $read = function (string $name) use ($zip) {
        $stat = $zip->statName($name);
        if (!$stat) return null;
        if ($stat['size'] > 8 * 1024 * 1024) throw new AppError('The Excel file is too large.');
        $xml = simplexml_load_string((string)$zip->getFromName($name), SimpleXMLElement::class, LIBXML_NONET);
        if ($xml === false) throw new AppError('That Excel file could not be read.');
        return $xml;
    };
    $text = function (SimpleXMLElement $node): string {       // plain text, or text in styled pieces
        $out = (string)$node->t;
        foreach (($node->r ?? []) as $run) $out .= (string)$run->t;
        return $out;
    };
    $shared = [];
    if ($xml = $read('xl/sharedStrings.xml')) foreach (($xml->si ?? []) as $si) $shared[] = $text($si);
    $sheet = $read('xl/worksheets/sheet1.xml');
    for ($i = 0; !$sheet && $i < $zip->numFiles; $i++)
        if (preg_match('~^xl/worksheets/[^/]+\.xml$~', (string)$zip->getNameIndex($i))) $sheet = $read($zip->getNameIndex($i));
    if (!$sheet) throw new AppError('The Excel file has no sheet.');
    $out = [];
    foreach (($sheet->sheetData->row ?? []) as $row) {
        $cells = []; $next = 0;
        foreach ($row->c as $c) {
            $col = $next;
            if (preg_match('/^([A-Z]{1,2})\d+$/', (string)$c['r'], $m)) { $col = 0; foreach (str_split($m[1]) as $ch) $col = $col * 26 + ord($ch) - 64; $col--; }
            $next = $col + 1;
            if ($col > 20) continue;
            $type = (string)$c['t']; $value = (string)$c->v;
            if ($type === 's') $value = $shared[(int)$value] ?? '';
            elseif ($type === 'inlineStr') $value = $text($c->is);
            elseif ($type === '' && is_numeric($value) && stripos($value, 'e') !== false) $value = rtrim(rtrim(sprintf('%.4F', (float)$value), '0'), '.');
            $cells[$col] = $value;
        }
        $line = [];
        for ($i = 0, $last = $cells ? max(array_keys($cells)) : -1; $i <= $last; $i++) $line[] = $cells[$i] ?? '';
        $out[] = $line;
        if (count($out) > 1000) break;
    }
    return $out;
}
function username_from(string $name): string
{
    $name = strtr(mb_strtolower($name), ['ñ' => 'n', 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
    $name = preg_replace(['/\s+/', '/[^a-z0-9_.-]/', '/\.{2,}/'], ['.', '', '.'], trim($name));
    return substr(trim($name, '.'), 0, 30);
}
function act_import_users(): void
{
    $f = $_FILES['sheet'] ?? null;
    if (!$f || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) throw new AppError('Choose the Excel file first.');
    $start = in_date('effective');
    $lines = sheet_rows($f);
    // Find the columns by their titles; without titles they are name, password, role, salary.
    $col = ['name' => 0, 'username' => null, 'password' => 1, 'role' => 2, 'salary' => 3];
    $head = null;
    foreach (array_slice($lines, 0, 10, true) as $i => $line) if (preg_grep('/pass/i', $line)) { $head = $i; break; }
    if ($head !== null) {
        $col = ['name' => null, 'username' => null, 'password' => null, 'role' => null, 'salary' => null];
        foreach ($lines[$head] as $i => $title) {
            $t = strtolower(trim($title));
            if (str_contains($t, 'pass')) $col['password'] ??= $i;
            elseif (str_contains($t, 'name') && str_contains($t, 'user') && !str_contains($t, '/')) $col['username'] ??= $i;
            elseif (str_contains($t, 'name')) $col['name'] ??= $i;
            elseif (str_contains($t, 'user')) $col['username'] ??= $i;
            elseif (str_contains($t, 'role') || str_contains($t, 'rule')) $col['role'] ??= $i;
            elseif (str_contains($t, 'salary') || str_contains($t, 'rate')) $col['salary'] ??= $i;
        }
        $col['name'] ??= $col['username'];
        if ($col['name'] === null || $col['role'] === null) throw new AppError('The file needs the columns name/username, password, role and salary.');
        $lines = array_slice($lines, $head + 1, null, true);
    }
    $people = []; $errors = []; $used = [];
    foreach ($lines as $i => $line) {
        $get = fn($k) => $col[$k] === null ? '' : trim((string)($line[$col[$k]] ?? ''));
        if (trim(implode('', $line)) === '') continue;
        $name = $get('name'); $password = $get('password'); $salary = str_replace(['₱', ',', ' '], '', $get('salary'));
        $username = $get('username') !== '' ? strtolower($get('username')) : username_from($name);
        $role = ['crew' => 'crew', 'cruw' => 'crew', '4man' => 'foreman', 'foreman' => 'foreman', 'fourman' => 'foreman'][str_replace([' ', '-'], '', strtolower($get('role')))] ?? null;
        $why = match (true) {
            $name === '' || mb_strlen($name) > 100 => 'the name is missing or too long',
            !preg_match('/^[a-z0-9_.-]{3,30}$/', $username) => "username \"$username\" must be 3 to 30 letters or numbers",
            isset($used[$username]) => "username $username is twice in the file",
            (bool)val('SELECT 1 FROM users WHERE username = ?', [$username]) => "username $username is already taken",
            $password === '' || strlen($password) > 72 => 'the password is missing or too long',
            $role === null => 'the role must be crew or 4man',
            $salary !== '' && (!is_numeric($salary) || $salary < 1 || $salary > 100000) => 'the salary must be a number (pay per day)',
            default => null,
        };
        $used[$username] = true;
        if ($why) $errors[] = 'Row ' . ($i + 1) . ": $why";
        else $people[] = [$username, $name, $password, $role, $salary === '' ? null : round((float)$salary, 2)];
    }
    if ($errors) throw new AppError('Nothing was imported. ' . implode('. ', array_slice($errors, 0, 8)) . (count($errors) > 8 ? '. And ' . (count($errors) - 8) . ' more rows.' : '.'));
    if (!$people) throw new AppError('The file has no people in it.');
    if (count($people) > 150) throw new AppError('Import at most 150 people at a time.');
    db()->beginTransaction();
    foreach ($people as [$username, $name, $password, $role, $daily]) {
        q('INSERT INTO users (username, pass, role, status, name, position, phone, created_at) VALUES (?,?,?,?,?,?,?,?)',
            [$username, password_hash($password, PASSWORD_DEFAULT), $role, 'active', $name, '', '', now()]);
        if ($daily !== null) set_salary((int)db()->lastInsertId(), $daily, ot_default($daily), $start, 'Excel import');
    }
    db()->commit();
    log_action('account', 'imported ' . count($people) . ' accounts from Excel');
    flash(count($people) . ' accounts created: ' . implode(', ', array_slice(array_column($people, 0), 0, 20)) . (count($people) > 20 ? '…' : '') . '.');
}
function act_impersonate(): string
{
    $u = person(in_int('id'));
    if ($u['role'] === 'developer' || $u['status'] !== 'active') throw new AppError('You can only log in as an active crew, 4man or boss.');
    $dev = (int)me()['id'];
    log_action('impersonate', "logged in as {$u['name']}");
    sign_in($u);
    $_SESSION['dev_id'] = $dev;
    return 'p=' . home_page($u['role']);
}

// Buttons and menu pages the developer can hide, one by one, for each role.
const BUTTON_LIST = [
    'Menu' => ['page:pay' => 'My pay', 'page:requests' => 'Requests', 'page:crew' => 'Crew', 'page:projects' => 'Projects', 'page:inventory' => 'Inventory', 'page:equipment' => 'Equipment',
        'page:dashboard' => 'Dashboard', 'page:people' => 'People', 'page:teams' => 'Teams', 'page:attendance' => 'Attendance', 'page:approvals' => 'Approvals', 'page:payroll' => 'Payroll',
        'page:inquiries' => 'Inquiries', 'page:website' => 'Edit website', 'page:logs' => 'History', 'page:inbox' => 'Messages', 'page:profile' => 'Profile', 'page:home' => 'View website'],
    'Attendance and pay' => ['act:sheet' => 'Save sheet / Send changes', 'ui:save_image' => 'Save as image', 'ui:pdf' => 'PDF downloads', 'act:attendance' => 'Save one day', 'act:attendance_delete' => 'Delete attendance',
        'act:work_rules' => 'Save working hours', 'act:advance' => 'Add cash advance', 'act:advance_delete' => 'Delete cash advance', 'act:advance_plan' => 'Change cash advance deduction', 'act:release' => 'Release payslips', 'act:reopen' => 'Reopen week', 'act:grade' => 'Save salary grade', 'act:salary' => 'Save salary', 'act:decide_change' => 'Approve attendance changes'],
    'Requests and messages' => ['act:request' => 'Send a request', 'act:cancel_request' => 'Cancel request', 'act:decide_request' => 'Approve or reject requests', 'act:decide_name' => 'Approve name changes',
        'act:update' => 'Send update to boss', 'act:message' => 'Message a 4man', 'act:equipment' => 'Request equipment', 'act:decide_equipment' => 'Approve equipment'],
    'People and teams' => ['act:name' => 'Change own name', 'act:profile' => 'Save own details', 'act:photo' => 'Upload profile photo', 'act:person_save' => 'Save a person\'s profile',
        'act:account:approve' => 'Approve account', 'act:account:reject' => 'Reject account', 'act:account:disable' => 'Disable account', 'act:account:enable' => 'Enable account',
        'act:account:promote' => 'Promote to 4man', 'act:account:demote' => 'Change back to crew', 'act:account:reset' => 'Set new password', 'act:team_save' => 'Create and edit teams', 'act:team_delete' => 'Delete team'],
    'Projects and inventory' => ['act:project' => 'Create and edit projects', 'act:project_delete' => 'Delete project', 'act:project_update' => 'Save progress report', 'act:item_save' => 'Add and edit items',
        'act:item_move' => 'Change quantity', 'act:item_delete' => 'Delete item', 'act:inv_request' => 'Request inventory', 'act:inv_decide' => 'Approve inventory requests', 'act:inv_deliver' => 'Mark as delivered',
        'act:receipt_save' => 'Upload receipt', 'act:receipt_delete' => 'Delete receipt'],
    'Website and inquiries' => ['act:inquiry_done' => 'Mark inquiry handled', 'act:inquiry_delete' => 'Delete inquiry'],
];
function act_hide_buttons(): void
{
    $known = array_merge(...array_values(BUTTON_LIST));
    $map = [];
    foreach (HIDE_ROLES as $role => $_) $map[$role] = array_values(array_filter((array)($_POST['hide'][$role] ?? []), fn($k) => is_string($k) && isset($known[$k])));
    set_setting('hidden', json_encode($map));
    log_action('system', 'changed which buttons are shown');
    flash('Buttons updated.');
}

function free_username(int $userId): string
{
    $username = strtolower(in_text('username', 30));
    if (!preg_match('/^[a-z0-9_.-]{3,30}$/', $username)) throw new AppError('Username: 3 to 30 letters, numbers, dot, dash or underscore.');
    if (val('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$username, $userId])) throw new AppError('That username is already taken.');
    return $username;
}
function act_rename_user(): void
{
    $u = person(in_int('id'));
    $username = free_username((int)$u['id']);
    q('UPDATE users SET username = ? WHERE id = ?', [$username, $u['id']]);
    log_action('account', "changed username of {$u['name']} from {$u['username']} to $username");
    flash("Username of {$u['name']} is now $username.");
}

// ---------- cash advance ----------
function boss_id(int $id): int
{
    if (!val("SELECT 1 FROM users WHERE id = ? AND role = 'boss' AND status = 'active'", [$id])) throw new AppError('Choose the boss.');
    return $id;
}
function record_advance(int $userId, int $boss, float $amount, string $date, string $note): void
{
    $u = manageable($userId);
    if (!in_array($u['role'], ['crew', 'foreman'], true)) throw new AppError('Cash advance is only for crew and 4man.');
    if ($date > today()) throw new AppError('Choose today or a past date.');
    q('INSERT INTO cash_advances (user_id, boss_id, amount, advance_date, note, created_by, created_at) VALUES (?,?,?,?,?,?,?)', [$userId, $boss, $amount, $date, $note, me()['id'], now()]);
    log_action('advance', "recorded cash advance of $amount for {$u['name']} from " . name_of($boss));
}
// The CASH ADVANCE box of the sheet: makes this boss's total for the week equal to $amount.
function set_week_advance(int $userId, int $boss, string $week, float $amount): void
{
    $u = manageable($userId);
    if ($week > today()) throw new AppError('Choose this week or an earlier week.');
    ensure_open((int)$u['id'], $week);
    $diff = round($amount - (week_given((int)$u['id'], $week)[$boss] ?? 0), 2);
    if ($diff > 0) { record_advance((int)$u['id'], boss_id($boss), $diff, min(today(), add_days($week, 6)), ''); return; }
    if ($diff == 0) return;
    if ((ca_summary((int)$u['id'], true)[$boss]['balance'] ?? 0) < -$diff - 0.004) throw new AppError('Part of this is already deducted in a released payslip. Reopen that week first.');
    $less = -$diff;                                        // take it off the newest records first
    foreach (rows('SELECT * FROM cash_advances WHERE user_id = ? AND boss_id = ? AND advance_date BETWEEN ? AND ? ORDER BY advance_date DESC, id DESC', [$u['id'], $boss, $week, add_days($week, 6)]) as $a) {
        if ($less <= 0.004) break;
        $cut = min($less, (float)$a['amount']);
        if ($cut >= (float)$a['amount'] - 0.004) q('DELETE FROM cash_advances WHERE id = ?', [$a['id']]);
        else q('UPDATE cash_advances SET amount = ? WHERE id = ?', [round($a['amount'] - $cut, 2), $a['id']]);
        $less = round($less - $cut, 2);
    }
    log_action('advance', "changed cash advance of {$u['name']} for week $week to $amount from " . name_of($boss));
}
function act_advance(): void
{
    record_advance(in_int('user_id'), boss_id(in_int('boss_id')), in_num('amount', 1, 100000), in_date('advance_date'), in_text('note', 200, false));
    flash('Cash advance saved. It comes out of the weekly salary.');
}
function act_advance_delete(): void
{
    $a = row('SELECT * FROM cash_advances WHERE id = ?', [in_int('id')]);
    if (!$a) throw new AppError('Record not found.');
    if (!is_dev() && (int)$a['boss_id'] !== (int)me()['id']) throw new AppError('Only ' . name_of($a['boss_id']) . ' can delete this cash advance.');
    $left = ca_summary((int)$a['user_id'], true)[$a['boss_id']]['balance'] ?? 0;
    if ($left < (float)$a['amount'] - 0.004) throw new AppError('Part of this is already deducted in a released payslip. Reopen that week first.');
    q('DELETE FROM cash_advances WHERE id = ?', [$a['id']]);
    log_action('advance', "deleted cash advance of {$a['amount']} of " . name_of($a['user_id']));
    flash('Cash advance deleted.');
}
// How much to deduct this week. Null means as much as the pay allows.
function plan_advance(int $userId, int $boss, string $week, ?float $amount): void
{
    $u = manageable($userId);
    ensure_open((int)$u['id'], $week);
    if (!val('SELECT 1 FROM cash_advances WHERE user_id = ? AND boss_id = ?', [$u['id'], $boss])) throw new AppError('There is no cash advance from that boss.');
    if ($amount === null) q('DELETE FROM ca_plan WHERE user_id = ? AND week_start = ? AND boss_id = ?', [$u['id'], $week, $boss]);
    else q('REPLACE INTO ca_plan (user_id, week_start, boss_id, amount) VALUES (?,?,?,?)', [$u['id'], $week, $boss, $amount]);
    log_action('advance', "set cash advance deduction of {$u['name']} for week $week");
}
function act_advance_plan(): void
{
    $amount = in_text('amount', 12, false) === '' ? null : in_num('amount', 0, 100000);
    plan_advance(in_int('user_id'), in_int('boss_id'), week_start(in_date('week')), $amount);
    flash('Deduction saved.');
}
