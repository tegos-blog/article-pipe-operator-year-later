<?php
declare(strict_types=1);
function piped(string $chain, string $self): array {
    return $chain
        |> (fn($s) => explode(',', $s))
        |> (fn($l) => array_map(trim(...), $l))
        |> (fn($l) => array_filter($l, fn(string $a): bool => $a !== $self))
        |> array_values(...);
}
