<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MessagingService
{
    /**
     * Send a message to a customer.
     * 
     * @param string $phone Customer's phone number
     * @param string $message The message text to send
     * @return array ['success' => bool, 'message' => string]
     */
    public static function send($phone, $message)
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $isEnabled = ($settings['messaging_enabled'] ?? '0') == '1';

        if (!$isEnabled) {
            return ['success' => false, 'message' => 'نظام المراسلة غير مفعل.'];
        }

        $type = $settings['messaging_type'] ?? 'sms'; // 'sms', 'sms_saudi', or 'whatsapp'
        $apiUrl = $settings['messaging_api_url'] ?? '';

        // Clean phone number (remove leading zeros, spaces, etc.)
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Normalize Saudi & Yemeni local numbers if country code is missing
        if (strlen($phone) === 10 && str_starts_with($phone, '05')) {
            $phone = '966' . substr($phone, 1);
        } elseif (strlen($phone) === 9 && str_starts_with($phone, '5')) {
            $phone = '966' . $phone;
        } elseif (strlen($phone) === 9 && str_starts_with($phone, '7')) {
            $phone = '967' . $phone;
        }

        // Dedicated SMS-Saudi (https://sms.sms-saudi.com/) Gateway Support
        if ($type === 'sms_saudi') {
            $username = trim($settings['sms_saudi_username'] ?? '');
            $password = trim($settings['sms_saudi_password'] ?? '');
            $sender   = trim($settings['sms_saudi_sender'] ?? '');
            $endpoint = trim($settings['sms_saudi_endpoint'] ?? '') ?: 'https://sms.sms-saudi.com/api/sendsms.aspx';

            if ($username === '' || $password === '' || $sender === '') {
                return ['success' => false, 'message' => 'يرجى إكمال بيانات منصة SMS-Saudi (اسم المستخدم، كلمة المرور، اسم المرسل) في الإعدادات.'];
            }

            try {
                $response = Http::timeout(15)->get($endpoint, [
                    'username' => $username,
                    'password' => $password,
                    'sender'   => $sender,
                    'numbers'  => $phone,
                    'mobile'   => $phone,
                    'message'  => $message,
                    'unicode'  => 'E',
                ]);

                $body = trim($response->body());
                if ($response->successful() && !preg_match('/(error|invalid|fail|wrong|insufficient)/i', $body)) {
                    return ['success' => true, 'message' => 'تم إرسال الرسالة النصية عبر SMS-Saudi بنجاح.'];
                }

                Log::error('SMS-Saudi API Error: ' . $body);
                return ['success' => false, 'message' => 'فشل الإرسال من SMS-Saudi: ' . ($body ?: 'خطأ من مزود الخدمة')];
            } catch (\Exception $e) {
                Log::error('SMS-Saudi Exception: ' . $e->getMessage());
                return ['success' => false, 'message' => 'فشل الاتصال بمنصة SMS-Saudi: ' . $e->getMessage()];
            }
        }

        if (empty($apiUrl)) {
            return ['success' => false, 'message' => 'رابط الـ API غير مهيأ.'];
        }

        // Replace placeholders in URL if the user provides a GET URL with placeholders
        // e.g. http://api.sms.com/send?token=xyz&phone={{phone}}&message={{message}}
        if (str_contains($apiUrl, '{{phone}}') || str_contains($apiUrl, '{{message}}')) {
            $finalUrl = str_replace(
                ['{{phone}}', '{{message}}'],
                [urlencode($phone), urlencode($message)],
                $apiUrl
            );
            
            try {
                $response = Http::get($finalUrl);
                if ($response->successful()) {
                    return ['success' => true, 'message' => 'تم الإرسال بنجاح.'];
                }
                Log::error('MessagingService API Error: ' . $response->body());
                return ['success' => false, 'message' => 'فشل الإرسال: خطأ من مزود الخدمة.'];
            } catch (\Exception $e) {
                Log::error('MessagingService Exception: ' . $e->getMessage());
                return ['success' => false, 'message' => 'فشل الاتصال بمزود الخدمة.'];
            }
        }

        // If it's a POST payload or specific provider, we could add specific logic here.
        // For now, we assume GET URL with placeholders is the most flexible approach 
        // that works for many Yemeni gateways (Jawaly, etc.) and WhatsApp APIs (UltraMsg, etc.).
        
        return ['success' => false, 'message' => 'تأكد من وضع {{phone}} و {{message}} في رابط الـ API.'];
    }
}
