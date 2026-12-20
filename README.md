# PHP Pipe Operator, One Year Later: What PHP 8.6 Fixed

![PHP Pipe Operator, One Year Later: What PHP 8.6 Fixed](assets/poster.jpg)

A year ago I benchmarked the PHP 8.5 pipe operator and called it 20-45% slower. PHP 8.6 shipped partial function application, so I reran the benchmark, this time on real production code. Spoiler: the pipe was never the slow part, the closures were.

## What's Inside

- The 2025 benchmark rerun on PHP 8.5 and 8.6: pipe with closures vs pipe with PFA vs traditional code
- A real nested-call chain from a production Laravel app, rewritten with `|>` and PFA, plus the Collection version
- Native vs pipe vs Collection timings (Collection is about 3x slower)
- Two cases PFA still can't fix: `usort()` by reference and `preg_replace() ?? $previous`
- Heads up: `Collection::map(trim(...))` silently strips characters
- Why the codebase still has zero `|>`, and why 1 of the top 2000 Packagist packages uses it: the minimum PHP version
- Benchmark scripts in [`bench/`](bench/)

## 📎 Read Full

[PHP Pipe Operator, One Year Later: What PHP 8.6 Fixed](https://dev.to/tegos/php-pipe-operator-one-year-later-what-php-86-fixed-2ki0)
