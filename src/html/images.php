<?php
require_once(__DIR__ . "/../authentication.php");
require_once(__DIR__ . "/../images.php");

header_remove("Expires");
header_remove("Pragma");
header("Cache-Control: private, no-store");
header("X-Content-Type-Options: nosniff");

requireScope("media-metadata:read");
session_write_close(); // Don't hold up other requests from this user while fetching

$id = explode('/', $_SERVER['PHP_SELF'])[2] ?? "";
if (!isImageId($id) || !getenv("KEY_LUCOS_IMAGES")) {
	http_response_code(404);
	exit;
}

$image = fetchImage($id);
if ($image["status"] !== 200 || !in_array($image["type"], ["image/jpeg", "image/png"], true)) {
	error_log("Couldn't fetch image {$id}: status {$image['status']}");
	http_response_code($image["status"] === 404 ? 404 : 502);
	exit;
}

// Images are named after their content, so never change
header("Cache-Control: private, max-age=31536000, immutable");
header("Content-Type: {$image['type']}");
echo $image["body"];
