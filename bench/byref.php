<?php
declare(strict_types=1);
$a = [3, 1, 2];
try { $r = $a |> usort(?, fn($x, $y) => $x <=> $y); var_dump($r, $a); } catch (Throwable $e) { echo get_class($e), ': ', $e->getMessage(), "\n"; }
$s = "x\xff"; // invalid UTF-8 with /u
$r = $s |> preg_replace('/x/u', 'y', ?) |> trim(...);
var_dump($r);
