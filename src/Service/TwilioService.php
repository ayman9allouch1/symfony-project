<?php

namespace App\Service;

use Twilio\Rest\Client;

class TwilioService
{
    private $client;
    private $fromNumber;

    public function __construct(string $accountSid, string $authToken, string $fromNumber)
    {
        // Create HTTP client with SSL verification disabled (development only)
        $httpClient = new \Twilio\Http\CurlClient([
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0
        ]);
        
        // Create Twilio client with custom HTTP client
        $this->client = new Client($accountSid, $authToken, null, null, $httpClient);
        $this->fromNumber = $fromNumber;
    }

    private $lastError = '';

    public function getLastError(): string
    {
        return $this->lastError;
    }

    public function sendOTP(string $phoneNumber, string $otp): bool
    {
        try {
            // Format the phone number to E.164 format if it doesn't start with +
            if (!str_starts_with($phoneNumber, '+')) {
                $phoneNumber = '+' . preg_replace('/[^0-9]/', '', $phoneNumber);
            }

            error_log("Attempting to send OTP to: " . $phoneNumber);
            error_log("Using Twilio number: " . $this->fromNumber);

            $message = $this->client->messages->create(
                $phoneNumber,
                [
                    'from' => $this->fromNumber,
                    'body' => "Your eCommerce verification code is: $otp\n\nThis code will expire in 10 minutes."
                ]
            );

            error_log("Successfully sent message with SID: " . $message->sid);
            $this->lastError = '';
            return true;
        } catch (\Exception $e) {
            // Log detailed error information
            error_log("Twilio Error Details:");
            error_log("Message: " . $e->getMessage());
            error_log("Code: " . $e->getCode());
            error_log("File: " . $e->getFile() . ":" . $e->getLine());
            
            // Set the last error message
            $this->lastError = $e->getMessage();
            return false;
        }
    }
}
