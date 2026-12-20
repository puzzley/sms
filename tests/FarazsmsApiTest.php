<?php

namespace Puzzley\SMS\Tests;

use PHPUnit\Framework\TestCase;
use Puzzley\SMS\Exception\HttpException;
use Puzzley\SMS\Farazsms\Exception\ApiException;
use Puzzley\SMS\Farazsms\Farazsms;

class FarazsmsApiTest extends TestCase
{
    /** @var resource|null */
    private static $serverProcess;

    /** @var string */
    private static $baseUrl;

    /** @var string */
    private static $recordFile;

    public static function setUpBeforeClass(): void
    {
        self::$recordFile = sys_get_temp_dir() . '/puzzley_farazsms_mock_last.json';
        $port = self::findAvailablePort();
        self::$baseUrl = 'http://127.0.0.1:' . $port;

        $command = sprintf(
            'php -S 127.0.0.1:%d %s',
            $port,
            escapeshellarg(__DIR__ . '/mock_farazsms_server.php')
        );

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', sys_get_temp_dir() . '/puzzley_farazsms_mock_stdout.log', 'w'],
            2 => ['file', sys_get_temp_dir() . '/puzzley_farazsms_mock_stderr.log', 'w'],
        ];

        self::$serverProcess = proc_open($command, $descriptors, $pipes, __DIR__);
        if (!is_resource(self::$serverProcess)) {
            self::fail('Unable to start FarazSMS mock server.');
        }

        self::waitForServer(self::$baseUrl);
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$serverProcess)) {
            proc_terminate(self::$serverProcess);
            proc_close(self::$serverProcess);
        }
    }

    protected function setUp(): void
    {
        if (is_file(self::$recordFile)) {
            unlink(self::$recordFile);
        }

        $GLOBALS['sms_test_config'] = [
            'sms' => [
                'Farazsms' => [
                    'api_key'       => 'test-api-key',
                    'base_url'      => self::$baseUrl,
                    'line_number'   => '3000505',
                    'number_format' => 'english',
                    'service_numbers' => [
                        'default' => '3000505',
                        'pattern' => '3000505',
                    ],
                ],
            ],
        ];
    }

    public function testSimpleSmsUsesApiKeyHeaderAndOfficialPayload()
    {
        $driver = new Farazsms();
        $result = $driver->send('09120000000', 'Message text');

        $this->assertSame(12345, $result);

        $request = $this->lastRequest();
        $this->assertSame('POST', $request['method']);
        $this->assertSame('/ws/v1/sms/simple', $request['uri']);
        $this->assertSame('test-api-key', $this->header($request, 'Api-Key'));
        $this->assertSame('application/json', $this->header($request, 'Content-Type'));
        $this->assertSame('application/json', $this->header($request, 'Accept'));
        $this->assertSame([
            'text'          => 'Message text',
            'recipients'    => ['09120000000'],
            'line_number'   => '3000505',
            'number_format' => 'english',
        ], $request['body']);
        $this->assertArrayNotHasKey('uname', $request['body']);
        $this->assertArrayNotHasKey('pass', $request['body']);
    }

    public function testBulkSmsSendsRecipientArray()
    {
        $driver = new Farazsms();
        $driver->send(['09120000000', '09120000001'], 'Bulk message');

        $request = $this->lastRequest();
        $this->assertSame('/ws/v1/sms/simple', $request['uri']);
        $this->assertSame(['09120000000', '09120000001'], $request['body']['recipients']);
    }

    public function testPatternSmsUsesOfficialPatternEndpoint()
    {
        $driver = new Farazsms();
        $result = $driver->lookup('09120000000', 'pattern_code', '12345');

        $this->assertSame('success', $result['status']);
        $this->assertSame(12345, $result['data']['id']);

        $request = $this->lastRequest();
        $this->assertSame('POST', $request['method']);
        $this->assertSame('/ws/v1/sms/pattern', $request['uri']);
        $this->assertSame('test-api-key', $this->header($request, 'Api-Key'));
        $this->assertSame('pattern_code', $request['body']['code']);
        $this->assertSame('09120000000', $request['body']['recipient']);
        $this->assertSame('3000505', $request['body']['line_number']);
        $this->assertSame('english', $request['body']['number_format']);
        $this->assertSame('12345', $request['body']['attributes']['code']);
        $this->assertArrayNotHasKey('username', $request['body']);
        $this->assertArrayNotHasKey('password', $request['body']);
    }

    public function testUnauthorizedApiKeyThrowsApiException()
    {
        $GLOBALS['sms_test_config']['sms']['Farazsms']['api_key'] = 'wrong-key';

        $this->expectException(ApiException::class);

        $driver = new Farazsms();
        $driver->send('09120000000', 'Message text');
    }

    public function testUnreachableHostThrowsHttpException()
    {
        $GLOBALS['sms_test_config']['sms']['Farazsms']['base_url'] = 'http://127.0.0.1:1';

        $this->expectException(HttpException::class);

        $driver = new Farazsms();
        $driver->send('09120000000', 'Message text');
    }

    public function testDriverSourceUsesOfficialRestApi()
    {
        $source = file_get_contents(dirname(__DIR__) . '/src/Farazsms/Farazsms.php');

        $this->assertStringContainsString('https://api.iranpayamak.com', $source);
        $this->assertStringContainsString('Api-Key:', $source);
        $this->assertStringContainsString('/ws/v1/sms/simple', $source);
        $this->assertStringContainsString('/ws/v1/sms/pattern', $source);
        $this->assertStringNotContainsString("'uname'", $source);
        $this->assertStringNotContainsString("'pass'", $source);
        $this->assertStringNotContainsString('username=', $source);
        $this->assertStringNotContainsString('password=', $source);
    }

    private function lastRequest()
    {
        $this->assertFileExists(self::$recordFile);

        return json_decode(file_get_contents(self::$recordFile), true);
    }

    private function header(array $request, $name)
    {
        foreach ($request['headers'] as $headerName => $value) {
            if (strcasecmp($headerName, $name) === 0) {
                return $value;
            }
        }

        return null;
    }

    private static function findAvailablePort()
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($socket === false) {
            self::fail('Unable to allocate a local port: ' . $errstr);
        }

        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr(strrchr($address, ':'), 1);
    }

    private static function waitForServer($baseUrl)
    {
        $deadline = microtime(true) + 5;
        while (microtime(true) < $deadline) {
            $handler = curl_init($baseUrl . '/ws/v1/sms/simple');
            curl_setopt($handler, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($handler, CURLOPT_TIMEOUT, 1);
            $response = curl_exec($handler);
            $code = curl_getinfo($handler, CURLINFO_HTTP_CODE);
            curl_close($handler);

            if ($response !== false && $code > 0) {
                return;
            }

            usleep(50000);
        }

        self::fail('FarazSMS mock server did not start.');
    }
}
