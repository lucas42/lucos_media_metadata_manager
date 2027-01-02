<?php
/**
 * Request routing for /albums and /artists.
 */

require_once(__DIR__ . "/conneg.php");
require_once(__DIR__ . "/entities.php");

/** JSON proxy used by the tom-select search fields on the track page. */
function handleEntitySearchProxy(array $words): void
{
	require_once(__DIR__ . "/api.php");

	header('Content-Type: application/json; charset=utf-8');
	$method = $_SERVER['REQUEST_METHOD'];
	$basePath = "/v3/{$words['plural']}";

	try {
		if ($method === 'GET') {
			requireScope("media-metadata:read");
			$params = [];
			if (isset($_GET['q']) && $_GET['q'] !== '') $params[] = 'q=' . urlencode($_GET['q']);
			if (isset($_GET['page']) && $_GET['page'] !== '') $params[] = 'page=' . urlencode($_GET['page']);
			echo json_encode(fetchFromApi($basePath . ($params ? '?' . implode('&', $params) : '')));
		} elseif ($method === 'POST') {
			requireScope("media-metadata:write");
			$input = json_decode(file_get_contents('php://input'), true) ?? [];
			$data = fetchFromApi($basePath, 'POST', ['name' => trim($input['name'] ?? '')]);
			http_response_code(201);
			echo json_encode($data);
		} else {
			http_response_code(405);
			header('Allow: GET, POST');
			echo json_encode(['error' => 'Method not allowed']);
		}
	} catch (ApiError $e) {
		http_response_code(502);
		echo json_encode(['error' => $e->getMessage()]);
	}
}

function handleEntityRequest(string $type): void
{
	$words = entityWords($type);
	$urlparts = explode('/', $_SERVER['PHP_SELF']);
	$id = (count($urlparts) > 2 && $urlparts[2] !== '') ? $urlparts[2] : null;
	$subpath = (count($urlparts) > 3) ? $urlparts[3] : null;
	$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

	// Requests for RDF are handed off to the media API, as for tracks.
	if (is_numeric($id) && !$subpath && $_SERVER['REQUEST_METHOD'] === 'GET' && choose_rdf_over_html()) {
		header("Location: " . getenv("MEDIA_API") . "/v3/{$words['plural']}/{$id}");
		return;
	}

	if ($id === null && choose_json_over_html()) {
		handleEntitySearchProxy($words);
		return;
	}

	requireScope("media-metadata:read");
	require_once(__DIR__ . "/csrf.php");
	require_once(__DIR__ . "/controllers/error.php");
	require_once(__DIR__ . "/controllers/listentities.php");
	require_once(__DIR__ . "/controllers/viewentity.php");
	require_once(__DIR__ . "/controllers/updateentity.php");
	require_once(__DIR__ . "/controllers/deleteentity.php");
	require_once(__DIR__ . "/controllers/mergeentities.php");

	$page = empty($_GET['page']) ? null : $_GET['page'];
	if (!is_numeric($page) || $page < 1) $page = "1";

	if ($id === "merge") {
		requireScope("media-metadata:write");
		if ($isPost) {
			verifyCsrfToken();
			mergeEntities($type, $_POST);
		} else {
			showMergeEntities($type, $_GET);
		}
	} elseif ($id === null) {
		// List page, or the home page's lookup-by-id form
		$lookup = $_GET["{$type}id"] ?? "";
		if ($lookup !== "") {
			header("Location: /{$words['plural']}/" . urlencode($lookup));
		} else {
			listEntities($type, $page);
		}
	} elseif (!is_numeric($id)) {
		displayError(404, "Need to provide a numerical {$type} id in the URL");
	} elseif (!$subpath) {
		if ($isPost) {
			requireScope("media-metadata:write");
			verifyCsrfToken();
			updateEntity($type, $id, $_POST);
		} else {
			viewEntity($type, $id, $page);
		}
	} elseif ($subpath === "delete") {
		if ($isPost) {
			requireScope("media-metadata:write");
			verifyCsrfToken();
			deleteEntity($type, $id);
		} else {
			header("Allow: POST");
			displayError(405, "Delete endpoint needs a POST request");
		}
	} else {
		displayError(404, "{$words['Title']} subpath $subpath not recognised");
	}
}
