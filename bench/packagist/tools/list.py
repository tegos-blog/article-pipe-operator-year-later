import os; ROOT = os.environ.get('PPA_ROOT', '/tmp/ppa')  # checkout of nikic/popular-package-analysis
import json, urllib.request, sys
out = []
for page in range(1, 21):
    url = f'https://packagist.org/explore/popular.json?page={page}&per_page=100'
    d = json.load(urllib.request.urlopen(url))
    out += [{'rank': len(out)+i+1, 'name': p['name'], 'downloads': p['downloads']} for i, p in enumerate(d['packages'])]
json.dump(out[:2000], open(ROOT + '/meta/top2000.json', 'w'), indent=0)
print(len(out))
