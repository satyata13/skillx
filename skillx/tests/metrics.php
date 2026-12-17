<?php
/**
 * SkillX software metrics, computed from the source with PHP's tokenizer.
 *   php tests/metrics.php            prints tables, writes tests/results/metrics.json
 *
 * Per PHP file: LOC (physical, blank, comment, code), statements, functions,
 * McCabe cyclomatic complexity (file and per function), Halstead measures,
 * and the Maintainability Index (0-100 scale, Microsoft variant).
 */
if (PHP_SAPI !== 'cli') exit;
$root = realpath(__DIR__ . '/..');
$skip = ['/tests/', '/uploads/'];
$generated = ['includes/icons.php'];          // generated data, reported but excluded from complexity averages

$DECISIONS = [T_IF, T_ELSEIF, T_FOR, T_FOREACH, T_WHILE, T_CASE, T_CATCH, T_BOOLEAN_AND, T_BOOLEAN_OR, T_LOGICAL_AND, T_LOGICAL_OR, T_COALESCE];
$OPERAND_TOKENS = [T_VARIABLE, T_STRING, T_CONSTANT_ENCAPSED_STRING, T_LNUMBER, T_DNUMBER, T_ENCAPSED_AND_WHITESPACE, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED];
$IGNORE = [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_OPEN_TAG, T_CLOSE_TAG, T_INLINE_HTML, T_OPEN_TAG_WITH_ECHO];

function line_counts(string $src, string $type): array {
    $lines = preg_split('/\R/', $src);
    $blank = count(array_filter($lines, fn($l) => trim($l) === ''));
    $comment = 0;
    if ($type === 'php') {
        $commentLines = [];
        foreach (token_get_all($src) as $t) {
            if (is_array($t) && in_array($t[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                for ($i = 0; $i <= substr_count($t[1], "\n") - (str_ends_with($t[1], "\n") ? 1 : 0); $i++) $commentLines[$t[2] + $i] = true;
            }
        }
        foreach ($commentLines as $ln => $_) {
            $code = trim(preg_replace('#(//|\#).*$|/\*.*?\*/#', '', $lines[$ln - 1] ?? ''));
            if ($code === '' || preg_match('#^\*|^/\*#', trim($lines[$ln - 1] ?? ''))) $comment++;
        }
    } elseif ($type === 'js' || $type === 'css') {
        $inBlock = false;
        foreach ($lines as $l) {
            $t = trim($l);
            if ($inBlock) { $comment++; if (str_contains($t, '*/')) $inBlock = false; continue; }
            if (str_starts_with($t, '/*')) { $comment++; if (!str_contains($t, '*/')) $inBlock = true; continue; }
            if (str_starts_with($t, '//')) $comment++;
        }
    } elseif ($type === 'sql') {
        $comment = count(array_filter($lines, fn($l) => str_starts_with(trim($l), '--')));
    }
    $physical = count($lines) - (end($lines) === '' ? 1 : 0);
    return ['physical' => $physical, 'blank' => $blank, 'comment' => $comment, 'code' => $physical - $blank - $comment];
}

$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $p = str_replace('\\', '/', $f->getPathname());
    $rel = substr($p, strlen($root) + 1);
    foreach ($skip as $s) if (str_contains('/' . $rel, $s)) continue 2;
    $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
    if (!in_array($ext, ['php', 'js', 'css', 'sql'], true)) continue;
    $files[$rel] = $ext;
}
ksort($files);

$out = ['files' => [], 'functions' => [], 'by_language' => []];
foreach ($files as $rel => $ext) {
    $src = file_get_contents("$root/$rel");
    $lc = line_counts($src, $ext);
    $out['by_language'][$ext] ??= ['files' => 0, 'physical' => 0, 'blank' => 0, 'comment' => 0, 'code' => 0];
    $out['by_language'][$ext]['files']++;
    foreach (['physical', 'blank', 'comment', 'code'] as $k) $out['by_language'][$ext][$k] += $lc[$k];
    if ($ext !== 'php') continue;

    $tokens = token_get_all($src);
    $cc = 1; $stmts = 0; $funcs = 0; $ops = []; $opds = []; $N1 = 0; $N2 = 0; $html = 0;
    foreach ($tokens as $i => $t) {
        if (is_array($t)) {
            [$id, $text] = $t;
            if ($id === T_INLINE_HTML) { $html += substr_count($text, "\n"); continue; }
            if (in_array($id, $IGNORE, true)) continue;
            if (in_array($id, $DECISIONS, true)) $cc++;
            if ($id === T_FUNCTION || $id === T_FN) $funcs++;
            if (in_array($id, $OPERAND_TOKENS, true)) { $opds[$text] = true; $N2++; }
            else { $ops[token_name($id)] = true; $N1++; }
        } else {
            if ($t === '?') $cc++;
            if ($t === ';') $stmts++;
            $ops[$t] = true; $N1++;
        }
    }
    $n1 = count($ops); $n2 = count($opds);
    $n = $n1 + $n2; $N = $N1 + $N2;
    $V = $n > 1 ? $N * log($n, 2) : 0;
    $D = $n2 ? ($n1 / 2) * ($N2 / $n2) : 0;
    $E = $D * $V;
    $loc = max(1, $lc['code']);
    $mi = max(0, (171 - 5.2 * log(max(1, $V)) - 0.23 * $cc - 16.2 * log($loc)) * 100 / 171);
    $out['files'][$rel] = $lc + [
        'statements' => $stmts, 'functions' => $funcs, 'html_lines' => $html, 'cc' => $cc,
        'halstead' => ['n1' => $n1, 'n2' => $n2, 'N1' => $N1, 'N2' => $N2, 'vocabulary' => $n, 'length' => $N,
                       'volume' => round($V), 'difficulty' => round($D, 1), 'effort' => round($E), 'time_min' => round($E / 18 / 60, 1), 'bugs' => round($V / 3000, 2)],
        'mi' => round($mi, 1), 'generated' => in_array($rel, $generated, true),
    ];

    // Per-function cyclomatic complexity
    for ($i = 0; $i < count($tokens); $i++) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) continue;
        $j = $i + 1; $name = null;
        while ($j < count($tokens) && $tokens[$j] !== '(' ) { if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) $name = $tokens[$j][1]; $j++; }
        if (!$name) continue;                                   // closures are counted with their file
        while ($j < count($tokens) && $tokens[$j] !== '{') $j++;
        $depth = 0; $fcc = 1; $start = $tokens[$i][2]; $endLine = $start;
        $fo = []; $fd = []; $fN1 = 0; $fN2 = 0;
        for ($k = $j; $k < count($tokens); $k++) {
            $t = $tokens[$k];
            if ($t === '{' || (is_array($t) && in_array($t[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) $depth++;
            elseif ($t === '}') { $depth--; if ($depth === 0) break; }
            if (is_array($t)) {
                if (in_array($t[0], $DECISIONS, true)) $fcc++;
                $endLine = $t[2];
                if (in_array($t[0], $IGNORE, true)) continue;
                if (in_array($t[0], $OPERAND_TOKENS, true)) { $fd[$t[1]] = true; $fN2++; } else { $fo[token_name($t[0])] = true; $fN1++; }
            } else {
                if ($t === '?') $fcc++;
                $fo[$t] = true; $fN1++;
            }
        }
        $fn = count($fo) + count($fd);
        $fV = $fn > 1 ? ($fN1 + $fN2) * log($fn, 2) : 1;
        $fLoc = max(1, $endLine - $start + 1);
        $fMi = max(0, min(100, (171 - 5.2 * log(max(1, $fV)) - 0.23 * $fcc - 16.2 * log($fLoc)) * 100 / 171));
        $out['functions'][] = ['file' => $rel, 'function' => $name, 'cc' => $fcc, 'lines' => $endLine - $start + 1, 'volume' => round($fV), 'mi' => round($fMi, 1),
                               'risk' => $fcc <= 10 ? 'low' : ($fcc <= 20 ? 'moderate' : ($fcc <= 50 ? 'high' : 'very high'))];
    }
}
usort($out['functions'], fn($a, $b) => $b['cc'] <=> $a['cc']);

// Totals over hand-written PHP
$php = array_filter($out['files'], fn($f) => !$f['generated']);
$sum = fn($k) => array_sum(array_column($php, $k));
$out['totals'] = [
    'php_files' => count($php), 'php_code_loc' => $sum('code'), 'php_comment_loc' => $sum('comment'),
    'statements' => $sum('statements'), 'functions' => count($out['functions']),
    'cc_total' => $sum('cc'), 'cc_avg_per_file' => round($sum('cc') / count($php), 1),
    'cc_avg_per_function' => round(array_sum(array_column($out['functions'], 'cc')) / max(1, count($out['functions'])), 1),
    'mi_avg' => round(array_sum(array_column($php, 'mi')) / count($php), 1),
    'mi_avg_per_function' => round(array_sum(array_column($out['functions'], 'mi')) / max(1, count($out['functions'])), 1),
    'functions_mi_below_20' => count(array_filter($out['functions'], fn($f) => $f['mi'] < 20)),
    'functions_cc_over_10' => count(array_filter($out['functions'], fn($f) => $f['cc'] > 10)),
    'halstead_volume' => array_sum(array_map(fn($f) => $f['halstead']['volume'], $php)),
    'halstead_effort' => array_sum(array_map(fn($f) => $f['halstead']['effort'], $php)),
    'halstead_bugs' => round(array_sum(array_map(fn($f) => $f['halstead']['bugs'], $php)), 1),
    'comment_ratio' => round($sum('comment') / max(1, $sum('code') + $sum('comment')) * 100, 1),
];
$all = 0; foreach ($out['by_language'] as $l) $all += $l['code'];
$out['totals']['all_code_loc'] = $all;
$out['totals']['kloc'] = round($all / 1000, 2);

// ---- Print ----
printf("%-28s %6s %6s %6s %5s %5s %7s %6s\n", 'PHP file', 'code', 'comm', 'stmts', 'fns', 'CC', 'Volume', 'MI');
foreach ($out['files'] as $f => $m) printf("%-28s %6d %6d %6d %5d %5d %7d %6.1f%s\n", $f, $m['code'], $m['comment'], $m['statements'], $m['functions'], $m['cc'], $m['halstead']['volume'], $m['mi'], $m['generated'] ? ' (generated)' : '');
echo "\nLanguage totals\n";
foreach ($out['by_language'] as $l => $m) printf("  %-4s files %3d  physical %5d  blank %4d  comment %4d  code %5d\n", $l, $m['files'], $m['physical'], $m['blank'], $m['comment'], $m['code']);
echo "\nMost complex functions\n";
foreach (array_slice($out['functions'], 0, 10) as $f) printf("  CC %3d  MI %5.1f  %-26s %-24s %3d lines  %s risk\n", $f['cc'], $f['mi'], $f['function'] . '()', $f['file'], $f['lines'], $f['risk']);
echo "\nTotals\n";
foreach ($out['totals'] as $k => $v) printf("  %-22s %s\n", $k, $v);
@mkdir(__DIR__ . '/results', 0777, true);
file_put_contents(__DIR__ . '/results/metrics.json', json_encode($out, JSON_PRETTY_PRINT));
