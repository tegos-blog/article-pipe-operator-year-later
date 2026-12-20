import os; ROOT = os.environ.get('PPA_ROOT', '/tmp/ppa')  # checkout of nikic/popular-package-analysis
import json, urllib.request, subprocess, os, re, sys
from concurrent.futures import ThreadPoolExecutor
top = json.load(open(ROOT + '/meta/top2000.json'))
UA = {'User-Agent': 'ppa-analysis/1.0'}
def get(url):
    return json.load(urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=60))
def one(p):
    name = p['name'].lower()
    rec = {'rank': p['rank'], 'name': name}
    try:
        vs = get(f'https://packagist.org/packages/{name}.json')['package']['versions']
        # same choice as download.php
        if 'dev-master' in vs: v = 'dev-master'
        elif 'dev-main' in vs: v = 'dev-main'
        else: v = next(iter(vs))
        rec['version'] = v
        rec['abandoned'] = vs[v].get('abandoned', False)
        rec['meta_require_php'] = (vs[v].get('require') or {}).get('php')
        stable = [k for k in vs if not k.startswith('dev-') and not k.endswith('-dev') and not re.search(r'(alpha|beta|rc)', k, re.I)]
        if stable:
            rec['latest_stable'] = stable[0]
            rec['stable_require_php'] = (vs[stable[0]].get('require') or {}).get('php')
        dist = vs[v].get('dist')
        if not dist:
            rec['error'] = 'no dist'; return rec
        url = dist['url']
        m = re.match(r'https://api\.github\.com/repos/([^/]+)/([^/]+)/zipball/(.+)', url)
        if m: url = f'https://codeload.github.com/{m[1]}/{m[2]}/legacy.zip/{m[3]}'
        rec['dist'] = url
        zp = f'{ROOT}/zipballs/{name}.zip'
        os.makedirs(os.path.dirname(zp), exist_ok=True)
        if not os.path.exists(zp) or os.path.getsize(zp) == 0:
            r = subprocess.run(['curl', '-sSfL', '--retry', '3', '-o', zp, url], capture_output=True, text=True)
            if r.returncode: rec['error'] = 'curl: ' + r.stderr.strip()[:200]; 
    except Exception as e:
        rec['error'] = repr(e)[:200]
    return rec
with ThreadPoolExecutor(16) as ex:
    res = list(ex.map(one, top))
json.dump(res, open(ROOT + '/meta/fetch.json', 'w'), indent=0)
print('errors:', [(r['name'], r['error']) for r in res if 'error' in r])
