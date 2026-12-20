<?php

namespace Puzzley\SMS\Farazsms;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Puzzley\SMS\AbstractService;
use Puzzley\SMS\Enum;
use Illuminate\Support\Facades\Lang;
use Puzzley\SMS\Database\Models\Verify;
use Puzzley\SMS\Farazsms\Exception\ApiException;
use Puzzley\SMS\Exception\HttpException;

class Farazsms extends AbstractService
{
    const DEFAULT_BASE_URL = 'https://api.iranpayamak.com';
    const SIMPLE_SMS_PATH  = '/ws/v1/sms/simple';
    const PATTERN_SMS_PATH = '/ws/v1/sms/pattern';

    /**
     * @var string
     */
    protected $apiKey;

    /**
     * @var string
     */
    protected $numberFormat;

    public function __construct()
    {
        Lang::addNamespace('SMS', __DIR__ . '/../lang');

        $service = Enum::FARAZ_SMS;
        $this->service = $service;

        $this->apiKey = config("sms.$service.api_key", '');
        $this->baseUrl = rtrim(
            config("sms.$service.base_url", self::DEFAULT_BASE_URL) ?: self::DEFAULT_BASE_URL,
            '/'
        );
        $this->number = config("sms.$service.line_number")
            ?: config("sms.$service.service_numbers.default", '');
        $this->numberFormat = config("sms.$service.number_format", 'english') ?: 'english';
    }

    /**
     * @param string|array $receivers
     * @param string $message
     * @param int|string|null $date
     *
     * @return array
     *
     * @throws HttpException
     * @throws ApiException
     */
    private function sendRequest($receivers, $message, $date = null)
    {
        if (!is_array($receivers))
            $receivers = [$receivers];

        $payload = [
            'text'          => $message,
            'recipients'    => array_values($receivers),
            'line_number'   => $this->resolveLineNumber($this->number),
            'number_format' => $this->numberFormat,
        ];

        if ($date !== null) {
            $payload['schedule'] = $this->formatSchedule($date);
        }

        return $this->postJson(self::SIMPLE_SMS_PATH, $payload);
    }

    /**
     * @param string $receptor
     * @param string $patternCode
     * @param array $attributes
     *
     * @return array
     *
     * @throws HttpException
     * @throws ApiException
     */
    private function sendPatternRequest($receptor, $patternCode, array $attributes)
    {
        $from = config('sms.Farazsms.service_numbers.pattern')
            ?: config('sms.Farazsms.line_number')
            ?: $this->number;

        $payload = [
            'code'          => $patternCode,
            'recipient'     => $receptor,
            'attributes'    => $attributes,
            'line_number'   => $this->resolveLineNumber($from),
            'number_format' => $this->numberFormat,
        ];

        return $this->postJson(self::PATTERN_SMS_PATH, $payload);
    }

    /**
     * @param string $path
     * @param array $payload
     *
     * @return array
     *
     * @throws HttpException
     * @throws ApiException
     */
    private function postJson($path, array $payload)
    {
        $handler = curl_init($this->baseUrl . $path);
        curl_setopt($handler, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($handler, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($handler, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($handler, CURLOPT_HTTPHEADER, [
            'Api-Key: ' . $this->apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ]);
        curl_setopt($handler, CURLOPT_TIMEOUT, 30);

        $response  = curl_exec($handler);
        $curlErrno = curl_errno($handler);
        $curlError = curl_error($handler);
        $httpCode  = (int) curl_getinfo($handler, CURLINFO_HTTP_CODE);
        curl_close($handler);

        if ($response === false || $curlErrno) {
            throw new HttpException('Http Error: ' . $curlErrno . ' - ' . $curlError, 400);
        }

        $decoded = json_decode($response, true);
        $status  = is_array($decoded) ? ($decoded['status'] ?? null) : null;

        if ($httpCode < 200 || $httpCode >= 300 || $status !== 'success') {
            throw new ApiException('Exception', $httpCode ?: 400);
        }

        return $decoded;
    }

    /**
     * @param string $number
     *
     * @return string
     */
    private function resolveLineNumber($number)
    {
        $number = trim((string) $number);

        if (strpos($number, '+98') === 0) {
            $number = substr($number, 3);
        } elseif (strpos($number, '+') === 0) {
            $number = substr($number, 1);
        }

        return $number;
    }

    /**
     * @param int|string $date
     *
     * @return string
     */
    private function formatSchedule($date)
    {
        if (is_numeric($date)) {
            return date('Y-m-d H:i:s', (int) $date);
        }

        return (string) $date;
    }

    /**
     * @param string $token
     * @param string|null $token2
     * @param string|null $token3
     * @param array $extra
     *
     * @return array
     */
    private function buildPatternAttributes($token, $token2 = null, $token3 = null, array $extra = [])
    {
        $attributes = [];

        if (isset($extra['attributes']) && is_array($extra['attributes'])) {
            $attributes = $extra['attributes'];
            unset($extra['attributes']);
        }

        if ($token !== null && $token !== '') {
            if (!array_key_exists('code', $attributes)) {
                $attributes['code'] = (string) $token;
            }
            if (!array_key_exists('token', $attributes)) {
                $attributes['token'] = (string) $token;
            }
        }

        if ($token2 !== null) {
            $attributes['token2'] = (string) $token2;
        }
        if ($token3 !== null) {
            $attributes['token3'] = (string) $token3;
        }

        foreach ($extra as $key => $value) {
            if ($value === null) {
                continue;
            }
            $attributes[$key] = is_scalar($value) ? (string) $value : $value;
        }

        return $attributes;
    }

    public function sendVerifyCode($phoneNumber, $token, $template, $type = 'sms', $extra = [])
    {
        $code = $this->getToken();

        $verify = new Verify();
        $verify->code = $code;
        $verify->token = $token;

        if ($verify->save()) {
            try {
                $token2 = $extra['token2'] ?? null;
                $token3 = $extra['token3'] ?? null;

                $extraParams = [];
                foreach ($extra as $key => $value) {
                    if (strpos($key, 'token') === 0) {
                        $extraParams[$key] = $value;
                    }
                }

                $this->lookup($phoneNumber, $template, $code, $type, $token2, $token3, $extraParams);
            } catch (ApiException $e) {
                $verify->delete();
                throw new ApiException($e->getMessage(), $e->getCode());
            } catch (HttpException $e) {
                $verify->delete();
                throw new HttpException($e->getMessage(), $e->getCode());
            }
        } else {
            throw new \Exception('Error while saving model.', 0);
        }

        return $code;
    }

    public function lookup($receptor, $template, $token, $type = 'sms', $token2 = null, $token3 = null, array $extra = [])
    {
        $attributes = $this->buildPatternAttributes($token, $token2, $token3, $extra);
        $receptors  = is_array($receptor) ? $receptor : [$receptor];
        $result     = null;

        foreach ($receptors as $oneReceptor) {
            $result = $this->sendPatternRequest($oneReceptor, $template, $attributes);
        }

        return $result;
    }

    public function send($to, $message, $date = null)
    {
        try {
            $result = $this->sendRequest($to, $message, $date);
        } catch (ApiException $e) {
            throw new ApiException($e->getMessage(), $e->getCode());
        } catch (HttpException $e) {
            throw new HttpException($e->getMessage(), $e->getCode());
        }

        $data = $result['data'] ?? null;
        if (is_array($data) && isset($data['id'])) {
            return $data['id'];
        }
        if (is_numeric($data)) {
            return $data;
        }

        return true;
    }

    public function verify($code, $token)
    {
        try {
            $verify = Verify::whereCode($code)
            ->whereToken($token)
            ->firstOrFail();

            $verify->delete();

            return true;
        } catch (ModelNotFoundException $e) {
            return false;
        }
    }

    public function error($errorId)
    {
        return Lang::get('SMS::errors.' . Enum::FARAZ_SMS . '.' . (string) $errorId);
    }
    
    public function status($messageId) {}
    public function credit() {}
}
