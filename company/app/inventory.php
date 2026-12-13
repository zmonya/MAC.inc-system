<?php
// Project tracking, inventory with several boss owners, inventory requests and receipts.
declare(strict_types=1);

// ---------- shared ----------
// A 4man works on the projects of his or her own teams; boss and developer see all.
function my_projects(): array
{
    if (has_role('boss')) return rows('SELECT * FROM projects ORDER BY name');
    return rows('SELECT DISTINCT p.* FROM projects p JOIN team_members m ON m.team_id = p.team_id WHERE m.user_id = ? ORDER BY p.name', [me()['id']]);
}
function my_project(int $id): array
{
    foreach (my_projects() as $p) if ((int)$p['id'] === $id) return $p;
    throw new AppError('Project not found, or your team is not assigned to it.');
}
function project_names(): array { return array_column(rows('SELECT id, name FROM projects ORDER BY name'), 'name', 'id'); }
function bosses(): array
{
    return rows("SELECT id, name FROM users WHERE role = 'boss' AND (status = 'active' OR id IN (SELECT boss_id FROM inv_stock WHERE qty <> 0)) ORDER BY name");
}
function qty($v): string { return rtrim(rtrim(number_format((float)$v, 2), '0'), '.'); }
function item(int $id): array
{
    $i = row('SELECT * FROM inv_items WHERE id = ?', [$id]);
    if (!$i) throw new AppError('Item not found.');
    return $i;
}
function thumbs(string $kind, int $ref): string
{
    $o = '';
    foreach (photos($kind, $ref) as $p) $o .= '<img src="' . h(photo_url($p)) . '" alt="" loading="lazy" data-zoom>';
    return $o ? '<div class="thumbs">' . $o . '</div>' : '';
}
function photo_input(string $label, bool $required = false): string
{
    return '<label class="drop" data-drop><span>' . h($label) . '</span><input type="file" name="photos[]" accept="image/jpeg,image/png" multiple' . ($required ? ' required' : '') . '></label>';
}
function csv_send(string $filename, array $lines): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");
    // A cell starting with = + - @ could run as a formula in Excel, so it is kept as text.
    foreach ($lines as $line) fputcsv($f, array_map(fn($v) => preg_match('/^[=+\-@]/', (string)$v) && !is_numeric($v) ? "'$v" : $v, $line), ',', '"', '');
    exit;
}

// ---------- project tracking ----------
function team_names(): array { return array_column(rows('SELECT id, name FROM teams ORDER BY name'), 'name', 'id'); }
function due_text(array $p): string
{
    if (!$p['target_date']) return 'No target date';
    if ((int)$p['progress'] >= 100) return 'Target ' . $p['target_date'] . ' · finished';
    $days = (int)round((strtotime($p['target_date']) - strtotime(today())) / 86400);
    return 'Target ' . $p['target_date'] . ' · ' . ($days < 0 ? abs($days) . ' days late' : "$days days left");
}
function progress_bar(int $pct): string { return '<div class="row"><b>Progress</b><b>' . $pct . '%</b></div><div class="bar main"><i style="width:' . $pct . '%"></i></div>'; }
function project_form(?array $p): string
{
    $lines = implode("\n", array_map(fn($m) => implode(', ', $m), json_decode($p['materials'] ?? '[]', true) ?: []));
    return form_open('project', ['id' => $p['id'] ?? 0], false, 'card') . '<h3>' . ($p ? 'Edit project' : 'New project') . '</h3>' . field('Name', 'name', $p['name'] ?? '') . field('Location', 'location', $p['location'] ?? '')
        . field('Stage', 'stage', $p['stage'] ?? 'Planning') . field('Progress %', 'progress', $p['progress'] ?? 0, 'number', 'required min="0" max="100"')
        . select('Team working on it', 'team_id', [0 => 'No team yet'] + team_names(), $p['team_id'] ?? 0) . field('Target finish date', 'target_date', $p['target_date'] ?? '', 'date', '')
        . field('Materials, one per line: name, used, planned, unit', 'materials', $lines, 'textarea', '')
        . '<label class="check"><input type="checkbox" name="visible" value="1"' . (!$p || $p['visible'] ? ' checked' : '') . '> Show on the public website</label><div class="actions"><button>Save project</button></div></form>';
}
function page_projects(): string
{
    $teams = team_names();
    if ($id = (int)get_str('id')) return project_detail(my_project($id), $teams);
    $o = '<h2>Project tracking</h2>';
    if (has_role('boss')) $o .= '<div class="actions">' . popup('project-new', '+ New project', project_form(null), '', 'act:project') . '</div>';
    $list = my_projects();
    $o .= '<div class="grid">';
    foreach ($list as $p) $o .= '<a class="card" href="index.php?p=projects&amp;id=' . $p['id'] . '"><span class="badge">' . h($p['stage']) . '</span><h3>' . h($p['name']) . '</h3><p class="muted">' . h($p['location'])
        . '</p>' . progress_bar((int)$p['progress']) . '<p><b>Team:</b> ' . h($teams[$p['team_id']] ?? 'none') . '<br><span class="muted">' . h(due_text($p)) . '</span></p></a>';
    return $o . ($list ? '' : '<p class="muted">No projects for you yet. The boss assigns a team to each project.</p>') . '</div>';
}
function project_detail(array $p, array $teams): string
{
    $id = (int)$p['id'];
    $o = '<p><a href="index.php?p=projects">&larr; All projects</a></p><h2>' . h($p['name']) . '</h2><p>' . h($p['location']) . ' <span class="badge">' . h($p['stage']) . '</span></p><div class="grid"><div class="card">' . progress_bar((int)$p['progress'])
        . '<p><b>' . h(due_text($p)) . '</b></p>';
    $o .= '<p><b>Team:</b> ' . h($teams[$p['team_id']] ?? 'none') . '</p>';
    if ($p['team_id']) {
        $names = array_column(rows('SELECT u.name, u.role FROM team_members m JOIN users u ON u.id = m.user_id WHERE m.team_id = ? ORDER BY u.role = \'foreman\' DESC, u.name', [$p['team_id']]), null);
        $o .= '<p>' . implode('<br>', array_map(fn($u) => h($u['name']) . ' <span class="muted">' . h(ROLES[$u['role']]) . '</span>', $names)) . '</p>';
    }
    $o .= ($bars = material_rows($p)) ? '<h3>Material use</h3>' . $bars : '';
    $o .= '</div>' . form_open('project_update', ['project_id' => $id], true) . '<h3>Report progress</h3>' . field('What was done?', 'body', '', 'textarea') . field('Stage', 'stage', $p['stage'])
        . field('Progress %', 'progress', $p['progress'], 'number', 'required min="0" max="100"') . photo_input('Site pictures (optional)') . '<button>Save report</button></form>';
    if (has_role('boss')) $o .= '<div>' . project_form($p) . button('Delete project', 'project_delete', ['id' => $id], 'quiet', 'Delete this project?') . '</div>';
    $o .= '</div><h3>Progress reports</h3><div class="grid">';
    $updates = rows('SELECT * FROM project_updates WHERE project_id = ? ORDER BY id DESC LIMIT 60', [$id]);
    foreach ($updates as $u) $o .= '<article class="card"><b>' . h(name_of($u['user_id'])) . '</b> <span class="muted">' . h($u['created_at']) . '</span><p><span class="badge">' . h($u['stage']) . '</span> ' . (int)$u['progress'] . '%</p><p>'
        . linkify($u['body']) . '</p>' . thumbs('update', (int)$u['id']) . '</article>';
    $o .= ($updates ? '' : '<p class="muted">No reports yet.</p>') . '</div>';
    $used = rows('SELECT i.id, i.name, i.unit, -SUM(m.qty) AS used FROM inv_moves m JOIN inv_items i ON i.id = m.item_id WHERE m.project_id = ? GROUP BY i.id, i.name, i.unit HAVING used <> 0 ORDER BY i.name', [$id]);
    $o .= '<h3>Inventory used on this project</h3>' . table(['Item', 'Quantity'], array_map(fn($r) => ['<a href="index.php?p=inventory&amp;item=' . $r['id'] . '">' . h($r['name']) . '</a>', h(qty($r['used']) . ' ' . $r['unit'])], $used), 'Nothing taken from inventory yet.');
    $o .= '<h3>Inventory requests</h3>' . table(['Sent', 'By', 'Items', 'Status'], array_map(fn($r) => [h(substr($r['created_at'], 0, 10)), h(name_of($r['user_id'])), request_lines_text((int)$r['id']), badge($r['status'])],
        rows('SELECT * FROM inv_requests WHERE project_id = ? ORDER BY id DESC LIMIT 100', [$id])), 'No requests.');
    $sum = val('SELECT COALESCE(SUM(amount), 0) FROM receipts WHERE project_id = ?', [$id]);
    return $o . '<p><b>Receipts for this project: ' . money($sum) . '</b> <a href="index.php?p=inventory&amp;tab=receipts&amp;project=' . $id . '">Open receipts</a></p>';
}
function act_project(): void
{
    $materials = [];
    foreach (preg_split('/\R/', in_text('materials', 2000, false), -1, PREG_SPLIT_NO_EMPTY) as $line) {
        $p = array_map('trim', explode(',', $line));
        if (count($p) !== 4 || !is_numeric($p[1]) || !is_numeric($p[2]) || $p[1] < 0 || $p[2] < 0)
            throw new AppError("Check this material line: $line  (name, used, planned, unit)");
        $materials[] = [$p[0], (float)$p[1], (float)$p[2], $p[3]];
    }
    $team = (int)($_POST['team_id'] ?? 0);
    $args = [in_text('name', 100), in_text('location', 100), in_text('stage', 60), (int)in_num('progress', 0, 100), json_encode($materials, JSON_UNESCAPED_UNICODE),
        $team && val('SELECT 1 FROM teams WHERE id = ?', [$team]) ? $team : null, in_date('target_date', false), empty($_POST['visible']) ? 0 : 1];
    $id = (int)($_POST['id'] ?? 0);
    if ($id) q('UPDATE projects SET name=?, location=?, stage=?, progress=?, materials=?, team_id=?, target_date=?, visible=? WHERE id=?', [...$args, $id]);
    else q('INSERT INTO projects (name, location, stage, progress, materials, team_id, target_date, visible) VALUES (?,?,?,?,?,?,?,?)', $args);
    log_action('project', "saved project {$args[0]}");
    flash('Project saved.');
}
function act_project_delete(): ?string
{
    $id = in_int('id');
    foreach (rows('SELECT id FROM project_updates WHERE project_id = ?', [$id]) as $u) drop_photos('update', (int)$u['id']);
    q('DELETE FROM project_updates WHERE project_id = ?', [$id]);
    drop_photos('project', $id);
    q('DELETE FROM projects WHERE id = ?', [$id]);
    log_action('project', "deleted project #$id");
    flash('Project deleted.');
    // The editor deletes from its own page; the tracking page goes back to the list.
    return str_contains((string)($_POST['back'] ?? ''), 'p=projects') ? 'p=projects' : null;
}
function act_project_update(): void
{
    $p = my_project(in_int('project_id'));
    $body = in_text('body', 2000);
    $stage = in_text('stage', 60);
    $progress = (int)in_num('progress', 0, 100);
    db()->beginTransaction();
    q('INSERT INTO project_updates (project_id, user_id, body, stage, progress, created_at) VALUES (?,?,?,?,?,?)', [$p['id'], me()['id'], $body, $stage, $progress, now()]);
    add_photos('update', (int)db()->lastInsertId());
    q('UPDATE projects SET stage = ?, progress = ? WHERE id = ?', [$stage, $progress, $p['id']]);
    db()->commit();
    log_action('project', "reported {$p['name']}: $progress%");
    flash('Progress report saved.');
}

// ---------- inventory ----------
function stock_of(int $itemId): array { return array_column(rows('SELECT boss_id, qty FROM inv_stock WHERE item_id = ?', [$itemId]), 'qty', 'boss_id'); }
// Every change of quantity goes through here, so there is always a record of who, when and why.
function move_stock(int $itemId, int $bossId, float $change, ?int $projectId, string $reason): void
{
    if ($change == 0.0) return;
    q('INSERT IGNORE INTO inv_stock (item_id, boss_id, qty) VALUES (?,?,0)', [$itemId, $bossId]);
    // The condition is part of the update, so two people cannot take the same pieces.
    $done = q('UPDATE inv_stock SET qty = qty + ? WHERE item_id = ? AND boss_id = ? AND qty + ? >= 0', [$change, $itemId, $bossId, $change])->rowCount();
    if (!$done) throw new AppError(name_of($bossId) . ' does not have that many of "' . item($itemId)['name'] . '".');
    q('INSERT INTO inv_moves (item_id, boss_id, qty, project_id, reason, user_id, created_at) VALUES (?,?,?,?,?,?,?)', [$itemId, $bossId, $change, $projectId, $reason, me()['id'], now()]);
}
function inventory_list(string $search = ''): array
{
    $items = rows('SELECT * FROM inv_items WHERE name LIKE ? ORDER BY name', ['%' . addcslashes($search, '%_\\') . '%']);
    $stock = [];
    foreach (rows('SELECT * FROM inv_stock') as $s) $stock[$s['item_id']][$s['boss_id']] = (float)$s['qty'];
    foreach ($items as &$i) { $i['stock'] = $stock[$i['id']] ?? []; $i['total'] = array_sum($i['stock']); }
    return $items;
}
function page_inventory(): string
{
    if ($id = (int)get_str('item')) return item_detail(item($id));
    $tab = get_str('tab', 'stock');
    $tabs = ['stock' => 'Stock', 'requests' => 'Requests', 'receipts' => 'Receipts', 'history' => 'History'];
    if (!isset($tabs[$tab])) $tab = 'stock';
    $o = '<h2>Inventory</h2><div class="actions">';
    foreach ($tabs as $k => $label) $o .= '<a class="btn' . ($k === $tab ? '' : ' off') . '" href="index.php?p=inventory&amp;tab=' . $k . '">' . $label . '</a>';
    return $o . '</div>' . ('inventory_' . $tab)();
}
function inventory_stock(): string
{
    $owners = bosses();
    $who = get_str('boss', 'all');
    $sort = get_str('sort', 'name');
    $search = mb_substr(get_str('q'), 0, 60);
    $shown = array_values(array_filter($owners, fn($b) => $who === 'all' || (string)$b['id'] === $who));
    if (!$shown) { $shown = $owners; $who = 'all'; }
    $items = inventory_list($search);
    if ($who !== 'all') $items = array_values(array_filter($items, fn($i) => ($i['stock'][$who] ?? 0) > 0));
    // Numbers sort from most to least, names from A to Z.
    if ($sort === 'total') usort($items, fn($a, $b) => $b['total'] <=> $a['total']);
    elseif (preg_match('/^b(\d+)$/', $sort, $m)) usort($items, fn($a, $b) => ($b['stock'][$m[1]] ?? 0) <=> ($a['stock'][$m[1]] ?? 0));

    $opening = '';
    foreach ($owners as $b) $opening .= field('Quantity owned by ' . $b['name'], "stock[{$b['id']}]", '', 'number', 'min="0" step="0.01"');
    $form = form_open('item_save', ['id' => 0], true) . '<h3>New item</h3>' . field('Item name', 'name') . field('Unit (pcs, boards, bags...)', 'unit', 'pcs') . field('Description', 'description', '', 'textarea', '')
        . photo_input('Drop item pictures here or tap to choose') . $opening . '<div class="actions"><button>Save item</button><button type="button" class="quiet" data-close>Cancel</button></div></form>';
    $o = '<div class="actions">' . popup('item-new', '+ Add item', $form, '', 'act:item_save') . '<a class="btn quiet" href="index.php?csv=inventory">Download list (CSV)</a></div>'
        . filter_form('inventory', select('Owner', 'boss', ['all' => 'All bosses'] + array_column($owners, 'name', 'id'), $who)
            . select('Sort by', 'sort', ['name' => 'Name', 'total' => 'Total, most first'] + array_combine(array_map(fn($b) => "b{$b['id']}", $owners), array_map(fn($b) => $b['name'] . ', most first', $owners)), $sort)
            . '<label>Search<input type="search" name="q" value="' . h($search) . '"></label>');
    $head = ['Picture', 'Item', 'Unit'];
    foreach ($shown as $b) $head[] = $b['name'];
    $head[] = 'Total (all bosses)';
    $body = array_map(function ($i) use ($shown) {
        $pic = photos('item', (int)$i['id'])[0] ?? null;
        $r = [$pic ? '<img class="mini" src="' . h(photo_url($pic)) . '" alt="" loading="lazy" data-zoom>' : '', '<a href="index.php?p=inventory&amp;item=' . $i['id'] . '"><b>' . h($i['name']) . '</b></a>', h($i['unit'])];
        foreach ($shown as $b) $r[] = qty($i['stock'][$b['id']] ?? 0);
        $r[] = '<b>' . qty($i['total']) . '</b>';
        return $r;
    }, $items);
    return $o . (!$owners ? '<p class="muted">There is no boss account yet.</p>' : '') . table($head, $body, 'No items found.');
}
function item_detail(array $i): string
{
    $id = (int)$i['id'];
    $owners = bosses();
    $stock = stock_of($id);
    $o = '<p><a href="index.php?p=inventory">&larr; Inventory</a></p><h2>' . h($i['name']) . '</h2>' . ($i['description'] !== '' ? '<p>' . linkify($i['description']) . '</p>' : '') . thumbs('item', $id);
    $o .= '<div class="grid stats">';
    foreach ($owners as $b) $o .= '<div class="card">' . h($b['name']) . '<strong>' . qty($stock[$b['id']] ?? 0) . '</strong>' . h($i['unit']) . '</div>';
    $o .= '<div class="card">Total<strong>' . qty(array_sum($stock)) . '</strong>' . h($i['unit']) . '</div></div><div class="grid">';
    $o .= form_open('item_move', ['item_id' => $id]) . '<h3>Change quantity</h3>' . select('Owner', 'boss_id', array_column($owners, 'name', 'id')) . select('What happened', 'direction', ['in' => 'Added (bought or returned)', 'out' => 'Taken out (used, broken, lost)'])
        . field('Quantity', 'quantity', '', 'number', 'required min="0.01" step="0.01"') . select('Project (optional)', 'project_id', [0 => 'None'] + array_column(my_projects(), 'name', 'id')) . field('Reason', 'reason') . '<button>Save</button></form>';
    $o .= form_open('item_save', ['id' => $id], true) . '<h3>Edit item</h3>' . field('Item name', 'name', $i['name']) . field('Unit', 'unit', $i['unit']) . field('Description', 'description', $i['description'], 'textarea', '') . photo_input('Add more pictures') . '<button>Save item</button></form>';
    $o .= '</div>';
    if ($pics = photos('item', $id)) {
        $o .= '<h3>Pictures</h3><div class="actions">';
        foreach ($pics as $p) $o .= '<figure class="pic"><img class="mini" src="' . h(photo_url($p)) . '" alt="" data-zoom>' . button('Remove', 'photo_delete', ['id' => $p['id']], 'quiet', 'Remove this picture?') . '</figure>';
        $o .= '</div>';
    }
    if (has_role('boss')) $o .= button('Delete item', 'item_delete', ['id' => $id], 'quiet', 'Delete this item and its history?');
    return $o . '<h3>History</h3>' . moves_table(rows('SELECT * FROM inv_moves WHERE item_id = ? ORDER BY id DESC LIMIT 200', [$id]));
}
function moves_table(array $moves): string
{
    $items = array_column(rows('SELECT id, name FROM inv_items'), 'name', 'id');
    $projects = project_names();
    return table(['When', 'Item', 'Owner', 'Change', 'Project', 'Reason', 'By'], array_map(fn($m) => [h($m['created_at']), h($items[$m['item_id']] ?? '-'), h(name_of($m['boss_id'])), ((float)$m['qty'] > 0 ? '+' : '') . qty($m['qty']),
        h($projects[$m['project_id']] ?? '-'), h($m['reason']), h(name_of($m['user_id']))], $moves), 'No changes yet.');
}
function inventory_history(): string { return moves_table(rows('SELECT * FROM inv_moves ORDER BY id DESC LIMIT 300')); }

function request_lines_text(int $requestId): string
{
    return implode('<br>', array_map(fn($l) => h(qty($l['qty']) . ' ' . $l['unit'] . ' ' . $l['name']),
        rows('SELECT l.qty, i.unit, i.name FROM inv_lines l JOIN inv_items i ON i.id = l.item_id WHERE l.request_id = ? ORDER BY l.id', [$requestId]))) ?: '-';
}
function inventory_requests(): string
{
    $boss = has_role('boss');
    $projects = my_projects();
    $items = array_column(array_map(fn($i) => ['id' => $i['id'], 'label' => $i['name'] . ' (' . qty($i['total']) . ' ' . $i['unit'] . ' in stock)'], inventory_list()), 'label', 'id');
    $o = '<div class="grid">';
    if (!$projects) $o .= '<p class="muted">You need a project first. The boss assigns your team to a project.</p>';
    elseif (!$items) $o .= '<p class="muted">Add items to the inventory first.</p>';
    else {
        $line = '<div class="line">' . select('Item', 'item[]', ['' => 'Choose'] + $items) . field('Quantity', 'quantity[]', '', 'number', 'min="0.01" step="0.01"') . '</div>';
        $o .= form_open('inv_request') . '<h3>Request inventory for a project</h3>' . select('Project', 'project_id', array_column($projects, 'name', 'id')) . '<div data-lines>' . $line . '</div>'
            . '<button type="button" class="quiet" data-addline>+ Another item</button>' . field('Needed by', 'needed_by', '', 'date', '') . field('Note', 'note', '', 'text', '') . '<button>Send request</button></form>';
    }
    $names = project_names();
    $mine = array_column($projects, 'id');
    $list = rows("SELECT * FROM inv_requests ORDER BY status = 'pending' DESC, status = 'approved' DESC, id DESC LIMIT 100");
    if (!$boss) $list = array_values(array_filter($list, fn($r) => (int)$r['user_id'] === (int)me()['id'] || in_array($r['project_id'], $mine)));
    foreach ($list as $r) {
        $head = '<h3>' . h($names[$r['project_id']] ?? 'Deleted project') . ' ' . badge($r['status']) . '</h3><p class="muted">' . h(name_of($r['user_id']) . ' · ' . substr($r['created_at'], 0, 10)) . ($r['needed_by'] ? ' · needed by ' . h($r['needed_by']) : '') . '</p>'
            . ($r['note'] !== '' ? '<p>' . linkify($r['note']) . '</p>' : '');
        if ($boss && $r['status'] === 'approved') {
            // Giving out: choose whose stock each line comes from.
            $o .= form_open('inv_deliver', ['id' => $r['id']]) . $head;
            foreach (rows('SELECT l.*, i.name, i.unit FROM inv_lines l JOIN inv_items i ON i.id = l.item_id WHERE l.request_id = ?', [$r['id']]) as $l) {
                $stock = stock_of((int)$l['item_id']);
                $from = [];
                foreach (bosses() as $b) $from[$b['id']] = $b['name'] . ' (has ' . qty($stock[$b['id']] ?? 0) . ')';
                $from[0] = 'Not from inventory';
                $o .= select(qty($l['qty']) . ' ' . $l['unit'] . ' ' . $l['name'] . ', take from', "from[{$l['id']}]", $from, me()['role'] === 'boss' ? me()['id'] : array_key_first($from));
            }
            $o .= '<button data-confirm="Take these out of the inventory?">Mark as delivered</button></form>';
            continue;
        }
        $o .= '<article class="card">' . $head . '<p>' . request_lines_text((int)$r['id']) . '</p>';
        if ($boss && $r['status'] === 'pending') $o .= button('Approve', 'inv_decide', ['id' => $r['id'], 'decision' => 'approved']) . button('Reject', 'inv_decide', ['id' => $r['id'], 'decision' => 'rejected'], 'quiet');
        if ($r['status'] === 'pending' && (int)$r['user_id'] === (int)me()['id']) $o .= button('Cancel', 'inv_cancel', ['id' => $r['id']], 'quiet', 'Cancel this request?');
        $o .= '</article>';
    }
    return $o . '</div>';
}

function receipt_list(int $project = 0): array
{
    $mine = array_column(my_projects(), 'id');
    $list = $project ? rows('SELECT * FROM receipts WHERE project_id = ? ORDER BY receipt_date DESC, id DESC', [$project]) : rows('SELECT * FROM receipts ORDER BY receipt_date DESC, id DESC LIMIT 500');
    // A 4man sees the receipts he or she uploaded and those of the team's projects.
    if (has_role('boss')) return $list;
    return array_values(array_filter($list, fn($r) => (int)$r['user_id'] === (int)me()['id'] || in_array($r['project_id'], $mine)));
}
function inventory_receipts(): string
{
    $projects = project_names();
    $project = (int)get_str('project');
    $list = receipt_list($project);
    $o = '<div class="grid">' . form_open('receipt_save', [], true) . '<h3>Upload a receipt</h3>' . photo_input('Drop receipt pictures here or tap to choose', true) . field('Receipt date', 'receipt_date', today(), 'date') . field('Total amount (₱)', 'amount', '', 'number', 'required min="0.01" step="0.01"')
        . select('Project', 'project_id', [0 => 'None'] + array_column(my_projects(), 'name', 'id'), $project) . select('Paid by', 'boss_id', [0 => 'Not set'] + array_column(bosses(), 'name', 'id')) . field('Store and what was bought', 'note') . '<button>Save receipt</button></form></div>';
    $o .= filter_form('inventory', '<input type="hidden" name="tab" value="receipts">' . select('Project', 'project', [0 => 'All'] + $projects, $project))
        . '<p><b>Total of the receipts shown: ' . money(array_sum(array_column($list, 'amount'))) . '</b></p><div class="actions"><a class="btn quiet" href="index.php?csv=receipts&amp;project=' . $project . '">Download for audit (CSV)</a></div><div class="grid">';
    foreach ($list as $r) $o .= '<article class="card">' . thumbs('receipt', (int)$r['id']) . '<h3>' . money($r['amount']) . '</h3><p>' . linkify($r['note']) . '</p><p class="muted">No. ' . $r['id'] . ' · ' . h($r['receipt_date']) . ' · ' . h($projects[$r['project_id']] ?? 'no project')
        . '<br>Paid by ' . h($r['boss_id'] ? name_of($r['boss_id']) : 'not set') . '<br>Uploaded by ' . h(name_of($r['user_id'])) . ' on ' . h($r['created_at']) . '</p>'
        . (has_role('boss') ? button('Delete', 'receipt_delete', ['id' => $r['id']], 'quiet', 'Delete this receipt?') : '') . '</article>';
    return $o . ($list ? '' : '<p class="muted">No receipts yet.</p>') . '</div>';
}

function inventory_csv(string $kind): void
{
    if ($kind === 'inventory') {
        $owners = bosses();
        $lines = [array_merge(['Item', 'Unit', 'Description'], array_column($owners, 'name'), ['Total'])];
        foreach (inventory_list() as $i) {
            $r = [$i['name'], $i['unit'], $i['description']];
            foreach ($owners as $b) $r[] = $i['stock'][$b['id']] ?? 0;
            $lines[] = array_merge($r, [$i['total']]);
        }
        csv_send('inventory-' . today() . '.csv', $lines);
    }
    $projects = project_names();
    $lines = [['Receipt no', 'Date', 'Project', 'Paid by', 'Amount', 'Note', 'Pictures', 'Uploaded by', 'Uploaded on']];
    foreach (receipt_list((int)get_str('project')) as $r) $lines[] = [$r['id'], $r['receipt_date'], $projects[$r['project_id']] ?? '', $r['boss_id'] ? name_of($r['boss_id']) : '', $r['amount'], $r['note'],
        count(photos('receipt', (int)$r['id'])), name_of($r['user_id']), $r['created_at']];
    csv_send('receipts-' . today() . '.csv', $lines);
}
// Private pictures: inventory, receipts and progress reports.
function send_file(string $name): void
{
    $p = preg_match('/^[a-f0-9]{32}\.jpg$/', $name) ? row('SELECT * FROM photos WHERE name = ?', [$name]) : null;
    $ok = false;
    if ($p && $p['kind'] === 'item') $ok = true;
    if ($p && $p['kind'] === 'receipt') $ok = in_array($p['ref_id'], array_column(receipt_list(), 'id')) || has_role('boss');
    if ($p && $p['kind'] === 'update') $ok = in_array(val('SELECT project_id FROM project_updates WHERE id = ?', [$p['ref_id']]), array_column(my_projects(), 'id'));
    $path = upload_dir(true) . "/$name";
    if (!$ok || !is_file($path)) { http_response_code(404); exit('Not found'); }
    header('Content-Type: image/jpeg');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=86400');
    readfile($path);
    exit;
}

// ---------- inventory actions ----------
function act_item_save(): ?string
{
    $id = (int)($_POST['id'] ?? 0);
    $args = [in_text('name', 120), in_text('description', 2000, false), in_text('unit', 20)];
    db()->beginTransaction();
    if ($id) { item($id); q('UPDATE inv_items SET name=?, description=?, unit=? WHERE id=?', [...$args, $id]); }
    else {
        q('INSERT INTO inv_items (name, description, unit, created_by, created_at) VALUES (?,?,?,?,?)', [...$args, me()['id'], now()]);
        $id = (int)db()->lastInsertId();
        $stock = (array)($_POST['stock'] ?? []);
        foreach (bosses() as $b) {
            $v = $stock[$b['id']] ?? '';
            if ($v === '') continue;
            if (!is_numeric($v) || $v < 0 || $v > 1000000) throw new AppError('Quantities must be 0 or more.');
            move_stock($id, (int)$b['id'], round((float)$v, 2), null, 'Opening quantity');
        }
    }
    add_photos('item', $id);
    db()->commit();
    log_action('inventory', "saved item {$args[0]}");
    flash('Item saved.');
    return "p=inventory&item=$id";
}
function act_item_move(): void
{
    $i = item(in_int('item_id'));
    $boss = in_int('boss_id');
    if (!in_array($boss, array_map('intval', array_column(bosses(), 'id')), true)) throw new AppError('Choose the owner.');
    $n = in_num('quantity', 0.01, 1000000);
    $project = (int)($_POST['project_id'] ?? 0);
    if ($project) my_project($project);
    db()->beginTransaction();
    move_stock((int)$i['id'], $boss, in_text('direction', 3) === 'out' ? -$n : $n, $project ?: null, in_text('reason', 200));
    db()->commit();
    flash('Quantity updated.');
}
function act_item_delete(): string
{
    $i = item(in_int('id'));
    drop_photos('item', (int)$i['id']);
    foreach (['inv_stock' => 'item_id', 'inv_moves' => 'item_id', 'inv_lines' => 'item_id', 'inv_items' => 'id'] as $table => $col) q("DELETE FROM $table WHERE $col = ?", [$i['id']]);
    log_action('inventory', "deleted item {$i['name']}");
    flash('Item deleted.');
    return 'p=inventory';
}
function act_inv_request(): void
{
    $p = my_project(in_int('project_id'));
    $items = array_values((array)($_POST['item'] ?? []));
    $amounts = array_values((array)($_POST['quantity'] ?? []));
    $lines = [];
    foreach ($items as $k => $itemId) {
        if ($itemId === '') continue;
        $n = $amounts[$k] ?? '';
        if (!is_numeric($n) || $n <= 0 || $n > 1000000) throw new AppError('Enter a quantity for each item.');
        item((int)$itemId);
        $lines[] = [(int)$itemId, round((float)$n, 2)];
    }
    if (!$lines) throw new AppError('Choose at least one item.');
    if (count($lines) > 30) throw new AppError('At most 30 items in one request.');
    db()->beginTransaction();
    q('INSERT INTO inv_requests (project_id, user_id, needed_by, note, status, created_at) VALUES (?,?,?,?,?,?)', [$p['id'], me()['id'], in_date('needed_by', false), in_text('note', 300, false), 'pending', now()]);
    $rid = (int)db()->lastInsertId();
    foreach ($lines as [$itemId, $n]) q('INSERT INTO inv_lines (request_id, item_id, qty) VALUES (?,?,?)', [$rid, $itemId, $n]);
    db()->commit();
    log_action('inventory', "requested items for {$p['name']}");
    flash('Request sent to the boss.');
}
function act_inv_cancel(): void { q("DELETE FROM inv_requests WHERE id = ? AND user_id = ? AND status = 'pending'", [in_int('id'), me()['id']]); flash('Request cancelled.'); }
function act_inv_decide(): void
{
    $status = in_text('decision', 10);
    if (!in_array($status, ['approved', 'rejected'], true)) throw new AppError('Unknown choice.');
    $done = q("UPDATE inv_requests SET status = ?, decided_by = ?, decided_at = ? WHERE id = ? AND status = 'pending'", [$status, me()['id'], now(), in_int('id')])->rowCount();
    if (!$done) throw new AppError('This was already decided.');
    flash("Request $status.");
}
function act_inv_deliver(): void
{
    db()->beginTransaction();
    $r = row("SELECT * FROM inv_requests WHERE id = ? AND status = 'approved' FOR UPDATE", [in_int('id')]);
    if (!$r) throw new AppError('This was already delivered.');
    $from = (array)($_POST['from'] ?? []);
    $valid = array_map('intval', array_column(bosses(), 'id'));
    foreach (rows('SELECT * FROM inv_lines WHERE request_id = ?', [$r['id']]) as $l) {
        if (!isset($from[$l['id']])) throw new AppError('Choose where each item comes from.');
        $boss = (int)$from[$l['id']];
        if (!$boss) continue;
        if (!in_array($boss, $valid, true)) throw new AppError('Choose the owner.');
        move_stock((int)$l['item_id'], $boss, -(float)$l['qty'], (int)$r['project_id'], 'Delivered for request #' . $r['id']);
    }
    q("UPDATE inv_requests SET status = 'delivered', decided_by = ?, decided_at = ? WHERE id = ?", [me()['id'], now(), $r['id']]);
    db()->commit();
    log_action('inventory', "delivered request #{$r['id']}");
    flash('Delivered and taken out of the inventory.');
}
function act_receipt_save(): void
{
    if (!uploaded_files('photos')) throw new AppError('Add a picture of the receipt.');
    $project = (int)($_POST['project_id'] ?? 0);
    if ($project) my_project($project);
    $boss = (int)($_POST['boss_id'] ?? 0);
    if ($boss && !val("SELECT 1 FROM users WHERE id = ? AND role = 'boss'", [$boss])) throw new AppError('Choose a boss.');
    $amount = in_num('amount', 0.01, 100000000);
    db()->beginTransaction();
    q('INSERT INTO receipts (project_id, boss_id, amount, receipt_date, note, user_id, created_at) VALUES (?,?,?,?,?,?,?)',
        [$project ?: null, $boss ?: null, $amount, in_date('receipt_date'), in_text('note', 300), me()['id'], now()]);
    add_photos('receipt', (int)db()->lastInsertId());
    db()->commit();
    log_action('receipt', "uploaded a receipt of $amount");
    flash('Receipt saved.');
}
function act_receipt_delete(): void
{
    $r = row('SELECT * FROM receipts WHERE id = ?', [in_int('id')]);
    if (!$r) throw new AppError('Receipt not found.');
    drop_photos('receipt', (int)$r['id']);
    q('DELETE FROM receipts WHERE id = ?', [$r['id']]);
    log_action('receipt', "deleted receipt #{$r['id']} of {$r['amount']}");
    flash('Receipt deleted.');
}
