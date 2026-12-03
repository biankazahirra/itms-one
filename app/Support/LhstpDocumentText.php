<?php

namespace App\Support;

final class LhstpDocumentText
{
    // Bold runs belong to the template. User edits are always plain text.
    public const SECTIONS = [
        'Judul, penerima, dan identitas' => [
            'title' => ['Judul', 'LAPORAN HASIL SERAH TERIMA PEKERJAAN'],
            'numberLine' => ['Nomor pada dokumen', 'Nomor: {number}'],
            'recipient' => ['Penerima', "Kepada Yth.\nManager Accounting\nPT Krakatau Sarana Properti"],
            'workLabel' => ['Label pekerjaan', 'PEKERJAAN'],
            'work' => ['Pekerjaan', '{workName}'],
            'poLabel' => ['Label nomor PO', 'NO. PURCHASE ORDER'],
            'po' => ['Nomor PO', '{poNumber}'],
            'contractDateLabel' => ['Label tanggal kontrak', 'TANGGAL KONTRAK'],
            'contractDateText' => ['Tanggal kontrak', '{contractDate}'],
            'vendorLabel' => ['Label kontraktor', 'KONTRAKTOR'],
            'vendor' => ['Kontraktor', '{vendorName}'],
        ],
        'Referensi dan hasil opname' => [
            'reference' => ['Paragraf dokumen referensi', 'Sesuai dengan surat {referenceType} dari **{vendorName}** **Nomor:** **{referenceNumber}** **tanggal** **{referenceDate}** **Perihal Penyelesaian Pekerjaan {referenceSubject} periode {workPeriod}** (terlampir), pihak-pihak yang bertanda tangan di bawah ini melaporkan bahwa:'],
            'opname' => ['Paragraf pelaksanaan opname', 'Pada hari {opnameDate} telah dilaksanakan penelitian/opname pekerjaan bersama di lapangan dengan hasil sebagai berikut:'],
            'acceptance' => ['Hasil penerimaan pekerjaan', 'Hasil pekerjaan dapat diterima sebagai Penyelesaian pekerjaan **{referenceSubject} periode {workPeriod}**.'],
            'duration' => ['Jangka waktu kontrak', 'Jangka waktu penyelesaian pekerjaan sesuai dengan **Purchase Order Nomor :** **{poNumber}** adalah {contractMonths} bulan, **terhitung dari tanggal** **{contractStart}** **sampai dengan tanggal** **{contractEnd}**.'],
            'realization' => ['Realisasi waktu', 'Realisasi waktu pekerjaan adalah **{realizationDays}** hari kalender terhitung **tanggal {realizationStart}** sampai dengan tanggal **{realizationEnd}**.'],
            'conclusionHeading' => ['Pengantar kesimpulan', 'Kesimpulan dari hasil penelitian/opname pekerjaan di lapangan sebagai berikut:'],
        ],
        'Rincian pembayaran' => [
            'paymentIntro' => ['Pengantar pembayaran', 'Pembayaran yang berhak diterima **{vendorName}** adalah sebagai berikut:'],
            'contractValueLabel' => ['Label nilai kontrak', 'Nilai Kontrak'],
            'contractValueText' => ['Nilai kontrak pada dokumen', 'Rp {contractValue}'],
            'paymentLabel' => ['Label pembayaran', 'Pembayaran'],
            'paymentWork' => ['Keterangan pembayaran', '{workName}'],
            'paymentValue' => ['Nilai pembayaran pada dokumen', 'Rp {paymentAmount}'],
            'dppLabel' => ['Label DPP', 'DPP LAIN (Rp {paymentAmount} x 11/12)'],
            'dppValue' => ['DPP pada dokumen', 'Rp {dpp}'],
            'ppnLabel' => ['Label PPN', 'PPN (Rp {dpp} x {ppnRate}%)'],
            'ppnValue' => ['PPN pada dokumen', 'Rp {ppn}'],
            'totalLabel' => ['Label total', 'Yang Harus Dibayarkan Termasuk PPN'],
            'totalValue' => ['Total pada dokumen', 'Rp {total}'],
            'amountInWords' => ['Terbilang', 'Terbilang: ({terbilang})'],
            'taxNote' => ['Catatan PPN', '(Harga tersebut sudah termasuk PPN {ppnRate}%)'],
            'cost' => ['Paragraf Cost Center', 'Dari tanggal diterbitkannya LHSTP ini, Pembayaran dibebankan kepada Cost Center Nomor : {costCenter}'],
        ],
        'Para pihak, penutup, dan tanda tangan' => [
            'partiesIntro' => ['Pengantar para pihak', 'Berdasarkan perincian pekerjaan dan perhitungan pembayaran di atas, maka yang bertanda tangan di bawah ini:'],
            'nameLabel' => ['Label nama', 'Nama'],
            'positionLabel' => ['Label jabatan', 'Jabatan'],
            'firstName' => ['Nama pihak pertama', 'Tb. Benny Kurniawan'],
            'firstPosition' => ['Jabatan pihak pertama', 'IT & Management System Manager'],
            'firstCompany' => ['Perusahaan pihak pertama', 'PT Krakatau Sarana Properti'],
            'firstRole' => ['Sebutan pihak pertama', 'PIHAK PERTAMA'],
            'firstDescription' => ['Uraian pihak pertama', '{firstPosition} **{firstCompany}** yang dalam hal ini bertindak untuk dan atas nama **{firstCompany}** yang selanjutnya disebut **{firstRole}**'],
            'secondName' => ['Nama pihak kedua', '{representativeName}'],
            'secondPosition' => ['Jabatan pihak kedua', '{representativePosition}'],
            'secondCompany' => ['Perusahaan pihak kedua', '{vendorName}'],
            'secondRole' => ['Sebutan pihak kedua', 'PIHAK KEDUA'],
            'secondDescription' => ['Uraian pihak kedua', '{secondPosition} **{secondCompany}** yang dalam hal ini bertindak untuk dan atas nama **{secondCompany}** yang selanjutnya disebut **{secondRole}**'],
            'closing' => ['Paragraf penutup', 'Demikian Laporan Hasil Serah Terima Pekerjaan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.'],
            'signatureLine' => ['Tempat dan tanggal tanda tangan', 'Cilegon, {signatureDate}'],
        ],
    ];

    public static function fields(): array
    {
        return array_merge(...array_values(self::SECTIONS));
    }

    public static function render(array $data, array $overrides): array
    {
        $replacements = [];
        foreach ($data as $key => $value) {
            $replacements['{'.$key.'}'] = (string) $value;
        }

        $segments = [];
        $defaults = [];
        foreach (self::fields() as $key => [, $template]) {
            $runs = [];
            foreach (explode('**', $template) as $index => $part) {
                if ($part !== '') {
                    $runs[] = ['text' => strtr($part, $replacements), 'bold' => $index % 2 === 1];
                }
            }

            $defaults[$key] = implode('', array_column($runs, 'text'));
            $segments[$key] = array_key_exists($key, $overrides) ? [['text' => $overrides[$key]]] : $runs;
            $replacements['{'.$key.'}'] = $overrides[$key] ?? $defaults[$key];
        }

        return [
            'segments' => $segments,
            'defaults' => $defaults,
            'text' => array_replace($defaults, $overrides),
        ];
    }
}
