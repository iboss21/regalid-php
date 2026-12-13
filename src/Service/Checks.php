<?php

declare(strict_types=1);

namespace RegalID\Service;

/** Standalone image checks. Images are raw bytes (JPEG or PNG); nothing is stored except usage. */
final class Checks extends Service
{
    /**
     * Reads the PDF417 barcode on a US/Canadian licence and returns age results.
     *
     * @param array{idempotency_key?: string} $opts
     * @return array<string, mixed>
     */
    public function ageBarcode(string $image, array $opts = []): array
    {
        return $this->client->request('POST', '/v1/age/barcode', [], ['body' => $image, 'content_type' => 'application/octet-stream'] + self::idem($opts));
    }

    /**
     * Reads and checks a passport's machine-readable zone.
     *
     * @param array{idempotency_key?: string} $opts
     * @return array<string, mixed>
     */
    public function passportMrz(string $image, array $opts = []): array
    {
        return $this->client->request('POST', '/v1/passport/mrz', [], ['body' => $image, 'content_type' => 'application/octet-stream'] + self::idem($opts));
    }

    /**
     * Compares the faces in two images.
     *
     * @param array{idempotency_key?: string} $opts
     * @return array<string, mixed> ok, distance, threshold, verdict (match|review|no-match) or reason
     */
    public function faceMatch(string $imageA, string $imageB, array $opts = []): array
    {
        $boundary = 'regalid' . bin2hex(random_bytes(12));
        $body = '';
        foreach (['a' => $imageA, 'b' => $imageB] as $name => $data) {
            $body .= "--$boundary\r\nContent-Disposition: form-data; name=\"$name\"; filename=\"$name.jpg\"\r\nContent-Type: application/octet-stream\r\n\r\n$data\r\n";
        }
        $body .= "--$boundary--\r\n";
        return $this->client->request('POST', '/v1/face-match', [], ['body' => $body, 'content_type' => "multipart/form-data; boundary=$boundary"] + self::idem($opts));
    }
}
