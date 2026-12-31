<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Member;
use App\Models\MemberType;
use Picqer\Barcode\BarcodeGenerator;
use Picqer\Barcode\BarcodeGeneratorSVG;
use SimpleSoftwareIO\QrCode\Generator as QrCodeGenerator;

class CodeGenerator
{
    public function __construct(
        private readonly QrCodeGenerator $qrCodeGenerator = new QrCodeGenerator,
        private readonly BarcodeGeneratorSVG $barcodeGenerator = new BarcodeGeneratorSVG,
    ) {}

    /**
     * Generate the next unique member code for the given year and member type.
     */
    public function generateMemberCode(?int $year = null, ?MemberType $memberType = null): string
    {
        $targetYear = $year ?? now()->year;
        $codePrefix = $memberType?->resolvedCodePrefix() ?? 'AG';
        $prefix = "{$codePrefix}-{$targetYear}-";

        $latest = Member::withTrashed()
            ->where('member_code', 'like', "{$prefix}%")
            ->orderByDesc('member_code')
            ->value('member_code');

        $nextNumber = 1;

        if ($latest !== null) {
            $suffix = substr($latest, strlen($prefix));

            if (ctype_digit($suffix)) {
                $nextNumber = ((int) $suffix) + 1;
            }
        }

        do {
            $candidate = $prefix.str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
            $exists = Member::withTrashed()->where('member_code', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Generate the next unique barcode for a physical copy of the given book.
     */
    public function generateCopyBarcode(Book $book): string
    {
        $prefix = 'BK-'.str_pad((string) $book->id, 6, '0', STR_PAD_LEFT).'-';

        $latest = BookCopy::withTrashed()
            ->where('barcode', 'like', "{$prefix}%")
            ->orderByDesc('barcode')
            ->value('barcode');

        $nextSequence = 1;

        if ($latest !== null) {
            $suffix = substr($latest, strlen($prefix));

            if (ctype_digit($suffix)) {
                $nextSequence = ((int) $suffix) + 1;
            }
        }

        do {
            $candidate = $prefix.str_pad((string) $nextSequence, 2, '0', STR_PAD_LEFT);
            $exists = BookCopy::withTrashed()->where('barcode', $candidate)->exists();
            $nextSequence++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Generate a random unguessable token for QR URLs.
     */
    public function generateQrToken(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * Render a Code128 barcode as an SVG data URI suitable for HTML and DomPDF.
     */
    public function barcodeDataUri(string $code): string
    {
        $svg = $this->barcodeGenerator->getBarcode($code, BarcodeGenerator::TYPE_CODE_128, 1.5, 42);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Render a QR code as an SVG data URI suitable for HTML and DomPDF.
     */
    public function qrDataUri(string $payload, int $size = 120): string
    {
        $svg = (string) $this->qrCodeGenerator
            ->format('svg')
            ->size($size)
            ->margin(0)
            ->generate($payload);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
