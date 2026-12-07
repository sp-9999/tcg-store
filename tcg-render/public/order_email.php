<?php
    function sendOrderEmails(array $emailParams): void
    {
        $config = [
            'service_id' => getenv('EMAILJS_SERVICE_ID'),
            'owner_template_id' => getenv('EMAILJS_OWNER_TEMPLATE_ID'),
            'customer_template_id' => getenv('EMAILJS_CUSTOMER_TEMPLATE_ID'),
            'public_key' => getenv('EMAILJS_PUBLIC_KEY'),
            'private_key' => getenv('EMAILJS_PRIVATE_KEY'),
        ];

        if (in_array(false, $config, true) || in_array('', $config, true) || !function_exists('curl_init')) {
            throw new RuntimeException('EmailJS configuration or PHP cURL is missing.');
        }

        $orderId = (int) $emailParams['order_id'];

        $templates = [
            'owner' => $config['owner_template_id'],
            'customer' => $config['customer_template_id'],
        ];

        foreach($templates as $recipient => $templateId) {
            if ($recipient === 'customer') {
                usleep(1100000);
            }

            try{
                $payload = json_encode([
                    'service_id' => $config['service_id'],
                    'template_id' => $templateId,
                    'user_id' => $config['public_key'],
                    'accessToken' => $config['private_key'],
                    'template_params' => $emailParams,
                ], JSON_THROW_ON_ERROR);
                 
                $request = curl_init('https://api.emailjs.com/api/v1.0/email/send');
                if($request === false){
                    throw new RuntimeException('Could not initialize cURL.');
                }

                curl_setopt_array($request, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $payload,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_TIMEOUT => 8,
                ]);

                $response = curl_exec($request);
                $status = (int) curl_getinfo($request, CURLINFO_HTTP_CODE);
                
                error_log("Order #$orderId: $recipient template $templateId returned HTTP $status");

                if($response === false || $status < 200 || $status >= 300) {
                    $curlError = curl_error($request);
                    error_log("Order#$orderId: $recipient email failed (HTTP $status, cURL $curlError).");

                    if(is_string($response) && $response !== ''){
                        error_log("Order #$orderId: $recipient EmailJS response: " . substr($response, 0, 500));
                    }
                }
            }
            catch(Throwable $e){
                error_log("Order $orderId: $recipient email request failed.");
            }
        }
    }