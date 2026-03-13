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

use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Store\Model\StoreManagerInterface;

class Message
{
    /**
     * @var string
     */
    private $template;

    /**
     * @var array
     */
    private $variables = [];

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var PriceCurrencyInterface
     */
    private $priceCurrency;

    /**
     * @param StoreManagerInterface $storeManager
     * @param PriceCurrencyInterface $priceCurrency
     */
    public function __construct(
        StoreManagerInterface $storeManager,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->storeManager = $storeManager;
        $this->priceCurrency = $priceCurrency;
    }

    /**
     * Set message template
     *
     * @param string $template
     * @return $this
     */
    public function setTemplate(string $template): self
    {
        $this->template = $template;
        return $this;
    }

    /**
     * Set variable
     *
     * @param string $key
     * @param mixed $value
     * @return $this
     */
    public function setVariable(string $key, $value): self
    {
        $this->variables[$key] = $value;
        return $this;
    }

    /**
     * Set multiple variables
     *
     * @param array $variables
     * @return $this
     */
    public function setVariables(array $variables): self
    {
        $this->variables = array_merge($this->variables, $variables);
        return $this;
    }

    /**
     * Set variables from order
     *
     * @param OrderInterface $order
     * @return $this
     */
    public function setFromOrder(OrderInterface $order): self
    {
        $store = $this->storeManager->getStore($order->getStoreId());

        $this->variables = array_merge($this->variables, [
            'customer_name' => $order->getCustomerFirstname() . ' ' . $order->getCustomerLastname(),
            'customer_firstname' => $order->getCustomerFirstname(),
            'customer_lastname' => $order->getCustomerLastname(),
            'customer_email' => $order->getCustomerEmail(),
            'order_id' => $order->getEntityId(),
            'order_increment_id' => $order->getIncrementId(),
            'order_total' => $this->priceCurrency->format(
                $order->getGrandTotal(),
                false,
                PriceCurrencyInterface::DEFAULT_PRECISION,
                $order->getStoreId(),
                $order->getOrderCurrencyCode()
            ),
            'order_status' => $order->getStatusLabel(),
            'shop_name' => $store->getName(),
            'store_name' => $store->getName(),
        ]);

        // Add tracking number if available
        $trackingNumbers = [];
        foreach ($order->getShipmentsCollection() as $shipment) {
            foreach ($shipment->getAllTracks() as $track) {
                $trackingNumbers[] = $track->getTrackNumber();
            }
        }

        $this->variables['tracking_number'] = implode(', ', $trackingNumbers);
        $this->variables['tracking_url'] = ''; // Can be customized per carrier

        return $this;
    }

    /**
     * Parse template and replace variables
     *
     * @return string
     */
    public function parse(): string
    {
        $message = $this->template;

        foreach ($this->variables as $key => $value) {
            $message = str_replace('{' . $key . '}', (string) $value, $message);
        }

        // Remove any remaining placeholders
        $message = preg_replace('/\{[a-z_]+\}/', '', $message);

        return trim($message);
    }

    /**
     * Get available placeholders
     *
     * @return array
     */
    public static function getAvailablePlaceholders(): array
    {
        return [
            '{customer_name}' => __('Customer full name'),
            '{customer_firstname}' => __('Customer first name'),
            '{customer_lastname}' => __('Customer last name'),
            '{customer_email}' => __('Customer email'),
            '{order_id}' => __('Order entity ID'),
            '{order_increment_id}' => __('Order increment ID (order number)'),
            '{order_total}' => __('Order grand total with currency'),
            '{order_status}' => __('Current order status'),
            '{tracking_number}' => __('Shipment tracking number(s)'),
            '{tracking_url}' => __('Tracking URL'),
            '{shop_name}' => __('Store name'),
            '{store_name}' => __('Store name'),
        ];
    }
}
