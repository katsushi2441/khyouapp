#!/usr/bin/env python3
"""デモで読み込む、わざと乱した Excel（架空の貸出表）を作る: /usr/bin/python3 scripts/make_mihon.py"""
import datetime, pathlib
from openpyxl import Workbook
from openpyxl.styles import Alignment, Font, PatternFill
D = datetime.date; B = Workbook(); w = B.active; w.title = "貸出"
w["A1"] = "令和8年度　機材貸出　管理表（最新2）"; w["A1"].font = Font(bold=True, size=14); w.merge_cells("A1:K1"); w["J2"] = "更新 花子"
H = ["No.", "機材", "管理番号", "種類", "借りた人", "行き先", "借りた日", "返す予定日", "返却日", "日数", "備考"]
for i, h in enumerate(H, 1): c = w.cell(3, i, h); c.font = Font(bold=True); c.fill = PatternFill("solid", fgColor="D9E6F2"); c.alignment = Alignment(horizontal="center")
R = [("発電機（小）", 1, "電源", "見本 太郎", "見本ホテル", D(2026, 12, 14), D(2026, 12, 25), None, ""),
     ("発電機（大）", 2, "電源", "見本 次郎", "見本商店㈱", D(2026, 12, 18), "12月28日", None, "燃料は満タンで返す"),
     ("高圧洗浄機", 3, "清掃", "見本太郎", "見本商店（株）", D(2026, 12, 20), D(2027, 1, 8), None, ""),
     ("投光器", 4, "電源", "〃", "見本保育園", D(2026, 12, 21), D(2026, 12, 23), D(2026, 12, 23), "片方の脚がゆるい"),
     ("脚立 8尺", 5, "足場", "見本 三郎", "見本ホテル", D(2026, 12, 22), D(2027, 1, 6), None, ""),
     ("脚立 6尺", 6, "足場", "見本 三郎", "見本ホテル", D(2026, 12, 22), D(2027, 1, 6), None, ""),
     None,
     ("集じん機", 7, "清掃", "見本 花子", "見本クリニック", D(2026, 12, 10), D(2026, 12, 12), D(2026, 12, 13), "フィルター交換ずみ"),
     ("コードリール", 7, "電源", "見本 次郎", "見本製作所", D(2026, 12, 24), "来週", None, ""),
     ("高圧洗浄機 2号", 9, "清掃", "見本 太郎", "見本食堂", D(2026, 12, 3), D(2026, 12, 5), D(2026, 12, 5), "")]
y = 4
for n, r in enumerate(R):
    if r:
        w.cell(y, 1, y - 3); w.cell(y, 2, r[0]); c = w.cell(y, 3, r[1]); c.number_format = "000"
        for i, v in enumerate(r[2:], 4): c = w.cell(y, i + (1 if i == 10 else 0), v); c.number_format = "m/d" if isinstance(v, D) else "General"
        w.cell(y, 10, f'=IF(I{y}="","",I{y}-G{y})')
    y += 1
w.cell(y, 2, "合計"); w.cell(y, 3, "9台"); w.merge_cells("F8:F9")
for c, n in zip("ABCDEFGHIJK", (5, 18, 9, 8, 12, 18, 10, 12, 10, 7, 26)): w.column_dimensions[c].width = n
s = B.create_sheet("連絡先"); s.append(["名前", "電話番号"]); s.append(["見本 太郎", "000-0000-0001"]); s.append(["見本 次郎", "000-0000-0002"])
o = pathlib.Path(__file__).resolve().parent.parent / "demo" / "demo_seed" / "mihon.xlsx"; B.save(o); print(o)
