<?php

declare(strict_types=1);

namespace Tests\Unit;

use Firebase\JWT\JWT;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/images.php';

/**
 * Runs the artist pages and image route over HTTP, against a fake media API.
 */
class EntityPagesTest extends TestCase
{
	private const PERSON = "https://eolas.l42.eu/metadata/person/463/";
	private const IMAGE_ID = "0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef";

	private static string $dir;
	private static array $servers = [];
	private static string $app;
	private static string $fake;
	private static $privateKey;
	private array $cookies = [];

	public static function setUpBeforeClass(): void
	{
		self::$dir = sys_get_temp_dir() . "/entity-pages-" . bin2hex(random_bytes(6));
		mkdir(self::$dir);
		self::$privateKey = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
		$key = openssl_pkey_get_details(self::$privateKey)['ec'];
		$encode = fn($v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
		file_put_contents(self::$dir . "/jwks.json", json_encode(["keys" => [[
			"kty" => "EC", "crv" => "P-256", "kid" => "test", "alg" => "ES256",
			"x" => $encode($key['x']), "y" => $encode($key['y']),
		]]]));

		self::$fake = self::serve("fake-api.php", ["FAKE_DIR" => self::$dir]);
		self::$app = self::serve("app-router.php", [
			"MEDIA_API" => self::$fake,
			"KEY_LUCOS_MEDIA_METADATA_API" => "apikey",
			"KEY_LUCOS_IMAGES" => "imagekey",
			"AITHNE_ORIGIN" => "https://aithne.example",
			"AITHNE_JWKS_URL" => self::$fake . "/jwks",
			"ENVIRONMENT" => "test",
		]);
	}

	private static function serve(string $router, array $env): string
	{
		$socket = stream_socket_server("tcp://127.0.0.1:0");
		$address = stream_socket_get_name($socket, false);
		fclose($socket);
		self::$servers[] = proc_open(
			[PHP_BINARY, "-d", "output_buffering=4096", "-S", $address, __DIR__ . "/../fixtures/$router"],
			[1 => ["file", "/dev/null", "w"], 2 => ["file", self::$dir . "/$router.log", "w"]],
			$pipes, null, $env + getenv()
		);
		for ($i = 0; $i < 500 && !@fsockopen("127.0.0.1", (int)explode(":", $address)[1]); $i++) usleep(20000);
		return "http://$address";
	}

	public static function tearDownAfterClass(): void
	{
		foreach (self::$servers as $server) {
			proc_terminate($server);
			proc_close($server);
		}
		array_map('unlink', glob(self::$dir . "/*"));
		rmdir(self::$dir);
	}

	protected function setUp(): void
	{
		@unlink(self::$dir . "/requests.jsonl");
		$this->signIn(["media-metadata:read", "media-metadata:write"]);
		$this->fakeApi();
	}

	private function signIn(array $scopes): void
	{
		openssl_pkey_export(self::$privateKey, $pem);
		$this->cookies = ["aithne_session" => JWT::encode([
			"iss" => "https://aithne.example", "aud" => ["l42.eu"], "exp" => time() + 600, "scopes" => $scopes,
		], $pem, "ES256", "test")];
	}

	private function artist(int $id, string $name, array $extra = []): array
	{
		return ["id" => $id, "name" => $name, "uri" => "https://manager.example/artists/$id"] + $extra;
	}

	private function fakeApi(array $overrides = []): void
	{
		file_put_contents(self::$dir . "/responses.json", json_encode($overrides + [
			"GET /jwks" => ["body" => file_get_contents(self::$dir . "/jwks.json")],
			"GET /v3/artists" => ["body" => ["artists" => [$this->artist(241, "John Williams")], "page" => 1, "totalPages" => 2]],
			"GET /v3/artists/241" => ["body" => $this->artist(241, "John Williams")],
			"PUT /v3/artists/241" => ["body" => $this->artist(241, "John Williams")],
			"DELETE /v3/artists/241" => ["status" => 204],
			"GET /v3/artists/7" => ["body" => $this->artist(7, "J. Williams", ["personUri" => self::PERSON])],
			"POST /v3/artists/merge" => ["body" => $this->artist(241, "John Williams")],
			"GET /v3/tracks" => ["body" => ["tracks" => [], "page" => 1, "totalPages" => 1, "totalTracks" => 0]],
		]));
	}

	/** @return array{status:int, headers:array<string,string>, body:string} */
	private function request(string $method, string $path, ?array $form = null, string $accept = "text/html"): array
	{
		$cookie = implode("; ", array_map(fn($k, $v) => "$k=$v", array_keys($this->cookies), $this->cookies));
		$headers = ["Accept: $accept", "Cookie: $cookie"];
		if ($form !== null) $headers[] = "Content-Type: application/x-www-form-urlencoded";
		$body = file_get_contents(self::$app . $path, false, stream_context_create(["http" => [
			"method" => $method, "header" => $headers, "ignore_errors" => true, "follow_location" => 0,
			"content" => $form === null ? null : http_build_query($form),
		]]));
		$responseHeaders = [];
		$raw = http_get_last_response_headers();
		foreach (array_slice($raw, 1) as $header) {
			[$name, $value] = explode(":", $header, 2);
			$name = strtolower($name);
			$responseHeaders[$name] = trim($value);
			if ($name === "set-cookie" && preg_match('/^PHPSESSID=([^;]+)/', trim($value), $m)) $this->cookies["PHPSESSID"] = $m[1];
		}
		return ["status" => (int)explode(" ", $raw[0])[1], "headers" => $responseHeaders, "body" => $body];
	}

	private function csrfToken(): string
	{
		preg_match('/name="csrf_token" value="([0-9a-f]+)"/', $this->request("GET", "/artists/241")["body"], $matches);
		return $matches[1];
	}

	private function apiRequests(string $method): array
	{
		$lines = @file(self::$dir . "/requests.jsonl") ?: [];
		return array_values(array_filter(array_map(fn($l) => json_decode($l, true), $lines), fn($r) => $r["method"] === $method));
	}

	private function save(array $form): array
	{
		$token = $this->csrfToken();
		return $this->request("POST", "/artists/241", $form + ["csrf_token" => $token, "name" => "John Williams"]);
	}

	public function testListsArtistsWithPages(): void
	{
		$response = $this->request("GET", "/artists");
		$this->assertSame(200, $response["status"]);
		$this->assertStringContainsString('href="/artists/241">John Williams</a>', $response["body"]);
		$this->assertStringContainsString('href="/artists?page=2"', $response["body"]);
	}

	public function testStillAnswersJsonSearch(): void
	{
		$response = $this->request("GET", "/artists?q=will", accept: "application/json");
		$this->assertSame("John Williams", json_decode($response["body"], true)["artists"][0]["name"]);
		$this->assertSame(["q" => "will"], $this->apiRequests("GET")[0]["query"]);
	}

	public function testViewsArtistAndTheirTracks(): void
	{
		$response = $this->request("GET", "/artists/241");
		$this->assertSame(200, $response["status"]);
		$this->assertStringContainsString("<h1>John Williams</h1>", $response["body"]);
		$this->assertSame("https://manager.example/artists/241", $this->apiRequests("GET")[1]["query"]["p_artist_uri"]);
		$this->assertStringNotContainsString('class="entity-image"', $response["body"]);
	}

	public function testShowsAnImageFromLucosImages(): void
	{
		$this->fakeApi(["GET /v3/artists/241" => ["body" => $this->artist(241, "John Williams", [
			"image" => "https://images.l42.eu/images/" . self::IMAGE_ID,
		])]]);
		$body = $this->request("GET", "/artists/241")["body"];
		$this->assertStringContainsString('<img src="/images/' . self::IMAGE_ID . '" alt=""', $body);
	}

	public function testIgnoresImagesFromElsewhere(): void
	{
		foreach (["https://images.l42.eu.example.com/images/", "http://images.l42.eu/images/", "https://images.l42.eu:8443/images/"] as $prefix) {
			$this->fakeApi(["GET /v3/artists/241" => ["body" => $this->artist(241, "John Williams", ["image" => $prefix . self::IMAGE_ID])]]);
			$this->assertStringNotContainsString("<img", $this->request("GET", "/artists/241")["body"], $prefix);
		}
	}

	public function testRedirectsRdfToTheApi(): void
	{
		$response = $this->request("GET", "/artists/241", accept: "text/turtle");
		$this->assertSame(302, $response["status"]);
		$this->assertSame(self::$fake . "/v3/artists/241", $response["headers"]["location"]);
	}

	public function testRenamingLeavesPersonAndImageAlone(): void
	{
		$response = $this->save([
			"name" => "John T. Williams",
			"originalPersonUri" => self::PERSON,
			"person" => [["uri" => self::PERSON, "name" => "John Williams"]],
		]);
		$this->assertSame(303, $response["status"]);
		$this->assertSame(["name" => "John T. Williams"], $this->apiRequests("PUT")[0]["body"]);
	}

	public function testLinksAPerson(): void
	{
		$this->save(["originalPersonUri" => "", "person" => [["uri" => self::PERSON, "name" => "John Williams"]]]);
		$this->assertSame(self::PERSON, $this->apiRequests("PUT")[0]["body"]["personUri"]);
	}

	public function testUnlinksAPerson(): void
	{
		// lucos-search sends nothing at all for an empty field
		$this->save(["originalPersonUri" => self::PERSON]);
		$this->assertSame("", $this->apiRequests("PUT")[0]["body"]["personUri"]);
	}

	public function testRefusesTwoPeople(): void
	{
		$response = $this->save(["originalPersonUri" => "", "person" => [["uri" => self::PERSON], ["uri" => self::PERSON . "2"]]]);
		$this->assertSame(400, $response["status"]);
		$this->assertSame([], $this->apiRequests("PUT"));
	}

	public function testMergesArtists(): void
	{
		$review = $this->request("GET", "/artists/merge?targetId=241&sourceIds%5B0%5D=7&confirm=1");
		$this->assertStringContainsString("Links to people aren't carried over from: J. Williams", $review["body"]);
		$response = $this->request("POST", "/artists/merge", ["csrf_token" => $this->csrfToken(), "targetId" => 241, "sourceIds" => [7]]);
		$this->assertSame(303, $response["status"]);
		$this->assertSame(["targetId" => 241, "sourceIds" => [7]], $this->apiRequests("POST")[0]["body"]);
	}

	public function testDeletesAnArtist(): void
	{
		$response = $this->request("POST", "/artists/241/delete", ["csrf_token" => $this->csrfToken()]);
		$this->assertSame("/artists?deleted=artist", $response["headers"]["location"]);
		$this->assertSame("/v3/artists/241", $this->apiRequests("DELETE")[0]["path"]);
	}

	public function testChangesNeedACsrfToken(): void
	{
		foreach (["/artists/241", "/artists/241/delete", "/artists/merge"] as $path) {
			$this->assertSame(403, $this->request("POST", $path, ["name" => "x"])["status"], $path);
		}
		$this->assertSame([], array_merge($this->apiRequests("PUT"), $this->apiRequests("POST"), $this->apiRequests("DELETE")));
	}

	public function testChangesNeedTheWriteScope(): void
	{
		$token = $this->csrfToken();
		$this->signIn(["media-metadata:read"]);
		foreach (["/artists/241", "/artists/241/delete", "/artists/merge"] as $path) {
			$this->assertSame(403, $this->request("POST", $path, ["csrf_token" => $token, "name" => "x"])["status"], $path);
		}
		$this->assertStringNotContainsString('id="entityform"', $this->request("GET", "/artists/241")["body"]);
		$this->assertSame([], array_merge($this->apiRequests("PUT"), $this->apiRequests("POST"), $this->apiRequests("DELETE")));
	}

	public function testImageRouteNeedsTheReadScope(): void
	{
		$this->signIn([]);
		$this->assertSame(403, $this->request("GET", "/images/" . self::IMAGE_ID)["status"]);
		$this->cookies = [];
		$this->assertSame(302, $this->request("GET", "/images/" . self::IMAGE_ID)["status"]);
	}

	public function testImageRouteRefusesOtherIds(): void
	{
		foreach (["abc", strtoupper(self::IMAGE_ID), self::IMAGE_ID . "0", "..%2F_info", ""] as $id) {
			$response = $this->request("GET", "/images/$id");
			$this->assertSame(404, $response["status"], $id);
			$this->assertSame("private, no-store", $response["headers"]["cache-control"]);
			$this->assertSame("nosniff", $response["headers"]["x-content-type-options"]);
		}
	}

	public function testImageFetchSendsTheCredential(): void
	{
		$this->fakeApi(["GET /images/" . self::IMAGE_ID => ["body" => "jpeg", "headers" => ["Content-Type: image/jpeg"]]]);
		putenv("KEY_LUCOS_IMAGES=imagekey");
		putenv("SYSTEM=lucos_media_metadata_manager");
		putenv("ENVIRONMENT=test");
		$image = fetchImage(self::IMAGE_ID, self::$fake);
		putenv("KEY_LUCOS_IMAGES");
		$this->assertSame(["status" => 200, "type" => "image/jpeg", "body" => "jpeg"], $image);
		$this->assertSame("Basic " . base64_encode("lucos_media_metadata_manager-test:imagekey"), $this->apiRequests("GET")[0]["auth"]);
	}

	public function testImageFetchDoesNotFollowRedirects(): void
	{
		$this->fakeApi(["GET /images/" . self::IMAGE_ID => ["status" => 302, "headers" => ["Location: /elsewhere"]]]);
		$this->assertSame(302, fetchImage(self::IMAGE_ID, self::$fake)["status"]);
		$this->assertSame(["/images/" . self::IMAGE_ID], array_column($this->apiRequests("GET"), "path"));
	}
}
