<?php
/** Merges raw coverage files into a per-file statement coverage table. */
$app = realpath(__DIR__ . '/..');
$merged = [];
foreach (glob(__DIR__ . '/coverage/raw/*.json') as $f) {
    foreach (json_decode(file_get_contents($f), true) ?: [] as $file => $lines) {
        if (!str_starts_with($file, $app) || str_contains($file, '/tests/')) continue;
        foreach ($lines as $line => $hit) {
            if ($hit === -2) continue;                                 // dead code is not executable
            $merged[$file][$line] = max($merged[$file][$line] ?? -1, $hit);
        }
    }
}
// Files never loaded count as 0% so they cannot hide
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($app)) as $f) {
    $p = $f->getPathname();
    if (substr($p, -4) === '.php' && !str_contains($p, '/tests/') && !isset($merged[$p])) $merged[$p] = null;
}
ksort($merged);
$rows = []; $tExec = 0; $tHit = 0;
foreach ($merged as $file => $lines) {
    $exec = $lines === null ? max(1, count(array_filter(token_get_all(file_get_contents($file)), fn($t) => is_array($t) && $t[0] === T_VARIABLE))) : count($lines);
    $hit  = $lines === null ? 0 : count(array_filter($lines, fn($h) => $h === 1));
    $rows[] = ['file' => substr($file, strlen($app) + 1), 'exec' => $exec, 'hit' => $hit, 'pct' => round($hit / max(1, $exec) * 100, 1)];
    $tExec += $exec; $tHit += $hit;
}
$total = round($tHit / max(1, $tExec) * 100, 1);
foreach ($rows as $r) printf("%-34s %5d / %-5d %6.1f%%\n", $r['file'], $r['hit'], $r['exec'], $r['pct']);
printf("%-34s %5d / %-5d %6.1f%%\n", 'TOTAL', $tHit, $tExec, $total);
@mkdir(__DIR__ . '/results', 0777, true);
file_put_contents(__DIR__ . '/results/coverage.json', json_encode(['total' => $total, 'files' => $rows], JSON_PRETTY_PRINT));
