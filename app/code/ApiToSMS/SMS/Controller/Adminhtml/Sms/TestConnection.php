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

class TestConnection extends Action
{
    public const ADMIN_RESOURCE = 'ApiToSMS_SMS::config';

    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var ApiClientInterface
     */
    private $apiClient;

    /**
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param ApiClientInterface $apiClient
     */
    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        ApiClientInterface $apiClient
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->apiClient = $apiClient;
    }

    /**
     * @inheritDoc
     */
    public function execute()
    {
        $result = $this->resultJsonFactory->create();

        $token = $this->getRequest()->getParam('token');
        $testResult = $this->apiClient->testConnection($token ?: null);

        if ($testResult === true) {
            return $result->setData([
                'success' => true,
                'message' => __('Connection successful! API is working correctly.')
            ]);
        }

        return $result->setData([
            'success' => false,
            'message' => __('Connection failed: %1', $testResult)
        ]);
    }
}
