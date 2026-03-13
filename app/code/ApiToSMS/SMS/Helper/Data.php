<?php
/**
 * SelfHosted SMS for Magento 2
 *
 * @author    ApiToSMS <support@apitosms.com>
 * @copyright 2024 ApiToSMS
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace ApiToSMS\SMS\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use ApiToSMS\SMS\Api\ConfigInterface;

class Data extends AbstractHelper
{
    /**
     * @var ConfigInterface
     */
    private $config;

    /**
     * @param Context $context
     * @param ConfigInterface $config
     */
    public function __construct(
        Context $context,
        ConfigInterface $config
    ) {
        parent::__construct($context);
        $this->config = $config;
    }

    /**
     * Check if module is configured
     *
     * @return bool
     */
    public function isConfigured(): bool
    {
        $token = $this->config->getApiToken();
        return !empty($token) && strlen($token) === 64;
    }

    /**
     * Check if notifications are enabled
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        return $this->isConfigured() && $this->config->isNotificationsEnabled($storeId);
    }

    /**
     * Sanitize phone number
     *
     * @param string $phone
     * @return string
     */
    public function sanitizePhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9+]/', '', $phone);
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
}
