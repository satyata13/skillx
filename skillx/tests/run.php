<?php
/**
 * SkillX test runner
 *
 *   php tests/run.php                 unit + integration + system
 *   php tests/run.php unit            only unit tests
 *   php tests/run.php integration     only integration tests
 *   php tests/run.php system          only system tests (site must be running)
 *
 * Set SKILLX_URL for system tests, e.g.  SKILLX_URL=http://localhost/skillx
 * Results are saved to tests/results/results.json and results.md
 * Code coverage (optional, needs Xdebug):
 *   XDEBUG_MODE=coverage SKILLX_COVERAGE=1 php tests/run.php
 *   php tests/coverage_report.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Run from the command line.'); }

$which = $argv[1] ?? 'all';
$cov = getenv('SKILLX_COVERAGE') && function_exists('xdebug_start_code_coverage');
if ($cov) xdebug_start_code_coverage(XDEBUG_CC_UNUSED | XDEBUG_CC_DEAD_CODE);

require __DIR__ . '/bootstrap.php';
$t0 = microtime(true);
if (in_array($which, ['all', 'unit'])) require __DIR__ . '/unit_tests.php';
if (in_array($which, ['all', 'integration'])) require __DIR__ . '/integration_tests.php';
if (in_array($which, ['all', 'system'])) require __DIR__ . '/system_tests.php';
$elapsed = round(microtime(true) - $t0, 3);

if ($cov) {
    @mkdir(__DIR__ . '/coverage/raw', 0777, true);
    file_put_contents(__DIR__ . '/coverage/raw/cli_' . $which . '.json', json_encode(xdebug_get_code_coverage()));
    xdebug_stop_code_coverage();
}

// ---- Summary ----
$by = [];
foreach (T::$results as $r) { $by[$r['suite']][$r['status']] = ($by[$r['suite']][$r['status']] ?? 0) + 1; }
$total = count(T::$results);
$pass = count(array_filter(T::$results, fn($r) => $r['status'] === 'PASS'));
echo "\n" . str_repeat('-', 60) . "\n";
foreach ($by as $s => $c) printf("%-58s %3d/%d\n", $s, $c['PASS'] ?? 0, array_sum($c));
echo str_repeat('-', 60) . "\n";
printf("TOTAL  %d passed, %d failed, %d tests, %.3fs\n", $pass, $total - $pass, $total, $elapsed);

@mkdir(__DIR__ . '/results', 0777, true);
file_put_contents(__DIR__ . "/results/results_$which.json", json_encode(['run_at' => date('c'), 'php' => PHP_VERSION, 'seconds' => $elapsed, 'results' => T::$results], JSON_PRETTY_PRINT));
$md = "| ID | Suite | Test | Result | ms |\n|---|---|---|---|---|\n";
foreach (T::$results as $r) $md .= "| {$r['id']} | {$r['suite']} | " . str_replace('|', '/', $r['desc']) . " | {$r['status']} | {$r['ms']} |\n";
file_put_contents(__DIR__ . "/results/results_$which.md", $md);
exit($pass === $total ? 0 : 1);
