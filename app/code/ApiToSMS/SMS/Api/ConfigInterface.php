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

interface ConfigInterface
{
    /**
     * Get API token
     *
     * @param int|null $storeId
     * @return string
     */
    public function getApiToken(?int $storeId = null): string;

    /**
     * Check if notifications are enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isNotificationsEnabled(?int $storeId = null): bool;

    /**
     * Get enabled order statuses
     *
     * @param int|null $storeId
     * @return array
     */
    public function getOrderStatuses(?int $storeId = null): array;

    /**
     * Get message template for status
     *
     * @param string $status
     * @param int|null $storeId
     * @return string
     */
    public function getTemplate(string $status, ?int $storeId = null): string;

    /**
     * Check if admin notifications are enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isAdminNotificationsEnabled(?int $storeId = null): bool;

    /**
     * Get admin phone number
     *
     * @param int|null $storeId
     * @return string
     */
    public function getAdminPhone(?int $storeId = null): string;

    /**
     * Check if debug mode is enabled
     *
     * @return bool
     */
    public function isDebugEnabled(): bool;

    /**
     * Get log retention days
     *
     * @return int
     */
    public function getLogRetentionDays(): int;
}
