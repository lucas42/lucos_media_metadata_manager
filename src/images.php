<?php
/**
 * Passes images from lucos_images, which needs a login, on to the browser.
 */

const IMAGES_ORIGIN = "https://images.l42.eu";

/** The path on this system for an image URL, or null if it shouldn't be shown. */
function artistImagePath(?string $url): ?string {
	$prefix = IMAGES_ORIGIN . "/images/";
	if (!getenv("KEY_LUCOS_IMAGES") || $url === null || !str_starts_with($url, $prefix)) return null;
	$id = substr($url, strlen($prefix));
	return isImageId($id) ? "/images/{$id}" : null;
}

function isImageId(string $id): bool {
	return preg_match('/\A[0-9a-f]{64}\z/', $id) === 1;
}

/**
 * Fetches an image with this system's credential, without following redirects.
 * $origin is only ever overridden by tests.
 *
 * @return array{status:int, type:?string, body:string}
 */
function fetchImage(string $id, string $origin = IMAGES_ORIGIN): array {
	$user = getenv("SYSTEM") . "-" . getenv("ENVIRONMENT");
	$context = stream_context_create(["http" => [
		"header" => "Authorization: Basic " . base64_encode($user . ":" . getenv("KEY_LUCOS_IMAGES")),
		"follow_location" => 0,
		"ignore_errors" => true,
		"timeout" => 5,
	]]);
	$body = @file_get_contents("{$origin}/images/{$id}", false, $context);
	$headers = http_get_last_response_headers() ?? [];
	if ($body === false || !$headers) {
		return ["status" => 0, "type" => null, "body" => ""];
	}
	$status = (int)(explode(" ", $headers[0])[1] ?? 0);
	$type = null;
	foreach ($headers as $header) {
		if (stripos($header, "Content-Type:") === 0) $type = strtolower(trim(substr($header, 13)));
	}
	return ["status" => $status, "type" => $type, "body" => $body];
}
