#!/usr/bin/env python3
"""画面と AI の入口の通しの試験（playwright と openpyxl が要る）: /usr/bin/python3 tests/e2e.py [--demo だけ | --plain だけ]
サーバーは OS が貸す番号で起こし、終わりに必ず止める。KH_TEST_API と KH_TEST_MODEL を渡すと、試験用の AI の代わりにそれを使う（デモの下書きだけ）。"""
import io, json, os, pathlib, re, shutil, signal, socket, subprocess, sys, tempfile, time, urllib.error, urllib.request
from playwright.sync_api import sync_playwright
ROOT = pathlib.Path(__file__).resolve().parent.parent; SHOTS = ROOT / "outputs" / "shots"; SHOTS.mkdir(parents=True, exist_ok=True)
TMP = pathlib.Path(tempfile.mkdtemp(prefix="khyouapp_e2e_")); TOKEN = "t" * 32; UA = "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/130 Safari/537.36"; n = 0; bad = []
def check(t, a, b=True):
    global n; n += 1
    if a != b: bad.append(t); print(f"  NG {t}: {str(a)[:300]!r}", flush=True)
def _die_with_parent(): __import__("ctypes").CDLL("libc.so.6").prctl(1, signal.SIGTERM)
procs = []
def php(d, log):
    """1つずつ返すサーバー（PHP_CLI_SERVER_WORKERS を使うと、Chromium の先回りの接続を抱えた子が、次の要求を待たせることがある）。"""
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    procs.append(subprocess.Popen(["php", "-d", "upload_max_filesize=16M", "-d", "post_max_size=40M", "-d", "display_errors=1", "-S", f"127.0.0.1:{port}", "-t", str(d)], env={**os.environ, "KH_FAKE_LOG": str(TMP / "ai.log")}, stdout=log, stderr=log, preexec_fn=_die_with_parent)); return f"http://127.0.0.1:{port}"
def serve(demo):
    d = TMP / ("demo" if demo else "plain"); d.mkdir(); ai = TMP / "ai"; ai.mkdir(exist_ok=True); shutil.copy(ROOT / "tests" / "fake_ai.php", ai); log = open(TMP / f"{d.name}.log", "w"); base = php(d, log); fake = php(ai, log) + "/fake_ai.php?x="
    for f in (ROOT / "public").iterdir():
        if f.name not in ("khyouapp_config.php", "khyouapp_data"): (d / f.name).symlink_to(f)
    if demo:
        (d / "demo_seed").symlink_to(ROOT / "demo" / "demo_seed"); (d / "index.php").symlink_to(ROOT / "demo" / "index.php"); (d / "mihon.xlsx").symlink_to(ROOT / "demo" / "demo_seed" / "mihon.xlsx"); c = (ROOT / "demo" / "khyouapp_config.php").read_text().replace("__KH_API_BASE__", os.environ.get("KH_TEST_API", fake)).replace("__KH_API_KEY__", "local").replace("'KH_PERSON_HOUR', 8", "'KH_PERSON_HOUR', 500") + f"\ndefine('KH_DATA_DIR', '{d}/data');\n"
    else: c = f"<?php\ndefine('KH_ORG_NAME', '試験株式会社');\ndefine('KH_SETUP_PASS', 'setup-a');\ndefine('KH_MCP_TOKEN', '{TOKEN}');\ndefine('KH_API_BASE', '{fake}');\ndefine('KH_API_KEY', 'local');\ndefine('KH_MODEL', 'fake');\ndefine('KH_DATA_DIR', '{d}/data');\n"
    (d / "khyouapp_config.php").write_text(c)
    for _ in range(50):
        try: urllib.request.urlopen(base + "/khyouapp-mascot.png", timeout=2); return base
        except OSError: time.sleep(.1)
    raise SystemExit("サーバーが起きない")
def http(u, data=None, head=None):
    try:
        with urllib.request.urlopen(urllib.request.Request(u, data=data, headers={"User-Agent": UA, **(head or {})}), timeout=30) as r: return r.status, r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e: return e.code, e.read().decode("utf-8", "replace")
def ctx(b, w=1280):
    c = b.new_context(viewport={"width": w, "height": 850}, locale="ja-JP", user_agent=UA); g = c.new_page(); g.set_default_timeout(120000 if os.environ.get("KH_TEST_API") else 12000); g.on("pageerror", lambda e: (bad.append("JS"), print("  JS", e))); g.on("dialog", lambda d: d.accept()); return c, g
def press(g, sel):
    with g.expect_navigation(): (g.locator(sel) if isinstance(sel, str) else sel).first.click()
def T(g):
    t = g.inner_text("body")
    if re.search(r"(Warning|Notice|Fatal error|Deprecated): ", t): bad.append("PHP"); print("  PHP", g.url, re.search(r"(Warning|Notice|Fatal error|Deprecated): .*", t)[0])
    return t
def shot(g, name): T(g); check(f"{name} 横にはみ出さない", g.evaluate("document.documentElement.scrollWidth <= innerWidth")); g.screenshot(path=str(SHOTS / f"{name}.png"), full_page=True)

def demo(b, base):
    U = base + "/khyouapp.php"; c, g = ctx(b); g.goto(U); check("3つの表", g.locator("a.rw").count(), 3); shot(g, "home")
    g.goto(U + "?p=s&id=1"); check("期限すぎが上", "見本ホテル" in g.locator("a.rw").first.inner_text()); shot(g, "sheet"); g.goto(U + "?p=s&id=1&st=near"); check("もうすぐ", g.locator("a.rw").count(), 2); g.goto(U + "?p=s&id=1&q=見本食堂"); check("探す", g.locator("a.rw").count(), 1); g.goto(U + "?p=s&id=1&v=調べている"); check("絞る", g.locator("a.rw").count(), 2)
    # 上書きが止まる（同じ項目と、違う項目）
    g.goto(U + "?p=row&id=1"); shot(g, "row"); g.fill("#f_f6", "わたしの書き足し"); g.select_option("#f_f4", "まだ"); g.locator("#rival button").click(); g.wait_for_function("document.getElementById('rmsg').textContent.length>5"); press(g, "#rf button[name=save]"); t = T(g); check("止まった", "まだ保存していません" in t and "見本 花子さんが先に" in t); check("選ぶ項目は1つ", g.locator(".cf").count(), 1); check("違う項目は両方", "あなたの直し" in t and "見本 花子さんの直し" in t); shot(g, "merge")
    g.locator(".cf input").first.check(); press(g, "button:has-text('この内容で保存する')"); check("選んで保存", "保存しました" in T(g)); check("自分の値", g.input_value("#f_f6"), "わたしの書き足し"); check("戻す釦", g.locator("button[value=back]").count() >= 2); press(g, g.locator("button[value=back]").first); check("前の値に戻した", "この時点の値に戻しました" in T(g) and "電話で確かめました" in g.input_value("#f_f6"))
    # 済み・足す・消す・戻す
    g.goto(U + "?p=row&id=3"); press(g, "button[value=done]"); check("済みにする", "保存しました" in T(g) and g.input_value("#f_f4") == "返事をした"); g.goto(U + "?p=add&id=1"); g.fill("#f_f0", "見本旅館"); press(g, "button[name=save]"); t = T(g); check("空の必ずを止める", "空です" in t and g.input_value("#f_f0") == "見本旅館"); shot(g, "add_err"); g.fill("#f_f1", "見積"); g.fill("#f_f2", "2027-02-01"); g.select_option("#f_f4", "まだ"); press(g, "button[name=save]"); check("足した", "足しました" in T(g)); press(g, "a.rw:has-text('見本旅館')"); press(g, "button[value=del]"); check("消した", "見本旅館" in T(g), False); g.goto(U + "?p=trash&id=1"); shot(g, "trash"); press(g, "button[name=back]"); g.goto(U + "?p=s&id=1"); check("戻った", "見本旅館" in T(g))
    # AI からの案
    g.goto(U + "?p=props"); shot(g, "props"); press(g, "button[name=yes]"); check("反映", "反映しました" in T(g)); g.goto(U + "?p=row&id=2"); check("案の値", g.input_value("#f_f4"), "調べている"); check("AI の案と残る", "AI の案で直した" in T(g))
    # 見本の Excel
    g.goto(U + "?p=import"); shot(g, "import"); press(g, "button[name=sample]"); t = T(g); check("題を飛ばした", "年の無い" in t or "項目を決める" in t); shot(g, "imp"); t0 = time.time(); press(g, "button[name=ai]"); t = T(g); check("AI の案が出た", "AI の案：" in t); print(f"   AI の案 {time.time()-t0:.1f}秒"); [print("    ", x) for x in re.findall(r"AI の案：.*", t)]; shot(g, "imp_ai")
    if not os.environ.get("KH_TEST_API"): press(g, "button[name=aiuse]"); check("借りた日を外した", g.locator(".it.off").count(), 3)
    press(g, "button:has-text('決めて、直すところを見る')"); t = T(g); shot(g, "fix"); check("直すところ5", g.locator(".stat b").first.inner_text(), "5"); check("作れない", g.locator("button[name=make]").count(), 0)
    for w, v in (("5行目", "2026/12/28"), ("7行目", "見本 次郎"), ("12行目", "2027/1/9")): g.locator(f".it:has-text('{w}：') input[type=text]").last.fill(v)
    g.locator(".it:has-text('12行目：') input[type=text]").first.fill("008"); g.locator(".it:has-text('14行目：') input[type=checkbox]").first.check(); g.locator("select[name='same[0]']").select_option("見本 太郎"); press(g, "button:has-text('もう一度調べる')"); t = T(g); check("0になった", g.locator(".stat b").first.inner_text(), "0"); shot(g, "fix_ok"); g.fill("#name", "機材の貸出"); press(g, "button[name=make]"); check("表ができた", "表ができました" in T(g) and g.locator("a.rw").count() == 9); shot(g, "made"); n = re.search(r"id=(\d+)", g.url)[1]
    # 項目を直す
    g.goto(f"{U}?p=sheet_edit&id={n}"); shot(g, "sheet_edit"); g.locator("[data-item]:has(input[value='借りた人']) select").select_option("num"); press(g, "button[name=save]"); check("合わない変更は止める", "保存していません" in T(g)); shot(g, "sheet_edit_ng"); g.goto(f"{U}?p=sheet_edit&id={n}"); g.locator("[data-item]").last.locator("input[type=text]").fill("置き場所"); g.locator("[data-item]").last.locator("[data-up]").click(); press(g, "button[name=save]"); check("項目を足した", "保存しました" in T(g)); press(g, "a.rw"); check("欄が増えた", "置き場所" in T(g))
    with g.expect_download() as d: g.goto(f"{U}?p=s&id={n}"); g.locator("a:has-text('CSV')").click()
    x = open(d.value.path(), encoding="utf-8-sig").read(); check("CSV", "番号,機材" in x and "2026/12/28" in x and "001" in x)
    for q in ("users", "settings"): g.goto(f"{U}?p={q}"); shot(g, q)
    # 役割とスマホ
    c2, m = ctx(b, 390); m.goto(U + "?as=view"); check("見る人に足す釦が無い", m.goto(U + "?p=s&id=1") and m.locator("a:has-text('1行足す')").count(), 0); m.goto(U + "?p=row&id=1"); check("見る人は直せない", m.locator("textarea").count(), 0); shot(m, "m_view")
    for r, qs in (("view", ("add&id=1", "act", "import", "props", "sheet_edit&id=1", "trash&id=1", "users")), ("edit", ("import", "props", "sheet_edit&id=1", "trash&id=1", "users", "settings"))):
        m.goto(U + "?as=" + r)
        for q in qs: m.goto(f"{U}?p={q}"); check(f"{r} に {q} は出ない", "見つかりません" in T(m))
    m.goto(U + "?as=edit"); shot(m, "m_home"); m.goto(U + "?p=s&id=1"); check("ほかの訪問者の行は見えない", "見本旅館" in T(m), False); shot(m, "m_sheet"); m.goto(U + "?p=row&id=1"); shot(m, "m_row"); m.goto(U + "?p=add&id=2"); shot(m, "m_add"); m.goto(U + "?p=row&id=1"); m.select_option("#f_f4", "まだ"); m.fill("#f_f6", "木曜の朝なら入れる。支配人に聞いた"); m.locator("#rival button").click(); m.wait_for_function("document.getElementById('rmsg').textContent.length>5"); press(m, "#rf button[name=save]"); shot(m, "m_merge")
    m.goto(U + "?as=admin&p=import"); press(m, "button[name=sample]"); shot(m, "m_imp"); press(m, "button:has-text('決めて、直すところを見る')"); shot(m, "m_fix"); m.goto(U + "?p=props"); shot(m, "m_props"); m.goto(U + "?p=sheet_edit&id=1"); shot(m, "m_sheet_edit"); m.goto(base + "/"); shot(m, "m_index"); g.goto(base + "/"); shot(g, "index")
    check("デモの AI の入口は閉じている", http(U + "?p=mcp", b"{}", {"Authorization": "Bearer " + TOKEN})[0], 404)

def plain(b, base):
    U = base + "/khyouapp.php"; c, g = ctx(b); g.goto(U); check("最初の登録", "最初の1人" in T(g)); g.fill("#setup", "x"); g.fill("#name", "管理 一"); g.fill("#login", "admin"); g.fill("#pass", "himitsu-no-kotoba"); press(g, "button[name=enter]"); check("合言葉が違う", "登録の合言葉が違います" in T(g)); g.fill("#setup", "setup-a"); g.fill("#pass", "himitsu-no-kotoba"); press(g, "button[name=enter]"); check("入った", "まだ表がありません" in T(g)); shot(g, "plain_home")
    for n, l, r in (("入力 二", "futa", "edit"), ("見る 三", "mitsu", "view")): g.goto(U + "?p=user_edit"); g.fill("#f_name", n); g.fill("#f_login", l); g.select_option("#f_role", r); g.fill("#pass", "nagai-aikotoba-desu"); press(g, "button[name=save]"); check("足した " + n, n in T(g))
    # 白紙から・貼り付け・ファイル
    g.goto(U + "?p=import"); g.locator("summary", has_text="項目の名前から").click(); g.fill("textarea[name=names]", "品名\n借りた人\n返す日\n返した日\n備考"); press(g, "button:has-text('読み込んで、調べる')"); check("白紙の期限", g.input_value("#due") == "2" and g.input_value("#done") == "3"); press(g, "button:has-text('決めて、直すところを見る')"); g.fill("#name", "工具"); press(g, "button[name=make]"); check("白紙の表", "まだ1行もありません" in T(g)); sid = re.search(r"id=(\d+)", g.url)[1]
    g.goto(U + "?p=import"); f = TMP / "x.pdf"; f.write_bytes(b"%PDF-1.4\0\0"); g.set_input_files("input[name=file]", str(f)); press(g, "button:has-text('読み込んで、調べる')"); check("表でないファイル", "読めません" in T(g))
    # 2つの画面で、同時に
    def enter(l, w=390): c, p = ctx(b, w); p.goto(U); p.fill("#login", l); p.fill("#pass", "nagai-aikotoba-desu"); press(p, "button[name=enter]"); return c, p
    c1, a = enter("futa"); a.goto(f"{U}?p=add&id={sid}"); a.fill("#f_f0", "<b>丸のこ</b>"); a.fill("#f_f1", "二"); a.fill("#f_f2", "2027-01-10"); press(a, "button[name=save]"); a.locator("a.rw").first.click(); a.wait_for_selector("#rf"); rid = re.search(r"id=(\d+)", a.url)[1]; check("文字のまま出る", "<b>丸のこ</b>" in T(a)); g.goto(f"{U}?p=row&id={rid}"); g.fill("#f_f4", "刃を替えた"); a.fill("#f_f3", "2026-12-30"); press(a, "#rf button[name=save]"); check("先の人", "保存しました" in T(a)); press(g, "#rf button[name=save]"); check("あとの人は止まる", "入力 二さんが先に" in T(g) and "両方とも残せます" in T(g)); press(g, "button:has-text('この内容で保存する')"); check("両方残った", g.input_value("#f_f3") == "2026-12-30" and g.input_value("#f_f4") == "刃を替えた")
    # 見られる人を選ぶ
    g.goto(f"{U}?p=sheet_edit&id={sid}"); g.locator("input[name=open][value=some]").check(); g.locator("label:has-text('入力 二') input").check(); g.locator("input[name=ai]").check(); press(g, "button[name=save]"); check("保存", "保存しました" in T(g)); c3, v = enter("mitsu"); check("選ばれていない人に出ない", "工具" in T(v), False)
    for q in (f"s&id={sid}", f"row&id={rid}", f"csv&id={sid}"): v.goto(f"{U}?p={q}"); check("直に開いても出ない " + q, "見つかりません" in T(v))
    # 止めた人は、すぐに入れなくなる
    g.goto(U + "?p=users"); press(g, "a:has-text('入力 二')"); g.locator("#f_active").uncheck(); press(g, "button[name=save]"); a.goto(U); check("止めた人", a.locator("#login").count(), 1)
    # AI の入口
    H = {"Authorization": "Bearer " + TOKEN, "Content-Type": "application/json"}; M = U + "?p=mcp"; call = lambda n, **k: json.loads(http(M, json.dumps({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": n, "arguments": k}}).encode(), H)[1])["result"]
    check("合言葉なし", http(M, b"{}")[0], 401); check("GET", http(M, None, H)[0], 405); check("10個", len(json.loads(http(M, b'{"jsonrpc":"2.0","id":1,"method":"tools/list"}', H)[1])["result"]["tools"]), 10); r = call("row_find", sheet=int(sid), words="丸のこ"); check("探せる", "丸のこ" in r["content"][0]["text"]); rev = json.loads(call("row_get", sheet=int(sid), row=int(rid))["content"][0]["text"])["rev"]; r = call("row_propose", sheet=int(sid), row=int(rid), rev=rev, fields={"返した日": ""}, why="まだ手元にあると聞きました"); check("案", "まだ変わっていません" in r["content"][0]["text"]); g.goto(U + "?p=props"); check("画面に出る", "まだ手元に" in T(g)); press(g, "button[name=no]"); check("見送り", "表は変わっていません" in T(g)); check("型違い", call("row_get", sheet="1", row=1).get("isError"), True)
    code, _ = http(base + "/khyouapp_mcp.php"); check("部品を直に開けない", code, 404); g.goto(U); press(g, "button:has-text('ログアウト')"); check("出た", g.locator("#login").count(), 1)
    for _ in range(12): g.fill("#login", "admin"); g.fill("#pass", "chigau-kotoba"); press(g, "button[name=enter]")
    check("続けて間違えると止まる", "しばらく入れません" in T(g))

try:
    with sync_playwright() as pw:
        b = pw.chromium.launch(); a = sys.argv[1:]
        if "--plain" not in a: demo(b, serve(True))
        if "--demo" not in a: plain(b, serve(False))
        b.close()
finally:
    for p in procs: p.terminate(); p.wait()
    for f in TMP.glob("*.log"):
        for l in f.read_text(errors="replace").splitlines():
            if re.search(r"PHP (Warning|Notice|Fatal|Deprecated)|Uncaught", l): bad.append("log"); print("  LOG", l)
    if (TMP / "ai.log").exists(): check("AI に送った文に案の形がある", "行の数" in (TMP / "ai.log").read_text())
    shutil.rmtree(TMP, ignore_errors=True)
print(f"NG {len(bad)} / {n}" if bad else f"OK {n}"); sys.exit(bool(bad))
