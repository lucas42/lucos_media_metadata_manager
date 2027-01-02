<?php
// A fake media API, JWKS endpoint and image store. Records each request to FAKE_DIR.
$dir = getenv('FAKE_DIR');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$responses = json_decode(file_get_contents("$dir/responses.json"), true);
if ($path !== '/jwks') {
	file_put_contents("$dir/requests.jsonl", json_encode([
		"method" => $_SERVER['REQUEST_METHOD'],
		"path" => $path,
		"query" => $_GET,
		"body" => json_decode(file_get_contents('php://input'), true),
		"auth" => $_SERVER['HTTP_AUTHORIZATION'] ?? null,
	]) . "\n", FILE_APPEND);
}
$response = $responses["{$_SERVER['REQUEST_METHOD']} $path"] ?? ["status" => 404, "body" => ["error" => "not found"]];
http_response_code($response["status"] ?? 200);
foreach ($response["headers"] ?? [] as $header) header($header);
echo is_string($response["body"] ?? "") ? ($response["body"] ?? "") : json_encode($response["body"]);
