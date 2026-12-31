<?php

namespace App\Filament\Pages;

use App\Actions\PembayaranGaji\GeneratePembayaranGajiPdfAction;
use App\Models\Tmowner;
use App\Models\Trbank;
use App\Models\Trbankgaji;
use App\Models\Trpay;
use App\Models\User;
use App\Services\PembayaranGajiService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\On;
use Throwable;
use UnitEnum;

/**
 * @property Schema $form
 */
class PembayaranGaji extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|UnitEnum|null $navigationGroup = 'Cash Out';

    protected static ?string $navigationLabel = 'Pembayaran Gaji';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'cash-out/pembayaran-gaji';

    protected string $view = 'filament.pages.pembayaran-gaji';

    public ?array $data = [];

    public array $rincianGaji = [];

    public string $searchPon = '';

    public string $searchRekeningBayar = '';

    public string $searchBankTujuan = '';

    public bool $uraianPembayaranDefault = true;

    public bool $showPrintModal = false;

    public bool $showFormNotaTransferModal = false;

    public bool $isEditMode = false;

    public ?string $noBuktiEdit = null;

    public bool $showModalTransaksiSebelumnya = false;

    public string $searchTransaksiSebelumnya = '';

    public array $formNotaTransferData = [
        'jenis_transfer' => 'TRA',
        'operator_nik' => '',
        'operator_nama' => '',
        'operator_jabatan' => '',
        'originator_nik' => '',
        'originator_nama' => '',
        'originator_jabatan' => '',
        'berita_penerima' => '',
        'biaya_bank' => 'BENEFICIARY',
        'rekening_an' => '',
        'nama_penerima' => '',
        'alamat_penerima' => '',
        'no_rekening' => '',
        'bank_penerima' => '',
        'nama_alamat_bank' => '',
        'bank_koresponden' => '',
    ];

    /**
     * @var array<int, array{nik: string, nama: string, jabatan: string}>
     */
    public array $daftarOperatorFormNotaTransfer = [];

    /**
     * @var array<int, array{nik: string, nama: string, jabatan: string}>
     */
    public array $daftarOriginatorFormNotaTransfer = [];

    public function getTitle(): string
    {
        return 'Pembayaran Gaji';
    }

    public function mount(): void
    {
        $service = app(PembayaranGajiService::class);
        $today = now()->toDateString();
        $caraPembayaran = 'TRF';

        $previewSeq = $service->getPreviewNoBuktiMedia(
            $today,
            'CO',
            $caraPembayaran
        );

        $this->rincianGaji = [];
        $this->showPrintModal = false;
        $this->showFormNotaTransferModal = false;
        $this->uraianPembayaranDefault = true;
        $this->daftarOperatorFormNotaTransfer = [];
        $this->daftarOriginatorFormNotaTransfer = [];

        $this->form->fill([
            'nomor_bukti' => '',
            'lok' => '01',
            'tgl_proses' => '',
            'tgl_bukti_media' => $today,
            'no_bukti_media_prefix' => 'KU0000',
            'no_bukti_media' => $previewSeq,
            'bank_kode' => '',
            'bank_nama' => '',
            'uraian_pembayaran' => 'Pembayaran Gaji Karyawan',
            'pon_no' => '',
            'pon_seq' => '',
            'pon_sub' => '',
            'pon_ket' => '',
            'rek_bayar_no' => '',
            'rek_bayar_nama' => '',
            'no_giro_cek' => '',
            'cara_pembayaran' => 'TRF',
            'pj_kode' => '',
            'pj_nama' => '',
            'rek_no' => 'TERLAMPIR',
            'rek_val' => 'IDR',
            'bank_tujuan' => '',
            'c_org_id' => 'CO',
        ]);
    }

    #[On('bukti-gaji-selected')]
    public function pilihBuktiGaji(string $tglGaji, string $bankKode, string $bankNama): void
    {
        $tglGaji = Carbon::parse($tglGaji)->toDateString();
        $service = app(PembayaranGajiService::class);

        $this->data['tgl_proses'] = $tglGaji;
        $this->sinkronkanUraianPembayaranDefault($tglGaji);
        $this->data['bank_kode'] = $bankKode;
        $this->data['bank_nama'] = $bankNama;

        // Query rincian gaji dari TMEMPSALPAY sesuai Query 10 FD
        $rincian = $service->getRincianGaji($tglGaji, $bankKode);
        $this->rincianGaji = $rincian->map(fn ($r) => $r->toArray())->all();

        if (! empty($this->rincianGaji)) {
            $first = $this->rincianGaji[0];
            $this->data['nomor_bukti'] = $first['i_inv_gaji'] ?? "PGJ/{$bankKode}/".date('Ymd', strtotime($tglGaji));
            $this->data['lok'] = $first['c_emp_payloc'] ?? '01';
        } else {
            $this->data['nomor_bukti'] = "PGJ/{$bankKode}/".date('Ymd', strtotime($tglGaji));
        }

        Notification::make()
            ->title('Bukti gaji terpilih')
            ->body('Memuat '.count($this->rincianGaji)." unit organisasi untuk proses gaji {$tglGaji} ({$bankKode}).")
            ->success()
            ->send();
    }

    public function updatedDataTglBuktiMedia(?string $value): void
    {
        if (filled($value)) {
            $service = app(PembayaranGajiService::class);

            $caraPembayaran = $this->data['cara_pembayaran'] ?? 'CHK';

            $this->data['no_bukti_media'] = $service->getPreviewNoBuktiMedia(
                $value,
                $this->data['c_org_id'] ?? 'CO',
                $caraPembayaran
            );
        }
    }

    public function updatedDataTglProses(?string $value): void
    {
        $this->sinkronkanUraianPembayaranDefault($value);
    }

    public function updatedDataUraianPembayaran(?string $value): void
    {
        $this->uraianPembayaranDefault = false;
    }

    private function sinkronkanUraianPembayaranDefault(?string $tglProses): void
    {
        if (! $this->uraianPembayaranDefault) {
            return;
        }

        $this->data['uraian_pembayaran'] = filled($tglProses)
            ? 'Pembayaran Gaji Karyawan '.Carbon::parse($tglProses)
                ->locale('id')
                ->translatedFormat('F Y')
            : 'Pembayaran Gaji Karyawan';
    }

    public function updatedDataCaraPembayaran(?string $value): void
    {
        $tanggal = $this->data['tgl_bukti_media'] ?? null;

        if (filled($tanggal)) {
            $service = app(PembayaranGajiService::class);

            $this->data['no_bukti_media'] = $service->getPreviewNoBuktiMedia(
                $tanggal,
                $this->data['c_org_id'] ?? 'CO',
                $value ?? 'CHK'
            );
        }
    }

    public function updatedDataBankKode(?string $value): void
    {
        if (filled($value)) {
            $bank = Trbankgaji::query()->where('c_bank_gaji', $value)->first();
            $this->data['bank_nama'] = $bank ? $bank->n_bank : $value;
        }
    }

    public function updatedDataPjKode(?string $value): void
    {
        $this->data['pj_nama'] = $this->namaPenanggungJawab($value);
    }

    private function namaPenanggungJawab(?string $kode): string
    {
        if (blank($kode)) {
            return '';
        }

        return (string) (Tmowner::query()
            ->where('c_trans', 'TRS')
            ->where('c_org_id', 'CO')
            ->where('i_emp_own1', $kode)
            ->value('n_emp_own1') ?? '');
    }

    public function getJumlahPembayaranProperty(): float
    {
        return (float) collect($this->rincianGaji)->sum(
            fn (array $row) => (float) ($row['jumlah_dibayar'] ?? (($row['besar_gaji'] ?? 0) - ($row['potongan'] ?? 0)))
        );
    }

    public function getPrintPreviewDataProperty(): array
    {
        if (! $this->showPrintModal || empty($this->rincianGaji)) {
            return [];
        }

        $user = auth()->user();
        $printedBy = $user instanceof User ? $user->name : 'CASHOUT';

        return app(GeneratePembayaranGajiPdfAction::class)->buildPrintData(
            $this->data ?? [],
            $this->rincianGaji,
            $this->formNotaTransferData,
            $this->jumlahPembayaran,
            $printedBy,
        );
    }

    // Modal Callback Handlers
    public function pilihPon(string $c_pgm, string $c_pgm_sub, string $c_pgm_ver, string $e_pgm): void
    {
        $this->data['pon_no'] = $c_pgm;
        $this->data['pon_seq'] = $c_pgm_sub;
        $this->data['pon_sub'] = $c_pgm_ver;
        $this->data['pon_ket'] = $e_pgm;

        $this->unmountAction();
        Notification::make()->title('Project PON terpilih')->success()->send();
    }

    public function cariProjectPon(): void
    {
        $this->searchPon = trim($this->searchPon);
    }

    public function cariRekeningBayar(): void
    {
        $this->searchRekeningBayar = trim($this->searchRekeningBayar);
    }

    public function cariDaftarBankTujuan(): void
    {
        $this->searchBankTujuan = trim($this->searchBankTujuan);
    }

    public function pilihRekBayar(
    string $nomorRek,
    string $namaBank,
    string $kodeBank,
    string $valuta,
    string $kodeJenisRekening
    ): void {
    $this->data['rek_bayar_no'] = $nomorRek;
    $this->data['rek_bayar_nama'] = $namaBank;
    $this->data['rek_bayar_bank_kode'] = $kodeBank;
    $this->data['rek_bayar_jenis_kode'] = $kodeJenisRekening;
    $this->data['rek_val'] = $valuta;
    $this->data['bank_tujuan'] = $namaBank;

    // LOG DEBUG
    logger()->info('PILIH REKENING PEMBAYARAN', [
        'nomor_rekening' => $nomorRek,
        'nama_bank' => $namaBank,
        'kode_bank' => $kodeBank,
        'valuta' => $valuta,
        'jenis_rekening' => $kodeJenisRekening,
        'data_state' => $this->data,
    ]);

    $this->unmountAction();

    Notification::make()
        ->title('Rekening sumber terpilih')
        ->success()
        ->send();
    }

    public function pilihGiro(string $noGiro): void
    {
        $this->data['no_giro_cek'] = $noGiro;

        $this->unmountAction();
        Notification::make()->title('Nomor giro/cek terpilih')->success()->send();
    }

    public function pilihPj(string $nik, string $nama): void
    {
        $this->data['pj_kode'] = $nik;
        $this->data['pj_nama'] = $nama;

        $this->unmountAction();
        Notification::make()->title('Penanggung jawab terpilih')->success()->send();
    }

    public function pilihBankTujuan(string $namaBank): void
    {
        $this->data['bank_tujuan'] = $namaBank;

        $this->unmountAction();
        Notification::make()->title('Bank tujuan terpilih')->success()->send();
    }

    public function form(Schema $schema): Schema
    {
        $service = app(PembayaranGajiService::class);

        return $schema
            ->components([
                Grid::make(12)
                    ->extraAttributes(['class' => 'items-stretch'])
                    ->schema([

                        Section::make('Nomor Bukti Gaji')
                            ->columnSpan(7)
                            ->extraAttributes(['class' => 'h-full flex flex-col'])
                            ->schema([
                                Grid::make(5)
                                    ->schema([
                                        TextInput::make('nomor_bukti')
                                            ->label('Nomor Bukti')
                                            ->disabled()
                                            ->placeholder('Pilih Bukti Gaji...')
                                            ->columnSpan(2),

                                        TextInput::make('lok')
                                            ->label('Lokasi')
                                            ->disabled()
                                            ->columnSpan(1),

                                        DatePicker::make('tgl_proses')
                                            ->label('Tanggal Proses')
                                            ->displayFormat('d-m-Y')
                                            ->columnSpan(2)
                                            ->live()
                                            ->suffixAction(
                                                Action::make('cariBukti')
                                                    ->icon('heroicon-o-magnifying-glass')
                                                    ->tooltip('Cari Bukti Gaji')
                                                    ->action(fn () => $this->dispatch('open-list-bukti-gaji')),
                                            ),
                                    ]),

                                Grid::make(5)
                                    ->schema([
                                        Select::make('bank_kode')
                                            ->label('Pembayaran Via')
                                            ->columnSpan(2)
                                            ->options(fn () => Trbankgaji::query()->pluck('c_bank_gaji', 'c_bank_gaji')->all())
                                            ->live(),

                                        TextInput::make('bank_nama')
                                            ->label('Nama Bank')
                                            ->disabled()
                                            ->columnSpan(3),
                                    ]),
                            ]),

                        
                        Section::make('Tanggal Bukti Media')
                            ->columnSpan(5)
                            ->extraAttributes(['class' => 'h-full flex flex-col'])
                            ->schema([
                                DatePicker::make('tgl_bukti_media')
                                    ->label('Tanggal Bukti Media')
                                    ->displayFormat('d-m-Y')
                                    ->required()
                                    ->live(),

                                Grid::make(3)
                                    ->schema([
                                        TextInput::make('no_bukti_media_prefix')
                                            ->label('Organisasi')
                                            ->disabled(),

                                        TextInput::make('no_bukti_media')
                                            ->label('No. Bukti Media')
                                            ->disabled()
                                            ->columnSpan(2),
                                    ]),

                                View::make('filament.pages.partials.modal-transaksi-sebelumnya')
                                    ->viewData(fn () => [
                                        'searchTransaksiSebelumnya' => $this->searchTransaksiSebelumnya,
                                    ])
                                    ->columnSpanFull(),
                            ]),
                    ]),

                TextInput::make('uraian_pembayaran')
                    ->label('Uraian Pembayaran')
                    ->required()
                    ->columnSpanFull(),

                Grid::make(12)
                    ->extraAttributes(['class' => 'items-stretch'])
                    ->schema([
                        Section::make('Project No. (PON)')
                            ->columnSpan(6)
                            ->extraAttributes(['class' => 'h-full flex flex-col'])
                            ->schema([
 
                                Grid::make(12)
                                    ->schema([
                                        TextInput::make('pon_no')
                                            ->label('Program')
                                            ->columnSpan(4),

                                        TextInput::make('pon_seq')
                                            ->label('Sub')
                                            ->columnSpan(4),

                                        TextInput::make('pon_sub')
                                            ->label('Versi')
                                            ->columnSpan(4),
                                    ]),

                                Grid::make(4)
                                    ->schema([
                                        TextInput::make('pon_ket')
                                            ->label('Nama Project')
                                            ->columnSpan(4)
                                            ->suffixAction(
                                                Action::make('cariPon')
                                                    ->icon('heroicon-o-magnifying-glass')
                                                    ->modalHeading('Daftar Project Order Number (PON)')
                                                    ->modalWidth('3xl')
                                                    ->modalContent(fn () => view('filament.pages.partials.modal-cari-pon', [
                                                        'pons' => $service->getLookupPon($this->searchPon),
                                                        'searchPon' => $this->searchPon,
                                                    ]))
                                                    ->modalSubmitAction(false)
                                                    ->modalCancelActionLabel('Tutup'),
                                            ),
                                    ]),

                                Fieldset::make('Dibayar melalui Rek.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('rek_bayar_no')
                                            ->label('No. Rekening'),

                                        TextInput::make('rek_bayar_nama')
                                            ->label('Nama Rekening')
                                            ->suffixAction(
                                                Action::make('cariRekBayar')
                                                    ->icon('heroicon-o-magnifying-glass')
                                                    ->modalHeading('Daftar Rekening Sumber Kas/Bank')
                                                    ->modalWidth('3xl')
                                                    ->modalContent(fn () => view('filament.pages.partials.modal-cari-rek-bayar', [
                                                        'rekenings' => $service->getLookupRekeningBayar($this->searchRekeningBayar),
                                                        'searchRekeningBayar' => $this->searchRekeningBayar,
                                                    ]))
                                                    ->modalSubmitAction(false)
                                                    ->modalCancelActionLabel('Tutup'),
                                            ),
                                    ]),

                                TextInput::make('no_giro_cek')
                                    ->label('Nomor Giro/Cek')
                                    ->suffixAction(
                                        Action::make('cariGiro')
                                            ->icon('heroicon-o-magnifying-glass')
                                            ->modalHeading('Daftar Bilyet Giro / Cek')
                                            ->modalWidth('3xl')
                                            ->modalContent(fn () => view('filament.pages.partials.modal-cari-giro', [
                                                'giros' => $service->getLookupGiroCek($this->data['rek_bayar_no'] ?? null),
                                            ]))
                                            ->modalSubmitAction(false)
                                            ->modalCancelActionLabel('Tutup'),
                                    ),
                            ]),

                        Section::make('Cara Pembayaran')
                            ->columnSpan(6)
                            ->extraAttributes(['class' => 'h-full flex flex-col'])
                            ->schema([

                                Select::make('cara_pembayaran')
                                    ->label('Cara Pembayaran')
                                    ->options(fn () => Trpay::query()->pluck('e_pay', 'c_pay')->all())
                                    ->live(),

                                Fieldset::make('Penanggung Jawab Gaji')
                                    ->columns(6)
                                    ->schema([
                                        TextInput::make('pj_kode')
                                            ->label('NIK')
                                            ->columnSpan(2)
                                            ->live()
                                            ->suffixAction(
                                                Action::make('cariPj')
                                                    ->icon('heroicon-o-magnifying-glass')
                                                    ->modalHeading('Penanggung Jawab Pembayaran')
                                                    ->modalWidth('2xl')
                                                    ->modalContent(fn () => view('filament.pages.partials.modal-cari-pj', [
                                                        'pjs' => $service->getPenanggungJawabOptions(),
                                                    ]))
                                                    ->modalSubmitAction(false)
                                                    ->modalCancelActionLabel('Tutup'),
                                            ),

                                        TextInput::make('pj_nama')
                                            ->label('Nama')
                                            ->disabled()
                                            ->dehydrated()
                                            ->columnSpan(4),
                                    ]),

                                Grid::make(3)
                                    ->schema([
                                        TextInput::make('rek_no')
                                            ->label('Rekening No.')
                                            ->columnSpan(2),

                                        TextInput::make('rek_val')
                                            ->label('Val.')
                                            ->disabled()
                                            ->columnSpan(1),
                                    ]),

                                TextInput::make('bank_tujuan')
                                    ->label('Nama Bank Tujuan')
                                    ->suffixAction(
                                        Action::make('cariBankTujuan')
                                            ->icon('heroicon-o-magnifying-glass')
                                            ->modalHeading('Daftar Bank Tujuan')
                                            ->modalWidth('3xl')
                                            ->modalContent(fn () => view('filament.pages.partials.modal-cari-bank-tujuan', [
                                                'banks' => $service->getBankTujuanOptions($this->searchBankTujuan),
                                            ]))
                                            ->modalSubmitAction(false)
                                            ->modalCancelActionLabel('Tutup'),
                                    ),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    // public function konfirmasiFormNotaTransfer(): void
    // {
    //     // validasi data FormNotaTransfer
    //     $this->showFormNotaTransferModal = false;

    //     // setelah OK:
    //     $this->showPrintModal = true;
    // }

    // public function printBuktiTransfer(): void
    // {
    //     // generate / preview KU_TR00.rpt
    // }

    // public function print(): void
    // {
    //     if (empty($this->rincianGaji)) {
    //         Notification::make()->title('Pilih bukti gaji terlebih dahulu untuk mencetak')->warning()->send();

    //         return;
    //     }
    //     $this->bukaFormNotaTransfer();
    // }

    public function print(): void
    {
        if (empty($this->rincianGaji)) {
            Notification::make()
                ->title('Pilih bukti gaji terlebih dahulu untuk mencetak')
                ->warning()
                ->send();

            return;
        }

        $this->bukaFormNotaTransfer();
    }

    public function bukaFormNotaTransfer(): void
    {
        $this->showPrintModal = false;
        $this->showFormNotaTransferModal = true;

        try {
            $service = app(PembayaranGajiService::class);
            $this->daftarOperatorFormNotaTransfer = $service->getOtorisatorTransferOptions();
            $this->daftarOriginatorFormNotaTransfer = $service->getOriginatorTransferOptions();
        } catch (Throwable $e) {
            report($e);
            $this->daftarOperatorFormNotaTransfer = [];
            $this->daftarOriginatorFormNotaTransfer = [];

            Notification::make()
                ->title('Daftar otorisator tidak dapat dimuat, silakan isi manual')
                ->warning()
                ->send();
        }
    }

    public function pilihOperatorFormNotaTransfer(string $nik, string $nama, string $jabatan = ''): void
    {
        $this->formNotaTransferData['operator_nik'] = $nik;
        $this->formNotaTransferData['operator_nama'] = $nama;
        $this->formNotaTransferData['operator_jabatan'] = $jabatan;
    }

    public function pilihOriginatorFormNotaTransfer(string $nik, string $nama, string $jabatan = ''): void
    {
        $this->formNotaTransferData['originator_nik'] = $nik;
        $this->formNotaTransferData['originator_nama'] = $nama;
        $this->formNotaTransferData['originator_jabatan'] = $jabatan;
    }

    public function konfirmasiFormNotaTransfer(): void
    {
        if (empty($this->formNotaTransferData['jenis_transfer'])) {
            Notification::make()
                ->title('Jenis transfer belum dipilih')
                ->warning()
                ->send();

            return;
        }

        if (empty($this->formNotaTransferData['operator_nik']) || empty($this->formNotaTransferData['operator_nama'])) {
            Notification::make()
                ->title('Otorisator belum dipilih')
                ->body('Double-click baris otorisator yang dimaksud.')
                ->warning()
                ->send();

            return;
        }

        if (empty($this->formNotaTransferData['originator_nik']) || empty($this->formNotaTransferData['originator_nama'])) {
            Notification::make()
                ->title('Originator belum dipilih')
                ->body('Double-click baris originator yang dimaksud.')
                ->warning()
                ->send();

            return;
        }

        if (empty($this->formNotaTransferData['nama_penerima'])) {
            Notification::make()
                ->title('Nama penerima belum diisi')
                ->warning()
                ->send();

            return;
        }

        if (empty($this->formNotaTransferData['no_rekening'])) {
            Notification::make()
                ->title('Nomor rekening penerima belum diisi')
                ->warning()
                ->send();

            return;
        }

        if (empty($this->formNotaTransferData['nama_alamat_bank'])) {
            Notification::make()
                ->title('Nama dan alamat bank penerima belum diisi')
                ->warning()
                ->send();

            return;
        }

        $this->showFormNotaTransferModal = false;
        $this->showPrintModal = true;

        Notification::make()
            ->title('Data transfer dikonfirmasi, bukti cash-out siap dicetak')
            ->success()
            ->send();
    }

    public function unduhBuktiPdf()
    {
        if (empty($this->rincianGaji)) {
            Notification::make()
                ->title('Pilih bukti gaji terlebih dahulu untuk mencetak')
                ->warning()
                ->send();

            return null;
        }

        $user = auth()->user();
        $printedBy = $user instanceof User ? $user->name : 'CASHOUT';

        $out = app(\App\Actions\PembayaranGaji\GeneratePembayaranGajiPdfAction::class)->handle(
            $this->data ?? [],
            $this->rincianGaji,
            $this->formNotaTransferData,
            $this->jumlahPembayaran,
            $printedBy,
        );

        return response()->streamDownload(
            fn () => print ($out['pdf']),
            $out['filename'],
            ['Content-Type' => 'application/pdf']
        );
    }

    
public function insert(): void
{
    $state = $this->form->getState();
    $payload = array_merge($this->data ?? [], $state);
    // logger debug

    //logger()->debug('Validasi rekening pembayaran gaji', [
        //'bank_gaji' => $payload['bank_kode'] ?? null,
        //'rekening_sumber' => $payload['rek_bayar_no'] ?? null,
        //'bank_sumber' => $payload['rek_bayar_bank_kode'] ?? null,
        //'jenis_rekening' => $payload['rek_bayar_jenis_kode'] ?? null,
    //]);

    if (empty($this->rincianGaji)) {
        Notification::make()
            ->title('Gagal menyimpan')
            ->body('Rincian gaji belum dimuat. Silakan pilih bukti gaji terlebih dahulu.')
            ->danger()
            ->send();

        return;
    }

    try {
        $service = app(PembayaranGajiService::class);
        $user = auth()->user();
        $username = $user instanceof User ? $user->name : 'CASHOUT';

        $cashout = $service->createPembayaranGaji(
            $payload,
            $this->rincianGaji,
            $username
        );

        $this->data['no_bukti_media'] = $cashout->i_inv_payrecpt;

        Notification::make()
            ->title('Data Pembayaran Gaji Berhasil Disimpan')
            ->body("Nomor Bukti Media: {$cashout->i_inv_payrecpt} berhasil diterbitkan.")
            ->success()
            ->send();

    } catch (Throwable $e) {
        report($e);

        $message = str_contains(
            $e->getMessage(),
            'Data gaji pending tidak ditemukan'
        )
            ? 'Invoice ini sudah diproses atau tidak memiliki data gaji pending. Silakan periksa status pembayaran.'
            : 'Terjadi kesalahan saat menyimpan pembayaran gaji. Silakan periksa log aplikasi.';

        Notification::make()
            ->title('Pembayaran Gaji Gagal')
            ->body($message)
            ->danger()
            ->send();

        return;
    }
}


   
    
    
    public function update(): void
    {
        if (! $this->isEditMode || blank($this->noBuktiEdit)) {
            Notification::make()
                ->title('Pilih transaksi yang akan diperbarui')
                ->warning()
                ->send();

            return;
        }

        $noBukti = $this->noBuktiEdit;

        try {
            // Ambil state terbaru dari komponen form Filament.
            $state = $this->form->getState();

            // Pertahankan juga state yang tidak memiliki komponen form,
            // termasuk kode bank dan jenis rekening.
            $payload = array_merge($this->data ?? [], $state);

            logger()->info('STATE SEBELUM UPDATE PEMBAYARAN', [
                'nomor_bukti' => $noBukti,
                'rek_bayar_no' => $payload['rek_bayar_no'] ?? null,
                'rek_bayar_bank_kode' => $payload['rek_bayar_bank_kode'] ?? null,
                'rek_bayar_jenis_kode' => $payload['rek_bayar_jenis_kode'] ?? null,
            ]);

            $user = auth()->user();
            $username = $user instanceof User
                ? $user->name
                : 'CASHOUT';

            $service = app(PembayaranGajiService::class);

            $service->updatePembayaranGaji(
                $noBukti,
                $payload,
                $username
            );

            // Sinkronkan state form setelah berhasil.
            $this->data = $payload;

            Notification::make()
                ->title('Data Pembayaran Gaji Berhasil Diperbarui')
                ->body("Transaksi {$noBukti} berhasil diperbarui.")
                ->success()
                ->send();

        } catch (Throwable $e) {
            report($e);

            Notification::make()
                ->title('Gagal memperbarui transaksi')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }


    public function delete(): void
    {
        $noBukti = $this->data['no_bukti_media'] ?? null;

        if (blank($noBukti)) {
            Notification::make()->title('Belum ada transaksi pembayaran yang tersimpan untuk dihapus')->warning()->send();

            return;
        }

        try {
            $service = app(PembayaranGajiService::class);
            $service->deletePembayaranGaji($noBukti);

            $this->mount();

            Notification::make()
                ->title('Transaksi berhasil dihapus')
                ->body("Transaksi {$noBukti} telah dibatalkan.")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Gagal menghapus')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function cancel(): void
    {
        $this->mount();
        Notification::make()->title('Form pembayaran gaji di-reset')->warning()->send();
    }

    public function close(): void
    {
        $this->redirect(filament()->getHomeUrl());
    }
    
    public function muatTransaksiLama(string $noBukti): void
    {
        $cashoutRepo = app(\App\Repositories\TmCashoutRepository::class);
        $cashoutItemRepo = app(\App\Repositories\TmCashoutItemRepository::class);
        $service = app(PembayaranGajiService::class);

        $cashout = $cashoutRepo->findByNoBukti($noBukti);

        if (! $cashout) {
            Notification::make()
                ->title('Transaksi tidak ditemukan')
                ->body("Nomor bukti {$noBukti} tidak ditemukan.")
                ->warning()
                ->send();

            return;
        }

        $items = $cashoutItemRepo->findByNoBukti($noBukti);

        if ($items->isEmpty()) {
            Notification::make()
                ->title('Detail transaksi kosong')
                ->body("Transaksi {$noBukti} tidak memiliki detail.")
                ->warning()
                ->send();

            return;
        }

        $itemPertama = $items->first();

        $tglProses = $itemPertama->d_inv
            ? \Illuminate\Support\Carbon::parse($itemPertama->d_inv)
                ->format('Y-m-d')
            : null;

        $referensiGaji = $itemPertama->i_inv_payrecref;

        $bankGaji = $tglProses && filled($referensiGaji)
        ? $service->getBankGajiByReferensi(
            $tglProses,
            $referensiGaji,
            $noBukti
        )
        : null;

        if (blank($bankGaji)) {
            Notification::make()
                ->title('Bank gaji tidak ditemukan')
                ->body('Referensi transaksi tidak cocok dengan data bukti gaji.')
                ->warning()
                ->send();

            return;
        }

        $rincianSumber = $service->getRincianGaji(
            $tglProses,
            $bankGaji
        );

        // Bangun rincian dari transaksi lama sebagai fallback.
        $rincian = $items->map(fn ($item) => [
            'unit_org' => $item->c_org_ref ?? $item->c_org_req ?? '-',
            'nama_unit' => '-',
            'via' => $item->c_pay ?? '-',
            'besar_gaji' => 0,
            'potongan' => 0,
            'jumlah_dibayar' => (float) (
                $item->v_inv_payrecpt
                ?? $item->v_inv
                ?? $item->v_idr
                ?? 0
            ),
            'i_inv_gaji' => $item->i_inv_payrecref,
            'c_cost' => $item->c_cost,
            'c_emp_payloc' => $item->c_inv_pay,
        ])->values()->all();

        // Jika referensi tersedia, coba ambil rincian sumber gaji.
        if ($tglProses && filled($referensiGaji) && filled($bankGaji)) {
            $rincianSumber = $service->getRincianGaji(
                $tglProses,
                $bankGaji
            );

            $rincianTerpilih = $rincianSumber
                ->filter(fn ($row) =>
                    (string) $row->i_inv_gaji === (string) $referensiGaji
                )
                ->map(fn ($row) => [
                    'unit_org' => $row->unit_org,
                    'nama_unit' => $row->nama_unit,
                    'via' => $row->via,
                    'besar_gaji' => (float) $row->besar_gaji,
                    'potongan' => (float) $row->potongan,
                    'jumlah_dibayar' => (float) $row->jumlah_dibayar,
                    'i_inv_gaji' => $row->i_inv_gaji,
                    'c_cost' => $row->c_cost,
                    'c_emp_payloc' => $row->c_emp_payloc,
                ])
                ->values()
                ->all();

            if (! empty($rincianTerpilih)) {
                $rincian = $rincianTerpilih;
            }
        }

        $this->isEditMode = true;
        $this->noBuktiEdit = $cashout->i_inv_payrecpt;
        $this->rincianGaji = $rincian;
        $this->uraianPembayaranDefault = false;

        // Ambil nama project berdasarkan kode PON transaksi lama
        // Coba pencocokan normal terlebih dahulu, lalu pencocokan terbalik
        $ponQuery = \App\Models\Vpon::query()
            ->where('c_pgm', $itemPertama->c_pgm);

        $namaProject = (clone $ponQuery)
            ->where('c_pgm_sub', $itemPertama->c_pgm_sub)
            ->where('c_pgm_ver', $itemPertama->c_pgm_ver)
            ->value('e_pgm');

        if (blank($namaProject)) {
            $namaProject = (clone $ponQuery)
                ->where('c_pgm_sub', $itemPertama->c_pgm_ver)
                ->where('c_pgm_ver', $itemPertama->c_pgm_sub)
                ->value('e_pgm');
        }

        // Ambil data rekening dari transaksi yang dipilih
        $rekening = \App\Models\Tmcoh::query()
            ->where('i_bank_acct', $itemPertama->i_bank_acct)
            ->where('c_bank', $itemPertama->c_bank)
            ->first();

        $this->form->fill(array_merge($this->data ?? [], [
            'no_bukti_media' => $cashout->i_inv_payrecpt,
            'tgl_bukti_media' => $cashout->d_inv_payrecpt
                ? \Illuminate\Support\Carbon::parse(
                    $cashout->d_inv_payrecpt
                )->format('Y-m-d')
                : null,
            'tgl_proses' => $tglProses,
            'nomor_bukti' => $itemPertama->i_inv_payckbglc,
            'bank_kode' => $bankGaji,
            'bank_nama' => Trbankgaji::query()
                ->where('c_bank_gaji', $bankGaji)
                ->value('n_bank') ?? $bankGaji,
            'uraian_pembayaran' => $cashout->e_inv_payrecpt,
            'pj_kode' => $cashout->c_busassc,
            'pj_nama' => $this->namaPenanggungJawab($cashout->c_busassc),
            'cara_pembayaran' => $itemPertama->c_pay,

            // Project No. (PON)
            'pon_no' => $itemPertama->c_pgm ?? '',
            'pon_seq' => $itemPertama->c_pgm_ver ?? '',
            'pon_sub' => $itemPertama->c_pgm_sub ?? '',
            'pon_ket' => $namaProject ?? '',

            // Rekening sumber pembayaran
            'rek_bayar_no' => $itemPertama->i_bank_acct ?? '',
            'rek_bayar_nama' => $rekening
                ? (\App\Models\Trbank::query()
                    ->where('c_bank', $rekening->c_bank)
                    ->value('n_bank') ?? '')
                : '',

            // Nama rekening dan bank tujuan akan diisi dari lookup rekening
            'bank_tujuan' => \App\Models\Trbank::query()
                ->where('c_bank', $itemPertama->c_bank)
                ->value('n_bank') ?? '',

            // Rekening pembayaran
            'no_giro_cek' => $itemPertama->i_pay_check,
            'rek_val' => $cashout->c_cy_acct ?? 'IDR',
            'rek_bayar_bank_kode' => $itemPertama->c_bank,
            'rek_bayar_jenis_kode' => $itemPertama->c_bank_accttype,

        ]));

        $this->data['bank_kode'] = $bankGaji;
        $this->data['bank_nama'] = Trbank::query()
            ->where('c_bank', $bankGaji)
            ->value('n_bank') ?? $bankGaji;
        $this->showModalTransaksiSebelumnya = false;
        
        // Tutup modal daftar transaksi setelah transaksi dipilih.
        $this->dispatch('close-modal', id: 'modal-transaksi-sebelumnya');

        Notification::make()
            ->title('Transaksi berhasil dimuat')
            ->body("Transaksi {$noBukti} siap diperiksa.")
            ->success()
            ->send();
    }

    public function bukaModalTransaksiSebelumnya(): void
    {
        $this->searchTransaksiSebelumnya = '';
        $this->showModalTransaksiSebelumnya = true;
    }

    public function cariTransaksiSebelumnya(): void
    {
        $this->searchTransaksiSebelumnya = trim($this->searchTransaksiSebelumnya);
    }

    public function getDaftarTransaksiSebelumnya()
    {
        $query = \App\Models\TmCashout::query()
            ->select([
                'i_inv_payrecpt',
                'd_inv_payrecpt',
                'e_inv_payrecpt',
                'v_inv_payrecpt',
            ]);

        if (filled($this->searchTransaksiSebelumnya)) {
            $search = trim($this->searchTransaksiSebelumnya);

            $query->where(function ($q) use ($search) {
                $q->whereLike('i_inv_payrecpt', "%{$search}%")
                    ->orWhereLike('e_inv_payrecpt', "%{$search}%");
            });
        }

        return $query
            ->orderByDesc('d_inv_payrecpt')
            ->orderByDesc('i_inv_payrecpt')
            ->limit(100)
            ->get();
    }
}