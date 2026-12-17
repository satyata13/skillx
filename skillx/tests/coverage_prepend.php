<?php
/**
 * Optional: records statement coverage for every web request.
 * Start the PHP server with:
 *   XDEBUG_MODE=coverage SKILLX_COVERAGE=1 php -d auto_prepend_file=tests/coverage_prepend.php -S localhost:8081 -t ..
 * then run the system tests against it and build the report with tests/coverage_report.php
 */
if (getenv('SKILLX_COVERAGE') && function_exists('xdebug_start_code_coverage')) {
    xdebug_start_code_coverage(XDEBUG_CC_UNUSED | XDEBUG_CC_DEAD_CODE);
    register_shutdown_function(function () {
        $app = realpath(__DIR__ . '/..');
        $data = array_filter(xdebug_get_code_coverage(), fn($f) => str_starts_with($f, $app) && !str_contains($f, '/tests/'), ARRAY_FILTER_USE_KEY);
        @mkdir(__DIR__ . '/coverage/raw', 0777, true);
        file_put_contents(__DIR__ . '/coverage/raw/req_' . uniqid('', true) . '.json', json_encode($data));
    });
}
