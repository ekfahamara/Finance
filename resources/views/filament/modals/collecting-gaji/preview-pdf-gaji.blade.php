{{-- Isi modal pratinjau PDF: kolom flex yang mengisi ruang konten.
     Iframe memakai tinggi kalkulasi viewport (100dvh dikurangi chrome
     modal: header + padding + judul + footer) sehingga pas selayar
     tanpa ruang kosong maupun scroll ganda. PDF scroll di dalam iframe. --}}
<div class="flex min-h-0 flex-1 flex-col gap-3">
    <div class="flex flex-none items-center justify-between gap-2">
        <span
            title="{{ $previewFilename ?? '' }}"
            class="truncate text-xs text-gray-500 dark:text-gray-400"
        >
            {{ $previewFilename ?? '' }}
        </span>
    </div>

    @if ($previewUrl)
        {{-- Token supaya iframe dimuat ulang setiap preview baru dibuat.
             Ukuran via style inline agar kebal build CSS basi:
             lebar 100% mengikuti modal, tinggi 80vh dibatasi chrome modal. --}}
        <iframe
            key="preview-{{ $previewToken }}"
            src="{{ $previewUrl }}"
            title="Preview PDF Collecting Gaji"
            style="width:100%;height:80vh;max-height:calc(100dvh - 250px);min-height:320px;"
            class="h-[calc(100dvh-250px)] min-h-[320px] w-full min-w-0 flex-none rounded-lg border border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-white/5"
        ></iframe>
    @else
        <x-filament::empty-state
            icon="heroicon-o-document-text"
            heading="Belum Ada Preview"
            description="Kembali ke formulir pilihan untuk membuat preview PDF."
        />
    @endif
</div>
