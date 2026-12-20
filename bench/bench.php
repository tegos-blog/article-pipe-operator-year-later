<?php
declare(strict_types=1);
require __DIR__.'/cases.php';
$pfa = PHP_VERSION_ID >= 80600; if ($pfa) require __DIR__.'/pfa.php';
$email = '  PIPE.operator+test@EXAMPLE.COM  ';
$csv = [['id'=>'1','name'=>'John Doe','salary'=>'50000','department'=>'Engineering'],['id'=>'2','name'=>'Jane Smith','salary'=>'60000','department'=>'Engineering'],['id'=>'3','name'=>'Bob Johnson','salary'=>'45000','department'=>'Sales'],['id'=>'4','name'=>'Alice Brown','salary'=>'55000','department'=>'Engineering']];
$cases = ['email trad' => fn() => emailTrad($email), 'email pipe+closure' => fn() => emailPipe($email)];
if ($pfa) $cases['email pipe+PFA'] = fn() => emailPfa($email);
$cases += ['csv trad' => fn() => csvTrad($csv), 'csv pipe+closure' => fn() => csvPipe($csv)];
if ($pfa) $cases['csv pipe+PFA'] = fn() => csvPfa($csv);
// sanity: same output
assert(emailTrad($email) === emailPipe($email));
if ($pfa) { if (emailTrad($email) !== emailPfa($email) || csvTrad($csv) !== csvPfa($csv)) { echo "MISMATCH\n"; exit(1);} }
if (csvTrad($csv) !== csvPipe($csv)) { echo "MISMATCH csv\n"; exit(1); }
$N = 1_000_000; $R = 7;
printf("PHP %s opcache=%s\n", PHP_VERSION, (function_exists('opcache_get_status') && @opcache_get_status(false)) ? 'on' : 'off');
foreach ($cases as $name => $fn) {
    $t = [];
    for ($r = 0; $r < $R; $r++) { gc_collect_cycles(); $s = hrtime(true); for ($i = 0; $i < $N; $i++) $fn(); $t[] = (hrtime(true) - $s) / $N; }
    sort($t); printf("%-20s median %6.1f ns/call  (min %6.1f, max %6.1f)\n", $name, $t[intdiv($R,2)], $t[0], $t[$R-1]);
}
