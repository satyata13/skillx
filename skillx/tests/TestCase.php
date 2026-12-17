<?php
/**
 * Minimal test framework for SkillX (no Composer / PHPUnit needed, runs on XAMPP).
 *
 *   suite('Name');                       start a group
 *   test('TC-ID', 'what it checks', fn() => assert_eq(...));
 *
 * Every test records id, suite, description, status, time and the failure message.
 */
final class T {
    public static array $results = [];
    public static string $suite = '';
}

final class AssertionFailed extends Exception {}

function suite(string $name): void {
    T::$suite = $name;
    echo "\n\033[1m$name\033[0m\n";
}

function test(string $id, string $desc, callable $fn): void {
    $t0 = microtime(true);
    try {
        $fn();
        $status = 'PASS'; $msg = '';
    } catch (AssertionFailed $e) {
        $status = 'FAIL'; $msg = $e->getMessage();
    } catch (Throwable $e) {
        $status = 'ERROR'; $msg = get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
    }
    $ms = round((microtime(true) - $t0) * 1000, 1);
    T::$results[] = ['id' => $id, 'suite' => T::$suite, 'desc' => $desc, 'status' => $status, 'ms' => $ms, 'message' => $msg];
    $colour = $status === 'PASS' ? "\033[32m" : "\033[31m";
    printf("  %s%-5s\033[0m %-8s %s%s\n", $colour, $status, $id, $desc, $msg ? "\n           -> $msg" : '');
}

function fail(string $msg): void { throw new AssertionFailed($msg); }

function show($v): string { return is_scalar($v) || $v === null ? var_export($v, true) : json_encode($v); }

function assert_true($cond, string $msg = 'expected true'): void { if (!$cond) fail($msg); }
function assert_false($cond, string $msg = 'expected false'): void { if ($cond) fail($msg); }
function assert_eq($expected, $actual, string $msg = ''): void {
    if ($expected !== $actual) fail(($msg ? "$msg: " : '') . 'expected ' . show($expected) . ', got ' . show($actual));
}
function assert_contains(string $needle, string $hay, string $msg = ''): void {
    if (!str_contains($hay, $needle)) fail(($msg ? "$msg: " : '') . 'expected to find ' . show($needle) . ' in ' . show(mb_substr($hay, 0, 160)));
}
function assert_not_contains(string $needle, string $hay, string $msg = ''): void {
    if (str_contains($hay, $needle)) fail(($msg ? "$msg: " : '') . 'did not expect ' . show($needle));
}
function assert_matches(string $regex, string $hay, string $msg = ''): void {
    if (!preg_match($regex, $hay)) fail(($msg ? "$msg: " : '') . "expected to match $regex, got " . show(mb_substr($hay, 0, 120)));
}
