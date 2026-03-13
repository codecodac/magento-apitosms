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

use Magento\Framework\Model\AbstractModel;
use ApiToSMS\SMS\Model\ResourceModel\SmsLog as SmsLogResource;

class SmsLog extends AbstractModel
{
    /**
     * Status constants
     */
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENT = 'sent';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_FAILED = 'failed';

    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init(SmsLogResource::class);
    }

    /**
     * Get phone
     *
     * @return string
     */
    public function getPhone(): string
    {
        return (string) $this->getData('phone');
    }

    /**
     * Set phone
     *
     * @param string $phone
     * @return $this
     */
    public function setPhone(string $phone): self
    {
        return $this->setData('phone', $phone);
    }

    /**
     * Get message
     *
     * @return string
     */
    public function getMessage(): string
    {
        return (string) $this->getData('message');
    }

    /**
     * Set message
     *
     * @param string $message
     * @return $this
     */
    public function setMessage(string $message): self
    {
        return $this->setData('message', $message);
    }

    /**
     * Get status
     *
     * @return string
     */
    public function getStatus(): string
    {
        return (string) $this->getData('status');
    }

    /**
     * Set status
     *
     * @param string $status
     * @return $this
     */
    public function setStatus(string $status): self
    {
        return $this->setData('status', $status);
    }

    /**
     * Get message hash
     *
     * @return string|null
     */
    public function getMessageHash(): ?string
    {
        return $this->getData('message_hash');
    }

    /**
     * Set message hash
     *
     * @param string|null $hash
     * @return $this
     */
    public function setMessageHash(?string $hash): self
    {
        return $this->setData('message_hash', $hash);
    }

    /**
     * Get order ID
     *
     * @return int|null
     */
    public function getOrderId(): ?int
    {
        $orderId = $this->getData('order_id');
        return $orderId ? (int) $orderId : null;
    }

    /**
     * Set order ID
     *
     * @param int|null $orderId
     * @return $this
     */
    public function setOrderId(?int $orderId): self
    {
        return $this->setData('order_id', $orderId);
    }

    /**
     * Get customer ID
     *
     * @return int|null
     */
    public function getCustomerId(): ?int
    {
        $customerId = $this->getData('customer_id');
        return $customerId ? (int) $customerId : null;
    }

    /**
     * Set customer ID
     *
     * @param int|null $customerId
     * @return $this
     */
    public function setCustomerId(?int $customerId): self
    {
        return $this->setData('customer_id', $customerId);
    }

    /**
     * Get error message
     *
     * @return string|null
     */
    public function getErrorMessage(): ?string
    {
        return $this->getData('error_message');
    }

    /**
     * Set error message
     *
     * @param string|null $errorMessage
     * @return $this
     */
    public function setErrorMessage(?string $errorMessage): self
    {
        return $this->setData('error_message', $errorMessage);
    }

    /**
     * Get available statuses
     *
     * @return array
     */
    public static function getAvailableStatuses(): array
    {
        return [
            self::STATUS_QUEUED => __('Queued'),
            self::STATUS_SENT => __('Sent'),
            self::STATUS_DELIVERED => __('Delivered'),
            self::STATUS_FAILED => __('Failed'),
        ];
    }
}
