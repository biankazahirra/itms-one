<?php

namespace App\Services;

use App\Models\GeneratedDocument;
use App\Models\Lhstp;
use App\Models\LhstpVersion;
use App\Models\User;
use App\Support\Format;
use App\Support\LhstpDocumentText;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\Cell;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\Shared\Converter;
use RuntimeException;

class LhstpDocumentService
{
    /**
     * Usable text width of the supplied template in points.
     */
    private const TEXT_WIDTH = 475.3;

    public function __construct(
        private readonly PrivateFileService $files,
        private readonly ActivityLogService $activity,
        private readonly LhstpPaymentCalculator $calculator,
    ) {}

    /**
     * Generate the version-specific LHSTP document and store its metadata.
     *
     * A version keeps one document per format; an existing one is returned
     * unchanged so older generated files are never overwritten.
     */
    public function generate(Lhstp $lhstp, LhstpVersion $version, User $actor, string $format): GeneratedDocument
    {
        $format = strtoupper($format) === GeneratedDocument::FORMAT_DOCX
            ? GeneratedDocument::FORMAT_DOCX
            : GeneratedDocument::FORMAT_PDF;

        $existing = GeneratedDocument::query()
            ->where('entity_type', GeneratedDocument::ENTITY_LHSTP)
            ->where('entity_id', $lhstp->id)
            ->where('version_id', $version->id)
            ->where('document_format', $format)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $version->loadMissing(['lhstp', 'termin']);

        $data = $this->documentText($lhstp, $version);

        $output = $format === GeneratedDocument::FORMAT_DOCX
            ? $this->renderDocx($data)
            : $this->renderPdf($data);

        $filename = $this->filename($lhstp, $version, $format);
        $path = "lhstp/{$lhstp->id}/versions/{$version->id}/{$filename}";

        $this->files->putContents($path, $output);

        $document = GeneratedDocument::create([
            'entity_type' => GeneratedDocument::ENTITY_LHSTP,
            'entity_id' => $lhstp->id,
            'version_id' => $version->id,
            'document_format' => $format,
            'document_kind' => 'final',
            'original_filename' => $filename,
            'storage_path' => $path,
            'mime_type' => $format === GeneratedDocument::FORMAT_DOCX
                ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                : 'application/pdf',
            'file_size' => strlen($output),
            'checksum_sha256' => hash('sha256', $output),
            'generated_by' => $actor->id,
            'generated_at' => now(),
        ]);

        $this->activity->record(
            'lhstp',
            $lhstp->id,
            'document_generated',
            "Membuat {$format} {$lhstp->lhstp_number} {$version->label()}.",
            null,
            ['version_id' => $version->id, 'filename' => $filename],
            $actor,
        );

        return $document;
    }

    public function previewPdf(Lhstp $lhstp, LhstpVersion $version): string
    {
        return $this->renderPdf($this->documentText($lhstp, $version));
    }

    public function hasPaymentTextChanges(Lhstp $lhstp, LhstpVersion $version): bool
    {
        if (empty($version->document_text)) {
            return false;
        }

        $data = $this->documentText($lhstp, $version);

        foreach (['contractValueText', 'paymentValue', 'dppValue', 'ppnValue', 'totalValue', 'amountInWords'] as $key) {
            if ($data['text'][$key] !== $data['defaults'][$key]) {
                return true;
            }
        }

        return false;
    }

    public function documentText(Lhstp $lhstp, LhstpVersion $version): array
    {
        $data = $this->viewData($lhstp, $version);
        $overrides = $version->document_text ?? [];

        return LhstpDocumentText::render($data, $overrides) + [
            'customized' => $overrides !== [],
        ] + $data;
    }

    /**
     * Values shared by the PDF and DOCX renderers.
     *
     * @return array<string, mixed>
     */
    private function viewData(Lhstp $lhstp, LhstpVersion $version): array
    {
        $rate = rtrim(rtrim(Format::angka($version->ppn_rate, 4), '0'), ',');

        $referenceType = $version->reference_document_type === Lhstp::REFERENCE_OTHER
            ? ($version->reference_document_name ?: Lhstp::REFERENCE_OTHER)
            : (string) preg_replace('/^Surat\s+/i', '', $version->reference_document_type);

        return [
            'number' => $lhstp->lhstp_number,
            'workName' => $version->work_name_snapshot,
            'referenceSubject' => $version->reference_subject_snapshot ?? $version->work_name_snapshot,
            'poNumber' => $version->po_number_snapshot,
            'contractDate' => Format::tanggal($version->contract_date_snapshot),
            'vendorName' => $version->vendor_name_snapshot,
            'referenceType' => $referenceType,
            'referenceNumber' => $version->reference_document_number,
            'referenceDate' => Format::tanggal($version->reference_document_date),
            'workPeriod' => $version->work_period,
            'opnameDate' => Format::tanggalHari($version->opname_date),
            'contractMonths' => $version->contractMonths(),
            'contractStart' => Format::tanggal($version->contract_start_snapshot),
            'contractEnd' => Format::tanggal($version->contract_end_snapshot),
            'realizationDays' => $version->realization_days,
            'realizationStart' => Format::tanggal($version->realization_start),
            'realizationEnd' => Format::tanggal($version->realization_end),
            'workConclusion' => $version->work_conclusion,
            'paymentTerms' => $version->payment_terms,
            'contractValue' => Format::angka($version->contract_value_snapshot, 2),
            'paymentAmount' => Format::angka($this->calculator->paymentBeforePpn(
                (string) $version->payment_amount,
                (string) $version->ppn_rate,
                (string) $version->ppn_status_snapshot,
            ), 2),
            'dpp' => Format::angka($version->dpp_lain, 2),
            'ppn' => Format::angka($version->ppn_amount, 2),
            'total' => Format::angka($version->total_payment, 2),
            'ppnRate' => $rate,
            'terbilang' => $version->terbilang,
            'costCenter' => $version->cost_center,
            'representativeName' => $version->representative_name_snapshot,
            'representativePosition' => $version->representative_position_snapshot,
            'signatureDate' => Format::tanggal($version->signature_date),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function renderPdf(array $data): string
    {
        $html = view('documents.lhstp-pdf', $data)->render();

        $options = new Options(['isRemoteEnabled' => false]);

        // Dompdf file:// URIs must live under Options::chroot; widen it so the
        // system Calibri files can be registered. Falls back to bundled fonts.
        if (is_dir('C:\\Windows\\Fonts')) {
            $options->setChroot(['C:\\Windows\\Fonts']);
        }

        $dompdf = new Dompdf($options);
        $this->registerCalibriFonts($dompdf);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper([0, 0, 595.3, 841.9]);
        $dompdf->render();

        $output = $dompdf->output();

        if (! str_starts_with($output, '%PDF')) {
            throw new RuntimeException('PDF rendering produced no valid document.');
        }

        return $output;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function renderDocx(array $data): string
    {
        // Word rejects documents containing unescaped characters such as "&".
        Settings::setOutputEscapingEnabled(true);

        $phpWord = new PhpWord;
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(11);

        $section = $phpWord->addSection([
            'paperSize' => 'A4',
            'marginTop' => Converter::pointToTwip(87.8),
            'marginBottom' => Converter::pointToTwip(40),
            'marginLeft' => Converter::pointToTwip(72),
            'marginRight' => Converter::pointToTwip(48),
            'headerHeight' => Converter::pointToTwip(28.95),
        ]);

        $logo = resource_path('assets/lhstp-logo.png');
        $logoOptions = [
            'width' => 502.5,
            'height' => 45.4,
            'unit' => 'pt',
        ];

        // The letterhead sits behind the text and repeats on both pages.
        $section->addHeader()->addImage($logo, $logoOptions + [
            'positioning' => 'absolute',
            'posHorizontal' => 'absolute',
            'posHorizontalRel' => 'page',
            'posVertical' => 'absolute',
            'posVerticalRel' => 'page',
            'marginLeft' => 54,
            'marginTop' => 28.95,
            'wrappingStyle' => 'behind',
        ]);

        $text = $data['text'];
        $segments = $data['segments'];
        $paragraph = fn (string $content, array $font = [], array $style = []) => $this->richText(
            $section,
            [['text' => $content]],
            ['size' => 11] + $font,
            $style,
        );

        $this->richText($section, $segments['title'], [
            'bold' => true,
            'size' => 14,
            'underline' => 'single',
        ], [
            'alignment' => 'center',
            'spaceAfter' => 0,
        ]);
        $this->richText($section, [
            ['text' => $text['numberLine'], 'bold' => true],
        ], ['size' => 12], ['alignment' => 'center']);

        $this->richText($section, $segments['recipient'], ['size' => 11, 'bold' => true], [
            'spaceBefore' => Converter::pointToTwip(14),
            'spaceAfter' => Converter::pointToTwip(13.5),
        ]);

        $section->addText('', [], ['spaceAfter' => 0]);

        $fields = $section->addTable();
        foreach ([
            ['workLabel', 'work'],
            ['poLabel', 'po'],
            ['contractDateLabel', 'contractDateText'],
            ['vendorLabel', 'vendor'],
        ] as [$label, $value]) {
            $row = $fields->addRow();
            $this->tableText($row->addCell(Converter::pointToTwip(127.6)), $text[$label], null, true);
            $this->tableText($row->addCell(Converter::pointToTwip(14.2)), ':', null, true);
            $this->tableText($row->addCell(Converter::pointToTwip(self::TEXT_WIDTH - 141.8)), $text[$value], null, true);
        }
        $paragraph('', [], [
            'borderBottomSize' => 4,
            'borderBottomColor' => '000000',
            'borderBottomStyle' => 'single',
        ]);

        $this->richText($section, $segments['reference'], ['size' => 11], [
            'alignment' => 'both',
            'spaceBefore' => Converter::pointToTwip(14.2),
        ]);

        $paragraph($text['opname'], [], [
            'alignment' => 'both',
            'spaceBefore' => Converter::pointToTwip(2.8),
        ]);

        $results = $section->addTable();
        $this->numberedRow($results, '1.', $segments['acceptance']);
        $this->numberedRow($results, '2.', $segments['duration']);
        $this->numberedRow($results, '3.', $segments['realization']);

        $paragraph($text['conclusionHeading'], [], [
            'alignment' => 'both',
            'spaceBefore' => Converter::pointToTwip(13.5),
        ]);

        $conclusions = $section->addTable();
        $this->numberedRow($conclusions, '1.', $data['workConclusion']);
        $this->numberedRow($conclusions, '2.', $data['paymentTerms']);

        $this->richText($section, $segments['paymentIntro'], ['size' => 10], [
            'alignment' => 'both',
            'spaceBefore' => Converter::pointToTwip(12.4),
        ]);

        $payments = $section->addTable();
        $this->paymentRow($payments, $text['contractValueLabel'], $text['contractValueText'], null, true);
        $this->paymentRow($payments, $text['paymentLabel'], $text['paymentValue'], $text['paymentWork']);
        $this->paymentRow($payments, $text['dppLabel'], $text['dppValue']);
        $this->paymentRow($payments, $text['ppnLabel'], $text['ppnValue']);
        $this->paymentRow($payments, $text['totalLabel'], $text['totalValue'], null, true);

        $this->richText($section, $segments['amountInWords'], ['size' => 10, 'italic' => true], [
            'alignment' => 'both',
            'spaceBefore' => Converter::pointToTwip(11),
        ]);
        $this->richText($section, $segments['taxNote'], ['size' => 10, 'italic' => true], [
            'alignment' => 'both',
            'indentation' => ['left' => Converter::pointToTwip(42.6)],
        ]);

        $paragraph($text['cost'], [], [
            'alignment' => 'both',
            'spaceBefore' => Converter::pointToTwip(53.8),
        ]);

        $section->addPageBreak();

        $paragraph('');

        $paragraph($text['partiesIntro'], [], [
            'alignment' => 'both',
            'spaceBefore' => Converter::pointToTwip(12),
        ]);

        $paragraph('');

        $first = $section->addTable();
        $this->partyRows($first, '1', $text['firstName'], $segments['firstDescription'], $text['nameLabel'], $text['positionLabel']);

        $paragraph('');

        $second = $section->addTable();
        $this->partyRows($second, '2', $text['secondName'], $segments['secondDescription'], $text['nameLabel'], $text['positionLabel']);

        $paragraph($text['closing'], [], [
            'alignment' => 'both',
            'spaceBefore' => Converter::pointToTwip(26.9),
        ]);

        $paragraph($text['signatureLine'], [], [
            'alignment' => 'left',
            'indentation' => ['left' => Converter::pointToTwip(293.8)],
            'spaceBefore' => Converter::pointToTwip(20.8),
            'spaceAfter' => Converter::pointToTwip(13.4),
        ]);

        $signatures = $section->addTable();
        $signatureRow = function (string $left, string $right, bool $underline = false) use ($signatures): void {
            $row = $signatures->addRow();
            $this->tableText($row->addCell(Converter::pointToTwip(self::TEXT_WIDTH / 2)), $left, 'center', false, [], $underline);
            $this->tableText($row->addCell(Converter::pointToTwip(self::TEXT_WIDTH / 2)), $right, 'center', false, [], $underline);
        };

        $signatureRow('', '');
        $signatureRow($text['secondRole'], $text['firstRole']);
        $signatureRow($text['secondCompany'], $text['firstCompany']);
        $signatures->addRow(Converter::pointToTwip(53.8));
        $signatureRow($text['secondName'], $text['firstName'], true);
        $signatureRow($text['secondPosition'], $text['firstPosition']);

        $temporary = tempnam(sys_get_temp_dir(), 'lhstp-docx-');

        if ($temporary === false) {
            throw new RuntimeException('Unable to create a temporary file for the DOCX document.');
        }

        try {
            $writer = IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($temporary);
            $output = file_get_contents($temporary);
        } finally {
            @unlink($temporary);
        }

        if ($output === false || $output === '') {
            throw new RuntimeException('DOCX rendering produced no valid document.');
        }

        return $output;
    }

    private function tableText(
        Cell $cell,
        string $text,
        ?string $alignment = null,
        bool $bold = false,
        array $style = [],
        bool $underline = false,
        int $size = 11,
    ): void {
        $font = ['name' => 'Calibri', 'size' => $size]
            + ($bold ? ['bold' => true] : [])
            + ($underline ? ['underline' => 'single'] : []);

        $this->richText($cell, [['text' => $text]], $font, ($alignment === null ? [] : ['alignment' => $alignment]) + $style);
    }

    /**
     * Add a paragraph made of styled segments, matching the template's
     * bold and italic runs.
     *
     * @param  AbstractContainer  $container
     * @param  array<int, array{text: string, bold?: bool, italic?: bool}>  $segments
     */
    private function richText($container, array $segments, array $font, array $style = []): void
    {
        $run = $container->addTextRun(['lineHeight' => 1.0, 'spaceAfter' => 0] + $style);

        foreach ($segments as $segment) {
            $segmentFont = ['name' => 'Calibri'] + $font + array_filter([
                'bold' => $segment['bold'] ?? false,
                'italic' => $segment['italic'] ?? false,
            ]);

            foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $segment['text'])) as $index => $line) {
                if ($index > 0) {
                    $run->addTextBreak();
                }

                $run->addText($line, $segmentFont);
            }
        }
    }

    /**
     * @param  Table  $table
     * @param  string|array<int, array{text: string, bold?: bool, italic?: bool}>  $text
     */
    private function numberedRow($table, string $number, string|array $text): void
    {
        $row = $table->addRow();
        $this->tableText($row->addCell(Converter::pointToTwip(21.3)), $number);
        $cell = $row->addCell(Converter::pointToTwip(self::TEXT_WIDTH - 21.3));

        if (is_array($text)) {
            $this->richText($cell, $text, ['size' => 11], ['alignment' => 'both']);
        } else {
            $this->tableText($cell, $text, 'both');
        }
    }

    /**
     * @param  Table  $table
     */
    private function paymentRow($table, string $label, string $amount, ?string $subLabel = null, bool $bold = false): void
    {
        $row = $table->addRow();
        $cell = $row->addCell(Converter::pointToTwip(300));
        $this->tableText($cell, $label, null, $bold, [], false, 10);

        if ($subLabel !== null) {
            $this->tableText($cell, $subLabel, null, false, ['indentation' => ['left' => Converter::pointToTwip(18.2)]], false, 10);
        }

        $this->tableText($row->addCell(Converter::pointToTwip(12)), '=', null, $bold, [], false, 10);
        $this->tableText($row->addCell(Converter::pointToTwip(self::TEXT_WIDTH - 312)), $amount, 'right', $bold, [], false, 10);
    }

    /**
     * @param  Table  $table
     * @param  array<int, array{text: string, bold?: bool, italic?: bool}>  $position
     */
    private function partyRows($table, string $number, string $name, array $position, string $nameLabel, string $positionLabel): void
    {
        $row = $table->addRow();
        $this->tableText($row->addCell(Converter::pointToTwip(13.5)), $number);
        $this->tableText($row->addCell(Converter::pointToTwip(46.7)), $nameLabel);
        $this->tableText($row->addCell(Converter::pointToTwip(13)), ':');
        $this->tableText($row->addCell(Converter::pointToTwip(self::TEXT_WIDTH - 73.2)), $name, 'both', true);

        $row = $table->addRow();
        $this->tableText($row->addCell(Converter::pointToTwip(13.5)), '');
        $this->tableText($row->addCell(Converter::pointToTwip(46.7)), $positionLabel);
        $this->tableText($row->addCell(Converter::pointToTwip(13)), ':');
        $cell = $row->addCell(Converter::pointToTwip(self::TEXT_WIDTH - 73.2));

        $this->richText($cell, $position, ['size' => 11], ['alignment' => 'both']);
    }

    private function filename(Lhstp $lhstp, LhstpVersion $version, string $format): string
    {
        $base = strtoupper(str_replace('/', '-', $lhstp->lhstp_number));
        $base = (string) preg_replace('/^LHSTP-/', '', $base);

        return 'LHSTP-'.$base.'_'.$version->label().'.'.strtolower($format);
    }

    /**
     * Register the system Calibri font files with Dompdf.
     *
     * Falls back silently to the built-in DejaVu Sans family when the
     * Windows font files are not present.
     */
    private function registerCalibriFonts(Dompdf $dompdf): void
    {
        $regular = str_replace('\\', '/', 'C:\\Windows\\Fonts\\calibri.ttf');
        $bold = str_replace('\\', '/', 'C:\\Windows\\Fonts\\calibrib.ttf');
        $italic = str_replace('\\', '/', 'C:\\Windows\\Fonts\\calibrii.ttf');

        $metrics = $dompdf->getFontMetrics();

        if (is_file($regular)) {
            $metrics->registerFont(
                ['family' => 'Calibri', 'style' => 'normal', 'weight' => 'normal'],
                'file://'.$regular,
            );
        }

        if (is_file($bold)) {
            $metrics->registerFont(
                ['family' => 'Calibri', 'style' => 'normal', 'weight' => 'bold'],
                'file://'.$bold,
            );
        }

        if (is_file($italic)) {
            $metrics->registerFont(
                ['family' => 'Calibri', 'style' => 'italic', 'weight' => 'normal'],
                'file://'.$italic,
            );
        }
    }
}
