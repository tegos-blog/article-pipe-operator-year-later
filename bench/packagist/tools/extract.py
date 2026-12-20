import os; ROOT = os.environ.get('PPA_ROOT', '/tmp/ppa')  # checkout of nikic/popular-package-analysis
import json, zipfile, os, shutil, collections
res = json.load(open(ROOT + '/meta/fetch.json'))
bad = []
def ex(r):
    zp = f"{ROOT}/zipballs/{r['name']}.zip"; tgt = f"{ROOT}/sources/{r['name']}"
    if os.path.isdir(tgt): return
    try:
        with zipfile.ZipFile(zp) as z:
            names = [n for n in z.namelist()]
            tops = {n.split('/',1)[0] for n in names}
            os.makedirs(tgt)
            for info in z.infolist():
                parts = info.filename.split('/',1)
                rel = parts[1] if len(tops)==1 and len(parts)>1 else info.filename
                if not rel or info.is_dir(): continue
                dst = os.path.normpath(os.path.join(tgt, rel))
                if not dst.startswith(tgt + '/'): continue
                os.makedirs(os.path.dirname(dst), exist_ok=True)
                if (info.external_attr >> 16) & 0o170000 == 0o120000: continue  # skip symlinks
                with z.open(info) as s, open(dst,'wb') as d: shutil.copyfileobj(s,d)
    except Exception as e: bad.append((r['name'], repr(e)[:120]))
from concurrent.futures import ThreadPoolExecutor
with ThreadPoolExecutor(8) as p: list(p.map(ex, res))
print('bad', bad)
print(collections.Counter('dev-master' if r.get('version')=='dev-master' else 'dev-main' if r.get('version')=='dev-main' else 'other-dev' if str(r.get('version','')).endswith('-dev') or str(r.get('version','')).startswith('dev-') else 'tag' for r in res))
