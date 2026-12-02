<?php

class BpPdf
{
    public static function output(array $certificate, array $member)
    {
        $autoload = BP_PLUGIN_ROOT . '/vendor/autoload.php';
        if (!file_exists($autoload)) {
            throw new RuntimeException('Dependensi PDF belum terpasang. Jalankan composer install di folder plugin.');
        }
        require_once $autoload;

        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('SLiMS Bebas Pustaka Digital');
        $pdf->SetAuthor(bp_config('institution_name'));
        $pdf->SetTitle('Surat Bebas Pustaka ' . $certificate['letter_number']);
        $pdf->SetMargins(22, 16, 22);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();

        $logo = bp_config('logo');
        if ($logo && file_exists($logo)) {
            $pdf->Image($logo, 22, 15, 22, 22, '', '', '', true, 300);
        }
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 7, bp_config('institution_name'), 0, 1, 'C');
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 6, bp_config('institution_parent'), 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell(0, 5, bp_config('address'), 0, 1, 'C');
        $pdf->Ln(3);
        $pdf->Line(22, $pdf->GetY(), 188, $pdf->GetY());
        $pdf->Ln(9);

        $pdf->SetFont('helvetica', 'BU', 13);
        $pdf->Cell(0, 7, 'SURAT KETERANGAN BEBAS PUSTAKA', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 6, 'Nomor: ' . $certificate['letter_number'], 0, 1, 'C');
        $pdf->Ln(10);

        $intro = 'Yang bertanda tangan di bawah ini menerangkan bahwa:';
        $pdf->MultiCell(0, 6, $intro, 0, 'J', false, 1);
        $pdf->Ln(3);
        self::row($pdf, 'Nama', $member['member_name']);
        self::row($pdf, 'Nomor Anggota', $member['member_id']);
        self::row($pdf, 'Program Studi/Instansi', $member['inst_name'] ?: '-');
        self::row($pdf, 'Jenis Keanggotaan', $member['member_type_name'] ?: '-');
        $pdf->Ln(5);
        $body = 'Berdasarkan pemeriksaan sistem sirkulasi perpustakaan, yang bersangkutan tidak memiliki pinjaman aktif dan tidak mempunyai denda yang belum diselesaikan. Oleh karena itu, yang bersangkutan dinyatakan BEBAS PUSTAKA.';
        $pdf->MultiCell(0, 7, $body, 0, 'J', false, 1);
        $pdf->Ln(5);
        $pdf->MultiCell(0, 7, 'Surat keterangan ini dibuat secara elektronik untuk dipergunakan sebagaimana mestinya.', 0, 'J', false, 1);

        $verificationUrl = bp_verification_url($certificate['token']);
        $qrStyle = ['border' => 0, 'padding' => 1, 'fgcolor' => [0, 0, 0], 'bgcolor' => false];
        $pdf->write2DBarcode($verificationUrl, 'QRCODE,H', 25, 210, 36, 36, $qrStyle, 'N');
        $pdf->SetXY(22, 247);
        $pdf->SetFont('helvetica', '', 7.5);
        $pdf->MultiCell(45, 8, 'Pindai QR untuk verifikasi keaslian\nID: ' . substr($certificate['token'], 0, 12), 0, 'C');

        $pdf->SetXY(115, 205);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(70, 6, bp_config('city') . ', ' . self::dateId($certificate['issued_at']), 0, 1, 'C');
        $pdf->SetX(115);
        $pdf->Cell(70, 6, bp_config('signer_title'), 0, 1, 'C');
        $signature = bp_config('signature_image');
        if ($signature && file_exists($signature)) {
            $pdf->Image($signature, 137, 220, 26, 18, '', '', '', true, 300);
        }
        $pdf->SetY(242);
        $pdf->SetX(115);
        $pdf->SetFont('helvetica', 'BU', 10);
        $pdf->Cell(70, 6, bp_config('signer_name'), 0, 1, 'C');
        $pdf->SetX(115);
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell(70, 5, bp_config('signer_id'), 0, 1, 'C');
        $pdf->SetY(270);
        $pdf->SetFont('helvetica', 'I', 7.5);
        $pdf->MultiCell(0, 5, 'Dokumen elektronik ini sah dan dapat diverifikasi melalui QR Code. Perubahan pada data verifikasi membatalkan keabsahan salinan.', 0, 'C');

        $filename = 'bebas-pustaka-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $member['member_id']) . '.pdf';
        $pdf->Output($filename, 'D');
        exit;
    }

    private static function row($pdf, $label, $value)
    {
        $pdf->SetX(36);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(43, 7, $label, 0, 0);
        $pdf->Cell(5, 7, ':', 0, 0);
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->MultiCell(95, 7, (string) $value, 0, 'L', false, 1);
    }

    private static function dateId($value)
    {
        $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $time = strtotime($value);
        return date('j', $time) . ' ' . $months[(int) date('n', $time)] . ' ' . date('Y', $time);
    }
}

