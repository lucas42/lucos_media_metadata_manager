<?php
require_once(__DIR__ . "/../formfields.php");
require_once(__DIR__ . "/../api.php");

/**
 * Converts form post data for a single tag field to V3 format.
 * Each field type determines how values map to {"name": ..., "uri": ...} objects.
 *
 * Search fields: lucos-search injects indexed structured pairs via the formdata
 * event, so PHP parses field[N][uri] / field[N][name] into nested arrays directly.
 * Multi-text fields: form sends arrays of names → [{"name": name}, ...]
 * Other fields: form sends a single name → [{"name": value}]
 */
function formValueToV3($value, $fieldConfig) {
	$type = $fieldConfig["type"] ?? "text";
	$isUriField = $type === "search";
	$isAlbumSearch = $type === "album-search";
	$isArtistSearch = $type === "artist-search";

	if (is_array($value)) {
		$result = [];
		foreach (array_values($value) as $v) {
			if ($v === "" || $v === null) continue;
			if ($isUriField && is_array($v)) {
				// Indexed structured format from lucos-search: ['uri' => ..., 'name' => ...]
				// Created (inline) entries emit only [name]; selected entries emit both.
				$uri = $v['uri'] ?? '';
				$name = $v['name'] ?? '';
				if ($uri === '' && $name === '') continue;  // skip truly empty entries
				if ($uri === '') {
					$result[] = ["name" => $name];  // created entry: name-only; API resolves URI
				} else if ($name !== '') {
					$result[] = ["name" => $name, "uri" => $uri];  // selected entry with name
				} else {
					$result[] = ["uri" => $uri];  // URI-only entry; API resolves name at write time
				}
			} else {
				$result[] = ["name" => $v];
			}
		}
		return $result;
	}

	if ($value === "" || $value === null) {
		return [];
	}

	if ($isAlbumSearch || $isArtistSearch) {
		// Submit URI only; the API resolves the name from the URI at write time
		return [["uri" => $value]];
	}

	if ($isUriField) {
		return [["name" => $value, "uri" => $value]];
	}

	return [["name" => $value]];
}

/**
 * Builds the v3 PATCH body from form post data.
 * Only predicates with a form field are included, so any other predicate stored
 * on the track is left untouched by the API (PATCH only replaces predicates it is given).
 */
function buildTrackUpdateData($postdata) {
	$api_data = array();
	$api_data["collections"] = [];
	if (isset($postdata["collections"])) {
		foreach($postdata["collections"] as $slug) {
			$api_data["collections"][] = [
				"slug" => $slug,
			];
		}
		unset($postdata["collections"]);
	}
	$tags = array();
	$fieldConfig = getTagFields();
	foreach (getTagKeys() as $key) {
		$tags[$key] = formValueToV3($postdata[$key] ?? null, $fieldConfig[$key] ?? []);
	}
	$api_data["tags"] = $tags;
	return $api_data;
}

/**
 * Updates the metadata of a given track id
 * Sets the value to of each field to the value in $postdata for that key
 **/
function updateTrack($trackid, $postdata) {
	$api_data = buildTrackUpdateData($postdata);

	try {
		fetchFromApi("/v3/tracks/{$trackid}", "PATCH", $api_data);
		header("Location: /tracks/{$trackid}?saved=true", true, 303);
	} catch (ApiError $error) {
		displayApiError($error, "Error updating track in API.");
	}
}
