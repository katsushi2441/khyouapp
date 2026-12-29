<?php
/**
 * Kurage 表アプリ — Excel（.xlsx）・CSV・貼り付けた表を読む。外の部品も PHP の zip も使わない。
 * 戻り値の形: [['name' => シートの名前, 'grid' => [[文字, …], …], 'memo' => [気づいたこと, …], 'calc' => [式の列の番号 => 数]], …]
 * MIT License / (c) 株式会社エクスブリッジ
 */
declare(strict_types=1);

/** zip の中の、名前の合うファイルだけを取り出す。大きさは、広げる前と広げた後の両方で見る。 */
function kh_unzip(string $bin, callable $want): array
{
    $n = strlen($bin); $e = strrpos($bin, "PK\x05\x06"); if ($e === false || $n < $e + 22) throw new RuntimeException('Excel のファイルとして読めません。合言葉が付いているときは、外してから保存し直してください');
    $h = unpack('vcount/Vsize/Voff', substr($bin, $e + 10, 10)); $p = $h['off']; $out = array(); $sum = 0;
    for ($i = 0; $i < min($h['count'], 2000); $i++) {
        if ($p + 46 > $n || substr($bin, $p, 4) !== "PK\x01\x02") throw new RuntimeException('Excel のファイルが壊れています');
        $c = unpack('vflag/vmethod/x8/Vcs/Vus/vnl/vel/vcl/x8/Vlo', substr($bin, $p + 8, 38)); $name = substr($bin, $p + 46, $c['nl']); $p += 46 + $c['nl'] + $c['el'] + $c['cl'];
        if (!$want($name)) continue;
        if ($c['flag'] & 1) throw new RuntimeException('合言葉の付いたファイルは読めません');
        if ($c['us'] > 40000000 || ($sum += $c['us']) > 80000000) throw new RuntimeException('中身が大きすぎます。要る行だけを残した写しで試してください');
        if ($c['lo'] + 30 > $n) throw new RuntimeException('Excel のファイルが壊れています');
        $l = unpack('vnl/vel', substr($bin, $c['lo'] + 26, 4)); $raw = substr($bin, $c['lo'] + 30 + $l['nl'] + $l['el'], $c['cs']);
        $x = $c['method'] === 0 ? $raw : ($c['method'] === 8 ? @gzinflate($raw, max(1, $c['us'])) : false);
        if ($x === false || strlen($x) > max(1, $c['us'])) throw new RuntimeException('Excel のファイルが壊れています');
        $out[$name] = $x;
    }
    return $out;
}
function kh_xml(string $s): XMLReader
{
    if (stripos($s, '<!DOCTYPE') !== false || stripos($s, '<!ENTITY') !== false) throw new RuntimeException('このファイルは読めません');
    $r = new XMLReader(); if (!$r->XML($s, null, LIBXML_NONET | LIBXML_COMPACT)) throw new RuntimeException('Excel のファイルが読めません'); return $r;
}
function kh_col(string $a1): int { $n = 0; foreach (str_split((string)preg_replace('/[^A-Z]/', '', $a1)) as $c) $n = $n * 26 + ord($c) - 64; return $n - 1; }
function kh_col_name(int $i): string { $s = ''; for ($i++; $i > 0; $i = intdiv($i - 1, 26)) $s = chr(65 + ($i - 1) % 26) . $s; return $s; }
/** 日付の書式か。時刻だけの書式は、日付にしない。 */
function kh_fmt_date(int $id, string $code): bool
{
    if (($id >= 14 && $id <= 17) || $id === 22 || ($id >= 27 && $id <= 31) || $id === 36 || ($id >= 50 && $id <= 54) || $id === 57 || $id === 58) return true;
    $c = (string)preg_replace('/"[^"]*"|\\\\.|\[[^\]]*\]|_./u', '', $code); return (bool)preg_match('/[ydge]/i', $c) && !preg_match('/^General/i', $c);
}
function kh_num_text(string $v): string
{
    if (!is_numeric($v)) return $v; $f = (float)$v; if (abs($f) >= 1e15) return $v;
    return floor($f) === $f ? sprintf('%.0f', $f) : rtrim(rtrim(sprintf('%.10F', round($f, 10)), '0'), '.');
}
function kh_xlsx(string $bin): array
{
    $z = kh_unzip($bin, fn(string $n) => (bool)preg_match('#^xl/(workbook\.xml|_rels/workbook\.xml\.rels|sharedStrings\.xml|styles\.xml|worksheets/[^/]+\.xml)$#', $n));
    if (!isset($z['xl/workbook.xml'])) throw new RuntimeException('Excel（.xlsx）のファイルではありません。古い形（.xls）は、Excel で .xlsx に保存し直してください');
    // 文字の一覧（ふりがな rPh は読まない）
    $ss = array();
    if (isset($z['xl/sharedStrings.xml'])) { $r = kh_xml($z['xl/sharedStrings.xml']); $cur = ''; $rph = false; while (@$r->read()) { $n = $r->localName; if ($r->nodeType === XMLReader::ELEMENT) { if ($n === 'si') { $cur = ''; if ($r->isEmptyElement) $ss[] = ''; } elseif ($n === 'rPh') $rph = !$r->isEmptyElement; elseif ($n === 't' && !$rph) $cur .= $r->readString(); } elseif ($r->nodeType === XMLReader::END_ELEMENT) { if ($n === 'si') $ss[] = $cur; elseif ($n === 'rPh') $rph = false; } } }
    // 書式（日付かどうか・頭の0）
    $fmt = array(); $xf = array();
    if (isset($z['xl/styles.xml'])) { $r = kh_xml($z['xl/styles.xml']); $in = false; while (@$r->read()) { $n = $r->localName; if ($r->nodeType === XMLReader::ELEMENT) { if ($n === 'numFmt') $fmt[(int)$r->getAttribute('numFmtId')] = (string)$r->getAttribute('formatCode'); elseif ($n === 'cellXfs') $in = !$r->isEmptyElement; elseif ($n === 'xf' && $in) $xf[] = (int)$r->getAttribute('numFmtId'); } elseif ($r->nodeType === XMLReader::END_ELEMENT && $n === 'cellXfs') $in = false; } }
    $rel = array(); if (isset($z['xl/_rels/workbook.xml.rels'])) { $r = kh_xml($z['xl/_rels/workbook.xml.rels']); while (@$r->read()) if ($r->nodeType === XMLReader::ELEMENT && $r->localName === 'Relationship') $rel[(string)$r->getAttribute('Id')] = ltrim((string)$r->getAttribute('Target'), '/'); }
    $tabs = array(); $d1904 = false; $r = kh_xml($z['xl/workbook.xml']);
    while (@$r->read()) if ($r->nodeType === XMLReader::ELEMENT) { if ($r->localName === 'workbookPr') $d1904 = in_array($r->getAttribute('date1904'), array('1', 'true'), true); elseif ($r->localName === 'sheet' && !in_array($r->getAttribute('state'), array('hidden', 'veryHidden'), true)) $tabs[] = array((string)$r->getAttribute('name'), $rel[(string)$r->getAttributeNs('id', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships')] ?? ''); }
    $out = array();
    foreach (array_slice($tabs, 0, 20) as list($name, $f)) {
        $f = str_starts_with($f, 'xl/') ? $f : 'xl/' . $f; if (!isset($z[$f])) continue; $g = array(); $calc = array(); $merge = array(); $hide = 0; $memo = array(); $row = -1; $over = false;
        $r = kh_xml($z[$f]); $ok = @$r->read();
        while ($ok) {
            if ($r->nodeType === XMLReader::ELEMENT) {
                $n = $r->localName;
                if ($n === 'row') { $row = $r->getAttribute('r') !== null ? (int)$r->getAttribute('r') - 1 : $row + 1; if (in_array($r->getAttribute('hidden'), array('1', 'true'), true)) $hide++; $ci = -1; }
                elseif ($n === 'mergeCell') $merge[] = (string)$r->getAttribute('ref');
                elseif ($n === 'c' && $row >= 0) {
                    $a = $r->getAttribute('r'); $ci = $a !== null ? kh_col($a) : $ci + 1; $t = (string)$r->getAttribute('t'); $s = (int)$r->getAttribute('s'); $v = ''; $is = '';
                    if ($row > KH_MAX_ROWS + 20) { $over = true; break; }
                    if (!$r->isEmptyElement) { $dep = $r->depth; while (@$r->read() && $r->depth > $dep) if ($r->nodeType === XMLReader::ELEMENT) { if ($r->localName === 'v') $v = $r->readString(); elseif ($r->localName === 'f') $calc[$ci] = ($calc[$ci] ?? 0) + 1; elseif ($r->localName === 't') $is .= $r->readString(); } }
                    if ($t === 's') $v = $ss[(int)$v] ?? ''; elseif ($t === 'inlineStr') $v = $is; elseif ($t === 'b') $v = $v === '1' ? 'はい' : 'いいえ';
                    elseif (($t === '' || $t === 'n') && $v !== '') {
                        $id = $xf[$s] ?? 0; $code = $fmt[$id] ?? '';
                        if (kh_fmt_date($id, $code) && is_numeric($v) && (float)$v >= 1 && (float)$v < 2958466) $v = gmdate('Y-m-d', (int)round((floor((float)$v) - ($d1904 ? 24107 : 25569)) * 86400));
                        else { $v = kh_num_text($v); if (preg_match('/^0{2,12}$/', $code) && ctype_digit($v)) $v = str_pad($v, strlen($code), '0', STR_PAD_LEFT); }
                    }
                    if ($ci >= 0 && $ci < KH_MAX_COLS && $v !== '') $g[$row][$ci] = kh_cell($v);
                }
            }
            $ok = @$r->read();
        }
        if ($over) throw new RuntimeException('「' . $name . '」は ' . number_format(KH_MAX_ROWS) . ' 行を超えています。要る行だけを残した写しで試してください');
        // 縦につなげたセルは、同じ値を下の行にも入れる（横につなげたものは題や見出しなので、そのまま）
        $down = 0; foreach ($merge as $m) if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $m, $x) && $x[1] === $x[3] && isset($g[$x[2] - 1][kh_col($x[1])])) { $down++; for ($i = (int)$x[2]; $i < min((int)$x[4], KH_MAX_ROWS + 20); $i++) $g[$i][kh_col($x[1])] ??= $g[$x[2] - 1][kh_col($x[1])]; }
        if ($down) $memo[] = '縦につなげたセルが' . $down . 'か所あります。同じ値を、下の行にも入れました'; if ($hide) $memo[] = '隠れている行が' . $hide . '行あります。それも読んでいます';
        $grid = kh_square($g); if ($grid) $out[] = array('name' => mb_substr($name, 0, 60), 'grid' => $grid, 'memo' => $memo, 'calc' => $calc);
    }
    if (!$out) throw new RuntimeException('中身のあるシートがありません'); return $out;
}
function kh_cell(string $s): string { return mb_substr((string)preg_replace('/^[\s\x{3000}]+|[\s\x{3000}]+$/u', '', str_replace(array("\r\n", "\r"), "\n", mb_scrub($s, 'UTF-8'))), 0, 4000); }
/** 行と列の抜けを埋めて、四角い表にする。後ろの空の行は落とす。 */
function kh_square(array $g): array
{
    if (!$g) return array(); $w = 0; foreach ($g as $r) if ($r) $w = max($w, max(array_keys($r)) + 1); if (!$w) return array(); $last = 0; foreach ($g as $i => $r) if (implode('', $r) !== '') $last = max($last, $i);
    $o = array(); for ($i = 0; $i <= $last; $i++) { $l = array(); for ($c = 0; $c < min($w, KH_MAX_COLS); $c++) $l[] = (string)($g[$i][$c] ?? ''); $o[] = $l; } return $o;
}
/** CSV か、表計算から貼り付けた文字を読む。 */
function kh_text_table(string $s, string $name): array
{
    $s = str_starts_with($s, "\xEF\xBB\xBF") ? substr($s, 3) : (mb_check_encoding($s, 'UTF-8') ? $s : (string)mb_convert_encoding($s, 'UTF-8', 'SJIS-win')); if (str_contains($s, "\0")) throw new RuntimeException('文字の表として読めません');
    $first = strtok($s, "\n") ?: ''; $sep = substr_count($first, "\t") >= 1 ? "\t" : ','; $t = fopen('php://temp', 'r+'); fwrite($t, $s); rewind($t); $g = array();
    while (($r = fgetcsv($t, null, $sep, '"', '')) !== false) { if (count($g) > KH_MAX_ROWS + 20) throw new RuntimeException(number_format(KH_MAX_ROWS) . ' 行を超えています。要る行だけを残した写しで試してください'); $g[] = array_map(fn($x) => kh_cell((string)$x), array_slice($r, 0, KH_MAX_COLS)); }
    $g = kh_square($g); if (!$g) throw new RuntimeException('中身がありません'); return array(array('name' => $name, 'grid' => $g, 'memo' => array(), 'calc' => array()));
}
function kh_read_file(string $path, string $name): array
{
    if (filesize($path) > KH_MAX_FILE) throw new RuntimeException('ファイルが大きすぎます（8MB まで）'); $b = (string)file_get_contents($path); $n = mb_substr((string)preg_replace('/\.[A-Za-z]+$/', '', $name), 0, 60) ?: '読み込んだ表';
    if (str_starts_with($b, "PK\x03\x04")) return kh_xlsx($b); if (str_starts_with($b, "\xD0\xCF\x11\xE0")) throw new RuntimeException('古い形（.xls）か、合言葉の付いたファイルです。Excel で、合言葉の無い .xlsx に保存し直してください'); return kh_text_table($b, $n);
}
