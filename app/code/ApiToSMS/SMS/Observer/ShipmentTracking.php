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
use Magento\Sales\Model\Order\Shipment\Track;
use Psr\Log\LoggerInterface;
use ApiToSMS\SMS\Api\ApiClientInterface;
use ApiToSMS\SMS\Api\ConfigInterface;
use ApiToSMS\SMS\Model\Message;
use ApiToSMS\SMS\Model\MessageFactory;
use ApiToSMS\SMS\Model\SmsLogFactory;

class ShipmentTracking implements ObserverInterface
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
        /** @var Track $track */
        $track = $observer->getEvent()->getTrack();

        if (!$track || !$track->getId()) {
            return;
        }

        $shipment = $track->getShipment();
        if (!$shipment) {
            return;
        }

        $order = $shipment->getOrder();
        if (!$order) {
            return;
        }

        // Check if notifications are enabled
        if (!$this->config->isNotificationsEnabled((int) $order->getStoreId())) {
            return;
        }

        // Check if 'shipped' status is in enabled statuses
        $enabledStatuses = $this->config->getOrderStatuses((int) $order->getStoreId());
        if (!in_array('shipped', $enabledStatuses) && !in_array('complete', $enabledStatuses)) {
            return;
        }

        // Get customer phone
        $shippingAddress = $order->getShippingAddress();
        $phone = $shippingAddress ? $shippingAddress->getTelephone() : '';

        if (empty($phone)) {
            $billingAddress = $order->getBillingAddress();
            $phone = $billingAddress ? $billingAddress->getTelephone() : '';
        }

        if (empty($phone)) {
            return;
        }

        // Get shipped template
        $template = $this->config->getTemplate('shipped', (int) $order->getStoreId());
        if (empty($template)) {
            return;
        }

        // Parse message with tracking info
        /** @var Message $message */
        $message = $this->messageFactory->create();
        $message->setTemplate($template)
            ->setFromOrder($order)
            ->setVariable('tracking_number', $track->getTrackNumber())
            ->setVariable('carrier', $track->getCarrierCode());

        $parsedMessage = $message->parse();

        try {
            $result = $this->apiClient->send($phone, $parsedMessage);

            $log = $this->smsLogFactory->create();
            $log->setPhone($phone)
                ->setMessage($parsedMessage)
                ->setOrderId((int) $order->getId())
                ->setCustomerId((int) $order->getCustomerId());

            if (isset($result['ok']) && $result['ok']) {
                $log->setStatus('queued')
                    ->setMessageHash($result['items'][0]['hash'] ?? null);
            } else {
                $log->setStatus('failed')
                    ->setErrorMessage($result['error'] ?? 'Unknown error');
            }

            $log->save();

        } catch (\Exception $e) {
            $this->logger->error('ApiToSMS: Failed to send tracking SMS', ['exception' => $e]);
        }
    }
}
