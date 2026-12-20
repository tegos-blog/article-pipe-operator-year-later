# Pipe operator `|>` (PHP 8.5) and PFA placeholders (PHP 8.6) in the top 2000 Packagist packages

Run date: 2026-12-20. Packagist popular list fetched 2026-12-20T16:43:38Z.

## Headline numbers

| Metric | Value |
| --- | --- |
| Packages analysed | 2000 (1964 contain at least one .php file) |
| .php files tokenised | 298,178 (1.46 GB), 0 tokenizer errors |
| Packages with at least one real `\|>` token | **1** (`endroid/qr-code-bundle`, rank 1634) |
| Real `\|>` occurrences | **3** (all in one expression) |
| Packages with a PFA placeholder (`f(?, ...)`, `f(x: ?)`, `f(1, ...)`) | **0** |
| For comparison: first-class callable `f(...)` (PHP 8.1) | 383 packages, 4,853 occurrences (381 packages / 4,832 outside test dirs) |
| Packages whose `require.php` floor is >= 8.5 | **19** on the default branch (18 at 8.5, 1 at 8.6); 11 on the latest stable release |

A plain-text `grep '|>'` over the same .php files finds 119 lines in 83 files across 48 packages; all but those 3 lines are inside strings, regexes, comments or docblocks (for example regex alternations like `(?:\s|>)`, `>=|<|>` in version parsers, ASCII art in `laravel/framework`'s `Inspiring.php`, and the pipe-aware tooling below).

### The only real `|>` usage

`endroid/qr-code-bundle` (dev-main @ 81ba125, requires `php: ^8.5`):

```
src/EndroidQrCodeBundle.php:209            |> ucwords(...)
src/EndroidQrCodeBundle.php:210            |> (static fn(string $value): string => str_replace(search: ' ', replace: '', subject: $value))
src/EndroidQrCodeBundle.php:211            |> lcfirst(...);
```

### Pipe-aware tooling (text only, no `|>` token in their shipped source)

These packages mention `|>` because they parse, print or analyse it. In their Packagist dists the string appears only inside string literals or comments, so the tokenizer correctly counts 0:
`nikic/php-parser` (6 lines: lexer emulator, pretty printer, error message), `vimeo/psalm` (3, docblocks), `rector/rector` (1, printer string), `latte/latte` (7, its own template-language pipe).

## Version floor (`require.php` minimum, per package)

Floor = lowest version any `||` alternative allows (`^8.2 || ^8.3` -> 8.2, `8.2 - 8.6` -> 8.2, `>=8.5.12` -> 8.5). Read from each package's `composer.json` in the downloaded dist; `php-64bit` counted as `php`; 9 dists ship no composer.json, for those the Packagist metadata of the same version is used.

| Floor | Default branch (analysed code) | Latest stable release |
| --- | --- | --- |
| < 7.0 | 144 | 145 |
| 7.0 | 33 | 35 |
| 7.1 | 111 | 99 |
| 7.2 | 130 | 126 |
| 7.3 | 39 | 43 |
| 7.4 | 157 | 170 |
| 8.0 | 123 | 135 |
| 8.1 | 286 | 310 |
| 8.2 | 388 | 395 |
| 8.3 | 139 | 173 |
| 8.4 | 291 | 219 |
| 8.5 | 18 | 10 |
| 8.6 | 1 | 1 |
| no `require.php` | 140 | 138 (+1 no stable release) |

Floor >= 8.5 on the default branch (19): phpunit/phpunit (43), endroid/qr-code (417), drupal/core (603), respect/validation (720), psr-discovery/discovery (907), paragonie/halite (954), cakephp/cakephp (1089), typo3/cms-core (1176), cakephp/migrations (1187), cakephp/bake (1257), simplesamlphp/saml2 (1497), cakephp/authentication (1531), endroid/qr-code-bundle (1634), simplesamlphp/assert (1730), endroid/installer (1790), webpatser/laravel-uuid (1842, `^8.6`), simplesamlphp/xml-common (1909), simplesamlphp/composer-module-installer (1917), simplesamlphp/xml-security (1950).

So 19 of 2000 packages (0.95%) are allowed to use `|>` at all; 1 of those 19 does. The one package allowed PFA (`webpatser/laravel-uuid`, `^8.6`) does not use it.

## Parser / tooling test data (listed separately, not in the counts above)

Packagist dists mostly `export-ignore` their tests, so the parser test suites are not in the sample at all (e.g. `nikic/php-parser`'s dist has only `bin/ lib/`). To show what was excluded, the git repos were shallow-cloned separately (`/tmp/ppa/tooling-git`) and searched as plain text for `|>` (text count, not token count; includes comments):

| Repo (HEAD) | Files | Occurrences | Of which in test/fixture/data paths |
| --- | --- | --- | --- |
| nikic/PHP-Parser (de4244d, 2026-12-13) | 8 | 46 | 40 (35 in `.test` files) |
| phpstan/phpstan-src (f9b561d, 2026-12-20) | 44 | 167 | 152 |
| vimeo/psalm (89034c6, 2026-12-20) | 9 | 75 | 70 |
| PHP-CS-Fixer (7cf391b, 2026-12-20) | 3 | 21 | 21 |
| rectorphp/rector-src (c16d319, 2026-12-20) | 3 | 27 | 0 by my path rule (rector keeps fixtures in `rules-tests/*.php.inc`, which the rule does not match; not inspected further) |
| squizlabs/PHP_CodeSniffer (c6c65ca, 2023-12-06) | 0 | 0 | stale repo, development moved to PHPCSStandards; not re-checked |

## Method

1. Cloned `nikic/popular-package-analysis` (70b44e0, 2021) to `/tmp/ppa`. Its README default is the top 1000 (`php download.php 0 1000`); this run used the top **2000**.
2. Re-implemented its `download.php` logic in Python (`tools/list.py`, `tools/fetch.py`) to parallelise it: list from `https://packagist.org/explore/popular.json` (100 per page, 20 pages); per package `packages/<name>.json`; version choice identical to the script: `dev-master`, else `dev-main`, else the first listed version. Result: 830 dev-master, 634 dev-main, 535 other dev branches (e.g. symfony `8.3.x-dev`), 1 tag. So this measures **current development heads, not released versions**. GitHub `api.github.com/.../zipball/<sha>` dist URLs were rewritten to the equivalent `codeload.github.com/.../legacy.zip/<sha>` to avoid the unauthenticated API rate limit. All 2000 downloaded (933 MB zips, 4.0 GB extracted).
3. Extracted with Python `zipfile` (`tools/extract.py`), top-level dir stripped as in `extract.sh`, symlinks skipped.
4. `tools/scan.php` run on PHP 8.5.14 (`php:8.5-cli-alpine`): `token_get_all` on every `.php` file, skipping any directory named `vendor` and symlinks. Counted `T_PIPE`; PFA detected on significant tokens (whitespace and comments dropped): `?` preceded by `(` or `,` (or `name:`) and followed by `,` or `)`; `...` preceded by `,` and followed by `)`. Plain `(...)` counted as first-class callable. Detection was checked on a sample file and the PFA forms were confirmed to run on `php:8.6-cli-alpine` (8.6.1).
5. `tools/phpfloor.py` for the version floor.

Raw data: `meta/top2000.json`, `meta/fetch.json`, `meta/scan.json` (every hit with file:line), `meta/phpfloor.json`.

## Caveats

- Only `.php` files are tokenised; `.inc`, `.phpt`, `.test`, `.php.inc` and Blade/Latte templates are not. A text search of those extensions in the dists found no `|>` either.
- Test fixtures were not excluded from the main counts because none contained `|>`; but 1,757 of the 2000 dists ship no top-level `tests/`/`test/`/`Tests/` dir at all, so code that only uses `|>` in its test suite is invisible here.
- Packages that ship a phar (`phpstan/phpstan`, `psalm/phar`, `php-cs-fixer/shim`) contribute no source.
- Default-branch heads, not tagged releases: real-world exposure through `composer install` is, if anything, lower than shown.
- The latest-stable floor column reads only Packagist metadata `require.php` (not `php-64bit`), so it can differ by a couple of packages from the default-branch column's method. Unverified beyond that.
- The Packagist "popular" ranking is by recent downloads, not total; ranks will shift day to day.
- PFA detection is token-pattern based, not a full parse. It cannot miss a real placeholder in valid pre-8.6 code (`(?,` / `(?)` / `, ?)` are syntax errors before 8.6), but it was only verified on a synthetic sample since there were zero hits.
