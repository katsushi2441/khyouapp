<?php
// デモのトップ：Kurage 表アプリ の説明。画面は khyouapp.php
$url = 'https://proto.exbridge.jp/khyouapp/';
$kapp = '7f2cd4385f85b29a';   // Kurage App Store の商品の番号
$title = 'Excelの表をスマホで入力する社内アプリに変えるシステム（Kurage 表アプリ）';
$desc = 'いま使っているExcelの表を1つ読み込み、スマホで入力できる社内アプリにするシステムのデモです。年の無い日付や「〃」、同じ番号を先に見つけ、2人が同じ行を直したときは上書きを止めます。だれが何を直したかも残ります。';
$share = '【Kurage 表アプリ】いまのExcelを1つ読み込むと、スマホで入力できる社内アプリに。2人が同じ行を直したら、上書きせずに止まります。架空の会社の見本で試せます。';
$faq = array(
    array('どんな Excel を読めますか？', '.xlsx と CSV です。1行に1件ずつ書いてある表が向いています。題の行や、つなげたセル、合計の行があっても読み、直すところを一覧にします。見積書や勤務表のように、紙の形をそのまま作った表には向いていません。古い形の .xls は、Excel で .xlsx に保存し直してから読み込みます。'),
    array('2人が同じ行を直すと、どうなりますか？', 'あとから保存した人の画面で止まります。違う項目を直していれば両方を残し、同じ項目を直していれば、2人の値を並べて選んでもらいます。どちらの直しも、黙って消えることはありません。'),
    array('Excel の共同編集とは、何が違いますか？', '同時に書きたいだけなら、共同編集で足ります。このシステムは、スマホの1画面で書けること、決めた形の値だけが入ること、1行ごとに直した記録が残ること、期限の近い行が上に出ることが違います。'),
    array('元の Excel や、計算の式はどうなりますか？', '元のファイルは変わりません。式の列は、アプリには入れないように下書きします。計算やグラフが要るときは、CSV で書き出して Excel で使います。'),
    array('Claude Code などの AI から使えますか？', '使えます（MCP）。期限の近い行を探す、元の表を調べて項目を提案する、行を直す案を出すところまでです。表を書き換える命令は、AI の入口に作っていません。人が画面で「反映する」を押すと入ります。このデモでは閉じています。'),
    array('表の中身は、外へ送られますか？', '画面の「AI に項目の案を頼む」を押したときだけ、項目の名前と中身の例を1列につき4つまで、設定した AI へ送ります。電話や住所など、人の情報らしい列の中身は送りません。社内で動かす AI（Ollama など）につなげば、社外へは出ません。'),
    array('何人、何行まで使えますか？', '1つの表に5,000行までにしています。小さな会社の、1つの部署の表を考えて作りました。もっと大きい表や、表と表をつなぐ使い方には、Kurage App Store の NocoDB や Baserow の導入キットが向いています。'),
    array('だれでも見られてしまいませんか？', '1人ずつ、名前と合言葉で入ります。表ごとに、見られる人を選べます。役割は、管理・入力する人・見る人の3つです。'),
);
$ld = array('@context' => 'https://schema.org', '@graph' => array(
    array('@type' => 'WebPage', 'name' => $title, 'url' => $url, 'description' => $desc, 'inLanguage' => 'ja'),
    array('@type' => 'SoftwareApplication', 'name' => 'Kurage 表アプリ', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web（PHP）', 'url' => $url, 'image' => $url . 'khyouapp-ogp.png', 'description' => $desc, 'publisher' => array('@type' => 'Organization', 'name' => '株式会社エクスブリッジ', 'url' => 'https://exbridge.jp/')),
    array('@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) => array('@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $q[1])), $faq)),
    array('@type' => 'BreadcrumbList', 'itemListElement' => array(array('@type' => 'ListItem', 'position' => 1, 'name' => 'デモ一覧', 'item' => 'https://proto.exbridge.jp/'), array('@type' => 'ListItem', 'position' => 2, 'name' => 'Kurage 表アプリ', 'item' => $url))),
));
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html>
<html lang="ja"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($url) ?>">
<meta name="robots" content="index,follow,max-image-preview:large">
<meta name="color-scheme" content="light only">
<meta property="og:type" content="website"><meta property="og:site_name" content="株式会社エクスブリッジ">
<meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($url) ?>"><meta property="og:image" content="<?= e($url) ?>khyouapp-ogp.png"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:locale" content="ja_JP">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="<?= e($url) ?>khyouapp-ogp.png">
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<style>
:root{--b:#24679f;--bd:#1d4f7c;--ink:#1b2329;--mut:#55626c;--line:#d2dfeb;--paper:#f4f8fc}
*{box-sizing:border-box}html,body{overflow-x:hidden;max-width:100%}
body{margin:0;background:var(--paper);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Hiragino Sans","Noto Sans JP",sans-serif;line-height:1.8}
img{max-width:100%;height:auto}a{color:var(--bd)}
.wrap{width:min(1060px,calc(100% - 32px));margin:0 auto}
header{background:#fff;border-bottom:1px solid var(--line)}
header .wrap{display:flex;align-items:center;gap:10px;padding:12px 0}
header a.brand{display:flex;align-items:center;gap:9px;color:var(--ink);text-decoration:none;font-weight:900}
.brand-mark{width:32px;height:32px;object-fit:contain}
.hero{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,.8fr);gap:28px;align-items:center;padding:36px 0 18px}
.hero>*{min-width:0}
.eyebrow{display:inline-block;background:#e0ecf7;color:var(--bd);border-radius:99px;padding:4px 12px;font-size:12.5px;font-weight:900}
h1{font-size:clamp(25px,5.4vw,40px);line-height:1.35;margin:12px 0}
.lead{color:var(--mut);font-size:16.5px;margin:0 0 14px}
.mascot{width:240px;height:auto;object-fit:contain;justify-self:center}
.btns{display:flex;gap:10px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;gap:6px;background:var(--b);color:#fff;font-weight:900;text-decoration:none;padding:13px 24px;border-radius:999px;border:0;font-size:16px;font-family:inherit;cursor:pointer}
.btn.ghost{background:#fff;color:var(--bd);border:1.5px solid var(--b)}
.pshare{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 18px}
.pshare .btn{padding:7px 15px;font-size:13.5px;background:#fff;color:var(--ink);border:1.5px solid #a9c6e0}
.pshare .btn.xb{background:#1b2329;color:#fff;border-color:#1b2329}.pshare .ok{font-size:13px;color:var(--bd);font-weight:800}
.hint{font-size:13px;color:var(--mut);margin-top:8px}
section{padding:22px 0}
h2{font-size:23px;margin:0 0 12px}
h3{font-size:17px;margin:0 0 6px}
.grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.grid2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px 20px;box-shadow:0 1px 2px rgba(20,40,25,.04);min-width:0}
.card p{margin:0;font-size:15px;color:#2c373f}
.tag{display:inline-block;font-size:12px;font-weight:900;color:var(--bd);background:#e0ecf7;border-radius:99px;padding:2px 10px;margin-bottom:8px}
.rule{border-left:6px solid var(--b)}
.scroll-x{overflow-x:auto;-webkit-overflow-scrolling:touch}
table{border-collapse:collapse;width:100%;font-size:14.5px;background:#fff}th,td{border:1px solid var(--line);padding:8px 10px;text-align:left;vertical-align:top}th{background:#e0ecf7}
.steps{counter-reset:s;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.steps .card::before{counter-increment:s;content:counter(s);display:inline-flex;width:30px;height:30px;border-radius:50%;background:var(--b);color:#fff;font-weight:900;align-items:center;justify-content:center;margin-bottom:8px}
details{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px 16px;margin:0 0 10px}
summary{font-weight:800;cursor:pointer}details p{margin:8px 0 0;color:#2c373f}
footer{padding:26px 0 36px;text-align:center;font-size:13px;color:var(--mut)}footer a{color:var(--mut)}
@media(max-width:820px){.hero,.grid3,.grid2,.steps{grid-template-columns:minmax(0,1fr)}.mascot{width:150px}}</style><?php if (($_SERVER['HTTP_HOST'] ?? '') === 'proto.exbridge.jp'): ?><script>(function(){var s=document.createElement("script");s.src="https://kurage.exbridge.jp/simpletrack.php?url="+encodeURIComponent(location.href)+"&ref="+encodeURIComponent(document.referrer);s.async=true;document.head.appendChild(s)})();</script><?php endif; ?></head><body>
<header><div class="wrap"><a class="brand" href="./"><img class="brand-mark" src="https://exbridge.jp/images/logo-mark-128.png" width="32" height="32" alt="株式会社エクスブリッジ">Kurage 表アプリ</a></div></header>
<main class="wrap">
<div class="hero">
  <div>
    <span class="eyebrow">1つのExcelを何人もで使っている会社へ</span>
    <h1>いまのExcelを、<br>スマホで書ける社内アプリに。</h1>
    <p class="lead">表を1つ読み込むと、項目の下書きと、直すところの一覧が出ます。直して作れば、現場からスマホで書けます。2人が同じ行を直しても、上書きで消えません。</p>
    <div class="pshare">
      <a class="btn xb" target="_blank" rel="noopener" href="https://x.com/intent/post?<?= e(http_build_query(array('text' => $share, 'url' => $url . '#ref=x-share-khyouapp'))) ?>">𝕏 Xで共有</a>
      <button class="btn cp" type="button" data-copy="<?= e($share . "\n" . $url . '#ref=copy-khyouapp') ?>">紹介文とURLをコピー</button>
      <span class="ok" hidden>コピーしました</span>
    </div>
    <div class="btns"><a class="btn" href="khyouapp.php?as=admin">管理の人の画面を開く</a> <a class="btn ghost" href="khyouapp.php?p=s&amp;id=1&amp;as=edit">入力する人の画面を開く</a><?php if ($kapp !== ''): ?> <a class="btn ghost" href="https://kappstore.exbridge.jp/app.php?id=<?= e($kapp) ?>#ref=khyouapp-demo">導入版を見る</a><?php endif; ?></div>
    <p class="hint">架空の設備会社の見本が入っています。あなた専用で、2日で消えます。デモの AI は回数に上限があります。</p>
  </div>
  <img class="mascot" src="khyouapp-mascot.png" width="213" height="240" alt="Kurage のマスコット">
</div>
<section><h2>まず試すこと</h2><div class="steps">
  <div class="card"><h3>乱れた Excel を読み込む</h3><p>題の行、年の無い日付、「〃」、同じ番号、合計の行が混ざった貸出表です。直すところが0になると、表が作れます。</p><p style="margin-top:10px"><a href="khyouapp.php?p=import&amp;as=admin">見本の Excel を読み込む</a></p></div>
  <div class="card"><h3>上書きが止まるのを見る</h3><p>1行を開き、書きかえてから「ほかの人が、先に直したことにする」を押し、保存します。2人の直しが並びます。</p><p style="margin-top:10px"><a href="khyouapp.php?p=row&amp;id=1&amp;as=admin">見本の行を開く</a></p></div>
  <div class="card"><h3>AI の案を見て、決める</h3><p>AI が出した案が1つ待っています。理由と、変わるところを読んで、反映するか見送るかを決めます。</p><p style="margin-top:10px"><a href="khyouapp.php?p=props&amp;as=admin">AI からの案を開く</a></p></div>
</div></section>
<section><h2>できること</h2><div class="grid3">
  <div class="card"><span class="tag">読み込み</span><h3>Excel のまま読む</h3><p>.xlsx をそのまま読みます。画面に月日しか出ていない日付も、中に入っている年まで読みます。</p></div>
  <div class="card"><span class="tag">点検</span><h3>作る前に、乱れを止める</h3><p>年の無い日付、「〃」、壊れた番号、式の間違い、同じ番号、合計の行。書き方だけが違う会社の名前も並べます。</p></div>
  <div class="card"><span class="tag">入力</span><h3>スマホの1画面で書く</h3><p>日付は暦から、進みは選ぶだけ。必ず書く項目が空なら、保存の前に知らせます。</p></div>
  <div class="card"><span class="tag">上書き</span><h3>同じ行の直しを止める</h3><p>違う項目なら両方を残し、同じ項目なら2人の値を並べます。選んだ人の名前も記録に残ります。</p></div>
  <div class="card"><span class="tag">記録</span><h3>だれが、何から何に</h3><p>1行ごとに直した記録が残り、前の値に戻せます。消した行は、ごみ箱から戻せます。</p></div>
  <div class="card"><span class="tag">AI の入口</span><h3>Claude Code から使う（MCP）</h3><p>期限の近い行を探し、直す案を出すまで。表に入れるのは、人が画面で行います。</p></div>
</div></section>
<section><h2>できないこと</h2><div class="card rule"><p>計算の式、グラフ、印刷の形は引き継ぎません。写真や書類を付ける欄はありません。表と表をつなぐ使い方はできません。電波の無いところでは使えません。期限を知らせるメールは送りません。書き方の点検は、見落とすことがあります。実際の会社の表と、本物のスマホで使った試験は、まだしていません。</p></div></section>
<section><h2>よくある質問</h2><?php foreach ($faq as $q): ?><details><summary><?= e($q[0]) ?></summary><p><?= e($q[1]) ?></p></details><?php endforeach; ?></section>
</main>
<footer>株式会社エクスブリッジ　<a href="https://exbridge.jp/">exbridge.jp</a></footer>
<script>document.querySelectorAll('.cp').forEach(function(b){b.addEventListener('click',function(){navigator.clipboard.writeText(b.dataset.copy).then(function(){var o=b.parentNode.querySelector('.ok');o.hidden=false;setTimeout(function(){o.hidden=true},2000)})})})</script>
</body></html>
