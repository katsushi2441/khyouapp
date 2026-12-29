# Kurage 表アプリ（khyouapp）

いま使っている Excel の表を1つ読み込み、スマホで入力できる社内アプリにするシステムです。同じ行を2人が直したときは、あとの人の保存を止め、どちらの直しも消しません。

- デモ: https://proto.exbridge.jp/khyouapp/
- 導入版（Kurage App Store）: https://kappstore.exbridge.jp/app.php?id=7f2cd4385f85b29a
- 組の本『AI駆動 Excelの表を社内アプリにする方法』: https://www.exdirect.net/mind/excel-app
- 入れ方: [docs/01_setup.md](docs/01_setup.md)
- Claude Code などの AI から使う（MCP）: [docs/02_mcp.md](docs/02_mcp.md)

## できること

- 読み込み: .xlsx と CSV を読み、項目の名前の行、形（文字・数・日付・選ぶ・はい）、期限を推して下書きします
- 点検: 年の無い日付、「〃」、壊れた長い番号、式の間違い、同じ番号、合計の行。直すところが0になるまで、表を作れません
- 入力: スマホの1画面で書きます。決めた形に合わない値は、保存の前に知らせます
- 上書き: 違う項目を直していれば両方を残し、同じ項目なら2人の値を並べて選んでもらいます
- 記録: だれが、いつ、何から何に直したか。前の値に戻せます。消した行はごみ箱から戻せます
- 見られる人: 表ごとに選べます。役割は、管理・入力する人・見る人です

## しないこと

- 計算の式、グラフ、印刷の形は引き継ぎません。CSV で書き出して Excel で使います
- 写真や書類は付けられません。表と表をつなぐ使い方もできません
- AI は表を書き換えません。AI の入口は、読む・探す・案を出すところまでです
- 期限を知らせるメールは送りません

## 必要なもの

PHP 8.1 以上（PDO SQLite・mbstring・xmlreader・zlib。画面の AI を使うなら curl）。データベースのサーバーは要りません。

## 試験

```sh
php tests/logic.php               # 読み込み・点検・上書きを止める・AI の入口
/usr/bin/python3 tests/e2e.py     # 画面の通し（playwright が要ります）
```

MIT License / (c) 株式会社エクスブリッジ
