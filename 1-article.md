About a year ago, I benchmarked the PHP 8.5 pipe operator and called it slower and harder to read. PHP 8.6 shipped last month, so I reran last year's examples. Guess what? The pipe was never the slow part.

## What I Said a Year Ago

In [PHP 8.5 Pipe Operator (|>): Is It Worth Using?](https://dev.to/tegos/php-85-pipe-operator-is-it-worth-using-4gig) I put `|>` into three examples and measured them. My verdict: fine for short chains of pure functions, messy for everything else, and 20-45% slower than plain code. I ended with "I won't be reaching for pipes in production."

I wasn't alone. In June, Nuno Maduro posted a video called [the pipe operator was a mistake](https://www.youtube.com/watch?v=myiayd8LdoI). His main complaint was the same as mine: for something like `array_filter`, you have to wrap the call in a closure, and then the pipe reads worse than the old code. And [at 1:45](https://www.youtube.com/watch?v=myiayd8LdoI&t=105) he says: "I have never used the pipe operator. Ever. [...] I have never seen it."

Let me be honest: I haven't used it either. But the reason turned out to be more boring than "it's bad". More on that below.

## What Changed in PHP 8.6

PHP 8.6 was released on November 19, 2026, and its headline feature is **partial function application** (PFA). You write a normal function call, and put `?` where the value should go later:

```php
// PHP 8.5: every step that needs more than one argument is a closure
$result = $input
    |> trim(...)
    |> (fn(string $s) => filter_var($s, FILTER_SANITIZE_EMAIL));

// PHP 8.6: the ? marks where the piped value goes
$result = $input
    |> trim(...)
    |> filter_var(?, FILTER_SANITIZE_EMAIL);
```

That alone fixes most of the readability problem from my old article. Every `(fn($e) => array_filter($e, $callback))` becomes `array_filter(?, $callback)`.

But here's the thing: the PFA RFC also says that when a PFA call that takes exactly one argument sits right of `|>`, PHP compiles it into a direct function call. No closure is created for that step. So the pipe should cost nothing. I wanted to see that in numbers.

## Last Year's Examples, Rerun

I took two of last year's examples (email sanitization and the CSV processing) and wrote each one three ways. Last year I ran them inside a Laravel artisan command; this time it's plain PHP on the official `php:8.5-cli-alpine` (8.5.14) and `php:8.6-cli-alpine` (8.6.1) images. 1 million calls, median of 7 rounds, opcache on, JIT off. Every variant returns the same result, checked before timing. One more change: the CSV sort now goes through a small `sortBySalary()` helper instead of an inline wrapper around `usort()` (more on that in "What PFA Still Can't Fix").

| Case | PHP 8.5 | PHP 8.6 |
|---|---|---|
| Email: traditional | 191 ns | 198 ns |
| Email: pipe + closure | 270 ns | 289 ns |
| Email: pipe + PFA | - | **189 ns** |
| CSV: traditional | 1487 ns | 1555 ns |
| CSV: pipe + closure | 1845 ns | 1831 ns |
| CSV: pipe + PFA | - | **1519 ns** |

Compare inside one column, not across versions: the absolute numbers move between runs and images. Inside the 8.6 column:

- Pipe with closures is still 18-46% slower. Nothing changed.
- Pipe with PFA runs as fast as the traditional code. The difference is smaller than the spread between rounds.

Turns out, last year's benchmark was measuring the closures, not the pipe.

## A Real Chain From Production

Last year I wrote code to fit the pipe, and some of it wasn't a chain at all. This time I went to a project I work on and looked for real chains of nested calls. There are 29 lines with nested `array_*(array_*(...))` in `app/`. Here is a typical one. A product row stores related part numbers as one comma-separated string, and we need them as a clean list without the product's own number:

```php
// BEFORE: what's in the codebase today
$fullChain = (string) $data->full_chain;
$fullChain = array_map(trim(...), explode(',', $fullChain));

// Exclude original article
$fullChain = array_values(array_filter($fullChain, fn(string $article): bool => $article !== $data->article));
```

With PHP 8.6:

```php
// AFTER: PHP 8.6, pipe + PFA
$fullChain = (string) $data->full_chain
    |> explode(',', ?)
    |> array_map(trim(...), ?)
    |> array_filter(?, fn(string $article): bool => $article !== $data->article)
    |> array_values(...);
```

This one I like. It reads top to bottom in the order things happen, and there is no variable that gets reassigned three times. When the project gets to PHP 8.6, this is the kind of chain where I'd actually think about adding a pipe.

In a Laravel project there is a third option. Collections did this years before `|>` existed:

```php
$fullChain = Str::of((string) $data->full_chain)
    ->explode(',')
    ->map(fn(string $article): string => trim($article))
    ->reject(fn(string $article): bool => $article === $data->article)
    ->values()
    ->all();
```

Notice I wrote `->map(fn(string $article): string => trim($article))` and not `->map(trim(...))`. That shorter form is a bug. `Collection::map()` passes the key as the second argument, and `trim()`'s second parameter is the list of characters to strip:

```php
Str::of('A100, 1234, 0042')->explode(',')->map(trim(...))->all();

// [
//     'A1',     // key 0 is "0": both trailing zeros are gone
//     ' 1234',  // key 1 is "1": the space stays, nothing else to strip
//     ' 004',   // key 2 is "2": the trailing "2" is gone, the space stays
// ]
```

No error, no warning, just wrong part numbers. I checked it on Laravel 12.43 and 13.48. `array_map(trim(...), $list)` doesn't have this problem because `array_map` passes only the value.

Same three-way benchmark, 500k calls on a five-item string, median of 7, opcache on, JIT off:

| Version | PHP 8.5 | PHP 8.6 |
|---|---|---|
| Native calls | 909 ns | 887 ns |
| Pipe (closures on 8.5, PFA on 8.6) | 1166 ns | **896 ns** |
| `Str::of()` + Collection | 2650 ns | 2630 ns |

On 8.6 the pipe and the native code are the same speed: across the 7 rounds native ranged 855-945 ns and the pipe 853-973 ns. On 8.5 the closures cost about 28%.

The Collection version is about three times slower. That's under 2 microseconds per call, so for one call per request nobody will notice. Inside a loop over 10,000 rows it adds about 17 ms. The table is Laravel 12.43; on `illuminate/support` 13.48 the numbers were within a few percent, and with opcache off the ratios were the same.

## What PFA Still Can't Fix

PFA removes the closures. It doesn't make every chain a good pipe. Two cases where I would still write the old code.

### Functions That Take the Value by Reference

`usort()` sorts in place and returns `true`, so it never fit a pipe. PFA doesn't help:

```php
$sorted = $rows |> usort(?, fn($a, $b) => $b['salary'] <=> $a['salary']);
// Error: usort(): Argument #1 ($array) could not be passed by reference
```

You need a small named helper that copies, sorts and returns. That's the `sortBySalary()` from the rerun.

### Steps With a Fallback

This is a user agent normalizer from the same project:

```php
private static function normalizeUserAgent(string $userAgent): string
{
    $withoutVersions = preg_replace(['#\bBuild/[^;)]*#', '#/[\d._]+#', '#(?<![\w.])\d+(?:[._]\d+)+#'], '', $userAgent) ?? $userAgent;

    return trim(preg_replace('#\s+#', ' ', $withoutVersions) ?? $withoutVersions);
}
```

`preg_replace()` returns `null` on failure, and each step falls back to its own input. You can pipe that, but only as `|> (fn(string $s) => preg_replace($patterns, '', $s) ?? $s)`. The `?? $s` needs the step's input twice, and PFA can't express that, so the closure is back. If you drop the `??` to make it PFA-friendly, a `null` flows into the next step, and under `strict_types` that's a `TypeError`. Here the two-variable version is clearer.

And Nuno's other point still stands: a step with two statements is still a closure. PFA covers single calls only.

## Why Almost Nobody Uses `|>` Yet

The pipe is now as fast as plain code and nicer to read for chains like `explode`, `trim`, `filter`. Will I use it in the project from the "After" example above? No, and not because of taste. Its `composer.json` says:

```json
"php": "^8.2"
```

`|>` doesn't even parse on 8.2. And pipe plus PFA needs 8.6. Laravel itself can't use either: Laravel 13 requires PHP 8.3.

I wanted to know if it's just me, so I downloaded the top 2000 Packagist packages (the list from December 20, 2026, their development branches as GitHub archives) and ran every `.php` file through PHP's tokenizer, so `|>` inside strings, regexes and comments doesn't count. About 298,000 files:

| | Packages |
|---|---|
| Use the pipe operator in real code | **1** |
| Use PFA placeholders (`?`) | **0** |
| Use first-class callables `f(...)` (PHP 8.1) | 383 |
| Require PHP 8.1 or newer | 1123 |
| Require PHP 8.5 or newer | 19 |

The one early adopter is `endroid/qr-code-bundle`, and here is the whole usage:

```php
return str_replace(search: '_', replace: ' ', subject: $anyCase)
    |> ucwords(...)
    |> (static fn(string $value): string => str_replace(search: ' ', replace: '', subject: $value))
    |> lcfirst(...);
```

On 8.6 that middle step becomes `str_replace(' ', '', ?)`.

Many packages keep `tests/` out of their archives, so a package that uses `|>` only in its tests is not counted here.

These are libraries, and libraries support wide PHP ranges on purpose, so they are the last place new syntax shows up. Still, the minimum PHP version comes first: only 19 of the top 2000 are even allowed to write `|>`, and one of them does. But it doesn't explain everything. First-class callables are allowed in 1123 of these packages and used in 383, about a third. So some people just don't want the new syntax.

That's the part I missed last year. A new syntax feature reaches your code only when your minimum PHP version does. For `|>` with PFA that means PHP 8.6 as the floor, which for most Laravel apps I know is a year or two away.

## My Rule of Thumb

This is what I'll do, not a rule for everyone:

- Below PHP 8.6 as the minimum: no pipes. Without PFA there are too many closures.
- On 8.6+: pipes for chains of single calls, with PFA or first-class callables (`trim(...)`).
- The moment a step needs `fn` with a body, a `??` fallback, or a reference: write the variables.
- In Laravel code that already uses Collections: keep them where readability matters more than a couple of microseconds. Switch to native calls or pipes inside hot loops.
- Don't pass a built-in like `trim(...)` straight to `Collection::map()`. Check what its second parameter does first, or wrap it in `fn`.

## TL;DR

- My 2025 benchmark measured closures, not the pipe operator.
- PHP 8.6 partial function application (`array_filter(?, $callback)`) removes the closures, and pipe + PFA runs as fast as native calls.
- On a real chain, `Str::of()` + Collection is about 3x slower than both (under 2 microseconds per call, it matters only in hot loops).
- PFA can't help with by-reference functions like `usort()` or steps with a `??` fallback.
- `Collection::map(trim(...))` passes the key as `$characters` and can silently strip characters.
- 1 of the top 2000 Packagist packages uses `|>`, and only 19 require PHP 8.5+. You can use pipe + PFA once your minimum PHP version is 8.6.

💡 The benchmark scripts are in the [GitHub repo](https://github.com/tegos-blog/article-pipe-operator-year-later) if you want to run them on your machine.

---

- [PHP RFC: Pipe operator v3](https://wiki.php.net/rfc/pipe-operator-v3)
- [PHP RFC: Partial Function Application (v2)](https://wiki.php.net/rfc/partial_function_application_v2)
- [PHP 8.6 release announcement](https://www.php.net/releases/8.6/en.php)
- [Laravel 13 release notes: PHP 8.3 minimum](https://laravel.com/docs/13.x/releases)

## Author's Note

Thanks for sticking around!
Find me on [dev.to](https://dev.to/tegos), [linkedin](https://www.linkedin.com/in/ivan-mykhavko/), or you can check out my work on [github](https://github.com/tegos).

**Laravel, after the happy path.**
