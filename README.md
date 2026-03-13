# SelfHosted SMS for Magento 2

**Version: 1.0**

[![Report a Bug](https://img.shields.io/badge/Report%20a%20Bug-apitosms.com-red)](https://apitosms.com)

Send SMS notifications to your Magento 2 customers using your own Android phone as the SMS gateway.

## Features

- **Order Notifications**: Automatically send SMS when order status changes
- **Customizable Templates**: Define message templates for each order status
- **Admin Notifications**: Receive SMS alerts for new orders
- **SMS Log**: Track all sent messages with detailed logging
- **Manual SMS**: Send SMS directly from admin panel
- **Shipment Tracking**: Automatically notify customers when tracking is added
- **Multi-store Support**: Configure per store view

## Requirements

- Magento 2.4.x
- PHP 7.4 or higher
- ApiToSMS account and API token
- Android phone with ApiToSMS app installed

## Installation

### Via Composer (recommended)

```bash
composer require apitosms/module-sms
bin/magento module:enable ApiToSMS_SMS
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:clean
```

### Manual Installation

1. Create directory `app/code/ApiToSMS/SMS`
2. Copy all module files to that directory
3. Run the following commands:

```bash
bin/magento module:enable ApiToSMS_SMS
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:clean
```

## Configuration

1. Go to **Stores > Configuration > SelfHosted SMS**
2. Enter your API Token from ApiToSMS dashboard
3. Click **Test Connection** to verify
4. Configure notification settings:
   - Enable/disable order notifications
   - Select which order statuses trigger SMS
   - Customize message templates
5. Optionally configure admin notifications

## Message Placeholders

Use these placeholders in your message templates:

| Placeholder | Description |
|-------------|-------------|
| `{customer_name}` | Customer's full name |
| `{customer_firstname}` | Customer's first name |
| `{customer_lastname}` | Customer's last name |
| `{order_id}` | Order entity ID |
| `{order_increment_id}` | Order number (e.g., 100000001) |
| `{order_total}` | Order total with currency |
| `{order_status}` | Current order status |
| `{tracking_number}` | Shipment tracking number(s) |
| `{shop_name}` | Store name |

## Admin Features

### SMS Log
View all sent SMS messages at **SelfHosted SMS > SMS Log**

### Send SMS
Send manual SMS at **SelfHosted SMS > Send SMS**

## API Reference

### Send SMS programmatically

```php
use ApiToSMS\SMS\Api\ApiClientInterface;

class YourClass
{
    private $apiClient;

    public function __construct(ApiClientInterface $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public function sendSms()
    {
        $result = $this->apiClient->send('+1234567890', 'Your message here');

        if ($result['ok']) {
            // SMS queued successfully
        } else {
            // Handle error: $result['error']
        }
    }
}
```

## Events

The module dispatches these events:

- `apitosms_before_send` - Before sending SMS
- `apitosms_after_send` - After SMS is sent

## Support

- Website: https://apitosms.com
- Email: support@apitosms.com
- Documentation: https://apitosms.com/docs

## License

Open Software License (OSL 3.0)

## Changelog

### 1.0.0
- Initial release
- Order status notifications
- Admin notifications for new orders
- Shipment tracking notifications
- SMS log with filtering
- Manual SMS sending
- Multi-store configuration support
