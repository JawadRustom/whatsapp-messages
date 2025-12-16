# 📱 WhatsApp Notification Helper for Laravel

Send WhatsApp messages easily from your Laravel app using Meta's WhatsApp Business API.

[![Laravel](https://img.shields.io/badge/Laravel-12.x-red.svg)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-blue.svg)](https://php.net)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

---

## 🚀 Installation Steps

### Step 1: Create Files

Run these commands in your terminal:

```bash
mkdir -p app/Helpers

touch app/Helpers/WhatsAppNotificationHelper.php

touch config/whatsapp.php

echo "\n# WhatsApp Business API Configuration" >> .env
echo "WHATSAPP_API_URL=https://graph.facebook.com/v18.0" >> .env
echo "WHATSAPP_ACCESS_TOKEN=" >> .env
echo "WHATSAPP_PHONE_NUMBER_ID=" >> .env
```

---

### Step 2: Get Your Credentials

1. Go to [Meta for Developers](https://developers.facebook.com/)
2. Create an app or select existing one
3. Add **WhatsApp** product
4. Go to **WhatsApp > Getting Started**
5. Copy your **Access Token**
6. Copy your **Phone Number ID**

---

### Step 3: Add Credentials to .env

Go to [.env](.env) and add your credentials:

```env
WHATSAPP_API_URL=https://graph.facebook.com/v18.0
WHATSAPP_ACCESS_TOKEN=your_access_token_here
WHATSAPP_PHONE_NUMBER_ID=your_phone_number_id_here
```

> **Get your Access Token and Phone Number ID** from Firebase dashboard > WhatsApp > Getting Started

---

### Step 4: Configure WhatsApp Settings

Go to [config/whatsapp.php](config/whatsapp.php) and add this code:

```php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Business API Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Meta's WhatsApp Business Cloud API.
    | Get credentials from: https://developers.facebook.com/
    |
    */

    'api_url' => env('WHATSAPP_API_URL', 'https://graph.facebook.com/v18.0'),

    'access_token' => env('WHATSAPP_ACCESS_TOKEN', ''),

    'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),

    'timeout' => env('WHATSAPP_TIMEOUT', 30),

    'logging_enabled' => env('WHATSAPP_LOGGING_ENABLED', true),

];
```

---

### Step 5: Create Helper Class

Go to [WhatsAppNotificationHelper](app/Helpers/WhatsAppNotificationHelper.php) and add this code:

```php
<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class WhatsAppNotificationHelper
{
    protected string $apiUrl;
    protected string $accessToken;
    protected string $phoneNumberId;

    public function __construct()
    {
        $this->apiUrl = config('whatsapp.api_url');
        $this->accessToken = config('whatsapp.access_token');
        $this->phoneNumberId = config('whatsapp.phone_number_id');
    }

    /**
     * Send WhatsApp notification
     *
     * @param string      $number Phone number in E.164 format (e.g., +1234567890)
     * @param string|null $title  Message title (optional)
     * @param string|null $body   Message body (optional)
     * @param string|null $image  Image URL (optional)
     * @param string|null $link   Link URL (optional)
     * @return array Response with success status
     */
    public function send(
        string $number,
        ?string $title = null,
        ?string $body = null,
        ?string $image = null,
        ?string $link = null
    ): array {
        try {
            if (!$this->isValidPhoneNumber($number)) {
                Log::error('Invalid phone number format', ['number' => $number]);
                return [
                    'success' => false,
                    'message' => 'Invalid phone number format. Use E.164 format (e.g., +1234567890)',
                    'data' => null,
                ];
            }

            if (!$this->isConfigured()) {
                Log::error('WhatsApp API is not properly configured');
                return [
                    'success' => false,
                    'message' => 'WhatsApp API is not properly configured. Check your .env file.',
                    'data' => null,
                ];
            }

            $payload = $this->buildPayload($number, $title, $body, $image, $link);

            Log::info('Sending WhatsApp notification', [
                'number' => $number,
                'has_title' => !empty($title),
                'has_body' => !empty($body),
                'has_image' => !empty($image),
                'has_link' => !empty($link),
            ]);

            $response = Http::withToken($this->accessToken)
                ->post($this->getApiEndpoint(), $payload);

            if ($response->successful()) {
                Log::info('WhatsApp notification sent successfully', [
                    'number' => $number,
                    'message_id' => $response->json('messages.0.id'),
                ]);

                return [
                    'success' => true,
                    'message' => 'WhatsApp notification sent successfully',
                    'data' => $response->json(),
                ];
            }

            Log::error('WhatsApp API error', [
                'number' => $number,
                'status' => $response->status(),
                'error' => $response->json(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to send WhatsApp notification: ' . $response->json('error.message', 'Unknown error'),
                'data' => $response->json(),
            ];
        } catch (Exception $e) {
            Log::error('WhatsApp notification exception', [
                'number' => $number,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Exception occurred: ' . $e->getMessage(),
                'data' => null,
            ];
        }
    }

    protected function buildPayload(
        string $number,
        ?string $title,
        ?string $body,
        ?string $image,
        ?string $link
    ): array {
        $basePayload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->formatPhoneNumber($number),
        ];

        if ($link) {
            return $this->buildRichMessagePayload($basePayload, $title, $body, $image, $link);
        } elseif ($image) {
            return $this->buildImageMessagePayload($basePayload, $title, $body, $image);
        } else {
            return $this->buildTextMessagePayload($basePayload, $title, $body);
        }
    }

    protected function buildRichMessagePayload(
        array $basePayload,
        ?string $title,
        ?string $body,
        ?string $image,
        string $link
    ): array {
        $textContent = $this->buildTextContent($title, $body);
        $textContent .= "\n\n🔗 " . $link;

        if ($image) {
            return array_merge($basePayload, [
                'type' => 'image',
                'image' => [
                    'link' => $image,
                    'caption' => $textContent,
                ],
            ]);
        }

        return array_merge($basePayload, [
            'type' => 'text',
            'text' => [
                'preview_url' => true,
                'body' => $textContent,
            ],
        ]);
    }

    protected function buildImageMessagePayload(
        array $basePayload,
        ?string $title,
        ?string $body,
        string $image
    ): array {
        $caption = $this->buildTextContent($title, $body);

        return array_merge($basePayload, [
            'type' => 'image',
            'image' => [
                'link' => $image,
                'caption' => $caption ?: null,
            ],
        ]);
    }

    protected function buildTextMessagePayload(
        array $basePayload,
        ?string $title,
        ?string $body
    ): array {
        $textContent = $this->buildTextContent($title, $body);

        if (empty($textContent)) {
            $textContent = 'You have a new notification.';
        }

        return array_merge($basePayload, [
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => $textContent,
            ],
        ]);
    }

    protected function buildTextContent(?string $title, ?string $body): string
    {
        $content = [];

        if (!empty($title)) {
            $content[] = "*{$title}*";
        }

        if (!empty($body)) {
            $content[] = $body;
        }

        return implode("\n\n", $content);
    }

    protected function isValidPhoneNumber(string $number): bool
    {
        return preg_match('/^\+[1-9]\d{1,14}$/', $number) === 1;
    }

    protected function formatPhoneNumber(string $number): string
    {
        return preg_replace('/[\s\-\(\)]/', '', $number);
    }

    protected function isConfigured(): bool
    {
        return !empty($this->apiUrl)
            && !empty($this->accessToken)
            && !empty($this->phoneNumberId);
    }

    protected function getApiEndpoint(): string
    {
        return rtrim($this->apiUrl, '/') . '/' . $this->phoneNumberId . '/messages';
    }

    /**
     * Static method for quick access
     */
    public static function sendNotification(
        string $number,
        ?string $title = null,
        ?string $body = null,
        ?string $image = null,
        ?string $link = null
    ): array {
        $helper = new self();
        return $helper->send($number, $title, $body, $image, $link);
    }
}
```

---

### Step 6: Register Helper in Composer

Add the helper to your `composer.json` autoload section:

```json
"autoload": {
    "psr-4": {
        "App\\": "app/",
        "Database\\Factories\\": "database/factories/",
        "Database\\Seeders\\": "database/seeders/"
    },
    "files": [
        "app/Helpers/WhatsAppNotificationHelper.php"
    ]
}
```

---

### Step 7: Run Composer Autoload

Run in the terminal:

```bash
composer dump-autoload
```

---

### Step 8: Test Your Setup

Run in the terminal:

```bash
php artisan tinker
```

Then test with:

```php
use App\Helpers\WhatsAppNotificationHelper;

WhatsAppNotificationHelper::sendNotification(
    '+1234567890',  // Replace with your phone number
    'Test Message',
    'Hello from Laravel!'
);
```

---

## 📖 How to Use

Now you can use **WhatsAppNotificationHelper::sendNotification()** to send messages.

### Example 1: Simple Text Message

```php
use App\Helpers\WhatsAppNotificationHelper;

WhatsAppNotificationHelper::sendNotification(
    '+1234567890',
    'Hello!',
    'This is a test message'
);
```

### Example 2: Send OTP Code

```php
WhatsAppNotificationHelper::sendNotification(
    '+1234567890',
    null,
    'Your verification code is: 123456'
);
```

### Example 3: Send with Image

```php
WhatsAppNotificationHelper::sendNotification(
    '+1234567890',
    'Check this out!',
    'Here is an image for you',
    'https://example.com/image.jpg'
);
```

### Example 4: Send with Link

```php
WhatsAppNotificationHelper::sendNotification(
    '+1234567890',
    'Visit our website',
    'Click the link below',
    null,
    'https://example.com'
);
```

### Example 5: Send Everything (Image + Link)

```php
WhatsAppNotificationHelper::sendNotification(
    '+1234567890',
    'New Product! 🎉',
    'Check out our latest product',
    'https://example.com/product.jpg',
    'https://example.com/shop'
);
```

---

## 🎯 Use in Your Application

### In Controller

```php
<?php

namespace App\Http\Controllers;

use App\Helpers\WhatsAppNotificationHelper;

class NotificationController extends Controller
{
    public function sendWelcome()
    {
        $result = WhatsAppNotificationHelper::sendNotification(
            $user->phone,
            'Welcome!',
            'Thanks for joining us'
        );
        
        if ($result['success']) {
            return response()->json(['message' => 'Sent successfully']);
        }
        
        return response()->json(['message' => 'Failed to send'], 500);
    }
}
```

### In Job (Background Processing)

```php
<?php

namespace App\Jobs;

use App\Helpers\WhatsAppNotificationHelper;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendWhatsAppNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $phone,
        public string $title,
        public string $body
    ) {}

    public function handle(): void
    {
        WhatsAppNotificationHelper::sendNotification(
            $this->phone,
            $this->title,
            $this->body
        );
    }
}
```

Dispatch the job:

```php
SendWhatsAppNotification::dispatch('+1234567890', 'Hello', 'Message');
```

---

## 📝 Phone Number Format

**Must use E.164 format:**

```
✅ Correct:
+14155552671     (USA)
+442071838750    (UK)
+919876543210    (India)
+201234567890    (Egypt)

❌ Wrong:
1234567890       (Missing +)
+1 234 567 890   (Has spaces)
+1-234-567-890   (Has dashes)
```

---

## 🔧 Response Format

All methods return this format:

```php
[
    'success' => true,  // or false
    'message' => 'WhatsApp notification sent successfully',
    'data' => [
        'messages' => [
            ['id' => 'wamid.HBgNMTIzNDU2Nzg5MBUCAR...']
        ]
    ]
]
```

**Example handling:**

```php
$result = WhatsAppNotificationHelper::sendNotification(...);

if ($result['success']) {
    $messageId = $result['data']['messages'][0]['id'];
    // Save message ID to database
    echo "Message sent! ID: " . $messageId;
} else {
    echo "Failed: " . $result['message'];
}
```

---

## ❓ Common Questions

### How to get WhatsApp API access?

1. Go to [developers.facebook.com](https://developers.facebook.com/)
2. Create an app
3. Add WhatsApp product
4. Get Access Token and Phone Number ID

### Is it free?

First 1,000 messages/month are **free**. After that, very cheap pricing.

### Can I send to anyone?

- **Test mode:** Only verified numbers (add in Meta dashboard)
- **Production mode:** Anyone (after business verification)

---

## 🐛 Troubleshooting

### Error: "Invalid phone number"

**Solution:** Use format `+1234567890` (with + and country code)

### Error: "Not properly configured"

**Solution:** Check `.env` file has all values:
- `WHATSAPP_ACCESS_TOKEN`
- `WHATSAPP_PHONE_NUMBER_ID`

### Message not received?

**Check:**
1. Phone number is verified in Meta dashboard (for test mode)
2. Phone number has correct format (+1234567890)
3. Check logs: `storage/logs/laravel.log`

---

## 📚 API Reference

```php
WhatsAppNotificationHelper::sendNotification(
    string $number,        // Required: Phone with + (e.g., +1234567890)
    ?string $title,        // Optional: Message title
    ?string $body,         // Optional: Message text
    ?string $image,        // Optional: Image URL (must be https)
    ?string $link          // Optional: Link URL (must be https)
);
```

---

## 💡 Tips

### 1. Use Queues (Recommended)

```php
// Better performance - runs in background
dispatch(function() {
    WhatsAppNotificationHelper::sendNotification(...);
});
```

### 2. Save Message IDs

```php
$result = WhatsAppNotificationHelper::sendNotification(...);

if ($result['success']) {
    $messageId = $result['data']['messages'][0]['id'];
    // Save to database for tracking
}
```

### 3. Handle Errors

```php
$result = WhatsAppNotificationHelper::sendNotification(...);

if (!$result['success']) {
    Log::error('WhatsApp failed: ' . $result['message']);
}
```

---

## 📄 License

MIT License - Free to use in your projects!

---

## 🆘 Help & Resources

- 📖 [WhatsApp Cloud API Docs](https://developers.facebook.com/docs/whatsapp/cloud-api)
- 🏢 [Meta Business Help](https://www.facebook.com/business/help)
- 💬 [Laravel Community](https://laracasts.com)

---

<div align="center">

**Made with ❤️ for Laravel Developers**

*Simple. Clean. Works.* ✨

</div>
