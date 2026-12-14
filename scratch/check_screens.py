# -*- coding: utf-8 -*-
import sys
sys.path.insert(0, 'scratch')
import build_reference_comparison as b

print("Number of screens:", len(b.screens_data))
for s in b.screens_data:
    ref_items = [r for r in s['rows'] if r[1] == 'عنصر مرجع']
    matched = [r for r in ref_items if r[2] == 'MATCHED']
    intentional = [r for r in ref_items if r[2] == 'INTENTIONAL']
    partial = [r for r in ref_items if r[2] == 'PARTIAL']
    missing = [r for r in ref_items if r[2] == 'MISSING']
    extras = [r for r in s['rows'] if r[1] == 'إضافة منّا']
    print(f"Screen {s['num']}: {s['title'][:35]} | Ref: {len(ref_items)} (M:{len(matched)}, I:{len(intentional)}, P:{len(partial)}, Miss:{len(missing)}) | Extras: {len(extras)}")
