@php
    $value = $version;
    $prefill = $prefill ?? [];
    $dateValue = fn ($date) => $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : ($date ?? '');
    $field = fn (string $key, $fallback = null) => old($key, $value?->{$key} ?? $prefill[$key] ?? $fallback);
    $contractId = (string) old('contract_id', $lhstp->contract_id ?: $selectedContract?->id);
    $selected = $contracts->firstWhere('id', (int) $contractId);
    $terminId = old('contract_termin_id', $value?->termin?->contract_termin_id);
    $types = \App\Models\Lhstp::REFERENCE_TYPES;
    $referenceType = old('reference_document_type', $value?->reference_document_type ?? \App\Models\Lhstp::REFERENCE_BERITA_ACARA);
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6" id="lhstp-form">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-danger/30 bg-danger/5 px-4 py-3 text-sm text-danger">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <section class="rounded-xl border border-line bg-surface p-6">
        <h3 class="mb-5 text-sm font-semibold uppercase tracking-wide text-muted">Kontrak dan Identitas LHSTP</h3>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <div id="contract-search-group" class="mb-3" hidden>
                    <label for="contract-search" class="mb-1.5 block text-sm font-medium">Cari kontrak</label>
                    <input id="contract-search" type="search" placeholder="Nomor PO, pekerjaan, atau vendor"
                           class="input" aria-controls="contract_id">
                    <p id="contract-search-status" class="mt-1 text-xs text-muted" role="status" hidden></p>
                </div>
                <x-field name="contract_id" label="Kontrak" required
                         help="Kontrak Aktif dan Nonaktif dapat dipilih.">
                    <select id="contract_id" name="contract_id" required
                            @error('contract_id') aria-invalid="true" aria-describedby="contract_id-error" @enderror
                            class="input input-select @error('contract_id') input-error @enderror">
                        <option value="">Pilih kontrak</option>
                        @foreach ($contracts as $contract)
                            @php
                                $contractSummary = implode(' · ', array_filter([
                                    $contract->vendor?->company_name,
                                    'Nilai kontrak '.\App\Support\Format::rupiah($contract->contract_value, 2),
                                    $contract->ppn_status,
                                    'Pembayaran '.$contract->payment_method,
                                ]));
                            @endphp
                            <option value="{{ $contract->id }}"
                                    data-po-number="{{ $contract->po_number }}"
                                    data-po-date="{{ $contract->contract_date?->format('Y-m-d') }}"
                                    data-payment-method="{{ $contract->payment_method }}"
                                    data-payment-amount="{{ $contractDefaults[$contract->id]['payment_amount'] }}"
                                    data-payment-terms="{{ $contractDefaults[$contract->id]['payment_terms'] }}"
                                    data-payment-terms-template="{{ $contractDefaults[$contract->id]['payment_terms_template'] }}"
                                    data-summary="{{ $contractSummary }}"
                                    @selected($contractId === (string) $contract->id)>
                                {{ $contract->po_number }} — {{ $contract->work_name }} ({{ $contract->vendor?->company_name }})
                            </option>
                        @endforeach
                    </select>
                    <p id="selected-contract-summary" class="mt-2 text-xs text-muted" role="status" @if (! $selected) hidden @endif>
                        @if ($selected)
                            {{ $selected->vendor?->company_name }} ·
                            Nilai kontrak {{ \App\Support\Format::rupiah($selected->contract_value, 2) }} ·
                            {{ $selected->ppn_status }} · Pembayaran {{ $selected->payment_method }}
                        @endif
                    </p>
                </x-field>
            </div>

            <x-field name="lhstp_number" label="Nomor LHSTP" required help="Unik antar LHSTP. Revisi memakai nomor yang sama.">
                <input id="lhstp_number" name="lhstp_number" type="text" required maxlength="100"
                       @if ($version?->version_number > 1) readonly @endif
                       value="{{ $version?->version_number > 1 ? $lhstp->lhstp_number : old('lhstp_number', $lhstp->lhstp_number) }}"
                       @error('lhstp_number') aria-invalid="true" aria-describedby="lhstp_number-error" @enderror
                       class="input @error('lhstp_number') input-error @enderror">
            </x-field>

            <x-field name="lhstp_date" label="Tanggal LHSTP" required>
                <input id="lhstp_date" name="lhstp_date" type="date" required
                       value="{{ $dateValue(old('lhstp_date', $value?->lhstp_date ?? now())) }}"
                       class="input @error('lhstp_date') input-error @enderror">
            </x-field>

            <x-field name="work_period" label="Periode Pekerjaan" required help="Contoh: November 2026.">
                <input id="work_period" name="work_period" type="text" required maxlength="150"
                       value="{{ $field('work_period') }}"
                       class="input @error('work_period') input-error @enderror">
            </x-field>

            <x-field name="opname_date" label="Tanggal Opname" required help="Default mengikuti Tanggal LHSTP, dapat diubah.">
                <input id="opname_date" name="opname_date" type="date" required
                       value="{{ $dateValue($field('opname_date', now())) }}"
                       class="input @error('opname_date') input-error @enderror">
            </x-field>

            <x-field name="signature_date" label="Tanggal Tanda Tangan" required help="Default mengikuti Tanggal LHSTP, dapat diubah.">
                <input id="signature_date" name="signature_date" type="date" required
                       value="{{ $dateValue($field('signature_date', now())) }}"
                       class="input @error('signature_date') input-error @enderror">
            </x-field>

            <div id="contract-termin-field">
                <x-field name="contract_termin_id" label="Termin Kontrak"
                         help="Wajib untuk kontrak dengan metode pembayaran Termin.">
                    <select id="contract_termin_id" name="contract_termin_id"
                            @error('contract_termin_id') aria-invalid="true" aria-describedby="contract_termin_id-error" @enderror
                            class="input input-select @error('contract_termin_id') input-error @enderror">
                        <option value="">Pilih termin</option>
                        @foreach ($contracts as $contract)
                            @foreach ($contract->termins as $termin)
                                <option value="{{ $termin->id }}" data-contract="{{ $contract->id }}"
                                        @selected((string) $terminId === (string) $termin->id)>
                                    {{ $termin->termin_name }} — {{ \App\Support\Format::rupiah($termin->nominal_amount, 2) }}
                                </option>
                            @endforeach
                        @endforeach
                    </select>
                </x-field>
            </div>
        </div>
    </section>

    <section class="rounded-xl border border-line bg-surface p-6">
        <h3 class="mb-5 text-sm font-semibold uppercase tracking-wide text-muted">Realisasi Pekerjaan</h3>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="realization_start" label="Tanggal Mulai Realisasi" required>
                <input id="realization_start" name="realization_start" type="date" required
                       value="{{ $dateValue($field('realization_start')) }}"
                       class="input @error('realization_start') input-error @enderror">
            </x-field>

            <x-field name="realization_end" label="Tanggal Selesai Realisasi" required
                     help="Tidak boleh lebih awal dari tanggal mulai. Di luar periode kontrak hanya memunculkan peringatan.">
                <input id="realization_end" name="realization_end" type="date" required
                       value="{{ $dateValue($field('realization_end')) }}"
                       class="input @error('realization_end') input-error @enderror">
            </x-field>
        </div>
    </section>

    <section class="rounded-xl border border-line bg-surface p-6">
        <h3 class="mb-5 text-sm font-semibold uppercase tracking-wide text-muted">Dokumen Referensi</h3>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="reference_document_type" label="Jenis Dokumen Referensi" required>
                <select id="reference_document_type" name="reference_document_type" required
                        data-po-number="{{ $selected?->po_number }}"
                        data-po-date="{{ $selected?->contract_date?->format('Y-m-d') }}"
                        class="input input-select @error('reference_document_type') input-error @enderror">
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected($referenceType === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </x-field>

            <div id="reference-name-field">
                <x-field name="reference_document_name" label="Nama Dokumen Lainnya"
                         help="Wajib bila jenis dokumen adalah Dokumen Lainnya.">
                    <input id="reference_document_name" name="reference_document_name" type="text" maxlength="200"
                           value="{{ $field('reference_document_name') }}"
                           class="input @error('reference_document_name') input-error @enderror">
                </x-field>
            </div>

            <x-field name="reference_document_number" label="Nomor Dokumen Referensi" required>
                <input id="reference_document_number" name="reference_document_number" type="text" required maxlength="150"
                       value="{{ $field('reference_document_number') }}"
                       class="input @error('reference_document_number') input-error @enderror">
            </x-field>

            <x-field name="reference_document_date" label="Tanggal Dokumen Referensi" required>
                <input id="reference_document_date" name="reference_document_date" type="date" required
                       value="{{ $dateValue($field('reference_document_date')) }}"
                       class="input @error('reference_document_date') input-error @enderror">
            </x-field>
        </div>
    </section>

    <section class="rounded-xl border border-line bg-surface p-6">
        <h3 class="mb-5 text-sm font-semibold uppercase tracking-wide text-muted">Pembayaran</h3>

        <div class="grid gap-5 sm:grid-cols-3">
            <x-field name="payment_amount" label="Nilai Pembayaran" required help="Wajib lebih dari nol.">
                <input id="payment_amount" name="payment_amount" type="number" step="0.01" min="0.01" required
                       value="{{ $field('payment_amount') }}"
                       class="input @error('payment_amount') input-error @enderror">
            </x-field>

            <x-field name="ppn_rate" label="Tarif PPN (%)" required help="Default 12. Dapat disesuaikan.">
                <input id="ppn_rate" name="ppn_rate" type="number" step="0.0001" min="0" max="100" required
                       value="{{ $field('ppn_rate', \App\Models\Lhstp::DEFAULT_PPN_RATE) }}"
                       class="input @error('ppn_rate') input-error @enderror">
            </x-field>

            <x-field name="cost_center" label="Cost Center" required help="Default 3111440.">
                <input id="cost_center" name="cost_center" type="text" required maxlength="40"
                       value="{{ $field('cost_center', \App\Models\Lhstp::DEFAULT_COST_CENTER) }}"
                       class="input @error('cost_center') input-error @enderror">
            </x-field>
        </div>

        <div class="mt-5 rounded-lg border border-line bg-app px-4 py-3 text-sm">
            <p class="text-muted">
                DPP LAIN dan PPN dihitung otomatis mengikuti status PPN kontrak. Hanya Total Pembayaran
                yang dibulatkan ke rupiah penuh.
            </p>
        </div>

        <label class="mt-5 flex items-start gap-2 text-sm">
            <input type="checkbox" name="confirm_exceed" value="1" @checked(old('confirm_exceed'))
                   class="mt-0.5 size-4 rounded border-line text-primary focus:ring-primary/20">
            <span>Total pembayaran boleh melebihi nilai kontrak (konfirmasi).</span>
        </label>
        @error('confirm_exceed')
            <p class="mt-1 text-sm text-danger">{{ $message }}</p>
        @enderror
    </section>

    <details class="rounded-xl border border-line bg-surface p-6"
             @if ($errors->hasAny(['work_conclusion', 'payment_terms'])) open @endif>
        <summary class="cursor-pointer text-sm font-semibold">Kesimpulan dan Ketentuan Pembayaran</summary>
        <p class="mt-2 text-sm text-muted">Periksa atau sesuaikan teks otomatis sebelum menyimpan.</p>

        <div class="mt-5 space-y-5">
            <x-field name="work_conclusion" label="Kesimpulan Pekerjaan" required
                     help="Terisi otomatis dari kontrak dan periode. Dapat diubah untuk kasus khusus.">
                <textarea id="work_conclusion" name="work_conclusion" rows="3" required
                          class="input @error('work_conclusion') input-error @enderror">{{ $field('work_conclusion') }}</textarea>
            </x-field>

            <x-field name="payment_terms" label="Ketentuan Pembayaran" required
                     help="Mengikuti Nilai Pembayaran selama teks otomatis digunakan. Teks dapat disesuaikan.">
                <textarea id="payment_terms" name="payment_terms" rows="3" required
                          class="input @error('payment_terms') input-error @enderror">{{ $field('payment_terms') }}</textarea>
            </x-field>
        </div>
    </details>

    @include('lhstp._document-text')

    <div class="sticky bottom-0 z-10 flex flex-wrap items-center gap-3 rounded-xl border border-line bg-surface px-4 py-3 shadow-sm">
        <button type="submit" class="btn btn-primary">Simpan Draft</button>
        <a href="{{ $lhstp->exists ? route('lhstp.show', $lhstp) : route('lhstp.index') }}" class="btn btn-secondary">Batal</a>
    </div>
</form>

<script>
    (() => {
        const form = document.getElementById('lhstp-form');
        const get = (id) => document.getElementById(id);
        const contract = get('contract_id');
        const search = get('contract-search');
        const searchStatus = get('contract-search-status');
        const summary = get('selected-contract-summary');
        const contractOptions = [...contract.options];
        const termin = get('contract_termin_id');
        const purchaseOrder = @json(\App\Models\Lhstp::REFERENCE_PURCHASE_ORDER);
        const terminMethod = @json(\App\Models\Contract::PAYMENT_TERMIN);
        const referenceType = get('reference_document_type');
        const otherReference = @json(\App\Models\Lhstp::REFERENCE_OTHER);
        const referenceName = get('reference_document_name');
        const referenceNumber = get('reference_document_number');
        const referenceDate = get('reference_document_date');
        const paymentAmount = get('payment_amount');
        const paymentTerms = get('payment_terms');
        const lhstpDate = get('lhstp_date');
        const workPeriod = get('work_period');
        const workConclusion = get('work_conclusion');
        const conclusionPrefix = 'Hasil pekerjaan dapat diterima sebagai Penyelesaian pekerjaan periode ';

        const selectedContract = () => contract.selectedOptions[0]?.dataset ?? {};
        let previousContract = selectedContract();
        let previousDate = lhstpDate.value;
        let previousConclusion = workPeriod.value.trim() ? conclusionPrefix + workPeriod.value.trim() + '.' : '';

        function updateAutomaticValue(field, before, after) {
            if (field.value === '' || field.value === (before ?? '')) {
                field.value = after ?? '';
            }
        }

        function automaticPaymentTerms(selected, amount) {
            if (!selected.paymentTermsTemplate) {
                return '';
            }

            const [whole, fraction = ''] = amount.split('.');
            const integer = /^[0-9]+$/.test(whole) ? BigInt(whole).toLocaleString('id-ID') : '0';
            const cents = fraction.padEnd(2, '0').slice(0, 2);
            const rupiah = 'Rp ' + integer + (cents === '00' ? '' : ',' + cents);

            return selected.paymentTermsTemplate.replace('{amount}', rupiah);
        }

        const zeroPaymentTerms = automaticPaymentTerms(previousContract, '');
        let previousPaymentTerms = [previousContract.paymentTerms, zeroPaymentTerms].includes(paymentTerms.value)
            ? paymentTerms.value
            : automaticPaymentTerms(previousContract, paymentAmount.value);

        function syncPaymentTerms() {
            const next = automaticPaymentTerms(selectedContract(), paymentAmount.value);
            updateAutomaticValue(paymentTerms, previousPaymentTerms, next);
            previousPaymentTerms = next;
        }

        function syncContract() {
            const selected = selectedContract();
            const requiresTermin = selected.paymentMethod === terminMethod;

            summary.textContent = selected.summary ?? '';
            summary.hidden = !selected.summary;
            get('contract-termin-field').hidden = !requiresTermin;
            termin.disabled = !requiresTermin;
            termin.required = requiresTermin;
            for (const option of termin.options) {
                if (!option.value) {
                    continue;
                }

                option.disabled = option.dataset.contract !== contract.value;
                option.hidden = option.disabled;
                if (option.disabled && option.selected) {
                    termin.value = '';
                }
            }
        }

        function syncReferenceName() {
            const isOther = referenceType.value === otherReference;
            get('reference-name-field').hidden = !isOther;
            referenceName.required = isOther;
            referenceName.disabled = !isOther;
        }

        get('contract-search-group').hidden = false;

        search.addEventListener('input', () => {
            const terms = search.value.trim().toLocaleLowerCase('id').split(/\s+/).filter(Boolean);
            const selected = contract.value;
            const matches = new Set(contractOptions.slice(1).filter((option) => {
                const text = option.textContent.toLocaleLowerCase('id');
                return terms.every((term) => text.includes(term));
            }));
            const visible = contractOptions.slice(1).filter((option) => option.value === selected || matches.has(option));

            contract.replaceChildren(contractOptions[0], ...visible);
            contract.value = selected;
            searchStatus.hidden = terms.length === 0;
            searchStatus.textContent = matches.size ? matches.size + ' kontrak ditemukan.' : 'Kontrak tidak ditemukan.';
        });

        search.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                contract.focus();
            }
        });

        contract.addEventListener('change', () => {
            const selected = selectedContract();
            updateAutomaticValue(paymentAmount, previousContract.paymentAmount, selected.paymentAmount);
            syncPaymentTerms();

            if (referenceType.value === purchaseOrder) {
                updateAutomaticValue(referenceNumber, previousContract.poNumber, selected.poNumber);
                updateAutomaticValue(referenceDate, previousContract.poDate, selected.poDate);
            }

            previousContract = selected;
            syncContract();
        });

        paymentAmount.addEventListener('input', syncPaymentTerms);

        referenceType.addEventListener('change', () => {
            const selected = selectedContract();
            syncReferenceName();

            if (referenceType.value === purchaseOrder) {
                updateAutomaticValue(referenceNumber, '', selected.poNumber);
                updateAutomaticValue(referenceDate, '', selected.poDate);
            } else {
                updateAutomaticValue(referenceNumber, selected.poNumber, '');
                updateAutomaticValue(referenceDate, selected.poDate, '');
            }
        });

        lhstpDate.addEventListener('change', () => {
            if (lhstpDate.value) {
                updateAutomaticValue(get('opname_date'), previousDate, lhstpDate.value);
                updateAutomaticValue(get('signature_date'), previousDate, lhstpDate.value);
                previousDate = lhstpDate.value;
            }
        });

        workPeriod.addEventListener('input', () => {
            const period = workPeriod.value.trim();
            if (period) {
                const next = conclusionPrefix + period + '.';
                updateAutomaticValue(workConclusion, previousConclusion, next);
                previousConclusion = next;
            }
        });

        form.addEventListener('invalid', (event) => {
            for (let details = event.target.closest('details'); details; details = details.parentElement.closest('details')) {
                details.open = true;
            }
        }, true);

        syncContract();
        syncPaymentTerms();
        syncReferenceName();
    })();
</script>
