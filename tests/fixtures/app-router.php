<?php
// Stands in for vhost.conf's rewrites when the app runs under `php -S`.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (!preg_match('#^/(albums|artists|images)(/|$)#', $path, $matches)) {
	http_response_code(404);
	exit;
}
$_SERVER['PHP_SELF'] = $path;
chdir(__DIR__ . '/../../src/html');
require getcwd() . "/{$matches[1]}.php";
