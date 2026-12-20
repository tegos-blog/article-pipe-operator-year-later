<?php
// Usage: php scan.php <sources-root> <out.json>
// Token-level scan: T_PIPE, PFA placeholders (`?` arg, trailing `...` after other args), plain FCC `f(...)`.
$root = rtrim($argv[1], '/'); $out = $argv[2];
$skip = fn($t) => is_array($t) && in_array($t[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true);
$hits = []; $stats = ['files' => 0, 'tokenize_errors' => 0, 'bytes' => 0];
$pkgs = [];
foreach (glob("$root/*/*", GLOB_ONLYDIR) as $pkgDir) {
    $pkg = substr($pkgDir, strlen($root) + 1);
    $it = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($pkgDir, FilesystemIterator::SKIP_DOTS),
        fn($f) => !($f->isDir() && $f->getFilename() === 'vendor') && !$f->isLink()));
    $n = 0;
    foreach ($it as $f) {
        if (!$f->isFile() || strtolower($f->getExtension()) !== 'php') continue;
        $code = @file_get_contents($f->getPathname());
        if ($code === false) continue;
        $n++; $stats['files']++; $stats['bytes'] += strlen($code);
        try { $toks = token_get_all($code); } catch (Throwable $e) { $stats['tokenize_errors']++; continue; }
        // significant tokens with line numbers
        $sig = []; $line = 1;
        foreach ($toks as $t) {
            if (is_array($t)) { $line = $t[2]; }
            if (!$skip($t)) $sig[] = [$t, $line];
            if (is_array($t)) $line += substr_count($t[1], "\n"); elseif ($t !== null) $line += substr_count($t, "\n");
        }
        $rel = substr($f->getPathname(), strlen($pkgDir) + 1);
        $lines = null;
        $c = count($sig);
        for ($i = 0; $i < $c; $i++) {
            [$t, $ln] = $sig[$i];
            $kind = null;
            if (is_array($t) && $t[0] === T_PIPE) $kind = 'pipe';
            elseif ($t === '?') {
                $p = $sig[$i-1][0] ?? null; $nx = $sig[$i+1][0] ?? null;
                if (in_array($p, ['(', ','], true) && in_array($nx, [',', ')'], true)) $kind = 'pfa_placeholder';
                elseif ($p === ':' && in_array($nx, [',', ')'], true)) $kind = 'pfa_named_placeholder';
            } elseif (is_array($t) && $t[0] === T_ELLIPSIS && ($sig[$i+1][0] ?? null) === ')') {
                $p = $sig[$i-1][0] ?? null;
                if ($p === ',') $kind = 'pfa_trailing_ellipsis';
                elseif ($p === '(') $kind = 'fcc';
            }
            if ($kind) {
                $lines ??= explode("\n", $code);
                $hits[] = ['pkg' => $pkg, 'file' => $rel, 'line' => $ln, 'kind' => $kind, 'src' => trim(substr($lines[$ln-1] ?? '', 0, 200))];
            }
        }
    }
    $pkgs[$pkg] = $n;
}
file_put_contents($out, json_encode(['php' => PHP_VERSION, 'stats' => $stats, 'php_files_per_pkg' => $pkgs, 'hits' => $hits], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo PHP_VERSION, ' ', json_encode($stats), ' hits=', count($hits), "\n";
