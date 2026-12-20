<?php
declare(strict_types=1);
function emailTrad(string $e): string { $c = trim($e); $c = strtolower($c); return filter_var($c, FILTER_SANITIZE_EMAIL); }
function emailPipe(string $e): string { return $e |> trim(...) |> strtolower(...) |> (fn($x) => filter_var($x, FILTER_SANITIZE_EMAIL)); }
function csvTrad(array $emps): array {
    $eng = array_filter($emps, fn($e) => $e['department'] === 'Engineering');
    $wb = array_map(function ($e) { $e['salary'] = (int) $e['salary']; $e['bonus'] = (int) ($e['salary'] * 0.1); return $e; }, $eng);
    usort($wb, fn($a, $b) => $b['salary'] <=> $a['salary']);
    return array_map(fn($e) => ['name' => $e['name'], 'total' => $e['salary'] + $e['bonus']], $wb);
}
function sortBySalary(array $a): array { usort($a, fn($x, $y) => $y['salary'] <=> $x['salary']); return $a; }
function bonus(array $e): array { $e['salary'] = (int) $e['salary']; $e['bonus'] = (int) ($e['salary'] * 0.1); return $e; }
function csvPipe(array $emps): array {
    return $emps
        |> (fn($x) => array_filter($x, fn($e) => $e['department'] === 'Engineering'))
        |> (fn($x) => array_map(bonus(...), $x))
        |> sortBySalary(...)
        |> (fn($x) => array_map(fn($e) => ['name' => $e['name'], 'total' => $e['salary'] + $e['bonus']], $x));
}
