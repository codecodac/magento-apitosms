<?php
/**
 * SelfHosted SMS for Magento 2
 *
 * @author    ApiToSMS <support@apitosms.com>
 * @copyright 2024 ApiToSMS
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace ApiToSMS\SMS\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class SmsLog extends AbstractDb
{
    /**
     * @inheritDoc
     */
    protected function _construct(): void
    {
        $this->_init('apitosms_log', 'log_id');
    }

    /**
     * Get logs by order ID
     *
     * @param int $orderId
     * @return array
     */
    public function getByOrderId(int $orderId): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable())
            ->where('order_id = ?', $orderId)
            ->order('created_at DESC');

        return $connection->fetchAll($select);
    }

    /**
     * Delete old logs
     *
     * @param int $days
     * @return int Number of deleted rows
     */
    public function deleteOldLogs(int $days): int
    {
        if ($days <= 0) {
            return 0;
        }

        $connection = $this->getConnection();
        return $connection->delete(
            $this->getMainTable(),
            ['created_at < ?' => date('Y-m-d H:i:s', strtotime("-{$days} days"))]
        );
    }
}
