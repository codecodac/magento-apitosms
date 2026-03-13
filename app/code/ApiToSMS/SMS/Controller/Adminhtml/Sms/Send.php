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
use Magento\Framework\View\Result\PageFactory;

class Send extends Action
{
    public const ADMIN_RESOURCE = 'ApiToSMS_SMS::send';

    /**
     * @var PageFactory
     */
    private $resultPageFactory;

    /**
     * @param Context $context
     * @param PageFactory $resultPageFactory
     */
    public function __construct(
        Context $context,
        PageFactory $resultPageFactory
    ) {
        parent::__construct($context);
        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * @inheritDoc
     */
    public function execute()
    {
        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('ApiToSMS_SMS::send');
        $resultPage->getConfig()->getTitle()->prepend(__('Send SMS'));

        return $resultPage;
    }
}
