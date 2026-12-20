import os; ROOT = os.environ.get('PPA_ROOT', '/tmp/ppa')  # checkout of nikic/popular-package-analysis
import json, re, collections, os
res = {r['name']: r for r in json.load(open(ROOT + '/meta/fetch.json'))}
top = json.load(open(ROOT + '/meta/top2000.json'))
def floor(c):
    if not c: return None
    best = None
    for alt in re.split(r'\s*\|\|?\s*', c.strip()):
        alt = re.sub(r'^\s*(\S+)\s+-\s+\S+\s*$', r'>=\1', alt)  # hyphen range A - B
        lows = []
        for part in re.split(r'[\s,]+', alt.strip()):
            m = re.match(r'^(\^|~|>=|>|==|=)?\s*v?(\d+)(?:\.(\d+|\*|x))?(?:\.(\d+|\*|x))?', part)
            if not m or part.startswith('<') or part.startswith('!'): continue
            op, maj, mi = m[1] or '', int(m[2]), m[3]
            mi = int(mi) if mi and mi.isdigit() else 0
            if op == '>' and m[3] is None: maj, mi = maj + 1, 0  # ">7" -> 8.0 (rare)
            lows.append((maj, mi))
        if lows:
            lo = max(lows)  # within an AND range the strictest lower bound wins
            best = lo if best is None else min(best, lo)
    return best
def bucket(v):
    if v is None: return 'no require.php / unparsed'
    if v[0] < 7: return '<7.0'
    return f'{v[0]}.{v[1]}'
dist = collections.Counter(); dist_stable = collections.Counter(); ge85 = []; ge84 = []; rows = []; mism = 0
for p in top:
    n = p['name'].lower()
    cj = f'{ROOT}/sources/{n}/composer.json'
    c = None; src = 'composer.json'
    if os.path.exists(cj):
        try:
            rq = json.load(open(cj, encoding='utf-8', errors='replace')).get('require') or {}
            c = rq.get('php') or rq.get('php-64bit')
            if c is None and rq.get('php-64bit') is None and 'php' not in rq: pass
        except Exception: src = 'composer.json unreadable'
    else:
        src = 'no composer.json in dist, packagist metadata'; c = res[n].get('meta_require_php')
    f = floor(c)
    if c != res[n].get('meta_require_php') and src == 'composer.json': mism += 1
    dist[bucket(f)] += 1
    fs = floor(res[n].get('stable_require_php')) if res[n].get('latest_stable') else None
    dist_stable[bucket(fs) if res[n].get('latest_stable') else 'no stable release'] += 1
    rows.append({'rank': p['rank'], 'name': n, 'require_php': c, 'floor': bucket(f), 'src': src, 'stable': res[n].get('latest_stable'), 'stable_floor': bucket(fs)})
    if f and f >= (8, 5): ge85.append((p['rank'], n, c))
    if f and f >= (8, 4): ge84.append((p['rank'], n, c))
key = lambda k: (0, 0) if k.startswith('<') else (99, 0) if not k[0].isdigit() else tuple(map(int, k.split('.')))
print('default-branch floor:'); [print(f'  {k}: {dist[k]}') for k in sorted(dist, key=key)]
print('latest-stable floor:'); [print(f'  {k}: {dist_stable[k]}') for k in sorted(dist_stable, key=key)]
print('>=8.5:', len(ge85), ge85); print('>=8.4:', len(ge84))
print('composer.json vs packagist metadata mismatches:', mism)
json.dump(rows, open(ROOT + '/meta/phpfloor.json', 'w'), indent=0)
unp = [(r['name'], r['require_php']) for r in rows if r['floor'].startswith('no') and r['require_php']]
print('unparsed nonempty:', unp)
