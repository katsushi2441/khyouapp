<?php
/** Kurage 表アプリ — 設定の読み込みと、初めの値。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);
date_default_timezone_set('Asia/Tokyo'); mb_internal_encoding('UTF-8');
define('KH_HOME', PHP_SAPI === 'cli' && !getenv('KH_WEB_TEST') ? __DIR__ : dirname((string)($_SERVER['SCRIPT_FILENAME'] ?? __FILE__)));
if (is_file(KH_HOME . '/khyouapp_config.php')) require KH_HOME . '/khyouapp_config.php';
function kh_def(string $k, $v): void { if (!defined($k)) define($k, $v); }
kh_def('KH_ORG_NAME', '株式会社サンプル');       // 画面に出す会社の名前
kh_def('KH_SETUP_PASS', '');                    // 最初の1人を登録するときだけ使う合言葉（空のままでは登録できない）
kh_def('KH_MCP_TOKEN', '');                     // AI の入口（MCP）の合言葉。24字以上。空なら閉じている
kh_def('KH_API_BASE', '');                      // 画面の「AI に項目の案を頼む」に使う AI（OpenAI 互換の API）の URL。空なら使わない
kh_def('KH_API_KEY', '');
kh_def('KH_MODEL', '');
kh_def('KH_JSON_MODE', true);                   // 'schema'＝形まで指定する・true＝JSON とだけ指定する・false＝指定しない
kh_def('KH_EXTRA_PARAMS', array());
kh_def('KH_AI_TIMEOUT', 90);
kh_def('KH_DAY_MAX', 200);                      // 1日の AI の回数
kh_def('KH_PERSON_HOUR', 30);                   // 1人の1時間の AI の回数
kh_def('KH_DATA_DIR', KH_HOME . '/khyouapp_data');
kh_def('KH_DEMO', false);
kh_def('KH_BRAND_COLOR', '#24679f');
kh_def('KH_MAX_ROWS', KH_DEMO ? 300 : 5000);    // 1つの表の行の数
kh_def('KH_MAX_SHEETS', KH_DEMO ? 8 : 100);
const KH_NAME = 'Kurage 表アプリ';
const KH_SCHEMA = 1;
const KH_PASS_MIN = 10;
const KH_MAX_COLS = 60;
const KH_MAX_FILE = 8388608;                    // 読み込むファイルの大きさ（8MB）
const KH_TYPES = array('text' => '文字', 'long' => '長い文字', 'num' => '数', 'date' => '日付', 'select' => '選ぶ', 'yes' => 'はい');
require __DIR__ . '/khyouapp_lib.php';
require __DIR__ . '/khyouapp_read.php';
require __DIR__ . '/khyouapp_core.php';
require __DIR__ . '/khyouapp_pages.php';
if (KH_DEMO) require KH_HOME . '/demo_seed/seed.php';
