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

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;
use ApiToSMS\SMS\Api\ConfigInterface;

class Config implements ConfigInterface
{
    private const XML_PATH_API_TOKEN = 'apitosms/api/token';
    private const XML_PATH_NOTIFICATIONS_ENABLED = 'apitosms/notifications/enabled';
    private const XML_PATH_ORDER_STATUSES = 'apitosms/notifications/order_statuses';
    private const XML_PATH_TEMPLATE_PREFIX = 'apitosms/templates/';
    private const XML_PATH_ADMIN_ENABLED = 'apitosms/admin/enabled';
    private const XML_PATH_ADMIN_PHONE = 'apitosms/admin/phone';
    private const XML_PATH_DEBUG = 'apitosms/advanced/debug';
    private const XML_PATH_LOG_RETENTION = 'apitosms/advanced/log_retention';

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var EncryptorInterface
     */
    private $encryptor;

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        EncryptorInterface $encryptor
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->encryptor = $encryptor;
    }

    /**
     * @inheritDoc
     */
    public function getApiToken(?int $storeId = null): string
    {
        $token = $this->scopeConfig->getValue(
            self::XML_PATH_API_TOKEN,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $token ? $this->encryptor->decrypt($token) : '';
    }

    /**
     * @inheritDoc
     */
    public function isNotificationsEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_NOTIFICATIONS_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritDoc
     */
    public function getOrderStatuses(?int $storeId = null): array
    {
        $statuses = $this->scopeConfig->getValue(
            self::XML_PATH_ORDER_STATUSES,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        if (empty($statuses)) {
            return [];
        }

        return is_array($statuses) ? $statuses : explode(',', $statuses);
    }

    /**
     * @inheritDoc
     */
    public function getTemplate(string $status, ?int $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue(
            self::XML_PATH_TEMPLATE_PREFIX . $status,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritDoc
     */
    public function isAdminNotificationsEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ADMIN_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritDoc
     */
    public function getAdminPhone(?int $storeId = null): string
    {
        return (string) $this->scopeConfig->getValue(
            self::XML_PATH_ADMIN_PHONE,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritDoc
     */
    public function isDebugEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_DEBUG);
    }

    /**
     * @inheritDoc
     */
    public function getLogRetentionDays(): int
    {
        return (int) $this->scopeConfig->getValue(self::XML_PATH_LOG_RETENTION);
    }
}
