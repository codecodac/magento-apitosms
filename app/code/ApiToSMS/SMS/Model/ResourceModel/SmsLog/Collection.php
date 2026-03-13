<?php
/**
 * SelfHosted SMS for Magento 2
 *
 * @author    ApiToSMS <support@apitosms.com>
 * @copyright 2024 ApiToSMS
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace ApiToSMS\SMS\Model\ResourceModel\SmsLog;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use ApiToSMS\SMS\Model\SmsLog;
use ApiToSMS\SMS\Model\ResourceModel\SmsLog as SmsLogResource;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'log_id';

    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init(SmsLog::class, SmsLogResource::class);
    }

    /**
     * Filter by order ID
     *
     * @param int $orderId
     * @return $this
     */
    public function filterByOrderId(int $orderId): self
    {
        return $this->addFieldToFilter('order_id', $orderId);
    }

    /**
     * Filter by status
     *
     * @param string $status
     * @return $this
     */
    public function filterByStatus(string $status): self
    {
        return $this->addFieldToFilter('status', $status);
    }

    /**
     * Filter by phone
     *
     * @param string $phone
     * @return $this
     */
    public function filterByPhone(string $phone): self
    {
        return $this->addFieldToFilter('phone', ['like' => '%' . $phone . '%']);
    }
}
