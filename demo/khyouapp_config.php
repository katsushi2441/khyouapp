<?php
/** デモ（https://proto.exbridge.jp/khyouapp/）の設定。架空の会社。訪問者ごとに別の見本データを作り、2日で消す。
 *  AI は当社サーバーの gemma4。つなぎ先と合言葉は配置のときに入れる（リポジトリに置かない）。 */
define('KH_ORG_NAME', 'くらげ設備（見本）');
define('KH_DEMO', true);
define('KH_API_BASE', '__KH_API_BASE__');
define('KH_API_KEY', '__KH_API_KEY__');
define('KH_MODEL', 'gemma4:12b-it-qat');
define('KH_JSON_MODE', 'schema');
define('KH_EXTRA_PARAMS', array('reasoning_effort' => 'none'));
define('KH_AI_TIMEOUT', 100);
define('KH_DAY_MAX', 120);       // デモ全体の1日の回数（訪問者をまたいで数える）
define('KH_PERSON_HOUR', 8);
