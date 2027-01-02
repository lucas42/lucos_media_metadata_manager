<?php

use Firebase\JWT\JWT;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Runs the real album and artist scripts under PHP's built-in server, signed in,
 * to check that creating a record needs the session's CSRF token.
 */
class JsonCreateCsrfTest extends TestCase
{
	private const PORT = 8766;
	private static $server;
	private static string $dir;
	private static string $cookie;

	public static function setUpBeforeClass(): void
	{
		self::$dir = sys_get_temp_dir() . '/csrf-test-' . bin2hex(random_bytes(4));
		mkdir(self::$dir);

		$key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
		openssl_pkey_export($key, $privateKey);
		$ec = openssl_pkey_get_details($key)['ec'];
		$encode = fn($bytes) => rtrim(strtr(base64_encode(str_pad($bytes, 32, "\0", STR_PAD_LEFT)), '+/', '-_'), '=');
		file_put_contents(self::$dir . '/jwks.json', json_encode(['keys' => [
			['kty' => 'EC', 'crv' => 'P-256', 'kid' => 'test', 'alg' => 'ES256', 'x' => $encode($ec['x']), 'y' => $encode($ec['y'])],
		]]));
		$token = JWT::encode(
			['iss' => 'http://aithne.test', 'aud' => 'l42.eu', 'exp' => time() + 600, 'scopes' => ['media-metadata:read', 'media-metadata:write']],
			$privateKey, 'ES256', 'test'
		);
		file_put_contents(self::$dir . '/sess_testsession', 'csrf_token|s:9:"the-token";');
		self::$cookie = "aithne_session=$token; PHPSESSID=testsession";

		self::$server = proc_open(
			[PHP_BINARY, '-d', 'session.save_path=' . self::$dir, '-S', '127.0.0.1:' . self::PORT, '-t', __DIR__ . '/../../src/html'],
			[1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
			$pipes,
			null,
			// Nothing listens on port 1, so a request which gets as far as the API fails with a 502
			array_merge(getenv(), ['AITHNE_ORIGIN' => 'http://aithne.test', 'AITHNE_JWKS_URL' => self::$dir . '/jwks.json', 'MEDIA_API' => 'http://127.0.0.1:1'])
		);
		for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', self::PORT); $i++) {
			usleep(100000);
		}
	}

	public static function tearDownAfterClass(): void
	{
		proc_terminate(self::$server);
		array_map('unlink', glob(self::$dir . '/*'));
		rmdir(self::$dir);
	}

	private function create(string $script, array $headers): int
	{
		file_get_contents('http://127.0.0.1:' . self::PORT . "/$script", false, stream_context_create(['http' => [
			'method' => 'POST',
			'header' => array_merge(['Accept: application/json', 'Cookie: ' . self::$cookie], $headers),
			'content' => '{"name":"Test"}',
			'ignore_errors' => true,
		]]));
		return (int) explode(' ', http_get_last_response_headers()[0])[1];
	}

	public static function scripts(): array
	{
		return [['albums.php'], ['artists.php']];
	}

	#[DataProvider('scripts')]
	public function testRefusesMissingOrWrongToken(string $script): void
	{
		$this->assertSame(403, $this->create($script, ['Content-Type: text/plain']));
		$this->assertSame(403, $this->create($script, ['Content-Type: application/json', 'X-CSRF-Token: wrong']));
	}

	#[DataProvider('scripts')]
	public function testAcceptsSessionToken(string $script): void
	{
		$this->assertSame(502, $this->create($script, ['Content-Type: application/json', 'X-CSRF-Token: the-token']));
	}
}
