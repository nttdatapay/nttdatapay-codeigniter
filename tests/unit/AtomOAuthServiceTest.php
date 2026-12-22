<?php

use App\Libraries\AtomPay\AtomOAuthService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AtomOAuthServiceTest extends CIUnitTestCase
{
    private static int $port = 18073;

    /** @var resource|null */
    private static $serverProcess;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        $router = __DIR__ . '/../_support/Libraries/oauth-mock-server.php';
        $logFile = sys_get_temp_dir() . '/atom-oauth-mock-server.log';

        self::$serverProcess = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, $router],
            [1 => ['file', $logFile, 'w'], 2 => ['file', $logFile, 'w']],
            $pipes
        );

        $deadline = microtime(true) + 5;

        while (microtime(true) < $deadline) {
            $conn = @fsockopen('127.0.0.1', self::$port, $errno, $errstr, 0.2);

            if ($conn) {
                fclose($conn);

                return;
            }

            usleep(100000);
        }

        self::fail('Mock OAuth server did not start on port ' . self::$port);
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$serverProcess !== null) {
            proc_terminate(self::$serverProcess);
            proc_close(self::$serverProcess);
        }

        parent::tearDownAfterClass();
    }

    private function baseUrl(string $path = ''): string
    {
        return 'http://127.0.0.1:' . self::$port . ($path !== '' ? '/' . $path : '');
    }

    public function testSuccessfulTokenResponseIsNormalized(): void
    {
        $service = new AtomOAuthService();

        $result = $service->getAccessToken($this->baseUrl(), 'MERCH123', 'client-secret');

        $this->assertTrue($result['success']);
        $this->assertSame('abc123', $result['access_token']);
        $this->assertSame('Bearer', $result['token_type']);
        $this->assertSame(3600, $result['expires_in']);
    }

    public function testRequestUrlAndAuthorizationHeaderAreBuiltCorrectly(): void
    {
        $service = new AtomOAuthService();

        $result = $service->getAccessToken($this->baseUrl('reflect'), 'MERCH123', 'client-secret');

        $expectedAuth = 'Basic ' . base64_encode('MERCH123:client-secret');

        $this->assertTrue($result['success']);
        $this->assertSame('MERCH123|' . $expectedAuth, $result['access_token']);
    }

    public function testNon200ResponseNormalizesToError(): void
    {
        $service = new AtomOAuthService();

        $result = $service->getAccessToken($this->baseUrl('http-error'), 'MERCH123', 'client-secret');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('HTTP Error: 500', $result['error']);
    }

    public function testInvalidJsonResponseNormalizesToError(): void
    {
        $service = new AtomOAuthService();

        $result = $service->getAccessToken($this->baseUrl('bad-json'), 'MERCH123', 'client-secret');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Failed to parse JSON response', $result['error']);
    }

    public function testMissingAccessTokenNormalizesToError(): void
    {
        $service = new AtomOAuthService();

        $result = $service->getAccessToken($this->baseUrl('no-token'), 'MERCH123', 'client-secret');

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Access token not found in response', $result['error']);
    }
}
