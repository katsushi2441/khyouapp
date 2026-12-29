# 入れ方

PHP 8.1 以上が動くサーバーに、`public/` の中身を置きます。レンタルサーバーでも動きます。

## 1. 置く

1. `public/` の中身を、公開フォルダの下に置きます（例 `https://www.example.co.jp/hyou/`）。`.htaccess` も忘れずに置きます
2. `khyouapp_config.php.example` を写して `khyouapp_config.php` という名前にします
3. `KH_ORG_NAME`（会社の名前）と `KH_SETUP_PASS`（最初の登録の合言葉。長いもの）を書きます
4. そのフォルダに PHP が書き込めるようにします。`khyouapp_data/` が自動で作られます

`.htaccess` が効かないサーバー（nginx など）では、`khyouapp_data/` を外から読めない場所へ移してください。設定の `KH_DATA_DIR` に、公開フォルダの外の場所を書きます。

## 2. 確かめる

1. `khyouapp.php` を開き、最初の1人（管理）を登録します。済んだら `KH_SETUP_PASS` を空にします
2. いちばん下の「設定の確かめ」で、データの置き場・Excel を読む部品・https を見ます
3. ブラウザで `khyouapp_data/khyouapp.sqlite` を直接開き、読めない（403 か 404）ことを確かめます

## 3. 表を1つ作る

1. いま使っている Excel の写しを、「Excel を読み込む」で選びます。元のファイルは変わりません
2. 使う項目を決めます。6つから8つが目安です
3. 直すところを直します。分からない値は推測で埋めず、空にするか、書いた人に聞きます
4. 表の名前を付けて作ります
5. 使う人を足し、表の「項目と設定を直す」で、見られる人を選びます

## 4. 画面の AI（使うときだけ）

`KH_API_BASE`・`KH_API_KEY`・`KH_MODEL` を書きます。社内の Ollama なら、`KH_JSON_MODE` を `'schema'` にします。設定しなくても、項目の下書きは出ます。

## 5. 毎日の控え

`khyouapp_data/` を丸ごと写せば、表と記録が残ります。写すあいだは、画面を使わないでください。

## 6. 新しい版にする

`khyouapp_config.php` と `khyouapp_data/` を残し、ほかのファイルを入れ替えます。先に `khyouapp_data/` の控えを取ります。
