<?php
/** デモの見本。架空の会社「くらげ設備」。会社・人・電話・数字はすべて作りもの。 */
declare(strict_types=1);
function kh_demo_seed(): void
{
    $pw = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT, array('cost' => 4));
    foreach (array('admin' => '見本 一郎', 'edit' => '見本 花子', 'view' => '見本 次郎') as $r => $n) kh_insert('users', array('login' => 'demo-' . $r, 'name' => $n, 'role' => $r, 'hash' => $pw, 'stamp' => kh_new_stamp()));
    $d = fn(int $n) => kh_add_days(kh_today(), $n); $f = fn(string $k, string $l, string $t, array $x = array(), array $o = array()) => $x + array('k' => $k, 'l' => $l, 't' => $t, 'o' => $o, 'req' => 0, 'uniq' => 0, 'list' => 1, 'ai' => 1);
    $sheet = function (string $name, string $lead, array $fs, string $due, string $done, int $soon, array $rows) {
        $id = kh_insert('sheets', array('name' => $name, 'lead' => $lead, 'fields' => (string)json_encode($fs, JSON_UNESCAPED_UNICODE), 'due' => $due, 'done' => $done, 'soon' => $soon, 'ai' => 1)); $ks = array_column($fs, 'k'); $ids = array();
        foreach ($rows as $r) { $v = array_combine($ks, $r); $rid = kh_insert('rows', array('sheet_id' => $id, 'data' => kh_pack($v), 'by_' => '見本 花子')); $x = array(); foreach ($v as $k => $y) if ($y !== '') $x[$k] = array('', $y); kh_insert('hist', array('sheet_id' => $id, 'row_id' => $rid, 'who' => '見本 花子', 'act' => '足した', 'diff' => kh_pack($x), 'rev' => 1)); $ids[] = $rid; } return array($id, $ids);
    };
    list($a, $ra) = $sheet('お客様への連絡の約束', '電話で「◯日までに返事します」と言ったら、その場で1行足します。', array($f('f0', '会社の名前', 'text', array('req' => 1)), $f('f1', '約束したこと', 'text', array('req' => 1)), $f('f2', '返事をする日', 'date', array('req' => 1)), $f('f3', '係', 'select', array(), array('営業', '工事', '事務')), $f('f4', '進み', 'select', array('req' => 1), array('まだ', '調べている', '返事をした')), $f('f5', '電話', 'text', array('ai' => 0, 'list' => 0)), $f('f6', '話した中身', 'long', array('list' => 0))), 'f2', 'f4=返事をした', 2, array(
        array('見本ホテル', '給湯器の交換にかかる日数', $d(-2), '工事', '調べている', '000-0000-0001', '休館日の水曜に入れたい。部品が届くまでの日数を先に知りたい'),
        array('見本保育園', '夏までに空調を直せるか', $d(0), '営業', 'まだ', '000-0000-0002', '子どもがいない土曜がよい'),
        array('見本商店', '配管の写真を見ての見立て', $d(1), '工事', 'まだ', '000-0000-0003', '写真は3枚もらった'),
        array('見本製作所', '点検の日の候補を3つ', $d(5), '事務', '調べている', '000-0000-0004', '工場が止まる日に合わせる'),
        array('見本クリニック', '水漏れの保険の書類', $d(9), '事務', 'まだ', '000-0000-0005', ''),
        array('見本食堂', '厨房の換気の見積', $d(-6), '営業', '返事をした', '000-0000-0006', '見積を持っていき、来月に返事をもらう')));
    $sheet('事務所と車の消耗品', '最後の1つを開けた人が、1行足します。届いたら日付を入れます。', array($f('f0', '品名', 'text', array('req' => 1)), $f('f1', '置き場所', 'select', array(), array('事務所', '倉庫', '1号車', '2号車')), $f('f2', '頼む数', 'num'), $f('f3', '頼んだ日', 'date', array('list' => 0)), $f('f4', '届く予定', 'date'), $f('f5', '届いた日', 'date'), $f('f6', 'メモ', 'long', array('list' => 0))), 'f4', 'f5', 1, array(
        array('コピー用紙 A4', '事務所', '5', $d(-3), $d(1), '', ''), array('結束バンド 20cm', '1号車', '3', $d(-7), $d(-1), '', '2号車の分も一緒に'), array('手袋 L', '倉庫', '20', '', '', '', 'まだ頼んでいない'), array('養生テープ', '2号車', '10', $d(-9), $d(-4), $d(-4), ''), array('領収書の用紙', '事務所', '2', $d(-12), $d(-8), $d(-7), '')));
    $sheet('新しく入る人の準備', '来月に入る人を迎える準備です。終わったら「終わった」を はい にします。', array($f('f0', 'すること', 'text', array('req' => 1)), $f('f1', '係', 'select', array(), array('総務', '工事', '社長')), $f('f2', 'いつまでに', 'date'), $f('f3', '終わった', 'yes'), $f('f4', '気づいたこと', 'long', array('list' => 0))), 'f2', 'f3', 5, array(
        array('作業着の大きさを聞く', '総務', $d(-1), '1', ''), array('ロッカーを空ける', '総務', $d(3), '', '鍵が1本足りない'), array('最初の1週間に回る現場を決める', '工事', $d(6), '', ''), array('入る日の朝に話すことを考える', '社長', $d(12), '', '')));
    // 直した記録と、AI からの案の見本
    $s = kh_get('sheets', $a); $s['f'] = kh_json($s['fields']); $s['m'] = array(); kh_save_row($s, $ra[0], 1, array('f4' => 'まだ'), '', '見本 花子'); kh_save_row($s, $ra[0], 2, array('f4' => '調べている', 'f2' => $d(-1)), '', '見本 一郎'); kh_save_row($s, $ra[0], 3, array('f2' => $d(-2)), '', '見本 花子');
    kh_insert('props', array('sheet_id' => $a, 'row_id' => $ra[1], 'base_rev' => 1, 'data' => kh_pack(array('f4' => array('まだ', '調べている'), 'f3' => array('営業', '工事'))), 'why' => '返事をする日がきょうです。空調の工事の日数を答える約束なので、工事の係が調べる案にしました。', 'by_' => 'AI（MCP）'));
}
