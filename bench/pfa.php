<?php
declare(strict_types=1);
function emailPfa(string $e): string { return $e |> trim(...) |> strtolower(...) |> filter_var(?, FILTER_SANITIZE_EMAIL); }
function csvPfa(array $emps): array {
    return $emps
        |> array_filter(?, fn($e) => $e['department'] === 'Engineering')
        |> array_map(bonus(...), ?)
        |> sortBySalary(...)
        |> array_map(fn($e) => ['name' => $e['name'], 'total' => $e['salary'] + $e['bonus']], ?);
}
