<?php

namespace App\Http\Controllers\Approvals;

use App\Enums\ApprovalDecision;
use App\Exceptions\SelfApprovalNotAllowed;
use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\Disposal;
use App\Models\Mutation;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly ApprovalService $approvalService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Approval::class);

        $user = $request->user();

        $pending = Approval::query()
            ->with(['approvable', 'approver', 'onBehalfOf'])
            ->where('decision', ApprovalDecision::MENUNGGU->value)
            ->orderBy('created_at')
            ->get()
            ->filter(function (Approval $step) use ($user): bool {
                try {
                    return $this->approvalService->checkEligibility($step, $user)['allowed'];
                } catch (SelfApprovalNotAllowed) {
                    return false;
                }
            })
            ->map(function (Approval $step) use ($user): array {
                $eligibility = $this->approvalService->checkEligibility($step, $user);
                $approvable = $step->approvable;

                $typeLabel = 'Pengajuan';
                $docNumber = '#'.$step->approvable_id;
                $assetSummary = '-';
                $value = 0.0;
                $requesterName = '-';
                $detailUrl = '#';

                if ($approvable instanceof Mutation) {
                    $approvable->loadMissing(['asset', 'fromUnit', 'toUnit', 'requester']);
                    $typeLabel = 'Mutasi Lintas Unit';
                    $docNumber = $approvable->number;
                    $assetSummary = sprintf(
                        '%s (%s) • %s → %s',
                        $approvable->asset?->name ?? '-',
                        $approvable->asset?->inventory_code ?? '-',
                        $approvable->fromUnit?->name ?? '-',
                        $approvable->toUnit?->name ?? '-',
                    );
                    $value = (float) ($approvable->asset?->acquisition_value ?? 0);
                    $requesterName = $approvable->requester?->name ?? '-';
                    $detailUrl = route('mutations.show', $approvable->id);
                } elseif (class_exists(Disposal::class) && $approvable instanceof Disposal) {
                    $approvable->loadMissing(['proposer', 'items.asset']);
                    $typeLabel = 'Penghapusan Aset';
                    $docNumber = $approvable->number;
                    $assetSummary = sprintf('%d aset diusulkan hapus', $approvable->items->count());
                    $value = (float) $approvable->items->sum(fn ($i) => (float) ($i->asset?->acquisition_value ?? 0));
                    $requesterName = $approvable->proposer?->name ?? '-';
                    $detailUrl = route('disposals.show', $approvable->id);
                }

                $onBehalfOfUser = $eligibility['on_behalf_of_id']
                    ? User::query()->find($eligibility['on_behalf_of_id'], ['id', 'name'])
                    : null;

                return [
                    'id' => $step->id,
                    'step' => $step->step->value,
                    'step_label' => $step->step->label(),
                    'sequence' => $step->sequence,
                    'type_label' => $typeLabel,
                    'number' => $docNumber,
                    'asset_summary' => $assetSummary,
                    'value' => $value,
                    'requester_name' => $requesterName,
                    'detail_url' => $detailUrl,
                    'on_behalf_of_name' => $onBehalfOfUser?->name,
                    'created_at' => $step->created_at?->toIso8601String(),
                ];
            })
            ->values();

        return Inertia::render('Approvals/Index', [
            'approvals' => $pending,
        ]);
    }

    public function decide(Request $request, Approval $approval): RedirectResponse
    {
        $validated = $request->validate([
            'approve' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'approve' => 'Keputusan',
            'reason' => 'Alasan',
        ]);

        try {
            $this->approvalService->decide(
                $approval,
                $request->user(),
                (bool) $validated['approve'],
                $validated['reason'] ?? null,
            );
        } catch (SelfApprovalNotAllowed $e) {
            abort(403, $e->getMessage());
        }

        return back()->with('success', (bool) $validated['approve'] ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.');
    }
}
