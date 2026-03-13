<?php
/**
 * SelfHosted SMS for Magento 2
 *
 * @author    ApiToSMS <support@apitosms.com>
 * @copyright 2024 ApiToSMS
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace ApiToSMS\SMS\Api;

interface ApiClientInterface
{
    /**
     * Check if API is configured
     *
     * @return bool
     */
    public function isConfigured(): bool;

    /**
     * Send a single SMS message
     *
     * @param string $phone Phone number
     * @param string $message Message text
     * @return array
     */
    public function send(string $phone, string $message): array;

    /**
     * Send multiple SMS messages
     *
     * @param array $messages Array of ['phone' => '', 'message' => '']
     * @return array
     */
    public function sendBulk(array $messages): array;

    /**
     * Test API connection
     *
     * @param string|null $token Optional token to test
     * @return bool|string True on success, error message on failure
     */
    public function testConnection(?string $token = null);

    /**
     * Get pending messages from server
     *
     * @param int $limit
     * @return array
     */
    public function getMessages(int $limit = 20): array;

    /**
     * Update message status
     *
     * @param string $hash
     * @param int $status
     * @param string $device
     * @return array
     */
    public function updateStatus(string $hash, int $status, string $device = ''): array;
}
