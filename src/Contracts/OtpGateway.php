<?php

namespace Parth\LaravelRbacSuite\Contracts;

/**
 * Sends a login OTP by SMS or WhatsApp. Implement this to use your own provider
 * and set the class in rbac-suite.gateways.
 */
interface OtpGateway
{
    /**
     * @return array{success: bool, error?: string}
     */
    public function sendOtp(string $mobileNumber, string $otp): array;
}
