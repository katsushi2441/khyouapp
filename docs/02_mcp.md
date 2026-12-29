# Claude Code などの AI から使う（MCP）

## つなぐ

1. 合言葉を作ります: `php -r "echo bin2hex(random_bytes(24));"`
2. `khyouapp_config.php` の `KH_MCP_TOKEN` に書きます（24字以上。短いと入口は閉じたままです）
3. 表の「項目と設定を直す」で「この表を AI に見せる」に印を付けます。見せない項目は、項目ごとに外します
4. つなぎます

```sh
claude mcp add --transport http khyouapp "https://www.example.co.jp/hyou/khyouapp.php?p=mcp" --header "Authorization: Bearer 作った合言葉"
```

合言葉が間違いだと言われるときは、サーバーが Authorization を PHP に渡していないことがあります。付属の `.htaccess` に、渡すための行が入っています。

## 頼み方の例

- 「今週中に返事をする約束を、期限の近い順に見せて」
- 「この Excel（CSV）を調べて。直すところと、要らなそうな項目を教えて」
- 「見本ホテルの行を、返事をしたに直す案を出して」

## AI ができること

- `hyou_rules` 決まりと進め方
- `hyou_list` `hyou_get` 見せてよい表と、その項目
- `row_find` `row_get` 行を探す・1行と直した記録を読む
- `row_propose` `row_add_propose` 直す案・足す案を出す（表は変わりません）
- `proposal_list` 案の結果
- `table_examine` 元の表を調べる（保存しません）
- `hyou_draft` 新しい表の下書きを置く（表にするのは画面で）

## AI ができないこと

行を直す・足す・消す、項目を変える、案を反映する。この命令は作っていません。見せない表と項目、直した人の名前は、AI に返しません。
