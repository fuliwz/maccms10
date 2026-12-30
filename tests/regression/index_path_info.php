<?php
/**
 * Regression: the front controller must work when PATH_INFO is not populated by the web server.
 */
$root = dirname(__DIR__, 2);
$index = file_get_contents($root . '/index.php');
if ($index === false) {
    fwrite(STDERR, "[index_path_info] cannot read index.php\n");
    exit(1);
}
if (strpos($index, "\$_SERVER['PATH_INFO']") !== false && strpos($index, "isset(\$_SERVER['PATH_INFO'])") === false) {
    fwrite(STDERR, "[index_path_info] PATH_INFO is accessed without an existence guard\n");
    exit(1);
}
if (strpos($index, "version_compare(PHP_VERSION, '8.0.0', '<')") === false) {
    fwrite(STDERR, "[index_path_info] PHP 8.0 minimum version guard is missing\n");
    exit(1);
}
echo "[index_path_info] passed\n";
