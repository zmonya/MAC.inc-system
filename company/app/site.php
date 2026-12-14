<?php
// The public website (side menu, numbered pages) and the boss's drag-and-drop editor for it.
declare(strict_types=1);

const BUILTIN_SECTIONS = ['projects' => 'Projects', 'materials' => 'Materials', 'design' => 'Design', 'services' => 'Services'];
const SOCIAL = ['facebook' => ['Facebook', 'f'], 'youtube' => ['YouTube', '▶'], 'tiktok' => ['TikTok', '♪']];

// Menu sections in the boss's order. "Home" is always first and "Contact" always last.
function sections(bool $reload = false): array
{
    $saved = json_decode(setting('sections', $reload), true) ?: [];
    $out = [];
    foreach ($saved as $s) $out[$s['key']] = $s;
    foreach (BUILTIN_SECTIONS as $key => $name) $out[$key] ??= ['key' => $key, 'name' => $name, 'on' => 1];
    return array_values($out);
}
function save_sections(array $list): void { set_setting('sections', json_encode(array_values($list), JSON_UNESCAPED_UNICODE)); sections(true); }

function posts(string $section): array { return rows('SELECT * FROM news WHERE section = ? ORDER BY pinned DESC, sort, id DESC', [$section]); }
function site_projects(bool $all = false): array
{
    return rows('SELECT * FROM projects' . ($all ? '' : ' WHERE visible = 1') . ' ORDER BY pinned DESC, sort, id DESC');
}
function section_on(string $key): bool
{
    foreach (sections() as $s) if ($s['key'] === $key) return !empty($s['on']);
    return false;
}

// ---------- cards ----------
function slider(array $pics, string $alt): string
{
    if (!$pics) return '';
    $o = '<div class="slider" data-slider>';
    foreach ($pics as $i => $p) $o .= '<img src="' . h(photo_url($p)) . '" alt="' . h($alt . ' ' . ($i + 1)) . '" loading="lazy"' . ($i ? ' hidden' : '') . ' data-zoom>';
    if (count($pics) > 1) $o .= '<button type="button" class="prev" aria-label="Previous picture">&#8249;</button><button type="button" class="next" aria-label="Next picture">&#8250;</button><span class="count">1 / ' . count($pics) . '</span>';
    return $o . '</div>';
}
// One card: pictures on top, a short text, and a pop-up with everything.
function card(string $id, string $badge, string $title, string $sub, string $text, array $pics, string $link, string $extra = ''): string
{
    $url = web_url($link);
    $open = $url ? '<a class="btn quiet" href="' . h($url) . '" target="_blank" rel="noopener noreferrer">Open link &#8599;</a>' : '';
    $head = ($badge !== '' ? '<span class="badge">' . h($badge) . '</span> ' : '') . '<h3>' . h($title) . '</h3>' . ($sub !== '' ? '<p class="muted">' . h($sub) . '</p>' : '');
    $all = '';
    foreach ($pics as $p) $all .= '<img src="' . h(photo_url($p)) . '" alt="" loading="lazy" data-zoom>';
    return '<article class="card post' . ($pics ? '' : ' nopic') . '">' . slider($pics, $title) . '<div class="body">' . $head
        . ($text !== '' ? '<p class="clamp">' . linkify($text) . '</p>' : '') . ($extra !== '' ? '<div class="extra">' . $extra . '</div>' : '')
        . '<div class="actions"><button type="button" data-open="' . $id . '">Details</button>' . $open . '</div></div>'
        . '<dialog id="' . $id . '"><div class="detail">' . $head . ($text !== '' ? '<p>' . linkify($text) . '</p>' : '') . $extra . ($all ? '<div class="thumbs">' . $all . '</div>' : '')
        . '<div class="actions">' . $open . '<button type="button" data-close>Close</button></div></div></dialog></article>';
}
function post_card(array $n, string $badge = ''): string
{
    return card('post-' . $n['id'], $badge, $n['title'], substr($n['created_at'], 0, 10), $n['body'], photos('post', (int)$n['id']), $n['link']);
}
function project_card(array $p, string $badge = '', string $prefix = 'project-'): string
{
    $bar = '<div class="row"><b>Progress</b><b>' . (int)$p['progress'] . '%</b></div><div class="bar main"><i style="width:' . (int)$p['progress'] . '%"></i></div>';
    return card($prefix . $p['id'], $badge !== '' ? $badge : $p['stage'], $p['name'], $p['location'], (string)$p['description'], photos('project', (int)$p['id']), $p['link'], $bar);
}

// ---------- the public page ----------
function site_page(): void
{
    $news = feature('news');
    $showProjects = feature('projects');
    $menu = [['key' => 'home', 'name' => 'New project']];
    foreach (sections() as $s) {
        if (empty($s['on'])) continue;
        if (in_array($s['key'], ['projects', 'materials'], true) ? !$showProjects && !$news : !$news) continue;
        $menu[] = $s;
    }
    $menu[] = ['key' => 'contact', 'name' => 'Contact'];

    echo page_head('Home', ['site'], ['site']) . '<body class="site">';
    echo '<header class="side"><div class="sidetop">' . brand() . theme_button() . '<button type="button" class="iconbtn menubtn" aria-label="Menu" aria-expanded="false" data-menu>&#9776;</button></div><nav>';
    foreach ($menu as $i => $m) echo '<a href="#' . h($m['key']) . '" data-sec="' . h($m['key']) . '"' . ($i ? '' : ' class="pinned"') . '>' . ($i ? '' : '<span aria-hidden="true">&#9733;</span> ') . h($m['name']) . '</a>';
    echo '<div class="social">';
    foreach (SOCIAL as $key => [$label, $mark]) if ($url = web_url(setting($key))) echo '<a href="' . h($url) . '" target="_blank" rel="noopener noreferrer"><span aria-hidden="true">' . $mark . '</span> ' . $label . '</a>';
    echo '</div><a class="btn light" href="index.php?p=' . (me() ? home_page(me()['role']) : 'login') . '">' . (me() ? 'My account' : 'Log in') . '</a></nav></header>';

    echo '<main class="stage">' . flashes();

    // Home: the headline and whatever the boss pinned (or the newest project).
    $pinned = [];
    if ($showProjects) foreach (rows('SELECT * FROM projects WHERE pinned = 1 AND visible = 1 ORDER BY sort, id DESC') as $p) $pinned[] = project_card($p, '★ New project', 'pin-project-');
    if ($news) foreach (rows('SELECT * FROM news WHERE pinned = 1 ORDER BY sort, id DESC') as $n) $pinned[] = str_replace(['post-' . $n['id'] . '"'], ['pin-post-' . $n['id'] . '"'], post_card($n, '★ New'));
    if (!$pinned && $showProjects && ($p = row('SELECT * FROM projects WHERE visible = 1 ORDER BY id DESC LIMIT 1'))) $pinned[] = project_card($p, '★ Latest project', 'pin-project-');
    echo '<section class="view" id="sec-home" data-home><div class="hero"><h1>' . h(setting('hero_title')) . '</h1><p>' . linkify(setting('hero_text')) . '</p>'
        . (feature('inquiries') ? '<button type="button" data-open="ask">Ask about a project</button>' : '') . '</div><div class="cards">' . implode('', $pinned) . '</div></section>';

    foreach (array_slice($menu, 1, -1) as $s) {
        $cards = [];
        if ($s['key'] === 'projects' && $showProjects) foreach (site_projects() as $p) $cards[] = project_card($p);
        if ($s['key'] === 'materials' && $showProjects) foreach (site_projects() as $p) {
            if (!($bars = material_rows($p))) continue;
            $cards[] = '<article class="card post nopic"><div class="body"><h3>' . h($p['name']) . '</h3><p class="muted">Material use · ' . h($p['location']) . '</p><div class="extra">' . $bars . '</div></div></article>';
        }
        if ($news) foreach (posts($s['key']) as $n) $cards[] = post_card($n);
        echo '<section class="view" id="sec-' . h($s['key']) . '"><h2>' . h($s['name']) . '</h2><div class="cards">' . ($cards ? implode('', $cards) : '<p class="muted">Nothing here yet.</p>') . '</div></section>';
    }

    echo '<section class="view" id="sec-contact"><h2>Contact us</h2><div class="cards"><article class="card contact"><p><b>Phone</b><br>' . h(setting('phone')) . '</p><p><b>Email</b><br>' . h(setting('email'))
        . '</p><p><b>Office</b><br>' . h(setting('address')) . '</p>' . (feature('inquiries') ? '<button type="button" data-open="ask">Send an inquiry</button>' : '') . '</article></div></section>';

    echo '<nav class="pager" aria-label="Pages"></nav></main>';
    if (feature('inquiries')) echo '<dialog id="ask">' . form_open('inquiry') . '<h3>Ask about a project</h3>' . field('Your name', 'name') . field('Phone number', 'phone', '', 'tel') . field('Email', 'email', '', 'email')
        . field('Address', 'address') . field('About your project', 'message', '', 'textarea') . '<div class="actions"><button>Send inquiry</button><button type="button" class="quiet" data-close>Cancel</button></div></form></dialog>';
    echo '</body></html>';
}

// ---------- the editor ----------
function drop_zone(string $kind, int $ref, string $label = 'Drop pictures here or tap to choose'): string
{
    return '<label class="drop" data-drop data-kind="' . $kind . '" data-ref="' . $ref . '"><span>' . h($label) . '</span><input type="file" accept="image/jpeg,image/png" multiple></label>';
}
function thumbs_editor(string $kind, int $ref): string
{
    $o = '<div class="thumbs sortable" data-sort="photo">';
    foreach (photos($kind, $ref) as $p) $o .= '<figure data-id="' . $p['id'] . '"><img src="' . h(photo_url($p)) . '" alt="" data-handle draggable="false"><button type="button" class="x" data-do="photo_delete" data-id="' . $p['id'] . '" aria-label="Remove picture">&times;</button></figure>';
    return $o . '</div>';
}
function editable(string $tag, string $value, string $target, string $field, int $id = 0, string $hint = ''): string
{
    return "<$tag class=\"ed\" contenteditable=\"true\" spellcheck=\"false\" data-target=\"$target\" data-field=\"$field\" data-id=\"$id\" data-hint=\"" . h($hint) . '">' . h($value) . "</$tag>";
}
function editor_card(string $kind, array $item): string
{
    $id = (int)$item['id'];
    $isPost = $kind === 'post';
    return '<article class="card edit" data-id="' . $id . '"><div class="tools"><button type="button" class="grip" data-handle aria-label="Drag to move">&#10303; Drag</button>'
        . '<button type="button" class="quiet" data-move="-1" aria-label="Move earlier">&#8592;</button><button type="button" class="quiet" data-move="1" aria-label="Move later">&#8594;</button>'
        . '<button type="button" class="quiet' . ($item['pinned'] ? ' on' : '') . '" data-do="pin" data-kind="' . $kind . '" data-id="' . $id . '">' . ($item['pinned'] ? '★ Pinned' : '☆ Pin on top') . '</button>'
        . '<button type="button" class="quiet" data-do="' . $kind . '_delete" data-id="' . $id . '" data-confirm="Delete this and its pictures?">Delete</button></div>'
        . thumbs_editor($kind, $id) . drop_zone($kind, $id)
        . editable('h3', $isPost ? $item['title'] : $item['name'], $kind, $isPost ? 'title' : 'name', $id, 'Title')
        . editable('p', $isPost ? $item['body'] : (string)$item['description'], $kind, $isPost ? 'body' : 'description', $id, 'Write here. Paste a link and visitors can open it.')
        . '<p class="linkrow"><b>Link:</b> ' . editable('span', $item['link'], $kind, 'link', $id, 'Paste a link (optional)') . '</p></article>';
}

function page_website(): string
{
    $sections = sections();
    $keys = array_column($sections, 'key');
    $pick = get_str('s', 'home');
    if (!in_array($pick, ['home', 'contact', ...$keys], true)) $pick = 'home';
    $tab = fn($key, $label, $extra = '') => '<a href="index.php?p=website&amp;s=' . h($key) . '"' . ($pick === $key ? ' aria-current="page"' : '') . $extra . '>' . $label . '</a>';

    $o = '<div class="editor" data-csrf="' . h(csrf()) . '"><h2>Edit website</h2><p class="muted">Click any text to change it. Drag pictures onto a box. Changes save by themselves. '
        . '<a href="index.php?p=home" target="_blank">Open the website &#8599;</a></p><p class="saved" role="status" aria-live="polite"></p>';
    // The menu, drawn like the website's side menu. Drag the middle items to reorder.
    $o .= '<div class="builder"><div class="menuedit card"><h3>Side menu</h3>' . $tab('home', '&#9733; New project') . '<div class="sortable list" data-sort="section">';
    foreach ($sections as $s) $o .= '<div data-id="' . h($s['key']) . '" class="' . (empty($s['on']) ? 'off' : '') . '"><span class="grip" data-handle title="Drag to move">&#10303;</span>' . $tab($s['key'], h($s['name'])) . '</div>';
    $o .= '</div>' . $tab('contact', 'Contact') . '<button type="button" class="quiet" data-do="section_add">+ New section</button></div><div class="canvas">';

    if ($pick === 'home') {
        $o .= '<div class="card"><h3>Logo and name</h3><div class="logoedit"><img src="' . h(logo_url()) . '" alt="Current logo">' . drop_zone('logo', 0, 'Drop your logo here (PNG)') . '</div>'
            . editable('p', setting('company'), 'setting', 'company', 0, 'Company name')
            . (setting('logo') !== '' ? '<button type="button" class="quiet" data-do="logo_remove">Use the default logo</button>' : '') . '</div>'
            . '<div class="card herobox">' . editable('h1', setting('hero_title'), 'setting', 'hero_title', 0, 'Headline') . editable('p', setting('hero_text'), 'setting', 'hero_text', 0, 'Introduction') . '</div>'
            . '<div class="card"><h3>Colors</h3><div class="colors">';
        foreach (['accent' => 'Main color', 'night_bg' => 'Night background', 'day_bg' => 'Day background'] as $k => $label) $o .= '<label>' . $label . '<input type="color" value="' . h(color($k)) . '" data-color="' . $k . '"></label>';
        $o .= '</div></div><p class="muted">To choose what shows on the first page, press "Pin on top" on any project or post. With nothing pinned, the newest project shows.</p>';
    } elseif ($pick === 'contact') {
        $o .= '<div class="card"><h3>Contact details</h3>';
        foreach (['phone' => 'Phone', 'email' => 'Email', 'address' => 'Address'] as $k => $label) $o .= '<p><b>' . $label . ':</b> ' . editable('span', setting($k), 'setting', $k, 0, $label) . '</p>';
        $o .= '</div><div class="card"><h3>Social links</h3><p class="muted">Paste the page address. Leave empty to hide it.</p>';
        foreach (SOCIAL as $k => [$label]) $o .= '<p><b>' . $label . ':</b> ' . editable('span', setting($k), 'setting', $k, 0, "Paste your $label link") . '</p>';
        $o .= '</div>';
    } else {
        foreach ($sections as $s) if ($s['key'] === $pick) $section = $s;
        $o .= '<div class="card sectionhead">' . editable('h3', $section['name'], 'section', $pick, 0, 'Section name') . '<div class="actions">'
            . '<button type="button" class="quiet" data-do="section_toggle" data-key="' . h($pick) . '">' . (empty($section['on']) ? 'Hidden: show it' : 'Hide from website') . '</button>'
            . (isset(BUILTIN_SECTIONS[$pick]) ? '' : '<button type="button" class="quiet" data-do="section_delete" data-key="' . h($pick) . '" data-confirm="Delete this section and everything in it?">Delete section</button>') . '</div></div>';
        if ($pick === 'projects') {
            $o .= '<div class="actions"><button type="button" data-do="project_add">+ Add project</button><a class="btn quiet" href="index.php?p=projects">Progress, team and materials</a></div><div class="cards sortable" data-sort="project">';
            foreach (site_projects() as $p) $o .= editor_card('project', $p);
            $o .= '</div>';
        }
        if ($pick === 'materials') $o .= '<p class="muted">Material bars come from each project (Projects page). You can also add posts below.</p>';
        $o .= ($pick === 'projects' ? '<h3>Project posts</h3>' : '') . '<div class="actions"><button type="button" data-do="post_add" data-key="' . h($pick) . '">+ Add post</button></div>'
            . drop_zone('new:' . $pick, 0, 'Drop pictures here to make a new post') . '<div class="cards sortable" data-sort="post">';
        foreach (posts($pick) as $n) $o .= editor_card('post', $n);
        $o .= '</div>';
    }
    return $o . '</div></div></div>';
}

// ---------- editor actions (all for the boss; sent in the background) ----------
function act_edit_text(): void
{
    $target = in_text('target', 10);
    $field = in_text('field', 30);
    $id = (int)($_POST['id'] ?? 0);
    $value = in_text('value', 3000, false);
    $link = function (string $v): string {
        if ($v !== '' && web_url($v) === '') throw new AppError('That does not look like a web link.');
        return web_url($v);
    };
    $limit = function (string $v, int $max, bool $required = false): string {
        if ($required && $v === '') throw new AppError('This cannot be empty.');
        if (mb_strlen($v) > $max) throw new AppError("That is too long (maximum $max characters).");
        return $v;
    };
    if ($target === 'setting') {
        $max = ['company' => 80, 'hero_title' => 150, 'hero_text' => 600, 'phone' => 40, 'email' => 120, 'address' => 200, 'facebook' => 300, 'youtube' => 300, 'tiktok' => 300,
            'accent' => 7, 'night_bg' => 7, 'day_bg' => 7];
        if (!isset($max[$field])) throw new AppError('That cannot be changed here.');
        if (isset(SOCIAL[$field])) $value = $link($value);
        elseif (in_array($field, ['accent', 'night_bg', 'day_bg'], true)) { if (!preg_match('/^#[0-9a-f]{6}$/i', $value)) throw new AppError('Choose a valid color.'); }
        else $value = $limit($value, $max[$field], in_array($field, ['company', 'hero_title'], true));
        set_setting($field, $value);
    } elseif ($target === 'section') {
        $list = sections();
        foreach ($list as &$s) if ($s['key'] === $field) $s['name'] = $limit($value, 30, true);
        unset($s);
        save_sections($list);
    } elseif ($target === 'post' || $target === 'project') {
        $cols = $target === 'post' ? ['title' => 150, 'body' => 3000, 'link' => 300] : ['name' => 100, 'description' => 3000, 'link' => 300];
        if (!isset($cols[$field])) throw new AppError('That cannot be changed here.');
        $value = $field === 'link' ? $link($value) : $limit($value, $cols[$field], in_array($field, ['title', 'name'], true));
        q('UPDATE ' . ($target === 'post' ? 'news' : 'projects') . " SET $field = ? WHERE id = ?", [$value, $id]);
    } else throw new AppError('Unknown item.');
}
function new_post(string $section): int
{
    if (!in_array($section, array_column(sections(), 'key'), true)) throw new AppError('That section does not exist.');
    $sort = (int)val('SELECT COALESCE(MIN(sort), 0) FROM news WHERE section = ?', [$section]) - 1;
    q("INSERT INTO news (title, body, section, sort, created_at) VALUES ('New post', '', ?, ?, ?)", [$section, $sort, now()]);
    return (int)db()->lastInsertId();
}
function act_post_add(): void { new_post(in_text('key', 20)); }
function act_post_delete(): void
{
    $id = in_int('id');
    drop_photos('post', $id);
    q('DELETE FROM news WHERE id = ?', [$id]);
}
function act_project_add(): void
{
    $sort = (int)val('SELECT COALESCE(MIN(sort), 0) FROM projects') - 1;
    q("INSERT INTO projects (name, location, stage, progress, materials, sort) VALUES ('New project', '', 'Planning', 0, '[]', ?)", [$sort]);
}
function act_pin(): void
{
    $table = in_text('kind', 10) === 'project' ? 'projects' : 'news';
    q("UPDATE $table SET pinned = 1 - pinned WHERE id = ?", [in_int('id')]);
}
function act_reorder(): void
{
    $kind = in_text('kind', 10);
    $ids = json_decode(in_text('ids', 20000), true);
    if (!is_array($ids) || !$ids) throw new AppError('Nothing to move.');
    if ($kind === 'section') {
        $by = array_column(sections(), null, 'key');
        $list = [];
        foreach ($ids as $k) if (is_string($k) && isset($by[$k])) { $list[] = $by[$k]; unset($by[$k]); }
        save_sections(array_merge($list, array_values($by)));
        return;
    }
    $table = ['post' => 'news', 'project' => 'projects', 'photo' => 'photos'][$kind] ?? null;
    if (!$table) throw new AppError('Nothing to move.');
    if ($kind === 'photo') foreach ($ids as $id) photo_permission((int)$id);
    foreach (array_values($ids) as $i => $id) q("UPDATE $table SET sort = ? WHERE id = ?", [$i + 1, (int)$id]);
}
function act_section_add(): void
{
    $list = sections();
    if (count($list) >= 10) throw new AppError('At most 10 menu sections.');
    $list[] = ['key' => 's' . bin2hex(random_bytes(4)), 'name' => 'New section', 'on' => 1];
    save_sections($list);
}
function act_section_toggle(): void
{
    $key = in_text('key', 20);
    $list = sections();
    foreach ($list as &$s) if ($s['key'] === $key) $s['on'] = empty($s['on']) ? 1 : 0;
    unset($s);
    save_sections($list);
}
function act_section_delete(): void
{
    $key = in_text('key', 20);
    if (isset(BUILTIN_SECTIONS[$key])) throw new AppError('This section can be hidden but not deleted.');
    foreach (posts($key) as $n) { drop_photos('post', (int)$n['id']); q('DELETE FROM news WHERE id = ?', [$n['id']]); }
    save_sections(array_filter(sections(), fn($s) => $s['key'] !== $key));
}
// The boss adds pictures to posts and projects, drops a new logo, or drops pictures to start a new post.
function act_photo_add(): void
{
    $kind = in_text('kind', 30);
    if ($kind === 'logo') {
        $f = uploaded_files('photos')[0] ?? null;
        if (!$f) throw new AppError('Choose a picture first.');
        $name = save_upload($f, 400, false, true);
        drop_image(setting('logo'));
        set_setting('logo', $name);
        log_action('website', 'changed the logo');
        return;
    }
    if (str_starts_with($kind, 'new:')) {
        if (!uploaded_files('photos')) throw new AppError('Choose a picture first.');
        $id = new_post(substr($kind, 4));
        try { add_photos('post', $id); } catch (AppError $e) { q('DELETE FROM news WHERE id = ?', [$id]); throw $e; }
        return;
    }
    $ref = in_int('ref');
    $table = ['post' => 'news', 'project' => 'projects'][$kind] ?? null;
    if (!$table || !val("SELECT 1 FROM $table WHERE id = ?", [$ref])) throw new AppError('Save the entry first.');
    if (!add_photos($kind, $ref)) throw new AppError('Choose a picture first.');
}
function act_logo_remove(): void { drop_image(setting('logo')); set_setting('logo', ''); }

// Who may remove or reorder a picture depends on what it belongs to.
function photo_permission(int $id): array
{
    $p = row('SELECT * FROM photos WHERE id = ?', [$id]);
    if (!$p) throw new AppError('Picture not found.');
    $ok = match ($p['kind']) { 'item' => has_role('boss', 'foreman'), default => has_role('boss') };
    if (!$ok) throw new AppError('You do not have permission to do that.');
    return $p;
}
function act_photo_delete(): void
{
    $p = photo_permission(in_int('id'));
    drop_image($p['name']);
    q('DELETE FROM photos WHERE id = ?', [$p['id']]);
}
