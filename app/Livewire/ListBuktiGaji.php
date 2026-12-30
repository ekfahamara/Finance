<?php

namespace App\Livewire;

use App\Models\Trbankgaji;
use App\Services\PembayaranGajiService;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class ListBuktiGaji extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'tailwind';

    public bool $isOpen = false;

    public ?string $tanggalDari = null;

    public ?string $tanggalSampai = null;

    public ?string $bankFilter = null;

    public ?string $namaBankCari = null;

    public ?int $selectedId = null;

    protected int $perPage = 10;

    public function mount(): void
    {
        $this->tanggalDari = now()->startOfYear()->subYears(3)->format('Y-m-d');
        $this->tanggalSampai = now()->endOfYear()->addYear()->format('Y-m-d');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['tanggalDari', 'tanggalSampai', 'bankFilter', 'namaBankCari'])) {
            $this->resetPage();
        }
    }

    #[On('open-list-bukti-gaji')]
    public function open(): void
    {
        $this->selectedId = null;
        $this->resetPage();
        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->selectedId = null;
    }

    public function refreshData(): void
    {
        $this->resetPage();
    }

    public function cari(): void
    {
        $this->resetPage();
    }

    public function pilihBaris(int $id): void
    {
        $this->selectedId = ($this->selectedId === $id) ? null : $id;
    }

    public function konfirmasiPilih(?int $id = null): void
    {
        $id ??= $this->selectedId;

        if (! $id) {
            return;
        }

        $record = $this->filteredData()->firstWhere('id', $id);

        if (! $record) {
            return;
        }

        $this->dispatch('bukti-gaji-selected',
            tglGaji: $record['tanggal_gaji'],
            bankKode: $record['bank_kode'],
            bankNama: $record['bank_nama']
        );

        $this->close();
    }

    public function pilihLangsung(int $id): void
    {
        $this->konfirmasiPilih($id);
    }

    protected function filteredData(): Collection
    {
        $service = app(PembayaranGajiService::class);
        $records = $service->getDaftarBuktiGaji(
            $this->tanggalDari,
            $this->tanggalSampai,
            $this->bankFilter,
            $this->namaBankCari
        );

        $id = 1;

        return $records->map(function ($row) use (&$id) {
            return [
                'id' => $id++,
                'tanggal_gaji' => is_string($row->tgl_gaji) ? $row->tgl_gaji : $row->tgl_gaji->format('Y-m-d'),
                'bank_kode' => $row->bank_kode,
                'bank_nama' => $row->bank_nama,
                'jumlah' => (float) $row->jumlah,
            ];
        });
    }

    public function getBankOptionsProperty(): Collection
    {
        return Trbankgaji::query()
            ->select(['c_bank_gaji', 'n_bank'])
            ->orderBy('c_bank_gaji')
            ->get();
    }

    public function getRecordsProperty(): LengthAwarePaginator
    {
        $items = $this->filteredData();
        $page = $this->getPage();

        $slice = $items->slice(($page - 1) * $this->perPage, $this->perPage)->values();

        return new LengthAwarePaginator(
            $slice,
            $items->count(),
            $this->perPage,
            $page,
            ['pageName' => 'page'],
        );
    }

    public function render(): View
    {
        return view('filament.modals.pembayaran-gaji.list-bukti-gaji');
    }
}
