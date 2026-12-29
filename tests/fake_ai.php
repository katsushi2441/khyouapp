<?php
/** 試験用の AI。決まった案を返す。渡された文は fake_ai.log に残す（人の情報が混ざらないかを見るため）。 */
$j = json_decode((string)file_get_contents('php://input'), true); $u = (string)(end($j['messages'])['content'] ?? ''); if ($f = getenv('KH_FAKE_LOG')) file_put_contents($f, $u); header('Content-Type: application/json');
$o = array(); preg_match_all('/^- 列(\d+)「(.*?)」/mu', $u, $m, PREG_SET_ORDER); foreach ($m as $x) $o[] = array('c' => (int)$x[1], 'use' => !in_array($x[2], array('No.', '日数', '借りた日'), true), 'type' => str_contains($x[2], '日') ? '日付' : ($x[2] === '種類' ? '選ぶ' : '文字'), 'why' => '試験の理由');
echo json_encode(array('choices' => array(array('message' => array('content' => json_encode(array('items' => $o), JSON_UNESCAPED_UNICODE))))), JSON_UNESCAPED_UNICODE);
