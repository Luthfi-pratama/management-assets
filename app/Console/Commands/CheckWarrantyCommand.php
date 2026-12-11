<?php

namespace App\Console\Commands;

use App\Enums\AssetStatus;
use App\Enums\NotificationType;
use App\Models\Asset;
use App\Models\ServiceContract;
use App\Services\NotificationDispatcher;
use App\Support\Settings;
use Illuminate\Console\Command;

class CheckWarrantyCommand extends Command
{
    protected $signature = 'warranty:check';

    protected $description = 'Periksa garansi aset dan kontrak servis yang akan berakhir dalam H-60 dan kirim notifikasi ke Admin Aset.';

    public function handle(): int
    {
        $warningDays = max(1, (int) Settings::get('warranty.warning_days', 60));
        $today = now('Asia/Jakarta')->startOfDay();
        $limit = $today->copy()->addDays($warningDays)->toDateString();
        $todayStr = $today->toDateString();

        $admins = NotificationDispatcher::usersWithRole('ADMIN_ASET');

        $expiringAssets = Asset::query()
            ->whereNull('cancelled_at')
            ->where('status', '!=', AssetStatus::DIHAPUSKAN->value)
            ->whereNotNull('warranty_ends_on')
            ->whereDate('warranty_ends_on', '>=', $todayStr)
            ->whereDate('warranty_ends_on', '<=', $limit)
            ->whereNull('last_warranty_warned_on')
            ->get();

        foreach ($expiringAssets as $asset) {
            NotificationDispatcher::send($admins, NotificationType::WARRANTY_EXPIRING->value, [
                'title' => 'Garansi Aset Akan Berakhir',
                'body' => sprintf(
                    'Garansi %s (%s) berakhir pada %s.',
                    $asset->name,
                    $asset->inventory_code,
                    $asset->warranty_ends_on?->format('d/m/Y') ?? '-',
                ),
                'url' => route('assets.show', $asset->id, false),
                'icon' => 'ShieldAlert',
                'variant' => 'warning',
            ]);

            $asset->forceFill(['last_warranty_warned_on' => $todayStr])->save();
        }

        $expiringContracts = ServiceContract::query()
            ->with('vendor')
            ->where('is_active', true)
            ->whereDate('ends_on', '>=', $todayStr)
            ->whereDate('ends_on', '<=', $limit)
            ->whereNull('last_warned_on')
            ->get();

        foreach ($expiringContracts as $contract) {
            NotificationDispatcher::send($admins, NotificationType::CONTRACT_EXPIRING->value, [
                'title' => 'Kontrak Servis Akan Berakhir',
                'body' => sprintf(
                    'Kontrak %s (%s) berakhir pada %s.',
                    $contract->number,
                    $contract->vendor?->name ?? '-',
                    $contract->ends_on?->format('d/m/Y') ?? '-',
                ),
                'url' => route('contracts.show', $contract->id, false),
                'icon' => 'FileText',
                'variant' => 'warning',
            ]);

            $contract->forceFill(['last_warned_on' => $todayStr])->save();
        }

        $this->info(sprintf(
            'Selesai: %d garansi aset & %d kontrak servis diperingatkan.',
            $expiringAssets->count(),
            $expiringContracts->count(),
        ));

        return self::SUCCESS;
    }
}
