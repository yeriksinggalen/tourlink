<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class SampleDocumentGenerator
{
    public function generatePdf(string $relativePath, array $payload): array
    {
        $pdf = Pdf::loadView('documents.pdf_template', $payload)->setPaper('a4', 'portrait');
        $bytes = $pdf->output();

        Storage::disk('public')->put($relativePath, $bytes);

        return [
            'path' => $relativePath,
            'size' => strlen($bytes),
            'mime' => 'application/pdf',
        ];
    }

    public function generatePosterPng(
        string $relativePath,
        string $badge,
        string $title,
        string $subtitle,
        string $schedule,
        string $location,
        string $organizer,
        array $accentRgb = [13, 148, 136],
        ?string $photoPublicPath = null
    ): array {
        $width = 900;
        $height = 1200;
        $img = imagecreatetruecolor($width, $height);

        $navy = imagecolorallocate($img, 11, 31, 51);
        $accent = imagecolorallocate($img, $accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $amber = imagecolorallocate($img, 245, 158, 11);
        $white = imagecolorallocate($img, 255, 255, 255);
        $softWhite = imagecolorallocate($img, 226, 232, 240);
        $cardBg = imagecolorallocate($img, 248, 250, 252);
        $darkText = imagecolorallocate($img, 15, 23, 42);
        $mutedText = imagecolorallocate($img, 71, 85, 105);

        imagefilledrectangle($img, 0, 0, $width, $height, $navy);

        // Composite real photo into top hero area (0..540px) if provided
        $fullPhoto = $photoPublicPath ? public_path($photoPublicPath) : null;
        if ($fullPhoto && file_exists($fullPhoto) && ($src = @imagecreatefromjpeg($fullPhoto))) {
            $sw = imagesx($src);
            $sh = imagesy($src);
            $targetH = 540;
            $scale = max($width / $sw, $targetH / $sh);
            $nw = (int) round($sw * $scale);
            $nh = (int) round($sh * $scale);
            $dx = (int) round(($width - $nw) / 2);
            $dy = (int) round(($targetH - $nh) / 2);
            imagecopyresampled($img, $src, $dx, $dy, 0, 0, $nw, $nh, $sw, $sh);
            imagedestroy($src);

            // Dark translucent overlay for legible white typography
            $overlay = imagecolorallocatealpha($img, 11, 31, 51, 52);
            imagefilledrectangle($img, 0, 0, $width, 540, $overlay);
        } else {
            imagefilledellipse($img, 820, 120, 420, 420, $accent);
        }

        // White content card
        imagefilledrectangle($img, 55, 510, $width - 55, $height - 70, $cardBg);
        imagefilledrectangle($img, 55, 510, $width - 55, 524, $accent);

        // Top badge
        imagefilledrectangle($img, 55, 55, 420, 103, $amber);
        imagestring($img, 5, 75, 71, strtoupper($badge), $darkText);

        imagestring($img, 5, 55, 138, 'JEJARING DESTINASI PESISIR ARUNIKA', $softWhite);

        $titleLines = explode("\n", wordwrap(strtoupper($title), 34, "\n"));
        $y = 185;
        foreach (array_slice($titleLines, 0, 4) as $line) {
            imagestring($img, 5, 55, $y, $line, $white);
            $y += 32;
        }

        $subLines = explode("\n", wordwrap($subtitle, 54, "\n"));
        $y += 14;
        foreach (array_slice($subLines, 0, 3) as $line) {
            imagestring($img, 4, 55, $y, $line, $softWhite);
            $y += 24;
        }

        imagestring($img, 5, 95, 565, 'INFORMASI KEGIATAN', $navy);
        imageline($img, 95, 598, $width - 95, 598, $accent);

        imagestring($img, 5, 95, 635, 'WAKTU & JADWAL:', $accent);
        imagestring($img, 5, 95, 665, $schedule, $darkText);

        imagestring($img, 5, 95, 735, 'LOKASI:', $accent);
        imagestring($img, 5, 95, 765, $location, $darkText);

        imagestring($img, 5, 95, 835, 'PENYELENGGARA & MITRA:', $accent);
        $orgLines = explode("\n", wordwrap($organizer, 52, "\n"));
        $oy = 865;
        foreach (array_slice($orgLines, 0, 3) as $line) {
            imagestring($img, 4, 95, $oy, $line, $darkText);
            $oy += 26;
        }

        imagefilledrectangle($img, 95, 1005, $width - 95, 1075, $navy);
        imagestring($img, 4, 125, 1030, 'Dikelola melalui TourLink MIS & DSS - PAR 207', $white);
        imagestring($img, 3, 95, 1095, 'Simulasi Publikasi Destinasi Pariwisata Berkelanjutan', $mutedText);

        ob_start();
        imagepng($img);
        $bytes = ob_get_clean();
        imagedestroy($img);

        Storage::disk('public')->put($relativePath, $bytes);

        return [
            'path' => $relativePath,
            'size' => strlen($bytes),
            'mime' => 'image/png',
        ];
    }
}
