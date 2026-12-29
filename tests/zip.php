<?php
/** 試験用の zip を作る。$lie を渡すと、広げたあとの大きさを偽る。 */
function kh_test_zip(array $files, ?int $lie = null): string
{
    $b = $c = ''; foreach ($files as $n => $x) { $z = gzdeflate($x); $h = pack('vvvvvVVVvv', 20, 0, 8, 0, 0, crc32($x), strlen($z), $lie ?? strlen($x), strlen($n), 0); $c .= "PK\x01\x02" . pack('v', 20) . $h . pack('vvvVV', 0, 0, 0, 0, strlen($b)) . $n; $b .= "PK\x03\x04" . $h . $n . $z; }
    return $b . $c . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($files), count($files), strlen($c), strlen($b), 0);
}
