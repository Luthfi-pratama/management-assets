<?php

namespace App\Jobs;

use App\Exports\TabularReportExport;
use App\Models\User;
use App\Services\NotificationDispatcher;
use App\Services\ReportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Facades\Excel;

class GenerateReportExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public readonly string $type,
        public readonly int $userId,
        public readonly array $filters,
        public readonly string $format,
    ) {}

    public function handle(ReportService $reportService): void
    {
        $user = User::query()->find($this->userId);
        if (! $user) {
            return;
        }

        $data = $reportService->generate($this->type, $user, $this->filters);
        $filename = sprintf('exports/reports/%s-%s-%d.%s', $this->type, now()->format('YmdHis'), $user->id, $this->format);

        Excel::store(new TabularReportExport($data['columns'], $data['rows']), $filename, 'local');

        NotificationDispatcher::send($user, 'report.ready', [
            'title' => 'Ekspor Laporan Siap Diunduh',
            'body' => sprintf('Laporan %s (%d baris) telah selesai dibuat.', $this->type, count($data['rows'])),
            'url' => route('reports.download-queued', ['file' => basename($filename)], false),
            'icon' => 'FileBarChart',
            'variant' => 'success',
        ]);
    }
}
