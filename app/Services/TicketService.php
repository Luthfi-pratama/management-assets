<?php

namespace App\Services;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\AttachmentCategory;
use App\Enums\TicketFunctionTestResult;
use App\Enums\TicketStatus;
use App\Enums\TicketUsability;
use App\Enums\Urgency;
use App\Models\Asset;
use App\Models\AssetStatusHistory;
use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketStatusHistory;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function __construct(
        private readonly NumberGenerator $numberGenerator,
        private readonly SlaService $slaService,
        private readonly AssetStatusService $assetStatusService,
    ) {}

    /**
     * @return array<string, list<TicketStatus>>
     */
    public static function transitionMap(): array
    {
        return [
            TicketStatus::BARU->value => [
                TicketStatus::DITUGASKAN,
                TicketStatus::DIBATALKAN,
            ],
            TicketStatus::DITUGASKAN->value => [
                TicketStatus::DIKERJAKAN,
                TicketStatus::DIBATALKAN,
            ],
            TicketStatus::DIKERJAKAN->value => [
                TicketStatus::MENUNGGU_SUKU_CADANG,
                TicketStatus::DI_VENDOR,
                TicketStatus::SELESAI,
            ],
            TicketStatus::MENUNGGU_SUKU_CADANG->value => [
                TicketStatus::DIKERJAKAN,
                TicketStatus::DI_VENDOR,
                TicketStatus::SELESAI,
            ],
            TicketStatus::DI_VENDOR->value => [
                TicketStatus::DIKERJAKAN,
                TicketStatus::MENUNGGU_SUKU_CADANG,
                TicketStatus::SELESAI,
            ],
            TicketStatus::SELESAI->value => [
                TicketStatus::DITUTUP,
            ],
            TicketStatus::DITUTUP->value => [
                TicketStatus::DIKERJAKAN,
            ],
            TicketStatus::DIBATALKAN->value => [],
        ];
    }

    /**
     * @param  array{urgency: Urgency|string, symptom: string, usability: TicketUsability|string, force?: bool}  $data
     */
    public function create(Asset $asset, User $reporter, array $data, ?UploadedFile $photo = null): Ticket
    {
        $asset->loadMissing('subcategory', 'unit');

        if ($asset->isCancelled() || in_array($asset->status, [
            AssetStatus::DIHAPUSKAN,
            AssetStatus::DIUSULKAN_HAPUS,
            AssetStatus::TERDAFTAR_DRAFT,
        ], true)) {
            throw ValidationException::withMessages([
                'asset_id' => sprintf(
                    'Tiket tidak dapat dibuat untuk aset berstatus %s.',
                    $asset->status->label(),
                ),
            ]);
        }

        $activeTicket = Ticket::query()
            ->where('asset_id', $asset->id)
            ->whereNotIn('status', [TicketStatus::DITUTUP->value, TicketStatus::DIBATALKAN->value])
            ->latest('id')
            ->first();

        if ($activeTicket !== null && empty($data['force'])) {
            throw ValidationException::withMessages([
                'duplicate_ticket' => sprintf(
                    'Aset ini sudah memiliki tiket aktif (%s — %s). Konfirmasi untuk tetap membuat tiket baru.',
                    $activeTicket->number,
                    $activeTicket->status->label(),
                ),
            ]);
        }

        $urgency = $data['urgency'] instanceof Urgency
            ? $data['urgency']
            : Urgency::from((string) $data['urgency']);

        $usability = $data['usability'] instanceof TicketUsability
            ? $data['usability']
            : TicketUsability::from((string) $data['usability']);

        $field = $asset->subcategory?->technician_field;
        if ($field === null) {
            throw ValidationException::withMessages([
                'asset_id' => 'Sub-kategori aset belum memiliki bidang teknisi.',
            ]);
        }

        $ticket = DB::transaction(function () use ($asset, $reporter, $data, $urgency, $usability, $field, $photo): Ticket {
            $deadlines = $this->slaService->calculateDeadlines($urgency);

            $ticket = Ticket::query()->create([
                'number' => $this->numberGenerator->generate('TKT', 'tickets'),
                'asset_id' => $asset->id,
                'reporter_id' => $reporter->id,
                'urgency' => $urgency,
                'symptom' => trim((string) $data['symptom']),
                'usability' => $usability,
                'status' => TicketStatus::BARU,
                'technician_field' => $field,
                'response_due_at' => $deadlines['response_due_at'],
                'resolution_due_at' => $deadlines['resolution_due_at'],
            ]);

            $this->recordHistory($ticket, null, TicketStatus::BARU, 'Tiket kerusakan dilaporkan.', $reporter);

            if ($photo !== null) {
                $this->storeAttachment($ticket, $photo, AttachmentCategory::FOTO, $reporter);
            }

            if (
                ($urgency === Urgency::KRITIS || $usability === TicketUsability::TIDAK)
                && $asset->status === AssetStatus::SIAP_PAKAI
            ) {
                $this->assetStatusService->transition(
                    $asset,
                    AssetStatus::TIDAK_LAIK_PAKAI,
                    $reporter,
                    sprintf('Tiket %s (%s): aset tidak dapat dipakai sementara.', $ticket->number, $urgency->label()),
                    $ticket,
                );
            }

            return $ticket;
        });

        $recipients = NotificationDispatcher::techniciansOf($field);
        NotificationDispatcher::send($recipients, 'ticket.created', [
            'title' => sprintf('Tiket Kerusakan Baru (%s)', $urgency->label()),
            'body' => sprintf('%s — %s (%s)', $ticket->number, $asset->name, $asset->unit?->name ?? '-'),
            'url' => route('tickets.show', $ticket->id, false),
            'icon' => 'Wrench',
            'variant' => $urgency === Urgency::KRITIS ? 'danger' : 'warning',
        ]);

        return $ticket;
    }

    public function claim(Ticket $ticket, User $technician): Ticket
    {
        $this->assertTransition($ticket, TicketStatus::DITUGASKAN);

        if ($technician->technician_field === null || $technician->technician_field !== $ticket->technician_field) {
            throw ValidationException::withMessages([
                'status' => sprintf('Tiket ini hanya dapat diambil oleh teknisi bidang %s.', $ticket->technician_field->label()),
            ]);
        }

        return DB::transaction(function () use ($ticket, $technician): Ticket {
            $from = $ticket->status;

            $ticket->forceFill([
                'status' => TicketStatus::DITUGASKAN,
                'assigned_to' => $technician->id,
                'responded_at' => $ticket->responded_at ?? now(),
            ])->save();

            $this->recordHistory(
                $ticket,
                $from,
                TicketStatus::DITUGASKAN,
                sprintf('Tiket diambil oleh %s.', $technician->name),
                $technician,
            );

            return $ticket->fresh();
        });
    }

    public function assign(Ticket $ticket, User $coordinator, User $assignee): Ticket
    {
        if (! $coordinator->is_ticket_coordinator) {
            throw ValidationException::withMessages([
                'assigned_to' => 'Hanya koordinator tiket yang dapat menugaskan teknisi lain.',
            ]);
        }

        if (! $assignee->hasRole('TEKNISI_PEMELIHARAAN') || ! $assignee->is_active) {
            throw ValidationException::withMessages([
                'assigned_to' => 'Penerima tugas harus Teknisi Pemeliharaan yang aktif.',
            ]);
        }

        if ($assignee->technician_field !== $ticket->technician_field) {
            throw ValidationException::withMessages([
                'assigned_to' => sprintf('Teknisi harus berasal dari bidang %s.', $ticket->technician_field->label()),
            ]);
        }

        if ($ticket->status !== TicketStatus::DITUGASKAN) {
            $this->assertTransition($ticket, TicketStatus::DITUGASKAN);
        }

        $updated = DB::transaction(function () use ($ticket, $coordinator, $assignee): Ticket {
            $from = $ticket->status;

            $ticket->forceFill([
                'status' => TicketStatus::DITUGASKAN,
                'assigned_to' => $assignee->id,
                'responded_at' => $ticket->responded_at ?? now(),
            ])->save();

            $this->recordHistory(
                $ticket,
                $from,
                TicketStatus::DITUGASKAN,
                sprintf('Ditugaskan ke %s oleh %s.', $assignee->name, $coordinator->name),
                $coordinator,
            );

            return $ticket->fresh();
        });

        NotificationDispatcher::send($assignee, 'ticket.assigned', [
            'title' => 'Penugasan Tiket Kerusakan',
            'body' => sprintf('Anda ditugaskan menangani tiket %s (%s).', $ticket->number, $ticket->asset?->name ?? ''),
            'url' => route('tickets.show', $ticket->id, false),
            'icon' => 'Wrench',
            'variant' => 'info',
        ]);

        return $updated;
    }

    public function startWork(Ticket $ticket, User $technician): Ticket
    {
        $this->assertTransition($ticket, TicketStatus::DIKERJAKAN);
        $this->assertAssignedOrCoordinator($ticket, $technician);

        return DB::transaction(function () use ($ticket, $technician): Ticket {
            $from = $ticket->status;

            $ticket->forceFill([
                'status' => TicketStatus::DIKERJAKAN,
                'started_at' => $ticket->started_at ?? now(),
            ])->save();

            $asset = $ticket->asset()->firstOrFail();
            if (in_array($asset->status, [AssetStatus::SIAP_PAKAI, AssetStatus::TIDAK_LAIK_PAKAI], true)) {
                $this->assetStatusService->transition(
                    $asset,
                    AssetStatus::DALAM_PERBAIKAN,
                    $technician,
                    sprintf('Pengerjaan perbaikan tiket %s dimulai.', $ticket->number),
                    $ticket,
                );
            }

            $this->recordHistory($ticket, $from, TicketStatus::DIKERJAKAN, 'Pengerjaan perbaikan dimulai.', $technician);

            return $ticket->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateWork(Ticket $ticket, User $technician, array $data): Ticket
    {
        $this->assertAssignedOrCoordinator($ticket, $technician);

        $current = $ticket->status;
        if (! in_array($current, [
            TicketStatus::DIKERJAKAN,
            TicketStatus::MENUNGGU_SUKU_CADANG,
            TicketStatus::DI_VENDOR,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Catatan kerja hanya dapat diperbarui saat tiket sedang dikerjakan.',
            ]);
        }

        $targetStatus = isset($data['status']) && $data['status'] !== ''
            ? TicketStatus::from((string) $data['status'])
            : $current;

        if ($targetStatus !== $current) {
            $this->assertTransition($ticket, $targetStatus);
        }

        return DB::transaction(function () use ($ticket, $technician, $data, $current, $targetStatus): Ticket {
            $ticket->forceFill([
                'status' => $targetStatus,
                'diagnosis' => $data['diagnosis'] ?? $ticket->diagnosis,
                'action_taken' => $data['action_taken'] ?? $ticket->action_taken,
                'spare_parts' => $data['spare_parts'] ?? $ticket->spare_parts,
                'cost' => array_key_exists('cost', $data) && $data['cost'] !== null ? $data['cost'] : $ticket->cost,
                'vendor_id' => array_key_exists('vendor_id', $data) ? ($data['vendor_id'] ?: null) : $ticket->vendor_id,
                'sent_to_vendor_at' => array_key_exists('sent_to_vendor_at', $data) ? ($data['sent_to_vendor_at'] ?: null) : $ticket->sent_to_vendor_at,
                'returned_from_vendor_at' => array_key_exists('returned_from_vendor_at', $data) ? ($data['returned_from_vendor_at'] ?: null) : $ticket->returned_from_vendor_at,
            ])->save();

            if ($targetStatus !== $current) {
                $note = trim((string) ($data['note'] ?? ''));
                $this->recordHistory(
                    $ticket,
                    $current,
                    $targetStatus,
                    $note !== '' ? $note : sprintf('Status diubah ke %s.', $targetStatus->label()),
                    $technician,
                );
            }

            return $ticket->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function complete(Ticket $ticket, User $technician, array $data, ?UploadedFile $attachment = null): Ticket
    {
        $this->assertTransition($ticket, TicketStatus::SELESAI);
        $this->assertAssignedOrCoordinator($ticket, $technician);

        if (! $technician->hasRole('TEKNISI_PEMELIHARAAN')) {
            throw ValidationException::withMessages([
                'status' => 'Hanya Teknisi Pemeliharaan yang dapat menyelesaikan perbaikan.',
            ]);
        }

        $result = $data['function_test_result'] instanceof TicketFunctionTestResult
            ? $data['function_test_result']
            : TicketFunctionTestResult::from((string) $data['function_test_result']);

        $finalCondition = $data['final_condition'] instanceof AssetCondition
            ? $data['final_condition']
            : AssetCondition::from((string) $data['final_condition']);

        $completed = DB::transaction(function () use ($ticket, $technician, $data, $result, $finalCondition, $attachment): Ticket {
            $from = $ticket->status;

            $ticket->forceFill([
                'status' => TicketStatus::SELESAI,
                'diagnosis' => $data['diagnosis'] ?? $ticket->diagnosis,
                'action_taken' => $data['action_taken'] ?? $ticket->action_taken,
                'spare_parts' => $data['spare_parts'] ?? $ticket->spare_parts,
                'cost' => array_key_exists('cost', $data) && $data['cost'] !== null ? $data['cost'] : $ticket->cost,
                'function_test_result' => $result,
                'completed_at' => now(),
            ])->save();

            if ($attachment !== null) {
                $this->storeAttachment($ticket, $attachment, AttachmentCategory::BERITA_ACARA, $technician);
            }

            $asset = $ticket->asset()->firstOrFail();

            if ($result === TicketFunctionTestResult::LAIK) {
                if ($asset->status !== AssetStatus::SIAP_PAKAI) {
                    $this->assetStatusService->transition(
                        $asset,
                        AssetStatus::SIAP_PAKAI,
                        $technician,
                        sprintf('Perbaikan tiket %s selesai (uji fungsi Laik Pakai).', $ticket->number),
                        $ticket,
                        $finalCondition,
                    );
                }
            } else {
                if ($asset->status !== AssetStatus::TIDAK_LAIK_PAKAI) {
                    $this->assetStatusService->transition(
                        $asset,
                        AssetStatus::TIDAK_LAIK_PAKAI,
                        $technician,
                        sprintf('Perbaikan tiket %s selesai (uji fungsi Tidak Laik Pakai).', $ticket->number),
                        $ticket,
                        AssetCondition::RUSAK_BERAT,
                    );
                }
            }

            $this->recordHistory(
                $ticket,
                $from,
                TicketStatus::SELESAI,
                sprintf('Perbaikan selesai — Uji fungsi: %s.', $result->label()),
                $technician,
            );

            return $ticket->fresh();
        });

        $asset = $completed->asset()->first();
        $recipients = collect([$completed->reporter])
            ->merge($asset?->unit_id ? NotificationDispatcher::unitHeads($asset->unit_id) : collect())
            ->filter()
            ->unique('id');

        NotificationDispatcher::send($recipients, 'ticket.completed', [
            'title' => 'Perbaikan Tiket Selesai',
            'body' => sprintf('Tiket %s (%s) selesai diperbaiki (%s). Mohon konfirmasi penutupan.', $completed->number, $asset?->name ?? '-', $result->label()),
            'url' => route('tickets.show', $completed->id, false),
            'icon' => 'CheckCircle2',
            'variant' => $result === TicketFunctionTestResult::LAIK ? 'success' : 'warning',
        ]);

        return $completed;
    }

    public function confirm(Ticket $ticket, ?User $actor, ?string $note = null): Ticket
    {
        $this->assertTransition($ticket, TicketStatus::DITUTUP);

        return DB::transaction(function () use ($ticket, $actor, $note): Ticket {
            $from = $ticket->status;

            $ticket->forceFill([
                'status' => TicketStatus::DITUTUP,
                'closed_at' => now(),
            ])->save();

            $defaultNote = $actor
                ? sprintf('Dikonfirmasi dan ditutup oleh %s.', $actor->name)
                : 'Ditutup otomatis oleh sistem setelah melewati batas hari kerja konfirmasi.';

            $this->recordHistory(
                $ticket,
                $from,
                TicketStatus::DITUTUP,
                trim((string) $note) !== '' ? trim((string) $note) : $defaultNote,
                $actor,
            );

            return $ticket->fresh();
        });
    }

    public function reopen(Ticket $ticket, User $actor, string $reason): Ticket
    {
        $this->assertTransition($ticket, TicketStatus::DIKERJAKAN);

        $reopenDays = max(1, (int) Settings::get('ticket.reopen_days', 7));
        if ($ticket->closed_at === null || $ticket->closed_at->copy()->addDays($reopenDays)->isPast()) {
            throw ValidationException::withMessages([
                'reason' => sprintf('Batas waktu membuka kembali tiket (%d hari) telah berakhir.', $reopenDays),
            ]);
        }

        return DB::transaction(function () use ($ticket, $actor, $reason): Ticket {
            $from = $ticket->status;

            $ticket->forceFill([
                'status' => TicketStatus::DIKERJAKAN,
                'reopened_count' => $ticket->reopened_count + 1,
                'completed_at' => null,
                'closed_at' => null,
                'function_test_result' => null,
            ])->save();

            $asset = $ticket->asset()->firstOrFail();
            if (in_array($asset->status, [AssetStatus::SIAP_PAKAI, AssetStatus::TIDAK_LAIK_PAKAI], true)) {
                $this->assetStatusService->transition(
                    $asset,
                    AssetStatus::DALAM_PERBAIKAN,
                    $actor,
                    sprintf('Tiket %s dibuka kembali: %s', $ticket->number, $reason),
                    $ticket,
                );
            }

            $this->recordHistory($ticket, $from, TicketStatus::DIKERJAKAN, 'Dibuka kembali: '.trim($reason), $actor);

            return $ticket->fresh();
        });
    }

    public function cancel(Ticket $ticket, User $actor, string $reason): Ticket
    {
        $this->assertTransition($ticket, TicketStatus::DIBATALKAN);

        $reason = trim($reason);

        return DB::transaction(function () use ($ticket, $actor, $reason): Ticket {
            $from = $ticket->status;

            $ticket->forceFill([
                'status' => TicketStatus::DIBATALKAN,
                'cancelled_reason' => $reason,
            ])->save();

            $asset = $ticket->asset()->firstOrFail();
            if ($asset->status === AssetStatus::TIDAK_LAIK_PAKAI) {
                $lastHistory = AssetStatusHistory::query()
                    ->where('asset_id', $asset->id)
                    ->latest('id')
                    ->first();

                if (
                    $lastHistory !== null
                    && $lastHistory->source_type === $ticket->getMorphClass()
                    && (int) $lastHistory->source_id === $ticket->id
                ) {
                    $this->assetStatusService->transition(
                        $asset,
                        AssetStatus::SIAP_PAKAI,
                        null,
                        sprintf('Tiket %s dibatalkan: status aset dikembalikan ke Siap Pakai.', $ticket->number),
                        $ticket,
                    );
                }
            }

            $this->recordHistory($ticket, $from, TicketStatus::DIBATALKAN, 'Dibatalkan: '.$reason, $actor);

            return $ticket->fresh();
        });
    }

    private function assertTransition(Ticket $ticket, TicketStatus $to): void
    {
        $from = $ticket->status;
        $allowed = self::transitionMap()[$from->value] ?? [];

        if (! in_array($to, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => sprintf('Transisi status tiket dari %s ke %s tidak diperbolehkan.', $from->label(), $to->label()),
            ]);
        }
    }

    private function assertAssignedOrCoordinator(Ticket $ticket, User $user): void
    {
        if ($user->is_ticket_coordinator && $user->technician_field === $ticket->technician_field) {
            return;
        }

        if ((int) $ticket->assigned_to !== (int) $user->id) {
            throw ValidationException::withMessages([
                'status' => 'Hanya teknisi yang ditugaskan yang dapat memproses tiket ini.',
            ]);
        }
    }

    private function recordHistory(Ticket $ticket, ?TicketStatus $from, TicketStatus $to, string $note, ?User $by): void
    {
        TicketStatusHistory::query()->create([
            'ticket_id' => $ticket->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
            'changed_by' => $by?->id,
        ]);
    }

    private function storeAttachment(Ticket $ticket, UploadedFile $file, AttachmentCategory $category, User $by): Attachment
    {
        $path = $file->store("attachments/tickets/{$ticket->id}", 'local');

        return $ticket->attachments()->create([
            'category' => $category,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize() ?: 0,
            'uploaded_by' => $by->id,
        ]);
    }

    public static function storageDisk(): string
    {
        return Storage::getDefaultDriver();
    }
}
