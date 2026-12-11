<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\DisposalItem;
use App\Models\Loan;
use App\Models\MaintenanceRecord;
use App\Models\Mutation;
use App\Models\StockOpnameItem;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    public function __construct(
        private readonly DepreciationCalculator $depreciationCalculator,
    ) {}

    /**
     * @return array<string, array{key: string, title: string, description: string, permission: string}>
     */
    public static function definitions(): array
    {
        return [
            'kir' => [
                'key' => 'kir',
                'title' => 'Kartu Inventaris Ruangan (KIR) & Daftar Aset',
                'description' => 'Daftar aset aktif per ruangan, unit, dan kategori.',
                'permission' => 'report.asset',
            ],
            'maintenance' => [
                'key' => 'maintenance',
                'title' => 'Riwayat Pemeliharaan & Kalibrasi',
                'description' => 'Catatan servis korektif, PM berkala, dan kalibrasi alat.',
                'permission' => 'report.service',
            ],
            'mutations_loans' => [
                'key' => 'mutations_loans',
                'title' => 'Riwayat Mutasi & Peminjaman',
                'description' => 'Perpindahan permanen dan peminjaman sementara antar unit.',
                'permission' => 'report.unit',
            ],
            'damaged_disposed' => [
                'key' => 'damaged_disposed',
                'title' => 'Aset Rusak & Dihapuskan',
                'description' => 'Daftar aset tidak laik pakai, rusak berat, dan arsip SK penghapusan.',
                'permission' => 'report.asset',
            ],
            'depreciation' => [
                'key' => 'depreciation',
                'title' => 'Laporan Penyusutan & Nilai Buku',
                'description' => 'Nilai perolehan, akumulasi penyusutan, dan nilai buku per tanggal.',
                'permission' => 'report.executive',
            ],
            'stock_opname' => [
                'key' => 'stock_opname',
                'title' => 'Hasil Stock Opname',
                'description' => 'Rekapitulasi kesesuaian fisik, lokasi lain, dan tidak ditemukan.',
                'permission' => 'report.asset',
            ],
            'maintenance_cost' => [
                'key' => 'maintenance_cost',
                'title' => 'Rekap Biaya Pemeliharaan',
                'description' => 'Total biaya perbaikan tiket dan PM/kalibrasi per unit.',
                'permission' => 'report.executive',
            ],
            'maintenance_performance' => [
                'key' => 'maintenance_performance',
                'title' => 'Kinerja Pemeliharaan & SLA',
                'description' => 'MTTR, waktu respon, kepatuhan SLA, dan kepatuhan jadwal PM.',
                'permission' => 'report.service',
            ],
        ];
    }

    /**
     * @param  array{date_from?: string, date_to?: string, unit_id?: string, category_id?: string, status?: string}  $filters
     * @return array{columns: list<string>, rows: list<list<string|int|float>>}
     */
    public function generate(string $type, User $user, array $filters = []): array
    {
        $dateFrom = ! empty($filters['date_from']) ? (string) $filters['date_from'] : null;
        $dateTo = ! empty($filters['date_to']) ? (string) $filters['date_to'] : null;
        $unitId = ! empty($filters['unit_id']) ? (int) $filters['unit_id'] : null;
        $categoryId = ! empty($filters['category_id']) ? (int) $filters['category_id'] : null;
        $status = ! empty($filters['status']) ? (string) $filters['status'] : null;

        return match ($type) {
            'kir' => $this->buildKir($user, $unitId, $categoryId, $status),
            'maintenance' => $this->buildMaintenance($user, $dateFrom, $dateTo, $unitId),
            'mutations_loans' => $this->buildMutationsLoans($user, $dateFrom, $dateTo, $unitId),
            'damaged_disposed' => $this->buildDamagedDisposed($user, $unitId),
            'depreciation' => $this->buildDepreciation($user, $unitId, $categoryId, $dateTo),
            'stock_opname' => $this->buildStockOpname($user, $unitId),
            'maintenance_cost' => $this->buildMaintenanceCost($user, $dateFrom, $dateTo, $unitId),
            'maintenance_performance' => $this->buildMaintenancePerformance($user, $dateFrom, $dateTo, $unitId),
            default => ['columns' => [], 'rows' => []],
        };
    }

    private function baseAssetQuery(User $user, ?int $unitId, ?int $categoryId = null)
    {
        return Asset::query()
            ->visibleTo($user)
            ->with(['unit', 'room', 'subcategory.category', 'brand'])
            ->whereNull('cancelled_at')
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->when($categoryId, fn ($q) => $q->whereHas('subcategory', fn ($sq) => $sq->where('category_id', $categoryId)));
    }

    private function buildKir(User $user, ?int $unitId, ?int $categoryId, ?string $status): array
    {
        $assets = $this->baseAssetQuery($user, $unitId, $categoryId)
            ->where('status', '!=', AssetStatus::DIHAPUSKAN->value)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('unit_id')
            ->orderBy('room_id')
            ->get();

        return [
            'columns' => ['Kode Inventaris', 'Nama Aset', 'Kategori', 'Unit', 'Ruangan', 'Status', 'Kondisi'],
            'rows' => $assets->map(fn (Asset $a) => [
                $a->inventory_code,
                $a->name,
                $a->subcategory?->category?->name ?? '-',
                $a->unit?->name ?? '-',
                $a->room?->name ?? '-',
                $a->status->label(),
                $a->condition->label(),
            ])->values()->all(),
        ];
    }

    private function buildMaintenance(User $user, ?string $dateFrom, ?string $dateTo, ?int $unitId): array
    {
        $assetIds = $this->baseAssetQuery($user, $unitId)->pluck('id')->all();

        $tickets = Ticket::query()
            ->with(['asset.unit', 'assignee'])
            ->whereIn('asset_id', $assetIds === [] ? [-1] : $assetIds)
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->get()
            ->map(fn (Ticket $t) => [
                $t->created_at?->format('Y-m-d') ?? '-',
                'Tiket Kerusakan',
                $t->number,
                $t->asset?->inventory_code ?? '-',
                $t->asset?->name ?? '-',
                $t->asset?->unit?->name ?? '-',
                $t->status->label(),
                $t->assignee?->name ?? '-',
                'Rp '.number_format((float) $t->cost, 0, ',', '.'),
            ]);

        $records = MaintenanceRecord::query()
            ->with(['asset.unit'])
            ->whereIn('asset_id', $assetIds === [] ? [-1] : $assetIds)
            ->when($dateFrom, fn ($q) => $q->whereDate('performed_on', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('performed_on', '<=', $dateTo))
            ->get()
            ->map(fn (MaintenanceRecord $r) => [
                $r->performed_on?->format('Y-m-d') ?? '-',
                $r->type->label(),
                $r->certificate_number ?? '-',
                $r->asset?->inventory_code ?? '-',
                $r->asset?->name ?? '-',
                $r->asset?->unit?->name ?? '-',
                $r->result->label(),
                $r->executor_name,
                'Rp '.number_format((float) $r->cost, 0, ',', '.'),
            ]);

        return [
            'columns' => ['Tanggal', 'Jenis', 'Nomor/Sertifikat', 'Kode Aset', 'Nama Aset', 'Unit', 'Hasil/Status', 'Pelaksana', 'Biaya'],
            'rows' => Collection::make($tickets)->concat($records)->sortByDesc(fn ($r) => $r[0])->values()->all(),
        ];
    }

    private function buildMutationsLoans(User $user, ?string $dateFrom, ?string $dateTo, ?int $unitId): array
    {
        $mutations = Mutation::query()
            ->visibleTo($user)
            ->with(['asset', 'fromUnit', 'toUnit'])
            ->when($unitId, fn ($q) => $q->where(fn ($uq) => $uq->where('from_unit_id', $unitId)->orWhere('to_unit_id', $unitId)))
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->get()
            ->map(fn (Mutation $m) => [
                $m->created_at?->format('Y-m-d') ?? '-',
                'Mutasi',
                $m->number,
                $m->asset?->inventory_code ?? '-',
                $m->asset?->name ?? '-',
                $m->fromUnit?->name ?? '-',
                $m->toUnit?->name ?? '-',
                $m->status->label(),
            ]);

        $loans = Loan::query()
            ->visibleTo($user)
            ->with(['asset', 'ownerUnit', 'borrowerUnit'])
            ->when($unitId, fn ($q) => $q->where(fn ($uq) => $uq->where('owner_unit_id', $unitId)->orWhere('borrower_unit_id', $unitId)))
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->get()
            ->map(fn (Loan $l) => [
                $l->starts_on?->format('Y-m-d') ?? '-',
                'Peminjaman',
                $l->number,
                $l->asset?->inventory_code ?? '-',
                $l->asset?->name ?? '-',
                $l->ownerUnit?->name ?? '-',
                $l->borrowerUnit?->name ?? '-',
                $l->status->label(),
            ]);

        return [
            'columns' => ['Tanggal', 'Jenis', 'Nomor', 'Kode Aset', 'Nama Aset', 'Unit Asal/Pemilik', 'Unit Tujuan/Peminjam', 'Status'],
            'rows' => Collection::make($mutations)->concat($loans)->sortByDesc(fn ($r) => $r[0])->values()->all(),
        ];
    }

    private function buildDamagedDisposed(User $user, ?int $unitId): array
    {
        $assets = $this->baseAssetQuery($user, $unitId)
            ->where(function ($q): void {
                $q->whereIn('status', [AssetStatus::TIDAK_LAIK_PAKAI->value, AssetStatus::DIUSULKAN_HAPUS->value, AssetStatus::DIHAPUSKAN->value])
                    ->orWhere('condition', 'RUSAK_BERAT');
            })
            ->get();

        $skMap = DisposalItem::query()
            ->with('disposal')
            ->whereIn('asset_id', $assets->pluck('id')->all() ?: [-1])
            ->whereHas('disposal', fn ($q) => $q->whereNotNull('finalized_at'))
            ->get()
            ->keyBy('asset_id');

        return [
            'columns' => ['Kode Inventaris', 'Nama Aset', 'Unit', 'Status', 'Kondisi', 'SK Penghapusan'],
            'rows' => $assets->map(function (Asset $a) use ($skMap) {
                $sk = $skMap->get($a->id)?->disposal;

                return [
                    $a->inventory_code,
                    $a->name,
                    $a->unit?->name ?? '-',
                    $a->status->label(),
                    $a->condition->label(),
                    $sk ? "{$sk->sk_number} ({$sk->sk_date?->format('d/m/Y')})" : '-',
                ];
            })->values()->all(),
        ];
    }

    private function buildDepreciation(User $user, ?int $unitId, ?int $categoryId, ?string $dateTo): array
    {
        $asOf = $dateTo ? Carbon::parse($dateTo, 'Asia/Jakarta') : now('Asia/Jakarta');
        $assets = $this->baseAssetQuery($user, $unitId, $categoryId)->get();

        return [
            'columns' => ['Kode Inventaris', 'Nama Aset', 'Unit', 'Tanggal Perolehan', 'Nilai Perolehan', 'Akumulasi Penyusutan', 'Nilai Buku'],
            'rows' => $assets->map(function (Asset $a) use ($asOf) {
                $dep = $this->depreciationCalculator->bookValueAt($a, $asOf);

                return [
                    $a->inventory_code,
                    $a->name,
                    $a->unit?->name ?? '-',
                    $a->acquisition_date?->format('Y-m-d') ?? '-',
                    'Rp '.number_format((float) $a->acquisition_value, 0, ',', '.'),
                    'Rp '.number_format($dep['accumulated'], 0, ',', '.'),
                    'Rp '.number_format($dep['book_value'], 0, ',', '.'),
                ];
            })->values()->all(),
        ];
    }

    private function buildStockOpname(User $user, ?int $unitId): array
    {
        $items = StockOpnameItem::query()
            ->with(['stockOpname', 'asset.unit', 'expectedRoom', 'foundRoom'])
            ->when($unitId, fn ($q) => $q->whereHas('asset', fn ($aq) => $aq->where('unit_id', $unitId)))
            ->whereHas('stockOpname', fn ($q) => $q->visibleTo($user))
            ->latest('id')
            ->limit(1000)
            ->get();

        return [
            'columns' => ['No. Sesi', 'Kode Aset', 'Nama Aset', 'Unit', 'Ruangan Sistem', 'Ruangan Ditemukan', 'Hasil', 'Tindak Lanjut'],
            'rows' => $items->map(fn (StockOpnameItem $i) => [
                $i->stockOpname?->number ?? '-',
                $i->asset?->inventory_code ?? '-',
                $i->asset?->name ?? '-',
                $i->asset?->unit?->name ?? '-',
                $i->expectedRoom?->name ?? '-',
                $i->foundRoom?->name ?? '-',
                $i->result->label(),
                $i->follow_up->label(),
            ])->values()->all(),
        ];
    }

    private function buildMaintenanceCost(User $user, ?string $dateFrom, ?string $dateTo, ?int $unitId): array
    {
        $assets = $this->baseAssetQuery($user, $unitId)->get();
        $grouped = $assets->groupBy(fn (Asset $a) => $a->unit?->name ?? 'Tanpa Unit');

        $rows = [];
        foreach ($grouped as $unitName => $unitAssets) {
            $ids = $unitAssets->pluck('id')->all();
            $ticketCost = (float) Ticket::query()
                ->whereIn('asset_id', $ids)
                ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
                ->sum('cost');

            $pmCost = (float) MaintenanceRecord::query()
                ->whereIn('asset_id', $ids)
                ->when($dateFrom, fn ($q) => $q->whereDate('performed_on', '>=', $dateFrom))
                ->when($dateTo, fn ($q) => $q->whereDate('performed_on', '<=', $dateTo))
                ->sum('cost');

            $rows[] = [
                $unitName,
                $unitAssets->count(),
                'Rp '.number_format($ticketCost, 0, ',', '.'),
                'Rp '.number_format($pmCost, 0, ',', '.'),
                'Rp '.number_format($ticketCost + $pmCost, 0, ',', '.'),
            ];
        }

        return [
            'columns' => ['Unit', 'Jumlah Aset', 'Biaya Perbaikan (Tiket)', 'Biaya PM & Kalibrasi', 'Total Biaya'],
            'rows' => $rows,
        ];
    }

    private function buildMaintenancePerformance(User $user, ?string $dateFrom, ?string $dateTo, ?int $unitId): array
    {
        $assetIds = $this->baseAssetQuery($user, $unitId)->pluck('id')->all();
        $tickets = Ticket::query()
            ->whereIn('asset_id', $assetIds === [] ? [-1] : $assetIds)
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->get();

        $total = $tickets->count();
        $breached = $tickets->where('is_sla_breached', true)->count();
        $completed = $tickets->filter(fn (Ticket $t) => $t->completed_at !== null && $t->created_at !== null);
        $mttr = $completed->isNotEmpty()
            ? round($completed->avg(fn (Ticket $t) => $t->created_at->diffInMinutes($t->completed_at) / 60), 1)
            : 0;
        $slaPct = $total > 0 ? round((($total - $breached) / $total) * 100, 1) : 100;

        return [
            'columns' => ['Metrik', 'Nilai'],
            'rows' => [
                ['Total Tiket dalam Periode', $total],
                ['Tiket Lewat SLA', $breached],
                ['Kepatuhan SLA (%)', "{$slaPct}%"],
                ['MTTR Rata-rata (Jam)', "{$mttr} jam"],
            ],
        ];
    }
}
