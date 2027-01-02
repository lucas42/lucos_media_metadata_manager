<?php
require_once(__DIR__ . "/../api.php");
require_once(__DIR__ . "/../entities.php");
require_once(__DIR__ . "/error.php");

/**
 * The person URIs submitted by the form. lucos-search sends [["uri" => …]];
 * a plain <select> (if the component didn't load) sends a string.
 *
 * @return string[]
 */
function submittedPersonUris($value): array {
	$uris = array_map(
		fn($v) => is_array($v) ? ($v["uri"] ?? "") : $v,
		is_array($value) ? array_values($value) : [$value ?? ""]
	);
	return array_values(array_filter($uris, fn($uri) => is_string($uri) && $uri !== ""));
}

/** Saves an album's or artist's metadata, then redirects back to its page. */
function updateEntity(string $type, $id, array $postdata) {
	$words = entityWords($type);
	$name = isset($postdata["name"]) ? trim($postdata["name"]) : "";
	if ($name === "") {
		displayError(400, "{$words['Title']} name can't be empty");
		return;
	}
	$body = ["name" => $name];

	// personUri is only sent when the person was changed, so that renaming never touches the link
	if ($type === "artist" && isset($postdata["originalPersonUri"])) {
		$uris = submittedPersonUris($postdata["person"] ?? null);
		if (count($uris) > 1) {
			displayError(400, "An artist can only be one person. Go back and remove all but one.");
			return;
		}
		$personUri = $uris[0] ?? "";
		if ($personUri !== $postdata["originalPersonUri"]) {
			$body["personUri"] = $personUri;
		}
	}

	try {
		fetchFromApi("/v3/{$words['plural']}/" . urlencode($id), "PUT", $body);
		header("Location: /{$words['plural']}/{$id}?saved=true", true, 303);
	} catch (ApiError $error) {
		if ($error->getCode() == 409) {
			displayError(409, "There's already an {$type} with that name. To combine them, use merge instead.");
		} else if ($error->getCode() == 404) {
			displayError(404, "{$words['Title']} {$id} Not Found");
		} else {
			displayApiError($error, "Error updating {$type} in API.");
		}
	}
}
