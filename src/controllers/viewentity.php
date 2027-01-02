<?php
require_once(__DIR__ . "/../api.php");
require_once(__DIR__ . "/../entities.php");
require_once(__DIR__ . "/../images.php");
require_once(__DIR__ . "/error.php");
require_once(__DIR__ . "/searchtracks.php");

/**
 * Renders an album or artist, with the tracks tagged with it.
 *
 * Tracks are filtered by URI, which is stable, and shown in the API's order.
 */
function viewEntity(string $type, $id, $page) {
	$words = entityWords($type);
	try {
		$entity = fetchFromApi("/v3/{$words['plural']}/" . urlencode($id));
	} catch (ApiError $error) {
		if ($error->getCode() == 404) {
			displayError(404, "{$words['Title']} {$id} Not Found");
		} else {
			displayApiError($error, "Can't fetch {$type} from API.");
		}
		return;
	}

	$tracks = [];
	$totalPages = 1;
	$currentPage = 1;
	try {
		$params = http_build_query([
			"p.{$type}.uri" => $entity["uri"],
			"page"          => $page,
		]);
		$trackData = fetchFromApi("/v3/tracks?{$params}");
		$tracks = summariseTracks($trackData["tracks"] ?? []);
		$totalPages = $trackData["totalPages"] ?? 1;
		$currentPage = $trackData["page"] ?? 1;
	} catch (ApiError $error) {
		// The metadata is still useful without the track list
		$tracksError = $error->getMessage();
	}

	$imagePath = $type === "artist" ? artistImagePath($entity["image"] ?? null) : null;

	require(__DIR__ . "/../views/entity.php");
}
