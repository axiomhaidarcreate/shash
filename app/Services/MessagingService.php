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
    private static $cachedSettings = null;

    public static function send($phone, $message, $imagePath = null)
    {
        if (self::$cachedSettings === null) {
            self::$cachedSettings = Setting::all()->pluck('value', 'key')->toArray();
        }
        $settings = self::$cachedSettings;
        $isEnabled = ($settings['messaging_enabled'] ?? '0') == '1';

        if (!$isEnabled) {
            return ['success' => false, 'message' => 'نظام المراسلة غير مفعل.'];
        }

        $type = $settings['messaging_type'] ?? 'sms'; // 'sms', 'sms_saudi', or 'whatsapp'
        $apiUrl = $settings['messaging_api_url'] ?? '';

        // Clean phone number (remove spaces, dashes, +, etc.)
        $phone = preg_replace('/[^0-9]/', '', (string) $phone);

        // Strip leading international 00 prefix (e.g. 00966 -> 966)
        if (str_starts_with($phone, '00')) {
            $phone = substr($phone, 2);
        }

        // Normalize Saudi & Yemeni local numbers if country code is missing
        if (strlen($phone) === 10 && str_starts_with($phone, '05')) {
            $phone = '966' . substr($phone, 1);
        } elseif (strlen($phone) === 9 && str_starts_with($phone, '5')) {
            $phone = '966' . $phone;
        } elseif (strlen($phone) === 9 && str_starts_with($phone, '7')) {
            $phone = '967' . $phone;
        }

        // Resolve image attachment (if provided)
        $imagePublicUrl = null;
        $imageBase64 = null;
        if (!empty($imagePath)) {
            if (filter_var($imagePath, FILTER_VALIDATE_URL)) {
                $imagePublicUrl = $imagePath;
            } else {
                $cleanRel = ltrim((string)$imagePath, '/');
                $imagePublicUrl = url('/file-serve/' . $cleanRel);
                $diskFile = storage_path('app/public/' . $cleanRel);
                if (file_exists($diskFile)) {
                    $imageBase64 = base64_encode(file_get_contents($diskFile));
                }
            }
        }

        // Dedicated UltraMsg (https://api.ultramsg.com) Support
        if ($type === 'ultramsg') {
            $instanceId = trim($settings['ultramsg_instance_id'] ?? '') ?: (string) env('WHATSAPP_INSTANCE_ID', '');
            $token      = trim($settings['ultramsg_token'] ?? '') ?: (string) env('WHATSAPP_API_TOKEN', '');

            if ($instanceId === '' || $token === '') {
                return ['success' => false, 'message' => 'يرجى إدخال Instance ID و Token لمنصة UltraMsg في الإعدادات.'];
            }

            try {
                if ($imageBase64 || $imagePublicUrl) {
                    $response = Http::connectTimeout(5)->timeout(10)->asForm()->post("https://api.ultramsg.com/{$instanceId}/messages/image", [
                        'token'   => $token,
                        'to'      => '+' . ltrim($phone, '+'),
                        'image'   => $imageBase64 ?: $imagePublicUrl,
                        'caption' => $message,
                    ]);
                } else {
                    $response = Http::connectTimeout(5)->timeout(8)->asForm()->post("https://api.ultramsg.com/{$instanceId}/messages/chat", [
                        'token' => $token,
                        'to'    => '+' . ltrim($phone, '+'),
                        'body'  => $message,
                    ]);
                }

                $decoded = $response->json();
                $sentOk = $response->successful() && is_array($decoded) && (($decoded['sent'] ?? '') === 'true' || ($decoded['sent'] ?? false) === true || !empty($decoded['id']));
                if ($sentOk) {
                    return ['success' => true, 'message' => 'تم إرسال رسالة الواتساب عبر UltraMsg بنجاح.'];
                }

                $errMsg = is_array($decoded) ? ($decoded['error'] ?? $decoded['message'] ?? $response->body()) : $response->body();
                Log::error('UltraMsg Error: ' . $errMsg);
                return ['success' => false, 'message' => 'فشل الإرسال من UltraMsg: ' . ($errMsg ?: 'HTTP ' . $response->status())];
            } catch (\Exception $e) {
                Log::error('UltraMsg Exception: ' . $e->getMessage());
                return ['success' => false, 'message' => 'فشل الاتصال بمنصة UltraMsg: ' . $e->getMessage()];
            }
        }

        // Dedicated ReWhats (https://rewhats.reit.sa) Support (REST API v1 & 4whats-style)
        if ($type === 'rewhats') {
            $rawBase = trim($settings['rewhats_base_url'] ?? '') ?: 'https://rewhats.reit.sa';
            $parsed  = parse_url($rawBase);
            $baseUrl = (!empty($parsed['scheme']) && !empty($parsed['host']))
                ? ($parsed['scheme'] . '://' . $parsed['host'] . (!empty($parsed['port']) ? ':' . $parsed['port'] : ''))
                : 'https://rewhats.reit.sa';
            $apiKey  = trim($settings['rewhats_api_key'] ?? '');
            $token   = trim($settings['rewhats_device_token'] ?? '') ?: 'YfwmUAoEE7XHQPhPfL2rQ6kpRnYoxZQS';

            if ($apiKey !== '' && $token !== '') {
                $contact = str_contains($phone, '@') ? $phone : ($phone . '@s.whatsapp.net');
                try {
                    $diskFile = (!empty($imagePath) && !filter_var($imagePath, FILTER_VALIDATE_URL))
                        ? storage_path('app/public/' . ltrim((string)$imagePath, '/'))
                        : null;

                    if ($diskFile && file_exists($diskFile)) {
                        $fileBytes = file_get_contents($diskFile);
                        $fileName  = basename($diskFile);

                        // ReWhats v1 media endpoint: /api/v1/send-media/{token} with multipart 'file'
                        $response = Http::connectTimeout(10)->timeout(25)
                            ->withHeaders([
                                'X-Api-Key' => $apiKey,
                                'Accept'    => 'application/json',
                            ])
                            ->attach('file', $fileBytes, $fileName)
                            ->post("{$baseUrl}/api/v1/send-media/{$token}", [
                                'to'      => $phone,
                                'contact' => $contact,
                                'caption' => $message,
                                'message' => $message,
                            ]);

                        if (!$response->successful()) {
                            $response = Http::connectTimeout(10)->timeout(25)
                                ->withHeaders([
                                    'X-Api-Key' => $apiKey,
                                    'Accept'    => 'application/json',
                                ])
                                ->attach('file', $fileBytes, $fileName)
                                ->post("{$baseUrl}/api/v1/send-file/{$token}", [
                                    'to'      => $phone,
                                    'contact' => $contact,
                                    'caption' => $message,
                                    'message' => $message,
                                ]);
                        }
                    } elseif ($imagePublicUrl) {
                        $response = Http::connectTimeout(10)->timeout(25)
                            ->withHeaders([
                                'X-Api-Key'    => $apiKey,
                                'Accept'       => 'application/json',
                                'Content-Type' => 'application/json',
                            ])
                            ->post("{$baseUrl}/api/v1/send-media/{$token}", [
                                'to'       => $phone,
                                'contact'  => $contact,
                                'file_url' => $imagePublicUrl,
                                'caption'  => $message,
                                'message'  => $message,
                            ]);
                    } else {
                        $response = Http::connectTimeout(10)->timeout(20)
                            ->withHeaders([
                                'X-Api-Key'    => $apiKey,
                                'Accept'       => 'application/json',
                                'Content-Type' => 'application/json',
                            ])
                            ->post("{$baseUrl}/api/v1/send-message/{$token}", [
                                'to'      => $phone,
                                'contact' => $contact,
                                'message' => $message,
                            ]);
                    }

                    if ($response->successful()) {
                        return ['success' => true, 'message' => 'تم إرسال رسالة الواتساب عبر ReWhats بنجاح.'];
                    }

                    $errBody = trim($response->body());
                    Log::error('ReWhats API Error (' . $response->status() . '): ' . $errBody);
                    $decoded = $response->json();
                    $errMsg = is_array($decoded) ? ($decoded['message'] ?? $decoded['error'] ?? $errBody) : $errBody;
                    return ['success' => false, 'message' => 'فشل الإرسال من ReWhats: ' . ($errMsg ?: 'HTTP ' . $response->status())];
                } catch (\Exception $e) {
                    Log::error('ReWhats Exception: ' . $e->getMessage());
                    return ['success' => false, 'message' => 'فشل الاتصال بمنصة ReWhats: ' . $e->getMessage()];
                }
            }

            $sendMessageUrl = trim($settings['rewhats_api_url'] ?? '');
            if (!filter_var($sendMessageUrl, FILTER_VALIDATE_URL)) {
                $sendMessageUrl = 'https://rewhats.reit.sa/api/sendMessage';
            }
            $instanceId  = trim($settings['rewhats_instance_id'] ?? '') ?: '26082';
            $accessToken = trim($settings['rewhats_access_token'] ?? '');

            if ($accessToken === '' || $instanceId === '') {
                return ['success' => false, 'message' => 'يرجى إدخال بيانات الربط لمنصة ReWhats في الإعدادات.'];
            }

            try {
                $response = Http::connectTimeout(5)->timeout(8)->get($sendMessageUrl, [
                    'instanceid' => $instanceId,
                    'token'      => $accessToken,
                    'phone'      => $phone,
                    'body'       => $message,
                ]);

                $body = trim($response->body());
                $decoded = $response->json();
                $isErr = is_array($decoded) && (isset($decoded['error']) || (($decoded['sent'] ?? null) === false) || (($decoded['success'] ?? null) === false));
                if ($response->successful() && !$isErr) {
                    return ['success' => true, 'message' => 'تم إرسال رسالة الواتساب عبر ReWhats بنجاح.'];
                }

                Log::error('ReWhats sendMessage Error (' . $response->status() . '): ' . $body);
                $errMsg = is_array($decoded) ? ($decoded['message'] ?? $decoded['error'] ?? $body) : $body;
                return ['success' => false, 'message' => 'فشل الإرسال من ReWhats: ' . ($errMsg ?: 'HTTP ' . $response->status())];
            } catch (\Exception $e) {
                Log::error('ReWhats Exception: ' . $e->getMessage());
                return ['success' => false, 'message' => 'فشل الاتصال بمنصة ReWhats: ' . $e->getMessage()];
            }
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
