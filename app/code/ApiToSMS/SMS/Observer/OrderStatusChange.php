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
use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;
use ApiToSMS\SMS\Api\ApiClientInterface;
use ApiToSMS\SMS\Api\ConfigInterface;
use ApiToSMS\SMS\Model\Message;
use ApiToSMS\SMS\Model\MessageFactory;
use ApiToSMS\SMS\Model\SmsLog;
use ApiToSMS\SMS\Model\SmsLogFactory;

class OrderStatusChange implements ObserverInterface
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
     * @var MessageFactory
     */
    private $messageFactory;

    /**
     * @var SmsLogFactory
     */
    private $smsLogFactory;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var array
     */
    private $processedOrders = [];

    /**
     * @param ConfigInterface $config
     * @param ApiClientInterface $apiClient
     * @param MessageFactory $messageFactory
     * @param SmsLogFactory $smsLogFactory
     * @param LoggerInterface $logger
     */
    public function __construct(
        ConfigInterface $config,
        ApiClientInterface $apiClient,
        MessageFactory $messageFactory,
        SmsLogFactory $smsLogFactory,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->apiClient = $apiClient;
        $this->messageFactory = $messageFactory;
        $this->smsLogFactory = $smsLogFactory;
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

        // Prevent duplicate processing
        $orderKey = $order->getId() . '_' . $order->getStatus();
        if (isset($this->processedOrders[$orderKey])) {
            return;
        }
        $this->processedOrders[$orderKey] = true;

        // Check if notifications are enabled
        if (!$this->config->isNotificationsEnabled((int) $order->getStoreId())) {
            return;
        }

        // Check if status changed
        if (!$order->dataHasChangedFor('status')) {
            return;
        }

        $newStatus = $order->getStatus();
        $enabledStatuses = $this->config->getOrderStatuses((int) $order->getStoreId());

        if (!in_array($newStatus, $enabledStatuses)) {
            return;
        }

        // Get customer phone
        $phone = $this->getCustomerPhone($order);
        if (empty($phone)) {
            $this->logger->info('ApiToSMS: No phone number for order ' . $order->getIncrementId());
            return;
        }

        // Get template for this status
        $template = $this->config->getTemplate($newStatus, (int) $order->getStoreId());
        if (empty($template)) {
            $this->logger->info('ApiToSMS: No template for status ' . $newStatus);
            return;
        }

        // Parse message
        /** @var Message $message */
        $message = $this->messageFactory->create();
        $message->setTemplate($template)
            ->setFromOrder($order);
        $parsedMessage = $message->parse();

        // Send SMS
        $this->sendSms($order, $phone, $parsedMessage);
    }

    /**
     * Get customer phone from order
     *
     * @param Order $order
     * @return string
     */
    private function getCustomerPhone(Order $order): string
    {
        $shippingAddress = $order->getShippingAddress();
        if ($shippingAddress) {
            $phone = $shippingAddress->getTelephone();
            if (!empty($phone)) {
                return $phone;
            }
        }

        $billingAddress = $order->getBillingAddress();
        if ($billingAddress) {
            return $billingAddress->getTelephone() ?? '';
        }

        return '';
    }

    /**
     * Send SMS
     *
     * @param Order $order
     * @param string $phone
     * @param string $message
     * @return bool
     */
    private function sendSms(Order $order, string $phone, string $message): bool
    {
        try {
            $result = $this->apiClient->send($phone, $message);

            /** @var SmsLog $log */
            $log = $this->smsLogFactory->create();
            $log->setPhone($phone)
                ->setMessage($message)
                ->setOrderId((int) $order->getId())
                ->setCustomerId((int) $order->getCustomerId());

            if (isset($result['ok']) && $result['ok']) {
                $log->setStatus('queued')
                    ->setMessageHash($result['items'][0]['hash'] ?? null);

                $this->logger->info('ApiToSMS: SMS queued for order ' . $order->getIncrementId());
            } else {
                $error = $result['error'] ?? 'Unknown error';
                $log->setStatus('failed')
                    ->setErrorMessage($error);

                $this->logger->error('ApiToSMS: Failed to send SMS', ['error' => $error]);
            }

            $log->save();

            return isset($result['ok']) && $result['ok'];

        } catch (\Exception $e) {
            $this->logger->error('ApiToSMS: Exception sending SMS', ['exception' => $e]);
            return false;
        }
    }
}
