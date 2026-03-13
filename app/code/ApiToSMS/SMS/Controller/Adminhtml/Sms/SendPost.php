<?php
/**
 * SelfHosted SMS for Magento 2
 *
 * @author    ApiToSMS <support@apitosms.com>
 * @copyright 2024 ApiToSMS
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License (OSL 3.0)
 */

declare(strict_types=1);

namespace ApiToSMS\SMS\Controller\Adminhtml\Sms;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use ApiToSMS\SMS\Api\ApiClientInterface;
use ApiToSMS\SMS\Model\SmsLogFactory;

class SendPost extends Action
{
    public const ADMIN_RESOURCE = 'ApiToSMS_SMS::send';

    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var ApiClientInterface
     */
    private $apiClient;

    /**
     * @var SmsLogFactory
     */
    private $smsLogFactory;

    /**
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param ApiClientInterface $apiClient
     * @param SmsLogFactory $smsLogFactory
     */
    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        ApiClientInterface $apiClient,
        SmsLogFactory $smsLogFactory
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->apiClient = $apiClient;
        $this->smsLogFactory = $smsLogFactory;
    }

    /**
     * @inheritDoc
     */
    public function execute()
    {
        $result = $this->resultJsonFactory->create();

        $phone = $this->getRequest()->getParam('phone');
        $message = $this->getRequest()->getParam('message');

        if (empty($phone) || empty($message)) {
            return $result->setData([
                'success' => false,
                'message' => __('Phone number and message are required.')
            ]);
        }

        $response = $this->apiClient->send($phone, $message);

        $log = $this->smsLogFactory->create();
        $log->setPhone($phone)
            ->setMessage($message);

        if (isset($response['ok']) && $response['ok']) {
            $log->setStatus('queued')
                ->setMessageHash($response['items'][0]['hash'] ?? null);
            $log->save();

            return $result->setData([
                'success' => true,
                'message' => __('SMS sent successfully!')
            ]);
        }

        $error = $response['error'] ?? __('Unknown error');
        $log->setStatus('failed')
            ->setErrorMessage($error);
        $log->save();

        return $result->setData([
            'success' => false,
            'message' => __('Failed to send SMS: %1', $error)
        ]);
    }
}
