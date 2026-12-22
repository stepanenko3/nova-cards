<?php

namespace Stepanenko3\NovaCards\Http\Controllers;

use Carbon\CarbonInterface;
use Exception;
use Illuminate\Http\Request;
use Spatie\SslCertificate\SslCertificate;

class SslController
{
    public function __invoke(
        Request $request,
    ) {
        try {
            $certificate = SslCertificate::createForHostName(
                url: $request->domain,
            );

            return response()->json([
                'issuer' => $certificate->getIssuer(),
                'is_valid' => $certificate->isValid(),
                'expiration_date' => $certificate->expirationDate()->diffForHumans(),
                'expiration_date_in_days' => static::daysUntil($certificate->expirationDate()),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Whole days from now until the date: negative once it has passed. Carbon 3's
     * `$date->diffInDays()` counts from the date to now, so it was negative for a valid certificate.
     */
    public static function daysUntil(
        CarbonInterface $date,
    ): int {
        return (int) now()->diffInDays($date);
    }
}
