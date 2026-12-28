<?php
require_once(__DIR__ . "/../api.php");
require_once(__DIR__ . "/../entities.php");
require_once(__DIR__ . "/error.php");

/**
 * Deletes an album or artist and redirects back to the list.
 * The API returns 409 if any tracks still reference it.
 */
function deleteEntity(string $type, $id) {
	$words = entityWords($type);
	if (!is_numeric($id)) {
		displayError(400, "Invalid {$type} id to delete");
		return;
	}
	try {
		fetchFromApi("/v3/{$words['plural']}/" . urlencode($id), "DELETE");
		header("Location: /{$words['plural']}?deleted={$type}", true, 303);
	} catch (ApiError $error) {
		if ($error->getCode() == 409) {
			displayError(409, "Can't delete this {$type} — one or more tracks still reference it. Remove the {$type} from those tracks first.");
		} else if ($error->getCode() == 404) {
			displayError(404, "{$words['Title']} {$id} Not Found");
		} else {
			displayApiError($error, "Error deleting {$type} in API.");
		}
	}
}
