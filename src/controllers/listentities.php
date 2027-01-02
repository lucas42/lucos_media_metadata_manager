<?php
require_once(__DIR__ . "/../api.php");
require_once(__DIR__ . "/../entities.php");
require_once(__DIR__ . "/error.php");

/** Renders a paginated list of albums or artists. */
function listEntities(string $type, $page) {
	$words = entityWords($type);
	try {
		$data = fetchFromApi("/v3/{$words['plural']}?page={$page}");
		$entities = $data[$words['plural']] ?? [];
		$totalPages = $data["totalPages"] ?? 1;
		$currentPage = $data["page"] ?? 1;
		require(__DIR__ . "/../views/entities.php");
	} catch (ApiError $error) {
		displayApiError($error, "Can't fetch {$words['plural']} from API.");
	}
}
