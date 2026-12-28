<?php

namespace App\Support;

/**
 * Removes hidden data (GPS position, camera, date, comments) from a JPG or PNG, without re-compressing the picture.
 * Works on the file's own blocks, so a large photo needs no more memory than its file size. The rotation flag and the
 * colour profile are kept, or phone photos would show sideways or in the wrong colours.
 */
final class PhotoMetadata
{
    private const PNG_SIGNATURE = "\x89PNG\r\n\x1a\n";

    /** PNG blocks that can hold personal data. */
    private const PNG_PRIVATE = ['eXIf', 'tEXt', 'zTXt', 'iTXt', 'tIME'];

    /** The cleaned file, or null when it is not a readable JPG or PNG. */
    public static function strip(string $file): ?string
    {
        return match (true) {
            str_starts_with($file, "\xFF\xD8") => self::jpeg($file),
            str_starts_with($file, self::PNG_SIGNATURE) => self::png($file),
            default => null,
        };
    }

    private static function jpeg(string $file): ?string
    {
        $out = '';
        $orientation = 1;
        $scanned = false;
        $at = 2;
        $length = strlen($file);

        while ($at + 1 < $length) {
            if ($file[$at] !== "\xFF") {
                return null;
            }
            $marker = ord($file[$at + 1]);

            if ($marker === 0xFF) {   // padding
                $at++;

                continue;
            }
            if ($marker === 0xD9) {   // end of picture; phones may append a second photo or video after it: dropped
                break;
            }
            if ($at + 4 > $length) {
                return null;
            }

            $size = unpack('n', $file, $at + 2)[1];
            if ($size < 2 || $at + 2 + $size > $length) {
                return null;
            }
            $segment = substr($file, $at, 2 + $size);
            $body = substr($segment, 4);
            $at += 2 + $size;

            if ($marker === 0xE1 && str_starts_with($body, "Exif\0\0")) {
                $orientation = self::orientation(substr($body, 6)) ?? $orientation;
            }

            // Of the optional blocks (APP0-APP15, comments), only those needed to show the picture stay.
            $optional = ($marker >= 0xE0 && $marker <= 0xEF) || $marker === 0xFE;
            $needed = ($marker === 0xE0 && str_starts_with($body, "JFIF\0"))
                || ($marker === 0xE2 && str_starts_with($body, "ICC_PROFILE\0"))
                || ($marker === 0xEE && str_starts_with($body, 'Adobe'));
            if (! $optional || $needed) {
                $out .= $segment;
            }

            if ($marker === 0xDA) {   // picture data runs until the next real marker
                $scanned = true;
                $end = preg_match('/\xFF[^\x00\xD0-\xD7\xFF]/', $file, $match, PREG_OFFSET_CAPTURE, $at)
                    ? $match[0][1]
                    : $length;   // cut short: browsers still show it
                $out .= substr($file, $at, $end - $at);
                $at = $end;
            }
        }

        return $scanned ? "\xFF\xD8".self::orientationBlock($orientation).$out."\xFF\xD9" : null;
    }

    private static function png(string $file): ?string
    {
        $out = self::PNG_SIGNATURE;
        $at = 8;
        $length = strlen($file);

        while ($at + 12 <= $length) {
            $size = unpack('N', $file, $at)[1];
            $type = substr($file, $at + 4, 4);
            if ($at + 12 + $size > $length) {
                return null;
            }
            if (! in_array($type, self::PNG_PRIVATE, true)) {
                $out .= substr($file, $at, 12 + $size);
            }
            if ($type === 'IEND') {
                return $out;   // anything after the end is dropped
            }
            $at += 12 + $size;
        }

        return null;
    }

    /** The rotation flag (1-8) from Exif data, or null. */
    private static function orientation(string $tiff): ?int
    {
        $little = str_starts_with($tiff, 'II');
        [$short, $long] = $little ? ['v', 'V'] : ['n', 'N'];
        if (strlen($tiff) < 10 || (! $little && ! str_starts_with($tiff, 'MM'))) {
            return null;
        }

        $at = unpack($long, $tiff, 4)[1];
        if ($at + 2 > strlen($tiff)) {
            return null;
        }
        $entries = unpack($short, $tiff, $at)[1];
        for ($i = 0, $at += 2; $i < $entries && $at + 12 <= strlen($tiff); $i++, $at += 12) {
            if (unpack($short, $tiff, $at)[1] === 0x0112) {
                $value = unpack($short, $tiff, $at + 8)[1];

                return $value >= 1 && $value <= 8 ? $value : null;
            }
        }

        return null;
    }

    /** An Exif block that holds the rotation flag and nothing else. Empty for an upright photo. */
    private static function orientationBlock(int $orientation): string
    {
        if ($orientation === 1) {
            return '';
        }
        $exif = "Exif\0\0MM\0*".pack('N', 8).pack('n', 1).pack('nnNnn', 0x0112, 3, 1, $orientation, 0).pack('N', 0);

        return "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;
    }
}
