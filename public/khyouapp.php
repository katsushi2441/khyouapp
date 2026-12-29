<?php
/**
 * Kurage 表アプリ（khyouapp）
 *
 * いま使っている Excel の表を1つ読み込み、スマホで入れられる社内アプリにする。
 * 同じ行を2人が直したとき、あとの人の保存を止めて、どちらの直しも消さない。だれが、何を、何から何に直したかが残る。
 *
 *   ?p=        表の一覧   ?p=s 1つの表   ?p=add 1行足す   ?p=row 1行（直す・記録）   ?p=csv 書き出す   ?p=trash ごみ箱
 *   ?p=import  Excel を読み込む   ?p=imp 項目を決める   ?p=fix 直すところと作成   ?p=sheet_edit 項目と設定
 *   ?p=props   AI からの案   ?p=users 使う人   ?p=settings 設定の確かめ
 *   ?p=mcp     AI の入口（MCP。合言葉つき。表を書き換える命令は無い）
 *
 * 置くもの: khyouapp.php / khyouapp_boot.php / khyouapp_lib.php / khyouapp_read.php / khyouapp_core.php / khyouapp_pages.php / khyouapp_make.php / khyouapp_mcp.php / khyouapp-mascot.png / khyouapp_config.php / .htaccess
 * データ : khyouapp_data/（SQLite。初回に .htaccess で外から読めないようにする）
 * 必要  : PHP 8.1 以上・PDO SQLite・mbstring・xmlreader・zlib（画面の AI を使うなら curl）
 *
 * MIT License / (c) 株式会社エクスブリッジ
 */
declare(strict_types=1);
require __DIR__ . '/khyouapp_boot.php';
require __DIR__ . '/khyouapp_make.php';
if (PHP_SAPI !== 'cli' || getenv('KH_WEB_TEST')) kh_main();

function kh_main(): void
{
    header('Referrer-Policy: same-origin'); $p = kh_get_s('p'); $id = kh_get_i('id');
    if ($p === 'mcp') { require __DIR__ . '/khyouapp_mcp.php'; kh_mcp_main(); return; }
    kh_session_start();
    if (KH_DEMO && isset(kh_roles()[kh_get_s('as')])) $_SESSION['kh_demo_role'] = kh_get_s('as');
    if (KH_DEMO && $p === 'role') { if (kh_post() && kh_csrf_ok() && isset(kh_roles()[kh_post_s('role')])) $_SESSION['kh_demo_role'] = kh_post_s('role'); kh_go(kh_u()); return; }
    if (!kh_me()) { kh_page_login(); return; }
    if (kh_post() && !$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { kh_404('送ったファイルが大きすぎて、受け取れませんでした', 413); return; }
    if (kh_post() && !kh_csrf_ok()) { kh_404('画面が古くなっています。前の画面を開き直して、もう一度送ってください', 400); return; }
    $ok = in_array($p, array('', 's', 'row', 'csv', 'logout', 'password'), true) || (kh_can_write() && in_array($p, array('add', 'act'), true)) || (kh_admin() && in_array($p, array('trash', 'import', 'imp', 'fix', 'sheet_edit', 'props', 'users', 'user_edit', 'settings'), true));
    if (KH_DEMO && in_array($p, array('user_edit', 'password', 'logout'), true)) $ok = false;
    if (!$ok) { kh_404(); return; }
    ('kh_page_' . ($p === '' ? 'home' : $p))($id);
}
