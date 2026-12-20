<?php
declare(strict_types=1);
require '/sandbox/vendor/autoload.php';
use Illuminate\Support\Str;
// shape of a real chain from a project I work on
function native(string $chain, string $self): array {
    $list = array_map(trim(...), explode(',', $chain));
    return array_values(array_filter($list, fn(string $a): bool => $a !== $self));
}
function collection(string $chain, string $self): array {
    return Str::of($chain)->explode(',')->map(fn(string $a): string => trim($a))
        ->reject(fn(string $a): bool => $a === $self)->values()->all();
}
require PHP_VERSION_ID >= 80600 ? '/b/real_pfa.php' : '/b/real_closure.php';
$chain = 'A100, 1234-B, 0042, X77, A100-2'; $self = '1234-B';
$cases = ['native' => fn() => native($chain, $self), 'pipe' => fn() => piped($chain, $self), 'collection' => fn() => collection($chain, $self)];
$ref = native($chain, $self);
foreach ($cases as $n => $f) if ($f() !== $ref) { echo "MISMATCH $n\n"; var_dump($f()); exit(1); }
$N = 500_000; $R = 7;
printf("PHP %s, pipe=%s\n", PHP_VERSION, PHP_VERSION_ID >= 80600 ? 'PFA' : 'closures');
foreach ($cases as $name => $fn) { $t = [];
  for ($r = 0; $r < $R; $r++) { gc_collect_cycles(); $s = hrtime(true); for ($i = 0; $i < $N; $i++) $fn(); $t[] = (hrtime(true) - $s) / $N; }
  sort($t); printf("%-11s median %7.1f ns/call (min %7.1f, max %7.1f)\n", $name, $t[3], $t[0], $t[6]); }
