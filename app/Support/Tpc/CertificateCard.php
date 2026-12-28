<?php

namespace App\Support\Tpc;

use App\Models\TpcCertificate;
use App\Models\TpcCertificateApplication;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use GdImage;
use Illuminate\Support\Facades\Storage;

/**
 * The TPC card, laid out to be printed on A4, cut, folded and laminated. In English, like the board's own card. Without
 * a certificate it is a draft: stamped, and without the code that proves a card is genuine.
 */
class CertificateCard
{
    public const TO_BE_SET = 'To be set on approval';

    private const POSITION = 'Registered Nurse';

    private const PHOTO_WIDTH = 350;

    private const PHOTO_HEIGHT = 450;

    /**
     * @return array{
     *     isDraft: bool,
     *     isElective: bool,
     *     number: string,
     *     name: string,
     *     nameSize: string,
     *     passportNo: string,
     *     facility: string,
     *     facilitySize: string,
     *     validFrom: string|null,
     *     validTo: string|null,
     *     issuedOn: string,
     *     position: string,
     *     photo: string|null,
     *     qrCode: string|null,
     *     needsWideFont: bool
     * }
     */
    public static function data(TpcCertificateApplication $application, ?TpcCertificate $certificate): array
    {
        $name = mb_strtoupper((string) $application->nurse_name);
        $facility = mb_strtoupper($application->placeOfPractice());

        return [
            'isDraft' => $certificate === null,
            'isElective' => $application->isElective(),
            'number' => $certificate?->tpc_no ?? $application->knownTpcNo() ?? self::TO_BE_SET,
            'name' => $name,
            'nameSize' => self::textSize($name),
            'passportNo' => (string) $application->passport_no,
            'facility' => $facility,
            'facilitySize' => self::textSize($facility),
            'validFrom' => $certificate?->starts_on->format('d.m.Y'),
            'validTo' => $certificate?->expires_on->format('d.m.Y'),
            'issuedOn' => $certificate?->issued_on->format('d.m.Y') ?? self::TO_BE_SET,
            'position' => self::POSITION,
            'photo' => self::photo($application),
            'qrCode' => $certificate ? self::qrCode($certificate->verificationUrl()) : null,
            'needsWideFont' => ! self::isWestern($name.$facility),
        ];
    }

    public static function render(TpcCertificateApplication $application, ?TpcCertificate $certificate): string
    {
        return Pdf::loadView('reports.tpc-card', self::data($application, $certificate))->setPaper('a4')->output();
    }

    /**
     * Freeze the final card and return its path on the private disk.
     */
    public static function store(TpcCertificateApplication $application, TpcCertificate $certificate): string
    {
        return StoredPdf::put(
            "{$application->storageDirectory()}/kad.pdf",
            self::render($application, $certificate),
            'Kad tidak dapat disimpan, jadi sijil belum disahkan. Cuba lagi atau hubungi pentadbir sistem.',
        );
    }

    /**
     * Long names wrap to a second or third line and shrink, so they never run into the next line or off the card.
     */
    private static function textSize(string $text): string
    {
        return match (true) {
            mb_strlen($text) <= 40 => '7.5pt',
            mb_strlen($text) <= 60 => '6.5pt',
            default => '5.5pt',
        };
    }

    /**
     * The PDF's built-in Helvetica only knows Western European letters; any other name needs the embedded font.
     */
    private static function isWestern(string $text): bool
    {
        return mb_convert_encoding(mb_convert_encoding($text, 'Windows-1252', 'UTF-8'), 'UTF-8', 'Windows-1252') === $text;
    }

    /**
     * The photo upright, cut to passport proportions from its centre and no larger than printing needs.
     */
    private static function photo(TpcCertificateApplication $application): ?string
    {
        $content = Storage::disk('local')->get((string) ($application->attachments['gambar'][0] ?? ''));
        $source = filled($content) ? @imagecreatefromstring($content) : false;

        if ($source === false) {
            return null;
        }

        $source = self::upright($source, $content);
        $scale = min(imagesx($source) / self::PHOTO_WIDTH, imagesy($source) / self::PHOTO_HEIGHT);
        $width = (int) round(self::PHOTO_WIDTH * $scale);
        $height = (int) round(self::PHOTO_HEIGHT * $scale);

        $photo = imagecreatetruecolor(self::PHOTO_WIDTH, self::PHOTO_HEIGHT);
        imagefill($photo, 0, 0, imagecolorallocate($photo, 255, 255, 255));
        imagecopyresampled(
            $photo,
            $source,
            0,
            0,
            intdiv(imagesx($source) - $width, 2),
            intdiv(imagesy($source) - $height, 2),
            self::PHOTO_WIDTH,
            self::PHOTO_HEIGHT,
            $width,
            $height,
        );

        ob_start();
        imagejpeg($photo, null, 90);

        return 'data:image/jpeg;base64,'.base64_encode((string) ob_get_clean());
    }

    /**
     * Phones store a portrait photo lying on its side, with a note on how to turn it.
     */
    private static function upright(GdImage $image, string $content): GdImage
    {
        $orientation = str_starts_with($content, "\xFF\xD8")
            ? (@exif_read_data('data://image/jpeg;base64,'.base64_encode($content))['Orientation'] ?? 1)
            : 1;

        $angle = match ($orientation) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : imagerotate($image, $angle, 0);
    }

    private static function qrCode(string $url): string
    {
        return (new QRCode(new QROptions([
            'eccLevel' => EccLevel::M,
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'scale' => 12,
            'addQuietzone' => false,
            'imageTransparent' => false,
        ])))->render($url);
    }
}
