<?php

use App\Models\ActivityLog;
use App\Models\Contract;
use App\Models\Department;
use App\Models\GeneratedDocument;
use App\Models\Lhstp;
use App\Models\LhstpVersion;
use App\Models\LhstpVersionTermin;
use App\Models\RecycleBinItem;
use App\Models\User;
use App\Models\Vendor;
use App\Services\LhstpDocumentService;
use App\Services\LhstpPaymentCalculator;
use App\Services\LhstpService;
use App\Services\PurchaseRequestService;
use App\Support\Format;
use App\Support\Terbilang;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->vendor = Vendor::create([
        'company_name' => 'PT Mitra Teknologi',
        'company_address' => 'Jl. Industri No. 1, Cilegon',
        'is_active' => true,
    ]);

    $this->contract = contractFor();
});

function contractFor(array $overrides = []): Contract
{
    return Contract::create(array_replace([
        'po_number' => 'PO/ITMS/2026/101',
        'contract_date' => '2026-11-01',
        'vendor_id' => test()->vendor->id,
        'work_name' => 'Pengadaan Jaringan Kantor',
        'representative_name' => 'Budi Santoso',
        'representative_position' => 'Direktur',
        'start_date' => '2026-01-01',
        'end_date' => '2026-12-31',
        'contract_value' => '120000000',
        'ppn_status' => Contract::PPN_EXCLUDED,
        'payment_method' => Contract::PAYMENT_MONTHLY,
        'monthly_payment_amount' => '10000000',
        'status' => Contract::STATUS_ACTIVE,
        'created_by' => test()->user->id,
        'updated_by' => test()->user->id,
    ], $overrides));
}

function lhstpPayload(array $overrides = []): array
{
    return array_replace([
        'contract_id' => test()->contract->id,
        'lhstp_number' => 'LHSTP/ITMS/2026/001',
        'lhstp_date' => '2026-11-17',
        'work_period' => 'November 2026',
        'realization_start' => '2026-11-01',
        'realization_end' => '2026-11-05',
        'reference_document_type' => Lhstp::REFERENCE_BERITA_ACARA,
        'reference_document_number' => 'BA/ITMS/2026/001',
        'reference_document_date' => '2026-11-06',
        'payment_amount' => '12000000',
        'ppn_rate' => '12',
        'work_conclusion' => 'Hasil pekerjaan dapat diterima sebagai Penyelesaian pekerjaan periode November 2026.',
        'payment_terms' => 'Berdasarkan ketentuan Purchase Order, pembayaran dilakukan per bulan sebesar Rp 12.000.000.',
        'cost_center' => Lhstp::DEFAULT_COST_CENTER,
        'confirm_exceed' => '1',
    ], $overrides);
}

it('redirects guests to the login page', function () {
    $this->get(route('lhstp.index'))->assertRedirect(route('login'));
});

it('creates a draft LHSTP with contract snapshots and PPN excluded calculation', function () {
    $this->actingAs($this->user)
        ->post(route('lhstp.store'), lhstpPayload())
        ->assertRedirect();

    $lhstp = Lhstp::firstOrFail();
    $version = $lhstp->currentVersion;

    expect($lhstp->status)->toBe(Lhstp::STATUS_DRAFT)
        ->and($version->version_number)->toBe(1)
        ->and($version->po_number_snapshot)->toBe('PO/ITMS/2026/101')
        ->and($version->vendor_name_snapshot)->toBe('PT Mitra Teknologi')
        ->and($version->representative_name_snapshot)->toBe('Budi Santoso')
        ->and($version->payment_method_snapshot)->toBe(Contract::PAYMENT_MONTHLY)
        ->and($version->ppn_status_snapshot)->toBe(Contract::PPN_EXCLUDED)
        ->and($version->realization_days)->toBe(5)
        ->and($version->dpp_lain)->toBe('11000000.00')
        ->and($version->ppn_amount)->toBe('1320000.00')
        ->and($version->total_payment)->toBe('13320000.00')
        ->and($version->ppn_rate)->toBe('12.0000')
        ->and($version->terbilang)->toBe('Tiga Belas Juta Tiga Ratus Dua Puluh Ribu Rupiah');

    expect(ActivityLog::where('entity_type', 'lhstp')->where('entity_id', $lhstp->id)->count())->toBe(1);
});

it('extracts PPN from an amount that already includes it', function () {
    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload([
        'contract_id' => contractFor([
            'po_number' => 'PO/ITMS/2026/102',
            'ppn_status' => Contract::PPN_INCLUDED,
        ])->id,
        'payment_amount' => '13320000',
    ]));

    $version = Lhstp::firstOrFail()->currentVersion;

    expect($version->dpp_lain)->toBe('11000000.00')
        ->and($version->ppn_amount)->toBe('1320000.00')
        ->and($version->total_payment)->toBe('13320000.00');
});

it('rounds only the total payment to whole rupiah and keeps intermediates unrounded', function () {
    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload([
        'contract_id' => contractFor([
            'po_number' => 'PO/ITMS/2026/103',
            'ppn_status' => Contract::PPN_INCLUDED,
        ])->id,
        'payment_amount' => '13123356.89',
        'ppn_rate' => '11',
    ]));

    $version = Lhstp::firstOrFail()->currentVersion;

    expect($version->total_payment)->toBe('13123357.00');
});

it('applies an edited PPN rate to the calculation and snapshot', function () {
    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload([
        'contract_id' => contractFor([
            'po_number' => 'PO/ITMS/2026/104',
            'ppn_status' => Contract::PPN_INCLUDED,
        ])->id,
        'payment_amount' => '13320000',
        'ppn_rate' => '11',
    ]));

    $version = Lhstp::firstOrFail()->currentVersion;

    expect($version->ppn_rate)->toBe('11.0000')
        ->and($version->dpp_lain)->toBe('11091597.27')
        ->and($version->ppn_amount)->toBe('1220075.70')
        ->and($version->total_payment)->toBe('13320000.00');
});

it('validates required LHSTP inputs and the realization date order', function () {
    $this->actingAs($this->user)
        ->post(route('lhstp.store'), lhstpPayload([
            'payment_amount' => '0',
            'realization_end' => '2026-10-31',
            'reference_document_number' => '',
            'reference_document_date' => '',
            'ppn_rate' => '101',
        ]))
        ->assertSessionHasErrors([
            'payment_amount',
            'realization_end',
            'reference_document_number',
            'reference_document_date',
            'ppn_rate',
        ]);
});

it('requires the other document name for another document type', function () {
    $this->actingAs($this->user)
        ->post(route('lhstp.store'), lhstpPayload([
            'reference_document_type' => Lhstp::REFERENCE_OTHER,
            'reference_document_name' => '',
        ]))
        ->assertSessionHasErrors('reference_document_name');
});

it('rejects a duplicate LHSTP number but allows the same number on a revision', function () {
    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload());
    $lhstp = Lhstp::firstOrFail();

    $this->actingAs($this->user)
        ->post(route('lhstp.store'), lhstpPayload([
            'contract_id' => contractFor(['po_number' => 'PO/ITMS/2026/105'])->id,
        ]))
        ->assertSessionHasErrors('lhstp_number');

    expect(Lhstp::count())->toBe(1);

    $this->actingAs($this->user)->post(route('lhstp.finalize', $lhstp), ['generate_document' => '0']);
    $this->actingAs($this->user)->post(route('lhstp.revise', $lhstp))->assertRedirect();

    expect($lhstp->fresh()->versions()->count())->toBe(2)
        ->and($lhstp->lhstp_number)->toBe('LHSTP/ITMS/2026/001');
});

it('blocks an archived contract and allows an inactive contract', function () {
    $archived = contractFor([
        'po_number' => 'PO/ITMS/2026/106',
        'status' => Contract::STATUS_ARCHIVED,
        'archived_at' => now(),
    ]);

    $this->actingAs($this->user)
        ->post(route('lhstp.store'), lhstpPayload(['contract_id' => $archived->id]))
        ->assertSessionHasErrors('contract_id');

    $this->actingAs($this->user->fresh())
        ->post(route('lhstp.store'), lhstpPayload([
            'contract_id' => $archived->id,
            'lhstp_number' => 'LHSTP/ITMS/2026/002',
        ]))
        ->assertSessionHasErrors('contract_id');

    $inactive = contractFor([
        'po_number' => 'PO/ITMS/2026/107',
        'status' => Contract::STATUS_INACTIVE,
        'end_date' => '2026-10-31',
    ]);

    $this->actingAs($this->user)
        ->post(route('lhstp.store'), lhstpPayload([
            'contract_id' => $inactive->id,
            'lhstp_number' => 'LHSTP/ITMS/2026/003',
        ]))
        ->assertSessionHasNoErrors();
});

it('stores the selected termin and blocks a termin consumed by another final LHSTP', function () {
    $contract = contractFor([
        'po_number' => 'PO/ITMS/2026/108',
        'payment_method' => Contract::PAYMENT_TERMIN,
        'monthly_payment_amount' => null,
    ]);

    $termin = $contract->termins()->create([
        'termin_name' => 'Termin 1',
        'percentage' => '50.0000',
        'nominal_amount' => '60000000.00',
        'sort_order' => 1,
    ]);

    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload([
        'contract_id' => $contract->id,
        'payment_method' => null,
        'contract_termin_id' => $termin->id,
        'payment_amount' => '60000000',
    ]))->assertSessionHasNoErrors();

    $first = Lhstp::firstOrFail();
    $this->actingAs($this->user)->post(route('lhstp.finalize', $first), ['generate_document' => '0']);

    expect(LhstpVersionTermin::where('contract_termin_id', $termin->id)->count())->toBe(1);

    $this->actingAs($this->user)
        ->post(route('lhstp.store'), lhstpPayload([
            'contract_id' => $contract->id,
            'lhstp_number' => 'LHSTP/ITMS/2026/004',
            'contract_termin_id' => $termin->id,
            'payment_amount' => '60000000',
        ]))
        ->assertSessionHasErrors('contract_termin_id');
});

it('repairs automatic zero payment terms without overwriting manual wording', function () {
    $contract = contractFor([
        'po_number' => 'PO/ITMS/2026/TERMS',
        'payment_method' => Contract::PAYMENT_TERMIN,
    ]);
    $termin = $contract->termins()->create([
        'termin_name' => 'Termin 1',
        'percentage' => '100.0000',
        'nominal_amount' => '120000000.00',
        'sort_order' => 1,
    ]);
    $zeroTerms = 'Berdasarkan ketentuan Purchase Order, pembayaran dilakukan sebesar Rp 0 sesuai termin yang ditagihkan, akan dibayarkan Pihak Pertama sesuai hasil Opname Bersama di lapangan yang dinyatakan dengan LHSTP.';
    $data = lhstpPayload([
        'contract_id' => $contract->id,
        'contract_termin_id' => $termin->id,
        'payment_amount' => '1250345.67',
        'payment_terms' => $zeroTerms,
    ]);

    $this->actingAs($this->user)->post(route('lhstp.store'), $data)->assertSessionHasNoErrors();

    $lhstp = Lhstp::firstOrFail();
    expect($lhstp->currentVersion->payment_terms)->toBe(str_replace('Rp 0', 'Rp 1.250.345,67', $zeroTerms));

    $manual = 'Pembayaran mengikuti faktur termin pertama.';
    $this->put(route('lhstp.update', $lhstp), array_replace($data, ['payment_terms' => $manual]))
        ->assertSessionHasNoErrors();
    expect($lhstp->fresh()->currentVersion->payment_terms)->toBe($manual);

    $lhstp->currentVersion->update(['payment_terms' => $zeroTerms]);
    $this->post(route('lhstp.finalize', $lhstp))->assertSessionHasNoErrors();
    expect($lhstp->fresh()->currentVersion->payment_terms)->toBe(str_replace('Rp 0', 'Rp 1.250.345,67', $zeroTerms));
});

it('lets a revision reuse its own termin', function () {
    $contract = contractFor([
        'po_number' => 'PO/ITMS/2026/109',
        'payment_method' => Contract::PAYMENT_TERMIN,
        'monthly_payment_amount' => null,
    ]);

    $termin = $contract->termins()->create([
        'termin_name' => 'Termin 1',
        'percentage' => '100.0000',
        'nominal_amount' => '120000000.00',
        'sort_order' => 1,
    ]);

    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload([
        'contract_id' => $contract->id,
        'contract_termin_id' => $termin->id,
        'payment_amount' => '120000000',
    ]))->assertSessionHasNoErrors();

    $lhstp = Lhstp::firstOrFail();
    $this->actingAs($this->user)->post(route('lhstp.finalize', $lhstp), ['generate_document' => '0']);
    $this->actingAs($this->user)->post(route('lhstp.revise', $lhstp))->assertRedirect();

    expect($lhstp->fresh()->currentVersion->termin->contract_termin_id)->toBe($termin->id);
});

it('finalizes, keeps snapshots immutable after contract edits, and archives', function () {
    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload());
    $lhstp = Lhstp::firstOrFail();

    $this->actingAs($this->user)->post(route('lhstp.finalize', $lhstp), ['generate_document' => '0'])->assertRedirect();

    $lhstp->refresh();
    expect($lhstp->status)->toBe(Lhstp::STATUS_FINAL)
        ->and($lhstp->finalized_at)->not->toBeNull()
        ->and($lhstp->currentVersion->finalized_at)->not->toBeNull();

    $this->contract->forceFill(['work_name' => 'Nama Pekerjaan Baru', 'contract_value' => '999000000'])->save();

    $version = $lhstp->fresh()->currentVersion;
    expect($version->work_name_snapshot)->toBe('Pengadaan Jaringan Kantor')
        ->and($version->contract_value_snapshot)->toBe('120000000.00');

    $this->actingAs($this->user)->post(route('lhstp.archive', $lhstp))->assertRedirect();
    expect($lhstp->fresh()->status)->toBe(Lhstp::STATUS_ARCHIVED);
});

it('moves a draft LHSTP to the recycle bin and blocks deleting a finalized one', function () {
    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload(['lhstp_number' => 'LHSTP/ITMS/2026/010']));
    $draft = Lhstp::firstOrFail();

    $this->actingAs($this->user)->delete(route('lhstp.destroy', $draft))->assertRedirect();
    expect($draft->fresh()->trashed())->toBeTrue()
        ->and(RecycleBinItem::where('entity_type', 'lhstp')->where('entity_id', $draft->id)->count())->toBe(1);

    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload(['lhstp_number' => 'LHSTP/ITMS/2026/011']));
    $final = Lhstp::where('lhstp_number', 'LHSTP/ITMS/2026/011')->firstOrFail();
    $this->actingAs($this->user)->post(route('lhstp.finalize', $final), ['generate_document' => '0']);

    $this->actingAs($this->user)->delete(route('lhstp.destroy', $final))->assertSessionHasErrors('status');
    expect($final->fresh()->trashed())->toBeFalse();
});

it('warns about duplicate references, overlapping periods, and dates outside the contract without blocking', function () {
    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload(['lhstp_number' => 'LHSTP/ITMS/2026/020']));

    $second = $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload([
        'lhstp_number' => 'LHSTP/ITMS/2026/021',
        'realization_start' => '2026-11-04',
        'realization_end' => '2026-11-10',
    ]));

    $second->assertSessionHasNoErrors()->assertSessionHas('warning');

    $warnings = (string) session('warning');
    expect($warnings)->toContain('Nomor dokumen referensi')
        ->and($warnings)->toContain('periode pekerjaan');

    $this->actingAs($this->user)
        ->post(route('lhstp.store'), lhstpPayload([
            'lhstp_number' => 'LHSTP/ITMS/2026/022',
            'realization_start' => '2025-12-01',
            'realization_end' => '2025-12-05',
        ]))
        ->assertSessionHasNoErrors();

    expect((string) session('warning'))->toContain('di luar periode kontrak');
});

it('requires confirmation when LHSTP payments exceed the contract value', function () {
    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload([
        'lhstp_number' => 'LHSTP/ITMS/2026/030',
        'payment_amount' => '120000000',
    ]));

    $this->actingAs($this->user)
        ->post(route('lhstp.store'), lhstpPayload([
            'lhstp_number' => 'LHSTP/ITMS/2026/031',
            'payment_amount' => '120000000',
            'confirm_exceed' => '',
        ]))
        ->assertSessionHasErrors('confirm_exceed');

    expect(Lhstp::count())->toBe(1);
});

it('renders LHSTP list, detail, create, and edit pages', function () {
    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload());
    $lhstp = Lhstp::firstOrFail();

    $this->actingAs($this->user)->get(route('lhstp.index'))->assertOk()->assertSee('LHSTP/ITMS/2026/001');
    $this->actingAs($this->user)->get(route('lhstp.show', $lhstp))->assertOk()->assertSee('Budi Santoso');
    $this->actingAs($this->user)->get(route('lhstp.create'))->assertOk();
    $this->actingAs($this->user)->get(route('lhstp.edit', $lhstp))->assertOk();
});

it('offers the selected contract PO as the reference autofill source', function () {
    $this->actingAs($this->user)
        ->get(route('lhstp.create', ['contract_id' => $this->contract->id]))
        ->assertOk()
        ->assertSee('data-po-number="PO/ITMS/2026/101"', false)
        ->assertSee('data-po-date="2026-11-01"', false);
});

it('generates version specific PDF and DOCX documents that can be downloaded again later', function () {
    Storage::fake('local');

    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload());
    $lhstp = Lhstp::firstOrFail();
    $this->actingAs($this->user)->post(route('lhstp.finalize', $lhstp), ['generate_document' => '0']);

    $this->actingAs($this->user)
        ->post(route('lhstp.documents.store', $lhstp), ['document_format' => 'PDF'])
        ->assertRedirect();
    $this->actingAs($this->user)
        ->post(route('lhstp.documents.store', $lhstp), ['document_format' => 'DOCX'])
        ->assertRedirect();

    $version = $lhstp->fresh()->currentVersion;
    $pdf = GeneratedDocument::where('version_id', $version->id)->where('document_format', 'PDF')->firstOrFail();
    $docx = GeneratedDocument::where('version_id', $version->id)->where('document_format', 'DOCX')->firstOrFail();

    Storage::disk('local')->assertExists($pdf->storage_path);
    Storage::disk('local')->assertExists($docx->storage_path);

    expect(Storage::disk('local')->get($pdf->storage_path))->toStartWith('%PDF')
        ->toContain('Calibri-Bold')
        ->toContain('Calibri-Italic')
        ->and($docx->checksum_sha256)->toHaveLength(64)
        ->and($docx->file_size)->toBeGreaterThan(1000);

    $xml = (function () use ($docx) {
        $zip = new ZipArchive;
        $path = Storage::disk('local')->path($docx->storage_path);
        $zip->open($path);

        $entries = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            $entries[$name] = $zip->getFromIndex($i);
        }

        $zip->close();

        return $entries;
    })();

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $validXml = $dom->loadXML($xml['word/document.xml']);
    $xmlErrors = libxml_get_errors();
    libxml_clear_errors();
    $validHeader = $dom->loadXML($xml['word/header1.xml']);
    $headerErrors = libxml_get_errors();
    libxml_clear_errors();

    expect($xml)->toHaveKey('word/document.xml')
        ->and($validXml)->toBeTrue()
        ->and($xmlErrors)->toBe([])
        ->and($validHeader)->toBeTrue()
        ->and($headerErrors)->toBe([])
        ->and($xml['word/header1.xml'])->toContain('v:imagedata')
        ->and($xml['word/document.xml'])->toContain('LAPORAN HASIL SERAH TERIMA PEKERJAAN')
        ->toContain('IT &amp; Management System Manager')
        ->toContain('<w:b')
        ->toContain('<w:i')
        ->toContain('w:bottom')
        ->toContain('<w:u')
        ->toContain('Selasa, 17 November 2026')
        ->toContain('Terbilang: (Tiga Belas Juta Tiga Ratus Dua Puluh Ribu Rupiah)');

    // Reference template uses single line spacing throughout.
    expect($xml['word/document.xml'])->toContain('w:line="240"')
        ->not->toContain('w:line="292.8"');

    // Signature columns must mirror the template: PIHAK KEDUA on the left.
    expect($xml['word/document.xml'])->toMatch('/PIHAK KEDUA<\/w:t>.*?PIHAK PERTAMA<\/w:t>/s');

    $this->actingAs($this->user)
        ->get(route('documents.download', $pdf))
        ->assertOk();

    $this->actingAs($this->user)
        ->post(route('lhstp.documents.store', $lhstp), ['document_format' => 'PDF'])
        ->assertRedirect();

    expect(GeneratedDocument::where('version_id', $version->id)->count())->toBe(2);
});

it('calculates realization days inclusively', function () {
    expect(app(LhstpService::class)->realizationDays('2026-11-01', '2026-11-05'))->toBe(5)
        ->and(app(LhstpService::class)->realizationDays('2026-11-01', '2026-11-01'))->toBe(1);
});

it('prints the pre-PPN value, DPP, PPN, and total for an included-PPN contract', function () {
    Storage::fake('local');

    $contract = contractFor([
        'po_number' => 'PO/ITMS/2026/202',
        'ppn_status' => Contract::PPN_INCLUDED,
        'monthly_payment_amount' => '33300000',
    ]);

    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload([
        'contract_id' => $contract->id,
        'payment_amount' => '33300000',
    ]))->assertRedirect();

    $lhstp = Lhstp::firstOrFail();
    $this->actingAs($this->user)->post(route('lhstp.finalize', $lhstp), ['generate_document' => '0']);
    $this->actingAs($this->user)
        ->post(route('lhstp.documents.store', $lhstp), ['document_format' => 'DOCX'])
        ->assertRedirect();

    $docx = GeneratedDocument::where('version_id', $lhstp->currentVersion->id)->firstOrFail();
    $zip = new ZipArchive;
    $zip->open(Storage::disk('local')->path($docx->storage_path));
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();

    expect($xml)->toContain('Rp 30.000.000,00')
        ->toContain('Rp 27.500.000,00')
        ->toContain('Rp 3.300.000,00')
        ->toContain('Rp 33.300.000,00');
});

it('recovers the pre-PPN value from a total that already includes PPN', function () {
    $calculator = app(LhstpPaymentCalculator::class);

    $base = $calculator->paymentBeforePpn('33300000', '12', Contract::PPN_INCLUDED);
    $result = $calculator->calculate('33300000', '12', Contract::PPN_INCLUDED);

    expect($base)->toBe('30000000.00')
        ->and($result['dpp_lain'])->toBe('27500000.00')
        ->and($result['ppn_amount'])->toBe('3300000.00')
        ->and($result['total_payment'])->toBe('33300000.00')
        ->and(bcadd($base, $result['ppn_amount'], 2))->toBe('33300000.00')
        ->and($calculator->paymentBeforePpn('12000000', '12', Contract::PPN_EXCLUDED))->toBe('12000000.00');
});

it('rounds contract months up when the end date is within three days', function () {
    $months = fn (string $end): int => (new LhstpVersion([
        'contract_start_snapshot' => '2026-06-01',
        'contract_end_snapshot' => $end,
    ]))->contractMonths();

    expect($months('2026-10-31'))->toBe(5)
        ->and($months('2026-10-30'))->toBe(5)
        ->and($months('2026-10-29'))->toBe(5)
        ->and($months('2026-10-28'))->toBe(4)
        ->and($months('2026-10-01'))->toBe(4)
        ->and($months('2026-11-01'))->toBe(5);
});

it('formats the opname date with its Indonesian weekday', function () {
    expect(Format::tanggalHari('2026-11-03'))->toBe('Selasa, 03 November 2026')
        ->and(Format::tanggalHari('2026-11-17'))->toBe('Selasa, 17 November 2026');
});

it('formats rupiah amounts as Indonesian terbilang', function () {
    expect(Terbilang::rupiah('13320000.00'))->toBe('Tiga Belas Juta Tiga Ratus Dua Puluh Ribu Rupiah')
        ->and(Terbilang::rupiah('1000.00'))->toBe('Seribu Rupiah')
        ->and(Terbilang::rupiah('0.00'))->toBe('Nol Rupiah');
});

it('prints the linked PR subject before the work period and keeps it in the LHSTP snapshot', function () {
    $this->actingAs($this->user);
    $payload = lhstpPayload(['work_period' => 'Oktober 2026']);

    $fallback = $this->postJson(route('lhstp.document-text'), $payload)->assertOk()->json('reference');
    expect($fallback)->toContain('Perihal Penyelesaian Pekerjaan Pengadaan Jaringan Kantor periode Oktober 2026');

    $department = Department::create(['name' => 'Accounting Department']);
    $pr = app(PurchaseRequestService::class)->create([
        'recipient_department_id' => $department->id,
        'subject' => 'Sewa Laptop Kosera',
        'pr_date' => '2026-10-01',
        'category' => 'Fixed Asset',
        'items' => [['budget_name' => 'Laptop', 'quantity' => '1', 'unit_price' => '1000000']],
    ], $this->user);
    $this->contract->update(['purchase_request_id' => $pr->id]);

    $expected = 'Perihal Penyelesaian Pekerjaan Sewa Laptop Kosera periode Oktober 2026';
    $acceptance = 'Hasil pekerjaan dapat diterima sebagai Penyelesaian pekerjaan Sewa Laptop Kosera periode Oktober 2026.';

    $preview = $this->postJson(route('lhstp.document-text'), $payload)
        ->assertOk()
        ->assertJsonPath('acceptance', $acceptance);

    expect($preview->json('reference'))->toContain($expected);

    $this->post(route('lhstp.store'), $payload)->assertRedirect();
    $lhstp = Lhstp::firstOrFail();
    $pr->currentVersion->update(['subject' => 'Perihal baru']);

    $data = app(LhstpDocumentService::class)->documentText($lhstp, $lhstp->currentVersion);
    expect($data['text']['reference'])->toContain($expected)
        ->and($data['text']['acceptance'])->toBe($acceptance)
        ->and(view('documents.lhstp-pdf', $data)->render())->toContain($expected, 'Sewa Laptop Kosera periode Oktober 2026</strong>.');
});

it('edits generated LHSTP text in the draft and uses it in both document formats', function () {
    Storage::fake('local');

    $changes = [
        'reference' => "Referensi pengganti & tambahan.\nBaris kedua.",
        'firstName' => 'Nama penandatangan khusus',
        'totalValue' => 'Nominal tercetak khusus',
        'closing' => '',
    ];

    $this->actingAs($this->user)
        ->postJson(route('lhstp.document-text'), lhstpPayload())
        ->assertOk()
        ->assertJsonPath('totalValue', 'Rp 13.320.000,00')
        ->assertJsonPath('numberLine', 'Nomor: LHSTP/ITMS/2026/001');

    expect(Lhstp::count())->toBe(0);

    $this->post(route('lhstp.store'), lhstpPayload([
        'document_text' => $changes,
    ]))->assertRedirect();

    $lhstp = Lhstp::firstOrFail();
    $version = $lhstp->currentVersion;

    expect($version->document_text)->toBe($changes)
        ->and($version->total_payment)->toBe('13320000.00');

    $this->get(route('lhstp.edit', $lhstp))
        ->assertOk()
        ->assertSee('Isi Dokumen LHSTP')
        ->assertSee('Referensi pengganti & tambahan.');

    $data = app(LhstpDocumentService::class)->documentText($lhstp, $version);
    expect(view('documents.lhstp-pdf', $data)->render())
        ->toContain('Referensi pengganti &amp; tambahan.<br')
        ->toContain('Nama penandatangan khusus')
        ->toContain('Nominal tercetak khusus')
        ->not->toContain('Demikian Laporan Hasil Serah Terima Pekerjaan ini dibuat');

    $this->post(route('lhstp.finalize', $lhstp), ['generate_document' => '0'])->assertRedirect();
    foreach (['PDF', 'DOCX'] as $format) {
        $this->post(route('lhstp.documents.store', $lhstp), ['document_format' => $format])->assertRedirect();
    }

    $pdf = GeneratedDocument::where('document_format', 'PDF')->firstOrFail();
    expect(Storage::disk('local')->get($pdf->storage_path))->toStartWith('%PDF');

    $docx = GeneratedDocument::where('document_format', 'DOCX')->firstOrFail();
    $zip = new ZipArchive;
    expect($zip->open(Storage::disk('local')->path($docx->storage_path)))->toBeTrue();
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();

    expect($xml)->toContain('Referensi pengganti &amp; tambahan.')
        ->toContain('Baris kedua.')
        ->toContain('Nama penandatangan khusus')
        ->toContain('Nominal tercetak khusus')
        ->not->toContain('Demikian Laporan Hasil Serah Terima Pekerjaan ini dibuat');

    $this->post(route('lhstp.revise', $lhstp))->assertRedirect();
    expect($lhstp->fresh()->currentVersion->document_text)->toBe($changes);

    $this->put(route('lhstp.update', $lhstp), lhstpPayload([
        'document_text_present' => '1',
    ]))->assertRedirect();

    expect($lhstp->fresh()->currentVersion->document_text)->toBe([])
        ->and($version->fresh()->document_text)->toBe($changes);
});

it('opens a finalized LHSTP PDF inline for printing and keeps the download option', function () {
    Storage::fake('local');

    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload())->assertRedirect();
    $lhstp = Lhstp::firstOrFail();

    $this->post(route('lhstp.documents.store', $lhstp), [
        'document_format' => 'PDF',
        'print_pdf' => '1',
    ])->assertSessionHasErrors('document_format');

    $this->post(route('lhstp.finalize', $lhstp), ['generate_document' => '0'])->assertRedirect();
    $this->get(route('lhstp.show', $lhstp))->assertOk()->assertSee('Cetak PDF');

    $print = $this->post(route('lhstp.documents.store', $lhstp), [
        'document_format' => 'PDF',
        'print_pdf' => '1',
    ]);
    $pdf = $lhstp->documents()->where('document_format', 'PDF')->sole();
    $previewUrl = route('documents.lhstp-pdf', $pdf);
    $print->assertRedirect($previewUrl);

    $this->get(route('lhstp.show', $lhstp))
        ->assertOk()
        ->assertSee($previewUrl)
        ->assertSee('Unduh PDF');

    $preview = $this->get($previewUrl)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($preview->headers->get('Content-Disposition'))->toStartWith('inline')
        ->and($preview->streamedContent())->toStartWith('%PDF');

    $this->get(route('documents.download', $pdf))->assertDownload($pdf->original_filename);
    expect($lhstp->documents()->where('document_format', 'PDF')->count())->toBe(1);

    $this->post(route('lhstp.documents.store', $lhstp), ['document_format' => 'DOCX'])->assertRedirect();
    $docx = $lhstp->documents()->where('document_format', 'DOCX')->sole();
    $this->get(route('documents.lhstp-pdf', $docx))->assertNotFound();
    $this->get(route('documents.preview', $docx))->assertNotFound();

    auth()->logout();
    $this->get($previewUrl)->assertRedirect(route('login'));
});

it('previews a saved LHSTP draft without filing a generated document, then generates the selected final version', function () {
    Storage::fake('local');

    $this->actingAs($this->user)->post(route('lhstp.store'), lhstpPayload([
        'document_text' => ['totalValue' => 'Rp 99.000,00'],
    ]))->assertRedirect();
    $lhstp = Lhstp::firstOrFail();
    $original = $lhstp->currentVersion;
    $preview = route('lhstp.draft-pdf', $lhstp);

    $this->get(route('lhstp.show', $lhstp))->assertOk()
        ->assertSee('Pratinjau PDF Draft')
        ->assertSee('Nominal atau terbilang pada dokumen berbeda dari perhitungan sistem.');

    $response = $this->get($preview)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($response->headers->get('Content-Disposition'))->toStartWith('inline')
        ->and($response->getContent())->toStartWith('%PDF')
        ->and($lhstp->documents()->exists())->toBeFalse();

    $this->post(route('lhstp.finalize', $lhstp))->assertRedirect();
    $this->get($preview)->assertNotFound();
    $this->post(route('lhstp.revise', $lhstp))->assertRedirect();

    $revision = $lhstp->fresh()->currentVersion;
    $this->put(route('lhstp.update', $lhstp), lhstpPayload(['lhstp_number' => 'LHSTP/CHANGED']))
        ->assertSessionHasErrors('lhstp_number');
    $this->post(route('lhstp.documents.store', $lhstp), [
        'version_id' => $revision->id,
        'document_format' => 'PDF',
    ])->assertSessionHasErrors('document_format');

    $this->post(route('lhstp.documents.store', $lhstp), [
        'version_id' => $original->id,
        'document_format' => 'PDF',
    ])->assertRedirect(route('lhstp.show', $lhstp));
    expect($lhstp->documents()->sole()->version_id)->toBe($original->id);

    $this->get(route('lhstp.show', $lhstp))
        ->assertSee('name="version_id" value="'.$original->id.'"', false);

    $other = app(LhstpService::class)->create(lhstpPayload(['lhstp_number' => 'LHSTP/OTHER']), $this->user);
    $this->post(route('lhstp.documents.store', $other), [
        'version_id' => $original->id,
        'document_format' => 'PDF',
    ])->assertNotFound();

    auth()->logout();
    $this->get($preview)->assertRedirect(route('login'));
});
