<?php
/**
 * SelfHosted SMS for Magento 2
 *
 * @author    ApiToSMS <support@apitosms.com>
 * @copyright 2024 ApiToSMS
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace ApiToSMS\SMS\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;
use ApiToSMS\SMS\Api\ApiClientInterface;
use ApiToSMS\SMS\Api\ConfigInterface;
use ApiToSMS\SMS\Model\SmsLogFactory;

class NewOrder implements ObserverInterface
{
    /**
     * @var ConfigInterface
     */
    private $config;

    /**
     * @var ApiClientInterface
     */
    private $apiClient;

    /**
     * @var SmsLogFactory
     */
    private $smsLogFactory;

    /**
     * @var PriceCurrencyInterface
     */
    private $priceCurrency;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @param ConfigInterface $config
     * @param ApiClientInterface $apiClient
     * @param SmsLogFactory $smsLogFactory
     * @param PriceCurrencyInterface $priceCurrency
     * @param LoggerInterface $logger
     */
    public function __construct(
        ConfigInterface $config,
        ApiClientInterface $apiClient,
        SmsLogFactory $smsLogFactory,
        PriceCurrencyInterface $priceCurrency,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->apiClient = $apiClient;
        $this->smsLogFactory = $smsLogFactory;
        $this->priceCurrency = $priceCurrency;
        $this->logger = $logger;
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        /** @var Order $order */
        $order = $observer->getEvent()->getOrder();

        if (!$order || !$order->getId()) {
            return;
        }

        // Check if admin notifications are enabled
        if (!$this->config->isAdminNotificationsEnabled((int) $order->getStoreId())) {
            return;
        }

        $adminPhone = $this->config->getAdminPhone((int) $order->getStoreId());
        if (empty($adminPhone)) {
            return;
        }

        // Build admin notification message
        $message = sprintf(
            'New order #%s from %s %s. Total: %s',
            $order->getIncrementId(),
            $order->getCustomerFirstname(),
            $order->getCustomerLastname(),
            $this->priceCurrency->format(
                $order->getGrandTotal(),
                false,
                PriceCurrencyInterface::DEFAULT_PRECISION,
                $order->getStoreId(),
                $order->getOrderCurrencyCode()
            )
        );

        try {
            $result = $this->apiClient->send($adminPhone, $message);

            $log = $this->smsLogFactory->create();
            $log->setPhone($adminPhone)
                ->setMessage($message)
                ->setOrderId((int) $order->getId())
                ->setCustomerId(0); // Admin notification

            if (isset($result['ok']) && $result['ok']) {
                $log->setStatus('queued')
                    ->setMessageHash($result['items'][0]['hash'] ?? null);
            } else {
                $log->setStatus('failed')
                    ->setErrorMessage($result['error'] ?? 'Unknown error');
            }

            $log->save();

        } catch (\Exception $e) {
            $this->logger->error('ApiToSMS: Failed to send admin notification', ['exception' => $e]);
        }
    }
}
