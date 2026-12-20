import os; ROOT = os.environ.get('PPA_ROOT', '/tmp/ppa')  # checkout of nikic/popular-package-analysis
import os, re, subprocess
root = ROOT + '/tooling-git'
testre = re.compile(r'(^|/)(tests?|Tests?|fixtures?|Fixtures?|data)(/|$)')
for d in sorted(os.listdir(root)):
    p = os.path.join(root, d)
    head = subprocess.run(['git', '-C', p, 'log', '-1', '--format=%h %cs'], capture_output=True, text=True).stdout.strip()
    files = lines = tfiles = tlines = 0; exts = {}
    for dp, dn, fn in os.walk(p):
        dn[:] = [x for x in dn if x not in ('.git', 'vendor', 'node_modules')]
        for f in fn:
            fp = os.path.join(dp, f)
            try: s = open(fp, encoding='utf-8', errors='replace').read()
            except Exception: continue
            n = s.count('|>')
            if not n: continue
            rel = fp[len(p)+1:]
            files += 1; lines += n
            if testre.search(rel):
                tfiles += 1; tlines += n
                e = f.split('.', 1)[-1]; exts[e] = exts.get(e, 0) + n
    print(f'{d} {head}: files={files} occurrences={lines} in_test_paths: files={tfiles} occurrences={tlines} by_ext={exts}')
