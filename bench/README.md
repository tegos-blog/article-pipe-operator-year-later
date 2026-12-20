# Benchmarks

Plain PHP, run in the official images. `real.php` needs a Laravel vendor dir (for `Str` / `Collection`) mounted at `/sandbox`.

```bash
# last year's examples: traditional vs pipe+closure (8.5), plus pipe+PFA (8.6)
docker run --rm -v "$PWD":/b:ro php:8.5-cli-alpine php -d opcache.enable_cli=1 /b/bench.php
docker run --rm -v "$PWD":/b:ro php:8.6-cli-alpine php -d opcache.enable_cli=1 /b/bench.php

# real chain: native vs pipe vs Collection
docker run --rm -v "$PWD":/b:ro -v /path/to/laravel-app:/sandbox:ro php:8.6-cli-alpine php -d opcache.enable_cli=1 /b/real.php

# what PFA can't do: by-reference usort, null from preg_replace
docker run --rm -v "$PWD":/b:ro php:8.6-cli-alpine php /b/byref.php
```
