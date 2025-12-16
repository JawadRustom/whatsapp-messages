<?php
namespace App\Helpers;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * WhatsApp Notification Helper
 *
 * A dynamic Laravel helper class for sending WhatsApp notifications via Meta's Business API.
 * Supports intelligent template selection based on available parameters.
 *
 * @package App\Helpers
 * @author  Laravel WhatsApp Helper
 * @version 1.0.0
 */
class WhatsAppNotificationHelper
{
    /**
     * WhatsApp API base URL
     *
     * @var string
     */
    protected string $apiUrl;

    /**
     * WhatsApp access token
     *
     * @var string
     */
    protected string $accessToken;

    /**
     * WhatsApp phone number ID
     *
     * @var string
     */
    protected string $phoneNumberId;

    /**
     * Create a new WhatsApp notification helper instance.
     */
    public function __construct()
    {
        $this->apiUrl        = config('whatsapp.api_url');
        $this->accessToken   = config('whatsapp.access_token');
        $this->phoneNumberId = config('whatsapp.phone_number_id');
    }

    /**
     * Send a WhatsApp notification
     *
     * @param string      $number The recipient's phone number in E.164 format (e.g., +1234567890)
     * @param string|null $title  Optional title for the message
     * @param string|null $body   Optional body text for the message
     * @param string|null $image  Optional image URL
     * @param string|null $link   Optional link URL (triggers rich message format)
     *
     * @return array Response containing success status, message, and data
     *
     * @throws Exception
     */
    public function send(
        string $number,
        ?string $title = null,
        ?string $body = null,
        ?string $image = null,
        ?string $link = null
    ): array {
        try {
            // Validate phone number
            if (! $this->isValidPhoneNumber($number)) {
                Log::error('Invalid phone number format', ['number' => $number]);
                return [
                    'success' => false,
                    'message' => 'Invalid phone number format. Please use E.164 format (e.g., +1234567890)',
                    'data'    => null,
                ];
            }

            // Validate configuration
            if (! $this->isConfigured()) {
                Log::error('WhatsApp API is not properly configured');
                return [
                    'success' => false,
                    'message' => 'WhatsApp API is not properly configured. Please check your environment variables.',
                    'data'    => null,
                ];
            }

            // Build the message payload based on available parameters
            $payload = $this->buildPayload($number, $title, $body, $image, $link);

            // Log the outgoing request
            Log::info('Sending WhatsApp notification', [
                'number'    => $number,
                'has_title' => ! empty($title),
                'has_body'  => ! empty($body),
                'has_image' => ! empty($image),
                'has_link'  => ! empty($link),
            ]);

            // Send the request to WhatsApp API
            $response = Http::withToken($this->accessToken)
                ->post($this->getApiEndpoint(), $payload);

            // Handle the response
            if ($response->successful()) {
                Log::info('WhatsApp notification sent successfully', [
                    'number'     => $number,
                    'message_id' => $response->json('messages.0.id'),
                ]);

                return [
                    'success' => true,
                    'message' => 'WhatsApp notification sent successfully',
                    'data'    => $response->json(),
                ];
            }

            // Handle API errors
            Log::error('WhatsApp API error', [
                'number' => $number,
                'status' => $response->status(),
                'error'  => $response->json(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to send WhatsApp notification: ' . $response->json('error.message', 'Unknown error'),
                'data'    => $response->json(),
            ];
        } catch (Exception $e) {
            Log::error('WhatsApp notification exception', [
                'number' => $number,
                'error'  => $e->getMessage(),
                'trace'  => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Exception occurred: ' . $e->getMessage(),
                'data'    => null,
            ];
        }
    }

    /**
     * Build the message payload based on available parameters
     *
     * @param string      $number Recipient phone number
     * @param string|null $title  Message title
     * @param string|null $body   Message body
     * @param string|null $image  Image URL
     * @param string|null $link   Link URL
     *
     * @return array The message payload
     */
    protected function buildPayload(
        string $number,
        ?string $title,
        ?string $body,
        ?string $image,
        ?string $link
    ): array {
        $basePayload = [
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $this->formatPhoneNumber($number),
        ];

        // Determine message type and build appropriate payload
        if ($link) {
            // Rich message with link (using template or interactive message)
            return $this->buildRichMessagePayload($basePayload, $title, $body, $image, $link);
        } elseif ($image) {
            // Image message with caption
            return $this->buildImageMessagePayload($basePayload, $title, $body, $image);
        } else {
            // Simple text message
            return $this->buildTextMessagePayload($basePayload, $title, $body);
        }
    }

    /**
     * Build rich message payload with link
     *
     * @param array       $basePayload Base payload
     * @param string|null $title       Message title
     * @param string|null $body        Message body
     * @param string|null $image       Image URL
     * @param string      $link        Link URL
     *
     * @return array Rich message payload
     */
    protected function buildRichMessagePayload(
        array $basePayload,
        ?string $title,
        ?string $body,
        ?string $image,
        string $link
    ): array {
        // Build text content
        $textContent = $this->buildTextContent($title, $body);
        $textContent .= "\n\n🔗 " . $link;

        if ($image) {
            // Send image with caption including the link
            return array_merge($basePayload, [
                'type'  => 'image',
                'image' => [
                    'link'    => $image,
                    'caption' => $textContent,
                ],
            ]);
        }

        // Send text message with link
        return array_merge($basePayload, [
            'type' => 'text',
            'text' => [
                'preview_url' => true,
                'body'        => $textContent,
            ],
        ]);
    }

    /**
     * Build image message payload
     *
     * @param array       $basePayload Base payload
     * @param string|null $title       Message title
     * @param string|null $body        Message body
     * @param string      $image       Image URL
     *
     * @return array Image message payload
     */
    protected function buildImageMessagePayload(
        array $basePayload,
        ?string $title,
        ?string $body,
        string $image
    ): array {
        $caption = $this->buildTextContent($title, $body);

        return array_merge($basePayload, [
            'type'  => 'image',
            'image' => [
                'link'    => $image,
                'caption' => $caption ?: null,
            ],
        ]);
    }

    /**
     * Build text message payload
     *
     * @param array       $basePayload Base payload
     * @param string|null $title       Message title
     * @param string|null $body        Message body
     *
     * @return array Text message payload
     */
    protected function buildTextMessagePayload(
        array $basePayload,
        ?string $title,
        ?string $body
    ): array {
        $textContent = $this->buildTextContent($title, $body);

        // Fallback to default message if no content provided
        if (empty($textContent)) {
            $textContent = 'You have a new notification.';
        }

        return array_merge($basePayload, [
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body'        => $textContent,
            ],
        ]);
    }

    /**
     * Build text content from title and body
     *
     * @param string|null $title Message title
     * @param string|null $body  Message body
     *
     * @return string Combined text content
     */
    protected function buildTextContent(?string $title, ?string $body): string
    {
        $content = [];

        if (! empty($title)) {
            $content[] = "*{$title}*"; // Bold title in WhatsApp
        }

        if (! empty($body)) {
            $content[] = $body;
        }

        return implode("\n\n", $content);
    }

    /**
     * Validate phone number format (E.164)
     *
     * @param string $number Phone number to validate
     *
     * @return bool True if valid, false otherwise
     */
    protected function isValidPhoneNumber(string $number): bool
    {
        // E.164 format: +[country code][number] (max 15 digits including country code)
        return preg_match('/^\+[1-9]\d{1,14}$/', $number) === 1;
    }

    /**
     * Format phone number (remove spaces, dashes, etc.)
     *
     * @param string $number Phone number to format
     *
     * @return string Formatted phone number
     */
    protected function formatPhoneNumber(string $number): string
    {
        // Remove any spaces, dashes, or parentheses
        return preg_replace('/[\s\-\(\)]/', '', $number);
    }

    /**
     * Check if WhatsApp API is properly configured
     *
     * @return bool True if configured, false otherwise
     */
    protected function isConfigured(): bool
    {
        return ! empty($this->apiUrl)
        && ! empty($this->accessToken)
        && ! empty($this->phoneNumberId);
    }

    /**
     * Get the full API endpoint URL
     *
     * @return string API endpoint URL
     */
    protected function getApiEndpoint(): string
    {
        return rtrim($this->apiUrl, '/') . '/' . $this->phoneNumberId . '/messages';
    }

    /**
     * Static method for quick access
     *
     * @param string      $number Recipient phone number
     * @param string|null $title  Message title
     * @param string|null $body   Message body
     * @param string|null $image  Image URL
     * @param string|null $link   Link URL
     *
     * @return array Response array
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
