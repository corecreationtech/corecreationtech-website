<?php
/* Dashboard — every number comes from the database. Nothing is invented. */
use App\Core\{Auth, Database};

function dashboard(): void
{
    need('dashboard.view');
    $c = fn(string $t, string $w = '1=1', array $p = []) => (int)Database::value("SELECT COUNT(*) FROM `$t` WHERE $w", $p);
    $alive = '`deleted_at` IS NULL';
    $content = [
        ['Pages', 'pages', 'file', 'pages.view'], ['Services', 'services', 'layers', 'services.view'], ['Projects', 'projects', 'briefcase', 'projects.view'],
        ['Blog posts', 'blog_posts', 'pen', 'blog.view'], ['FAQs', 'faqs', 'help', 'faqs.view'], ['Testimonials', 'testimonials', 'quote', 'testimonials.view'],
    ];
    $monthStart = date('Y-m-01 00:00:00');
    $enq = Auth::can('enquiries.view') ? [
        'total' => $c('enquiries', $alive), 'new' => $c('enquiries', "$alive AND `status` = 'new'"), 'unread' => $c('enquiries', "$alive AND `is_read` = 0"),
        'month' => $c('enquiries', "$alive AND `created_at` >= ?", [$monthStart]), 'converted' => $c('enquiries', "$alive AND `status` = 'converted'"),
        'follow' => $c('enquiries', "$alive AND `follow_up_at` IS NOT NULL AND `follow_up_at` <= ? AND `status` NOT IN ('converted','closed','rejected','spam')", [date('Y-m-d 23:59:59')]),
    ] : null;

    layout_start('Dashboard', 'dashboard');
    $u = Auth::user(); $h = (int)date('G');
    page_title(($h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening')) . ', ' . explode(' ', (string)($u['name'] ?: $u['username']))[0], 'Here is what is happening on your website.');

    // quick actions
    $qa = array_filter([
        ['Add page', '?p=pages&edit=new', 'pages.create'], ['Add service', '?p=services&edit=new', 'services.create'], ['Add project', '?p=projects&edit=new', 'projects.create'],
        ['Write blog', '?p=blog_posts&edit=new', 'blog.create'], ['Upload media', '?p=media', 'media.create'], ['View enquiries', '?p=enquiries', 'enquiries.view'],
    ], fn($a) => Auth::can($a[2]));
    if ($qa) { echo '<div class="quick">'; foreach ($qa as [$l, $u2]) echo '<a class="btn-ghost" href="' . e($u2) . '">' . ico('plus') . e($l) . '</a>'; echo '</div>'; }

    echo '<section class="kpis">';
    if ($enq) foreach ([['New enquiries', $enq['new'], 'inbox', '?p=enquiries&f[status]=new'], ['This month', $enq['month'], 'chart', '?p=enquiries'], ['Converted', $enq['converted'], 'award', '?p=enquiries&f[status]=converted'], ['Follow-ups due', $enq['follow'], 'activity', '?p=enquiries']] as [$l, $n, $i, $href])
        echo '<a class="kpi" href="' . e($href) . '"><span class="kpi-i">' . ico($i) . '</span><b>' . $n . '</b><small>' . e($l) . '</small></a>';
    foreach ($content as [$l, $t, $i, $perm]) {
        if (!Auth::can($perm)) continue;
        $pub = $c($t, "$alive AND `status` = 'published'"); $dr = $c($t, "$alive AND `status` = 'draft'");
        echo '<a class="kpi" href="?p=' . $t . '"><span class="kpi-i">' . ico($i) . '</span><b>' . $pub . '</b><small>' . e($l) . ' published' . ($dr ? ' · ' . $dr . ' draft' : '') . '</small></a>';
    }
    if (Auth::can('media.view')) echo '<a class="kpi" href="?p=media"><span class="kpi-i">' . ico('image') . '</span><b>' . $c('media', $alive) . '</b><small>Media files</small></a>';
    echo '</section><div class="dash-grid">';


    if ($enq) {
        $from = date('Y-m-d', strtotime('-29 days'));
        $byDay = array_column(Database::all("SELECT SUBSTR(`created_at`, 1, 10) AS d, COUNT(*) AS n FROM `enquiries` WHERE $alive AND `created_at` >= ? GROUP BY SUBSTR(`created_at`, 1, 10)", [$from . ' 00:00:00']), 'n', 'd');
        $days = []; for ($i = 29; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i days")); $days[$d] = (int)($byDay[$d] ?? 0); }
        $max = max(1, max($days)); $sum = array_sum($days);
        echo '<section class="card"><div class="card-h"><h2>Enquiries · last 30 days</h2><span class="muted">' . $sum . ' total</span></div>';
        if ($sum === 0) echo '<p class="muted">No enquiries in the last 30 days.</p>';
        else { echo '<div class="bars" role="img" aria-label="Enquiries per day, last 30 days">'; foreach ($days as $d => $n) echo '<span title="' . date('d M', strtotime($d)) . ': ' . $n . '"><i style="height:' . round($n / $max * 100) . '%"></i></span>'; echo '</div><div class="bars-x"><small>' . date('d M', strtotime($from)) . '</small><small>Today</small></div>'; }
        $st = array_column(Database::all("SELECT `status`, COUNT(*) AS n FROM `enquiries` WHERE $alive GROUP BY `status`"), 'n', 'status');
        if ($st) { echo '<div class="st-row">'; foreach (['new', 'contacted', 'in_progress', 'follow_up', 'converted', 'closed', 'rejected'] as $s) if (!empty($st[$s])) echo '<a href="?p=enquiries&f[status]=' . $s . '">' . badge($s) . ' <b>' . (int)$st[$s] . '</b></a>'; echo '</div>'; }
        echo '</section>';

        $recent = Database::all("SELECT `public_id`, `name`, `business`, `status`, `is_read`, `created_at` FROM `enquiries` WHERE $alive ORDER BY `created_at` DESC LIMIT 6");
        echo '<section class="card"><div class="card-h"><h2>Recent enquiries</h2><a class="link" href="?p=enquiries">View all</a></div>';
        if (!$recent) echo '<p class="muted">No enquiries yet — they appear here when someone submits the contact form.</p>';
        else { echo '<ul class="mini">'; foreach ($recent as $r) echo '<li class="' . ($r['is_read'] ? '' : 'unread') . '"><a href="?p=enquiry&id=' . urlencode($r['public_id']) . '"><b>' . e($r['name']) . '</b><small>' . e($r['business'] ?: '—') . '</small></a>' . badge($r['status']) . '<small class="muted">' . e(when($r['created_at'])) . '</small></li>'; echo '</ul>'; }
        echo '</section>';
    }

    // SEO completeness for published content
    if (Auth::can('seo.view')) {
        $rows = [];
        foreach ([['Pages', 'pages', 'page'], ['Services', 'services', 'service'], ['Projects', 'projects', 'project'], ['Blog posts', 'blog_posts', 'post']] as [$l, $t, $et]) {
            $tot = $c($t, "$alive AND `status` = 'published'"); if (!$tot) continue;
            $ok = (int)Database::value("SELECT COUNT(*) FROM `$t` x JOIN `seo_meta` s ON s.`entity_type` = ? AND s.`entity_id` = x.`id` WHERE x.`deleted_at` IS NULL AND x.`status` = 'published' AND COALESCE(s.`meta_title`, '') <> '' AND COALESCE(s.`meta_description`, '') <> ''", [$et]);
            $rows[] = [$l, $ok, $tot, $t];
        }
        echo '<section class="card"><div class="card-h"><h2>SEO completeness</h2><span class="muted">meta title + description</span></div>';
        if (!$rows) echo '<p class="muted">Nothing published yet.</p>';
        foreach ($rows as [$l, $ok, $tot, $t]) { $pc = (int)round($ok / $tot * 100); echo '<a class="meter" href="?p=' . $t . '"><span>' . e($l) . '</span><span class="meter-bar"><i style="width:' . $pc . '%" class="' . ($pc >= 80 ? 'good' : ($pc >= 40 ? 'mid' : 'low')) . '"></i></span><b>' . $ok . '/' . $tot . '</b></a>'; }
        echo '</section>';
    }

    // recently updated content
    $parts = []; $p = [];
    foreach ([['pages', 'title', 'Page', 'pages.view'], ['services', 'title', 'Service', 'services.view'], ['projects', 'title', 'Project', 'projects.view'], ['blog_posts', 'title', 'Blog', 'blog.view']] as [$t, $col, $lbl, $perm])
        if (Auth::can($perm)) $parts[] = "SELECT '$t' AS t, '$lbl' AS k, `id`, `$col` AS l, `status`, `updated_at` FROM `$t` WHERE `deleted_at` IS NULL";
    if ($parts) {
        $recent = Database::all('SELECT * FROM (' . implode(' UNION ALL ', $parts) . ') x ORDER BY `updated_at` DESC LIMIT 7');
        echo '<section class="card"><div class="card-h"><h2>Recently updated</h2></div><ul class="mini">';
        foreach ($recent as $r) echo '<li><a href="?p=' . $r['t'] . '&edit=' . (int)$r['id'] . '"><b>' . e($r['l']) . '</b><small>' . e($r['k']) . '</small></a>' . badge($r['status']) . '<small class="muted">' . e(when($r['updated_at'])) . '</small></li>';
        echo $recent ? '' : '<li class="muted">Nothing yet.</li>'; echo '</ul></section>';
    }

    if (Auth::can('logs.view')) {
        $log = Database::all('SELECT a.`action`, a.`entity_type`, a.`description`, a.`created_at`, u.`name` FROM `activity_logs` a LEFT JOIN `users` u ON u.`id` = a.`user_id` ORDER BY a.`id` DESC LIMIT 8');
        echo '<section class="card"><div class="card-h"><h2>Recent activity</h2><a class="link" href="?p=logs">All logs</a></div><ul class="mini log">';
        foreach ($log as $l) echo '<li><span><b>' . e($l['name'] ?? 'System') . '</b> ' . e(str_replace('_', ' ', $l['action'])) . ' ' . e(str_replace('_', ' ', (string)$l['entity_type'])) . ($l['description'] ? ' <small class="muted">· ' . e(str_cut($l['description'], 60)) . '</small>' : '') . '</span><small class="muted">' . e(when($l['created_at'])) . '</small></li>';
        echo $log ? '' : '<li class="muted">No activity yet.</li>'; echo '</ul></section>';
    }
    echo '</div>';
    layout_end();
}
