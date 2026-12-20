<?php
declare(strict_types=1);
function piped(string $chain, string $self): array {
    return $chain
        |> explode(',', ?)
        |> array_map(trim(...), ?)
        |> array_filter(?, fn(string $a): bool => $a !== $self)
        |> array_values(...);
}
