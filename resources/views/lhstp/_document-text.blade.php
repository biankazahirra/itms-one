@php
    $sections = \App\Support\LhstpDocumentText::SECTIONS;
    $documentText = old('document_text_present') ? old('document_text', []) : ($version?->document_text ?? []);
    $documentText = is_array($documentText) ? $documentText : [];
@endphp

<details id="lhstp-document-text" class="rounded-xl border border-line bg-surface p-6"
         data-preview-url="{{ route('lhstp.document-text') }}" @if (old('document_text') !== null || $errors->has('document_text.*')) open @endif>
    <summary class="cursor-pointer text-sm font-semibold uppercase tracking-wide text-muted">Isi Dokumen LHSTP (Opsional)</summary>

    <input type="hidden" name="document_text_present" value="1">

    <p class="mt-4 text-sm text-muted">
        Muat teks otomatis dari data form, lalu sunting bagian yang perlu diubah untuk PDF dan DOCX.
        Perubahan angka di sini hanya berlaku pada dokumen. Untuk mengoreksi perhitungan, gunakan bagian Pembayaran.
    </p>

    <div class="mt-3 flex flex-wrap items-center gap-3">
        <button type="button" class="btn btn-secondary" data-load-document-text>Muat Teks Otomatis</button>
        <p role="status" class="text-sm text-muted" data-document-text-status></p>
    </div>

    <div class="mt-5 space-y-3">
        @foreach ($sections as $section => $fields)
            <details class="rounded-lg border border-line p-4">
                <summary class="cursor-pointer font-medium">{{ $section }}</summary>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    @foreach ($fields as $key => [$label])
                        @php
                            $savedText = $documentText[$key] ?? '';
                            $isCustom = array_key_exists($key, $documentText) && is_scalar($savedText);
                            $name = "document_text[$key]";
                            $id = "document-text-$key";
                        @endphp
                        <div class="{{ strlen($fields[$key][1]) > 100 ? 'sm:col-span-2' : '' }}">
                            <label for="{{ $id }}" class="mb-1 block text-sm font-medium">{{ $label }}</label>
                            <textarea id="{{ $id }}" rows="{{ strlen($fields[$key][1]) > 100 ? 5 : 3 }}"
                                      maxlength="2000" class="input @error('document_text.'.$key) input-error @enderror"
                                      data-document-field="{{ $key }}" data-document-name="{{ $name }}"
                                      @if ($isCustom) name="{{ $name }}" @endif>{{ $isCustom ? $savedText : '' }}</textarea>
                            <button type="button" data-reset-document-field @if (! $isCustom) hidden @endif
                                    class="mt-1 text-xs font-medium text-primary hover:underline">Gunakan teks otomatis</button>
                            @error('document_text.'.$key)
                                <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </details>
        @endforeach
    </div>
</details>

<script>
    (() => {
        const editor = document.getElementById('lhstp-document-text');
        const form = editor.closest('form');
        const loadButton = editor.querySelector('[data-load-document-text]');
        const status = editor.querySelector('[data-document-text-status]');
        const fields = editor.querySelectorAll('[data-document-field]');
        let defaults = {};
        let loaded = false;

        async function loadText() {
            if (!form.reportValidity()) {
                status.textContent = 'Lengkapi data LHSTP untuk memuat teks otomatis.';
                return;
            }

            const data = new FormData(form);
            data.delete('_method');
            loadButton.disabled = true;
            status.textContent = 'Memuat teks otomatis…';

            try {
                const response = await fetch(editor.dataset.previewUrl, {
                    method: 'POST',
                    headers: {Accept: 'application/json'},
                    body: data,
                });
                const result = await response.json();
                if (!response.ok) {
                    status.textContent = result.message ?? 'Teks otomatis gagal dimuat.';
                    return;
                }

                defaults = result;
                loaded = true;
                for (const field of fields) {
                    if (!field.hasAttribute('name')) {
                        field.value = defaults[field.dataset.documentField] ?? '';
                    }
                }
                status.textContent = 'Teks otomatis dimuat. Sunting bagian yang perlu disesuaikan.';
            } catch {
                status.textContent = 'Teks otomatis gagal dimuat. Coba lagi.';
            } finally {
                loadButton.disabled = false;
            }
        }

        for (const field of fields) {
            const reset = field.nextElementSibling;
            field.addEventListener('input', () => {
                field.name = field.dataset.documentName;
                reset.hidden = false;
            });

            reset.addEventListener('click', () => {
                field.removeAttribute('name');
                field.value = defaults[field.dataset.documentField] ?? '';
                reset.hidden = true;
            });
        }

        form.addEventListener('change', (event) => {
            if (loaded && event.target.name && !editor.contains(event.target)) {
                loaded = false;
                status.textContent = 'Data form berubah. Muat ulang untuk melihat teks otomatis terbaru.';
            }
        });

        loadButton.addEventListener('click', loadText);
        editor.addEventListener('toggle', () => {
            if (editor.open && !loaded && !loadButton.disabled && form.checkValidity()) {
                loadText();
            }
        });
    })();
</script>
