<?php
/**
 * SelfHosted SMS for Magento 2
 *
 * @author    ApiToSMS <support@apitosms.com>
 * @copyright 2024 ApiToSMS
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace ApiToSMS\SMS\Model;

use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\Serialize\Serializer\Json;
use Psr\Log\LoggerInterface;
use ApiToSMS\SMS\Api\ApiClientInterface;
use ApiToSMS\SMS\Api\ConfigInterface;

class ApiClient implements ApiClientInterface
{
    private const API_URL = 'https://apitosms.com';
    private const TIMEOUT = 30;

    /**
     * @var ConfigInterface
     */
    private $config;

    /**
     * @var Curl
     */
    private $curl;

    /**
     * @var Json
     */
    private $json;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var string
     */
    private $lastError = '';

    /**
     * @var array
     */
    private $lastResponse = [];

    /**
     * @param ConfigInterface $config
     * @param Curl $curl
     * @param Json $json
     * @param LoggerInterface $logger
     */
    public function __construct(
        ConfigInterface $config,
        Curl $curl,
        Json $json,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->curl = $curl;
        $this->json = $json;
        $this->logger = $logger;
    }

    /**
     * @inheritDoc
     */
    public function isConfigured(): bool
    {
        $token = $this->config->getApiToken();
        return !empty($token) && strlen($token) === 64;
    }

    /**
     * @inheritDoc
     */
    public function send(string $phone, string $message): array
    {
        return $this->sendBulk([
            ['phone' => $phone, 'message' => $message]
        ]);
    }

    /**
     * @inheritDoc
     */
    public function sendBulk(array $messages): array
    {
        if (!$this->isConfigured()) {
            return [
                'ok' => false,
                'error' => __('SelfHosted SMS API is not configured.')
            ];
        }

        if (empty($messages)) {
            return [
                'ok' => false,
                'error' => __('No messages to send.')
            ];
        }

        // Validate and prepare messages
        $prepared = [];
        foreach ($messages as $msg) {
            $phone = $this->sanitizePhone($msg['phone'] ?? '');
            $text = $msg['message'] ?? $msg['text'] ?? '';

            if (!$this->validatePhone($phone)) {
                continue;
            }

            if (empty($text)) {
                continue;
            }

            // Truncate message if too long
            if (strlen($text) > 1000) {
                $text = substr($text, 0, 1000);
            }

            $prepared[] = [
                'phone' => $phone,
                'message' => $text
            ];
        }

        if (empty($prepared)) {
            return [
                'ok' => false,
                'error' => __('All messages failed validation.')
            ];
        }

        return $this->request('queue', ['messages' => $prepared]);
    }

    /**
     * @inheritDoc
     */
    public function testConnection(?string $token = null)
    {
        $originalToken = $this->config->getApiToken();
        $testToken = $token ?: $originalToken;

        if (empty($testToken)) {
            return __('API token is required.');
        }

        $response = $this->request('get_messages', [], 'GET', ['limit' => 1], $testToken);

        if (isset($response['ok']) && $response['ok']) {
            return true;
        }

        return $response['error'] ?? __('Unknown error');
    }

    /**
     * @inheritDoc
     */
    public function getMessages(int $limit = 20): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => __('API not configured.')];
        }

        $limit = max(1, min(200, $limit));
        return $this->request('get_messages', [], 'GET', ['limit' => $limit]);
    }

    /**
     * @inheritDoc
     */
    public function updateStatus(string $hash, int $status, string $device = ''): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => __('API not configured.')];
        }

        $data = ['status' => $status];
        if (!empty($device)) {
            $data['device'] = substr($device, 0, 15);
        }

        return $this->request('status/' . $hash, $data);
    }

    /**
     * Make API request
     *
     * @param string $endpoint
     * @param array $body
     * @param string $method
     * @param array $query
     * @param string|null $token
     * @return array
     */
    private function request(
        string $endpoint,
        array $body = [],
        string $method = 'POST',
        array $query = [],
        ?string $token = null
    ): array {
        $token = $token ?: $this->config->getApiToken();
        $url = sprintf('%s/api/%s/%s', self::API_URL, $token, $endpoint);

        if (!empty($query)) {
            $url .= '?' . http_build_query($query);
        }

        try {
            $this->curl->setTimeout(self::TIMEOUT);
            $this->curl->setHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'ApiToSMS-Magento2/1.0.0'
            ]);

            if ($method === 'GET') {
                $this->curl->get($url);
            } else {
                $this->curl->post($url, $this->json->serialize($body));
            }

            $responseBody = $this->curl->getBody();
            $statusCode = $this->curl->getStatus();

            if ($this->config->isDebugEnabled()) {
                $this->logger->debug('ApiToSMS API Request', [
                    'endpoint' => $endpoint,
                    'method' => $method,
                    'status' => $statusCode,
                    'response' => $responseBody
                ]);
            }

            $data = $this->json->unserialize($responseBody);
            $this->lastResponse = $data;

            if ($statusCode >= 400) {
                $this->lastError = $data['error'] ?? __('API error: %1', $statusCode);
                return [
                    'ok' => false,
                    'error' => $this->lastError,
                    'status' => $statusCode
                ];
            }

            return $data;

        } catch (\Exception $e) {
            $this->lastError = $e->getMessage();
            $this->logger->error('ApiToSMS API Error', ['exception' => $e]);

            return [
                'ok' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Sanitize phone number
     *
     * @param string $phone
     * @return string
     */
    public function sanitizePhone(string $phone): string
    {
        // Remove all non-numeric characters except leading +
        $phone = preg_replace('/[^0-9+]/', '', $phone);

        // Ensure only one + at the start
        if (strpos($phone, '+') !== false) {
            $phone = '+' . str_replace('+', '', $phone);
        }

        return $phone;
    }

    /**
     * Validate phone number
     *
     * @param string $phone
     * @return bool
     */
    public function validatePhone(string $phone): bool
    {
        return (bool) preg_match('/^\+?[0-9]{6,20}$/', $phone);
    }

    /**
     * Get last error
     *
     * @return string
     */
    public function getLastError(): string
    {
        return $this->lastError;
    }

    /**
     * Get last response
     *
     * @return array
     */
    public function getLastResponse(): array
    {
        return $this->lastResponse;
    }
}
