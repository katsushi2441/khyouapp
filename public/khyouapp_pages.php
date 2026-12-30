<?php
/** Kurage 表アプリ — 画面。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);

/* ================= ログイン ================= */
function kh_page_login(): void
{
    $first = kh_count('SELECT COUNT(*) FROM users') === 0; $err = ''; $login = kh_post_s('login', 60); $name = kh_post_s('name', 60);
    $pw = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
    if (kh_post() && isset($_POST['enter'])) {
        if (!kh_csrf_ok()) $err = '画面が古くなっています。もう一度入れてください。';
        elseif (!kh_gate('gate.json', $login)) $err = '続けて間違えたため、しばらく入れません。10分ほど待ってください。';
        elseif ($first) {
            if (KH_SETUP_PASS === '' || !hash_equals(KH_SETUP_PASS, is_string($_POST['setup'] ?? null) ? $_POST['setup'] : '')) $err = '登録の合言葉が違います（設定ファイルの KH_SETUP_PASS）。';
            elseif ($name === '' || !preg_match('/^[A-Za-z0-9._@-]{2,60}$/', $login)) $err = '名前と、入るときの名前（半角の英数字）を入れてください。';
            elseif (($err = kh_pass_check($pw, $login)) === '') {
                $id = kh_tx(fn() => kh_count('SELECT COUNT(*) FROM users') ? 0 : kh_insert('users', array('login' => $login, 'name' => $name, 'role' => 'admin', 'hash' => password_hash($pw, PASSWORD_DEFAULT), 'stamp' => kh_new_stamp())));
                if ($id) { kh_gate('gate.json', $login, true); kh_enter(kh_get('users', $id)); kh_log('最初の1人を登録した'); kh_go(kh_u()); return; }
                $err = 'もう登録されています。';
            }
        } else {
            $u = kh_one('SELECT * FROM users WHERE login = ?', array($login));
            // 名前が無いときも同じだけ時間を使う（登録があるかどうかを、かかる時間から分からないように）
            $hit = password_verify($pw, $u ? $u['hash'] : '$2y$10$1atPin6PcKS3MbtDcVAfOuSbV5vjP/whyxyihdOtkqLr4q1F6btAi') && $u && (int)$u['active'] === 1;
            if ($hit) { kh_gate('gate.json', $login, true); kh_enter($u); kh_go(kh_u()); return; }
            $err = '入るときの名前か、合言葉が違います。';
        }
    }
    kh_head(($first ? '最初の1人の登録' : '入る') . '｜' . KH_NAME); kh_top('login');
    echo '<div class="card" style="max-width:480px;margin:20px auto"><h1>' . ($first ? '最初の1人（管理）を登録する' : KH_NAME . 'に入る') . '</h1>' . kh_msgs('', $err) . '<form method="post">' . kh_csrf();
    if ($first) echo '<label class="f" for="setup">登録の合言葉（設定ファイルの KH_SETUP_PASS）</label><input type="password" id="setup" name="setup" autocomplete="off"><label class="f" for="name">名前</label><input type="text" id="name" name="name" value="' . h($name) . '">';
    echo '<label class="f" for="login">入るときの名前</label><input type="text" id="login" name="login" value="' . h($login) . '" autocomplete="username" autocapitalize="none"><label class="f" for="pass">合言葉' . ($first ? '（' . KH_PASS_MIN . '文字以上）' : '') . '</label><input type="password" id="pass" name="pass" autocomplete="' . ($first ? 'new-password' : 'current-password') . '"><p style="margin-top:14px"><button class="btn" name="enter" value="1">' . ($first ? '登録して入る' : '入る') . '</button></p></form></div>';
    kh_foot();
}
function kh_page_logout(int $id): void { if (kh_post()) { $_SESSION = array(); session_regenerate_id(true); } kh_go(kh_u()); }
function kh_page_password(int $id): void
{
    $me = kh_me(); $err = '';
    if (kh_post()) {
        $a = is_string($_POST['now'] ?? null) ? $_POST['now'] : ''; $b = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
        if (!kh_gate('gate.json', $me['login'])) $err = '続けて間違えたため、しばらく変えられません。';
        elseif (!password_verify($a, $me['hash'])) $err = 'いまの合言葉が違います。';
        elseif (($err = kh_pass_check($b, $me['login'])) === '') { kh_gate('gate.json', $me['login'], true); kh_update('users', (int)$me['id'], array('hash' => password_hash($b, PASSWORD_DEFAULT), 'stamp' => kh_new_stamp())); kh_enter(kh_get('users', (int)$me['id'])); kh_flash('合言葉を変えました。'); kh_go(kh_u()); return; }
    }
    kh_begin('自分の合言葉を変える', '', '', $err);
    echo '<div class="card" style="max-width:480px"><form method="post">' . kh_csrf() . '<label class="f" for="now">いまの合言葉</label><input type="password" id="now" name="now" autocomplete="current-password"><label class="f" for="pass">新しい合言葉（' . KH_PASS_MIN . '文字以上）</label><input type="password" id="pass" name="pass" autocomplete="new-password"><p style="margin-top:14px"><button class="btn">変える</button></p></form></div>'; kh_foot();
}

function kh_page_user_edit(int $id): void
{
    $u = $id ? kh_get('users', $id) : null; if ($id && !$u) { kh_404(); return; } $err = '';
    $spec = array(array('k' => 'name', 'l' => '名前', 'req' => 1, 'max' => 60), array('k' => 'login', 'l' => '入るときの名前（半角の英数字）', 'req' => 1, 'max' => 60), array('k' => 'role', 'l' => '役割', 't' => 'select', 'o' => kh_roles()), array('k' => 'active', 'l' => '使える（外すと、すぐに入れなくなります）', 't' => 'check', 'w' => 1)); $v = $u ?? array('active' => 1, 'role' => 'edit');
    if (kh_post() && isset($_POST['del']) && $u) { if ($id === (int)kh_me()['id']) $err = '自分は消せません。'; elseif (!kh_other_admin($id)) $err = '管理の人がいなくなるので、消せません。'; else { kh_exec('DELETE FROM users WHERE id = ?', array($id)); kh_log('使う人を消した：' . $u['name']); kh_flash('消しました。'); kh_go(kh_u('users')); return; } }
    elseif (kh_post()) {
        list($v, $err) = kh_read($spec, $_POST); $pw = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : ''; if ($err === '' && !preg_match('/^[A-Za-z0-9._@-]{2,60}$/', $v['login'])) $err = '入るときの名前は、半角の英数字と . _ @ - で2文字以上にしてください。'; if ($err === '' && kh_one('SELECT 1 x FROM users WHERE login = ? AND id <> ?', array($v['login'], $id))) $err = '同じ「入るときの名前」の人がいます。';
        if ($err === '' && (!$u || $pw !== '')) $err = kh_pass_check($pw, $v['login']); if ($err === '' && $u && $u['role'] === 'admin' && ($v['role'] !== 'admin' || !$v['active']) && !kh_other_admin($id)) $err = '管理の人がいなくなるので、変えられません。';
        if ($err === '') { if ($pw !== '') $v['hash'] = password_hash($pw, PASSWORD_DEFAULT); if (!$u || $pw !== '' || $u['role'] !== $v['role'] || (int)$u['active'] !== $v['active']) $v['stamp'] = kh_new_stamp(); if ($u) kh_update('users', $id, $v); else $id = kh_insert('users', $v); if ($id === (int)(kh_me()['id'] ?? 0) || ($_SESSION['kh_in']['id'] ?? 0) === $id) kh_enter(kh_get('users', $id)); kh_log('使う人を保存した：' . $v['name']); kh_flash('保存しました。'); kh_go(kh_u('users')); return; }
    }
    kh_edit_form($u ? '使う人を直す' : '使う人を足す', $spec, $v, $err, 'users', '', '<label class="f" for="pass">' . ($u ? '新しい合言葉（変えないなら空）' : '合言葉（' . KH_PASS_MIN . '文字以上）') . '</label><input type="password" id="pass" name="pass" autocomplete="new-password">', $u ? 'この人を消す' : '');
}

function kh_page_users(int $id): void
{
    $rows = array(); foreach (kh_all('SELECT * FROM users ORDER BY active DESC, id') as $u) $rows[] = array(KH_DEMO ? h($u['name']) : '<a href="' . h(kh_u('user_edit', array('id' => $u['id']))) . '">' . h($u['name']) . '</a>', h($u['login']), h(kh_roles()[$u['role']]) . ((int)$u['active'] ? '' : ' ' . kh_tag('gray', '停止中')));
    kh_begin('使う人', 'users', KH_DEMO ? '' : kh_a('1人足す', 'user_edit', array(), 'btn sm')); if (KH_DEMO) echo '<div class="info">デモでは、使う人の登録と合言葉の変更は止めています。</div>';
    echo '<div class="card"><p class="mut">管理：表を作り、項目を決め、AI からの案を反映します。入力する人：行を足し、直します。見る人：読むだけです。</p>' . kh_table(array('名前', '入るときの名前', '役割'), $rows, 'まだありません。', true) . '</div>'; kh_foot();
}
function kh_page_settings(int $id): void
{
    $w = is_writable(kh_dir()); $host = (string)parse_url(KH_API_BASE, PHP_URL_HOST); kh_begin('設定の確かめ', 'users'); $self = (kh_https() ? 'https://' : 'http://') . (string)($_SERVER['HTTP_HOST'] ?? '') . kh_self() . '?p=mcp';
    echo '<div class="card"><h2>Claude Code などの AI をつなぐ（MCP）</h2><p>' . (strlen(KH_MCP_TOKEN) >= 24 ? kh_tag('ok', '開いている') : kh_tag('gray', '閉じている')) . '　AI は、読む・探す・案を出すところまでできます。表の書き換え・行の削除・項目の変更は、AI にはできません。見えるのは、表の設定で「AI に見せる」にした表の、印を付けた項目だけです。</p>' . (KH_DEMO ? '<p class="mut">デモでは閉じています。</p>' : '<pre class="src" style="white-space:pre-wrap">claude mcp add --transport http khyouapp "' . h($self) . '" --header "Authorization: Bearer （設定ファイルの KH_MCP_TOKEN）"</pre>') . '</div>';
    echo '<div class="card"><h2>画面の「AI に項目の案を頼む」</h2><dl class="meta"><dt>つなぎ先</dt><dd>' . (KH_API_BASE === '' ? kh_tag('gray', '使わない') : h(KH_DEMO ? '当社のサーバーの AI' : $host)) . '</dd><dt>モデル</dt><dd>' . h(KH_MODEL ?: '—') . '</dd><dt>きょうの回数</dt><dd>' . kh_used_today() . '／' . KH_DAY_MAX . '</dd></dl><p class="mut" style="margin-top:8px">項目の名前と、中身の例を1列につき4つまで、このつなぎ先へ送ります。人の情報らしい列は、中身を送りません。</p></div>';
    echo '<div class="card"><h2>サーバー</h2><dl class="meta"><dt>PHP</dt><dd>' . PHP_VERSION . '</dd><dt>データの置き場</dt><dd>' . ($w ? kh_tag('ok', '書ける') : kh_tag('over', '書けない')) . '</dd><dt>https</dt><dd>' . (kh_https() ? kh_tag('ok', '使っている') : kh_tag('near', '使っていない')) . '</dd><dt>Excel を読む部品（xmlreader・zlib）</dt><dd>' . (class_exists('XMLReader') && function_exists('gzinflate') ? kh_tag('ok', '使える') : kh_tag('over', '無い。CSV だけ読めます')) . '</dd></dl></div>';
    $rows = array(); foreach (kh_all('SELECT * FROM logs ORDER BY id DESC LIMIT 80') as $l) $rows[] = array(h(substr((string)$l['created_at'], 0, 16)), h($l['who']), h($l['act'])); echo '<div class="card"><h2>作業の記録（新しい80件）</h2><p class="mut">行の直しは、それぞれの行の下に残ります。ここは、表や使う人の変更の記録です。</p>' . kh_table(array('日時', '人', 'したこと'), $rows, 'まだありません。', true) . '</div>'; kh_foot();
}

/* ================= 表の一覧 ================= */
function kh_page_home(int $id): void
{
    kh_begin('表の一覧', '', kh_admin() ? kh_a('Excel を読み込む', 'import', array(), 'btn sm') : ''); $n = 0;
    foreach (kh_sheets() as $s) {
        $n++; $c = array('over' => 0, 'near' => 0, 'fin' => 0, '' => 0); foreach (kh_rows($s) as $r) $c[kh_state($s, $r['d'])[0]]++; $all = array_sum($c);
        echo '<a class="rw' . ($c['over'] ? ' over' : ($c['near'] ? ' near' : '')) . '" href="' . h(kh_u('s', array('id' => $s['id']))) . '"><b>' . h($s['name']) . '</b> <span class="mut">' . number_format($all) . '件' . ($s['done'] !== '' ? '・済み ' . $c['fin'] . '件' : '') . '</span>' . ($c['over'] ? ' ' . kh_tag('over', '期限すぎ ' . $c['over']) : '') . ($c['near'] ? ' ' . kh_tag('near', 'もうすぐ ' . $c['near']) : '') . ($s['lead'] !== '' ? '<div class="mut">' . h($s['lead']) . '</div>' : '') . '</a>';
    }
    if (!$n) echo '<div class="card"><p>' . (kh_admin() ? 'まだ表がありません。いま使っている Excel の写しを読み込むと、項目の下書きができます。' : '見られる表が、まだありません。管理の人に頼んでください。') . '</p></div>'; kh_foot();
}

/* ================= 1つの表 ================= */
function kh_need(int $id): ?array { $s = kh_sheet($id); if (!$s) kh_404(); return $s; }
function kh_page_s(int $id): void
{
    if (!$s = kh_need($id)) return; $on = kh_on($s); $q = mb_substr(kh_get_s('q'), 0, 80); $st = kh_get_s('st'); $sf = null; foreach ($on as $f) if ($f['t'] === 'select' && ($sf === null || str_starts_with($s['done'], $f['k'] . '='))) $sf = $f; $sv = kh_get_s('v'); $c = array('over' => 0, 'near' => 0, 'fin' => 0, 'open' => 0); $cv = array(); $l = array();
    foreach (kh_rows($s) as $r) {
        $r['st'] = kh_state($s, $r['d']); $k = $r['st'][0]; if ($k === 'fin') $c['fin']++; else { $c['open']++; if ($k !== '') $c[$k]++; } if ($sf) { $x = (string)($r['d'][$sf['k']] ?? ''); $cv[$x] = ($cv[$x] ?? 0) + 1; }
        if ($st !== '' && !($st === 'open' ? $k !== 'fin' : $k === $st)) continue; if ($sf && $sv !== '' && ($r['d'][$sf['k']] ?? '') !== $sv) continue;
        if ($q !== '') { $t = ''; foreach ($on as $f) $t .= "\n" . kh_show($f, (string)($r['d'][$f['k']] ?? '')) . "\n" . ($r['d'][$f['k']] ?? ''); if (!str_contains(kh_same($t), kh_same($q)) && '#' . $r['id'] !== $q) continue; } $l[] = $r;
    }
    usort($l, fn($a, $b) => array($a['st'][0] === 'fin' ? 1 : 0, $a['st'][2] ?? 99999, -$a['id']) <=> array($b['st'][0] === 'fin' ? 1 : 0, $b['st'][2] ?? 99999, -$b['id'])); $n = count($l); $pg = max(1, kh_get_i('pg')); $max = max(1, (int)ceil($n / 50)); $pg = min($pg, $max);
    kh_begin($s['name'], 's', kh_can_write() ? kh_a('1行足す', 'add', array('id' => $id), 'btn') : ''); if ($s['lead'] !== '') echo '<p class="mut">' . h($s['lead']) . '</p>';
    $u = fn(array $x) => h(kh_u('s', array_filter($x + array('id' => $id, 'st' => $st, 'v' => $sv, 'q' => $q), fn($y) => $y !== ''))); $chip = fn(string $t, array $x, bool $hit) => '<a class="' . ($hit ? 'on' : '') . '" href="' . $u($x) . '">' . h($t) . '</a>';
    echo '<form method="get" class="bar"><input type="hidden" name="p" value="s"><input type="hidden" name="id" value="' . $id . '">' . ($st !== '' ? '<input type="hidden" name="st" value="' . h($st) . '">' : '') . '<input type="search" name="q" value="' . h($q) . '" placeholder="言葉で探す" aria-label="言葉で探す"><button class="btn gray sm">探す</button></form>';
    if ($s['due'] !== '' || $s['done'] !== '') { echo '<div class="chips">' . $chip('すべて ' . ($c['open'] + $c['fin']), array('st' => ''), $st === ''); if ($s['done'] !== '') echo $chip('まだ ' . $c['open'], array('st' => 'open'), $st === 'open') . $chip('済み ' . $c['fin'], array('st' => 'fin'), $st === 'fin'); if ($s['due'] !== '') echo $chip('期限すぎ ' . $c['over'], array('st' => 'over'), $st === 'over') . $chip('もうすぐ ' . $c['near'], array('st' => 'near'), $st === 'near'); echo '</div>'; }
    if ($sf) { echo '<div class="chips"><span class="mut">' . h($sf['l']) . '：</span>' . $chip('すべて', array('v' => ''), $sv === ''); foreach ($sf['o'] as $o) echo $chip($o . ' ' . ($cv[$o] ?? 0), array('v' => $o), $sv === $o); echo '</div>'; }
    foreach (array_slice($l, ($pg - 1) * 50, 50) as $r) { echo '<a class="rw ' . $r['st'][0] . '" href="' . h(kh_u('row', array('id' => $r['id']))) . '"><b>' . h(kh_title($s, $r['d'])) . '</b> ' . ($r['st'][1] !== '' ? kh_tag(array('over' => 'over', 'near' => 'near', 'fin' => 'ok')[$r['st'][0]] ?? 'gray', $r['st'][1]) : '') . '<dl>'; foreach (array_slice($on, 1) as $f) if (!empty($f['list']) && ($v = (string)($r['d'][$f['k']] ?? '')) !== '') echo '<div><dt>' . h($f['l']) . '</dt><dd>' . h(mb_strimwidth(kh_show($f, $v), 0, 60, '…', 'UTF-8')) . '</dd></div>'; echo '</dl></a>'; }
    if (!$n) echo '<div class="card"><p>' . ($q !== '' || $st !== '' || $sv !== '' ? '当たる行がありません。' : 'まだ1行もありません。') . '</p></div>';
    if ($max > 1) echo '<p class="bar">' . ($pg > 1 ? '<a class="btn gray sm" href="' . $u(array('pg' => $pg - 1)) . '">前の50件</a>' : '') . '<span class="mut">' . $pg . '／' . $max . '（' . number_format($n) . '件）</span>' . ($pg < $max ? '<a class="btn gray sm" href="' . $u(array('pg' => $pg + 1)) . '">次の50件</a>' : '') . '</p>';
    echo '<p class="bar noprint" style="margin-top:16px">' . kh_a('Excel で開ける形（CSV）で書き出す', 'csv', array('id' => $id), 'btn gray sm') . (kh_admin() ? ' ' . kh_a('項目と設定を直す', 'sheet_edit', array('id' => $id), 'btn gray sm') . ' ' . kh_a('ごみ箱', 'trash', array('id' => $id), 'btn gray sm') : '') . '</p>'; kh_foot();
}
function kh_page_csv(int $id): void
{
    if (!$s = kh_need($id)) return; $on = kh_on($s); $o = kh_csv_out($s['name']); kh_put($o, array_merge(array(in_array('番号', array_column($on, 'l'), true) ? '行の番号' : '番号'), array_column($on, 'l'), array('最後に直した人', '最後に直した日時'))); foreach (kh_rows($s) as $r) kh_put($o, array_merge(array($r['id']), array_map(fn($f) => $f['t'] === 'num' ? (string)($r['d'][$f['k']] ?? '') : kh_show($f, (string)($r['d'][$f['k']] ?? '')), $on), array($r['by_'], $r['updated_at'])));
}

/* ================= 1行 ================= */
function kh_inputs(array $s, array $v, array $err): string
{
    $o = ''; foreach (kh_on($s) as $f) {
        $k = $f['k']; $x = (string)($v[$k] ?? ''); $id = 'f_' . $k; $n = ' id="' . $id . '" name="' . $k . '"'; $o .= '<label class="f" for="' . $id . '">' . h($f['l']) . (!empty($f['req']) ? ' <span class="req">*</span>' : '') . '</label>'; $bad = isset($err[$k]);
        if ($f['t'] === 'long') $o .= '<textarea' . $n . ' maxlength="4000">' . h($x) . '</textarea>';
        elseif ($f['t'] === 'select' || $f['t'] === 'yes') { $op = $f['t'] === 'yes' ? array('' => 'いいえ', '1' => 'はい') : array('' => '（選ぶ）') + array_combine($f['o'], $f['o']); if (!isset($op[$x])) $op[$x] = $x . '（いまの選ぶ言葉に無い）'; $o .= '<select' . $n . '>'; foreach ($op as $a => $b) $o .= '<option value="' . h($a) . '"' . ((string)$a === $x ? ' selected' : '') . '>' . h($b) . '</option>'; $o .= '</select>'; }
        elseif ($f['t'] === 'date' && ($x === '' || kh_date($x) === $x)) $o .= '<input type="date"' . $n . ' value="' . h($x) . '" max="2200-12-31">';
        else $o .= '<input type="text"' . $n . ' value="' . h($x) . '" maxlength="300"' . ($f['t'] === 'num' ? ' inputmode="decimal"' : '') . ' autocomplete="off">';
        if ($bad) $o .= '<p class="req" style="margin:3px 0 0;font-size:13.5px">' . h($err[$k]) . '</p>';
    }
    return $o;
}
function kh_err_top(array $e): string { return isset($e['']) ? $e[''] : ($e ? 'まだ保存していません。赤い字のところを直してください。' : ''); }
function kh_page_add(int $id): void
{
    if (!$s = kh_need($id)) return; $v = $e = array();
    if (kh_post()) { list($v, $e) = kh_take($s, $_POST); if (!array_filter($v, fn($x) => $x !== '')) $e[''] = '何も書かれていません。'; if (!$e) { if ((int)kh_post_s('srev') !== (int)$s['rev']) $e[''] = '表の決まりが変わりました。画面を開き直してください。'; else { $o = kh_save_row($s, 0, 0, $v); if ($o['ok']) { kh_flash('足しました。'); kh_go(kh_u(isset($_POST['more']) ? 'add' : 's', array('id' => $id))); return; } $e = $o['err']; } } }
    kh_begin('1行足す', 's', '', kh_err_top($e)); echo '<p class="mut"><a href="' . h(kh_u('s', array('id' => $id))) . '">' . h($s['name']) . '</a></p><form method="post" class="card" style="max-width:640px">' . kh_csrf() . '<input type="hidden" name="srev" value="' . (int)$s['rev'] . '">' . kh_inputs($s, $v, $e) . '<p class="bar" style="margin-top:16px"><button class="btn" name="save" value="1">足す</button><button class="btn ghost" name="more" value="1">足して、続けて書く</button></p></form>'; kh_foot();
}
/** 直した記録の1件を、言葉にする。 */
function kh_diff_text(array $s, array $diff): string { $by = array_column($s['f'], null, 'k'); $o = ''; foreach ($diff as $k => $x) if (isset($by[$k])) $o .= '<div>' . h($by[$k]['l']) . '：' . ($x[0] !== '' ? '<span class="old">' . nl2br(h(kh_show($by[$k], (string)$x[0]))) . '</span> → ' : '') . ($x[1] !== '' ? '<span class="new">' . nl2br(h(kh_show($by[$k], (string)$x[1]))) . '</span>' : '（空）') . '</div>'; return $o; }
function kh_find_row(int $id): array { $r = kh_get('rows', $id); $s = $r ? kh_sheet((int)$r['sheet_id']) : null; return $s ? array($s, kh_row($s, $id)) : array(null, null); }
function kh_page_row(int $id): void
{
    list($s, $r) = kh_find_row($id); if (!$s || ((int)$r['del'] && !kh_admin())) { kh_404(); return; } if ((int)$r['del']) { kh_go(kh_u('trash', array('id' => $s['id']))); return; } $v = $r['d']; $e = array(); $rev = (int)$r['rev'];
    if (kh_post() && kh_can_write()) {
        list($v, $e) = kh_take($s, $_POST); $rev = (int)kh_post_s('rev'); if ((int)kh_post_s('srev') !== (int)$s['rev']) $e[''] = '表の決まりが変わりました。画面を開き直してください。'; if ($rev < 1 || $rev > (int)$r['rev']) $e[''] = '画面が古くなっています。開き直してください。';
        if (!$e) { $o = kh_save_row($s, $id, $rev, $v); if ($o['ok']) { kh_flash('保存しました。'); kh_go(kh_u('row', array('id' => $id))); return; } if ($o['now']) { kh_page_merge($s, $o['now'], $rev, $v); return; } $e = $o['err']; }
    }
    $st = kh_state($s, $r['d']); kh_begin(kh_title($s, $r['d']), 's', '', kh_err_top($e)); echo '<p class="mut"><a href="' . h(kh_u('s', array('id' => $s['id']))) . '">' . h($s['name']) . '</a>　番号 ' . $id . '　最後に直した人：' . h($r['by_']) . '（' . h(substr((string)$r['updated_at'], 0, 16)) . '） ' . ($st[1] !== '' ? kh_tag(array('over' => 'over', 'near' => 'near', 'fin' => 'ok')[$st[0]] ?? 'gray', $st[1]) : '') . '</p><div class="grid2"><div>';
    if (kh_can_write()) {
        $hid = kh_csrf() . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="rev" value="' . (int)$r['rev'] . '">'; $x = explode('=', $s['done'], 2); $df = array_column(kh_on($s), null, 'k')[$x[0]] ?? null;
        if (!$e && $df && !kh_done($s, $r['d'])) echo '<form method="post" action="' . h(kh_u('act')) . '" class="card">' . $hid . '<button class="btn" name="do" value="done">「' . h($df['l']) . '」を' . h($df['t'] === 'date' ? 'きょうにする' : (isset($x[1]) ? '「' . $x[1] . '」にする' : '「はい」にする')) . '</button></form>';
        echo '<form method="post" class="card" id="rf">' . kh_csrf() . '<input type="hidden" name="rev" value="' . $rev . '"><input type="hidden" name="srev" value="' . (int)$s['rev'] . '">' . kh_inputs($s, $v, $e) . '<p style="margin-top:16px"><button class="btn" name="save" value="1">保存する</button></p></form>';
        if (KH_DEMO) echo '<div class="demo"><b>上書きが止まるのを試す</b><br>まず上の欄を書きかえ、<b>保存せずに</b>下を押します。そのあと「保存する」を押してください。<form method="post" action="' . h(kh_u('act')) . '" id="rival" style="margin-top:8px">' . $hid . '<button class="btn gray sm" name="do" value="rival">ほかの人が、先に直したことにする</button> <span id="rmsg"></span></form></div><script>document.getElementById("rival").addEventListener("submit",function(e){e.preventDefault();var d=new FormData(this);d.set("do","rival");fetch(this.action,{method:"POST",body:d}).then(function(r){return r.text()}).then(function(t){document.getElementById("rmsg").textContent=t})})</script>';
        echo '<form method="post" action="' . h(kh_u('act')) . '" onsubmit="return confirm(\'この行を消します。管理の人が、ごみ箱から戻せます。\')">' . $hid . '<button class="btn gray sm" name="do" value="del">この行を消す</button></form>';
    } else { echo '<div class="card"><dl class="meta">'; foreach (kh_on($s) as $f) echo '<dt>' . h($f['l']) . '</dt><dd>' . nl2br(h(kh_show($f, (string)($r['d'][$f['k']] ?? '')))) . '</dd>'; echo '</dl></div>'; }
    echo '</div><div class="card"><h2>直した記録</h2>'; $hs = kh_all('SELECT * FROM hist WHERE row_id = ? ORDER BY rev DESC, id DESC LIMIT 100', array($id));
    foreach ($hs as $i => $h) echo '<div class="src"><small>' . h(substr((string)$h['created_at'], 0, 16)) . '　' . h($h['who']) . '　' . h($h['act']) . '</small>' . kh_diff_text($s, kh_json((string)$h['diff'])) . (kh_can_write() && $i > 0 ? '<form method="post" action="' . h(kh_u('act')) . '" onsubmit="return confirm(\'この時点の値に戻します。戻したことも記録に残ります。\')">' . $hid . '<input type="hidden" name="to" value="' . (int)$h['rev'] . '"><button class="lnk" name="do" value="back">この時点の値に戻す</button></form>' : '') . '</div>';
    echo '</div></div>'; kh_foot();
}
/** 先に直されていたときの画面。どちらの直しも消さずに、選んでもらう。 */
function kh_page_merge(array $s, array $now, int $rev, array $mine): void
{
    list($v, $c) = kh_merge($s, kh_at($now, $rev), $mine, $now['d']); $base = kh_at($now, $rev); $by = array_column(kh_on($s), null, 'k'); http_response_code(409); kh_begin('まだ保存していません', 's'); $id = (int)$now['id'];
    echo '<div class="note"><b>あなたが開いているあいだに、' . h($now['by_']) . 'さんが先に直しました</b>（' . h(substr((string)$now['updated_at'], 0, 16)) . '）。どちらの直しも消えていません。下を見て、保存してください。</div><form method="post" action="' . h(kh_u('row', array('id' => $id))) . '" class="card" style="max-width:720px"><h2>' . h(kh_title($s, $now['d'])) . '</h2>' . kh_csrf() . '<input type="hidden" name="rev" value="' . (int)$now['rev'] . '"><input type="hidden" name="srev" value="' . (int)$s['rev'] . '">';
    if ($c) echo '<p>2人とも直した項目です。残すほうを選んでください。</p>'; foreach ($c as $k => $x) echo '<div class="cf"><b>' . h($by[$k]['l']) . '</b><label><input type="radio" name="' . $k . '" value="' . h($x[0]) . '" required><span>あなた：' . h(kh_show($by[$k], $x[0]) ?: '（空）') . '</span></label><label><input type="radio" name="' . $k . '" value="' . h($x[1]) . '"><span>' . h($now['by_']) . 'さん：' . h(kh_show($by[$k], $x[1]) ?: '（空）') . '</span></label></div>';
    $li = ''; foreach ($v as $k => $x) { echo '<input type="hidden" name="' . $k . '" value="' . h($x) . '">'; $m = $mine[$k] !== (string)($base[$k] ?? ''); $n = (string)($now['d'][$k] ?? '') !== (string)($base[$k] ?? ''); if ($m || $n) $li .= '<li>' . h($by[$k]['l']) . '：' . h(kh_show($by[$k], $x) ?: '（空）') . '　<span class="mut">' . ($m && $n ? '2人とも同じ値' : ($m ? 'あなたの直し' : h($now['by_']) . 'さんの直し')) . '</span></li>'; }
    if ($li !== '') echo '<p style="margin-top:10px">' . ($c ? '次の項目は、直した人の値をそのまま残します。' : '違う項目を直していたので、両方とも残せます。') . '</p><ul>' . $li . '</ul>'; echo '<p class="bar" style="margin-top:14px"><button class="btn">この内容で保存する</button>' . kh_a('やめて、今の中身を見る', 'row', array('id' => $id), 'btn gray') . '</p></form>'; kh_foot();
}
function kh_page_act(int $id): void
{
    if (!kh_post()) { kh_404(); return; } $id = (int)kh_post_s('id'); $rev = (int)kh_post_s('rev'); $do = kh_post_s('do'); list($s, $r) = kh_find_row($id); if (!$s) { kh_404(); return; } $to = kh_u('row', array('id' => $id)); $m = '';
    if ($do === 'done') { $x = explode('=', $s['done'], 2); $f = array_column(kh_on($s), null, 'k')[$x[0]] ?? null; if ($f) { $o = kh_save_row($s, $id, $rev, array($f['k'] => isset($x[1]) ? $x[1] : ($f['t'] === 'date' ? kh_today() : '1'))); $m = $o['ok'] ? '保存しました。' : ($o['now'] ? 'ほかの人が先に直しました。中身を見てから、もう一度押してください。' : implode('', $o['err'])); } }
    elseif ($do === 'del') { $e = kh_row_del($s, $id, $rev, true); $m = $e !== '' ? $e : '消しました。管理の人が、ごみ箱から戻せます。'; if ($e === '') $to = kh_u('s', array('id' => $s['id'])); }
    elseif ($do === 'back') { $t = max(1, (int)kh_post_s('to')); $d = kh_at($r, $t); $v = array(); $e = ''; foreach (kh_on($s) as $f) { list($v[$f['k']], $y) = kh_norm($f, (string)($d[$f['k']] ?? '')); if ($y !== '') $e = $y . '。いまの項目の決まりに合わないので、戻せません。'; } if ($e === '') { $o = kh_save_row($s, $id, $rev, $v, '前の値に戻した'); $e = $o['ok'] ? '' : ($o['now'] ? 'ほかの人が先に直しました。もう一度見てください。' : implode('', $o['err'])); } $m = $e !== '' ? $e : 'この時点の値に戻しました。'; }
    elseif ($do === 'rival' && KH_DEMO) { $v = array(); foreach (kh_on($s) as $f) { $x = (string)($r['d'][$f['k']] ?? ''); if ($f['t'] === 'long') $v[$f['k']] = trim($x . "\n電話で確かめました（花子）"); elseif ($f['k'] === $s['due'] && $x !== '') $v[$f['k']] = kh_add_days($x, 2); } if (!$v) $v[kh_on($s)[0]['k']] = kh_title($s, $r['d']) . '（花子）'; kh_save_row($s, $id, (int)$r['rev'], $v, '', '見本 花子'); header('Content-Type: text/plain; charset=utf-8'); echo '見本 花子さんが、先に直しました。このまま「保存する」を押してください。'; return; }
    else { kh_404(); return; } kh_flash($m); kh_go($to);
}
function kh_page_trash(int $id): void
{
    if (!$s = kh_need($id)) return; $m = ''; if (kh_post()) { $rid = (int)kh_post_s('row'); $r = kh_row($s, $rid); if ($r && (int)$r['del']) { if (isset($_POST['purge'])) { kh_exec('DELETE FROM rows WHERE id = ? AND del = 1', array($rid)); kh_exec('UPDATE props SET state = 2 WHERE row_id = ? AND state = 0', array($rid)); kh_log('行を完全に消した：' . $s['name'] . ' 番号' . $rid); $m = '記録ごと、完全に消しました。'; } else { $e = kh_row_del($s, $rid, (int)$r['rev'], false); $m = $e !== '' ? $e : '戻しました。'; } } kh_flash($m); kh_go(kh_u('trash', array('id' => $id))); return; }
    $rows = array(); foreach (array_reverse(kh_rows($s, 1)) as $r) { $h = kh_one('SELECT * FROM hist WHERE row_id = ? ORDER BY rev DESC LIMIT 1', array((int)$r['id'])); $rows[] = array(h(kh_title($s, $r['d'])), h(($h['who'] ?? '') . '　' . substr((string)$r['updated_at'], 0, 16)), '<form method="post" class="bar">' . kh_csrf() . '<input type="hidden" name="row" value="' . (int)$r['id'] . '"><button class="btn ghost sm" name="back" value="1">戻す</button><button class="btn gray sm" name="purge" value="1" onclick="return confirm(\'直した記録ごと、完全に消します。元に戻せません。\')">完全に消す</button></form>'); }
    kh_begin('ごみ箱：' . $s['name'], 's', kh_a('表へ戻る', 's', array('id' => $id))); echo '<div class="card">' . kh_table(array('行', '消した人', ''), $rows, '消した行はありません。', true) . '</div>'; kh_foot();
}
