<?php

namespace App\Http\Controllers\Assets;

use App\Enums\AttachmentCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\StoreAttachmentRequest;
use App\Models\Asset;
use App\Models\Attachment;
use App\Services\AssetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssetAttachmentController extends Controller
{
    public function __construct(
        private readonly AssetService $assetService,
    ) {}

    public function store(StoreAttachmentRequest $request, Asset $asset): RedirectResponse
    {
        $this->assetService->storeAttachment(
            $asset,
            AttachmentCategory::from($request->validated('category')),
            $request->file('file'),
            $request->user(),
        );

        return back()->with('success', 'Dokumen lampiran berhasil diunggah.');
    }

    public function download(Request $request, Attachment $attachment): StreamedResponse
    {
        $attachable = $attachment->attachable;

        if ($attachable === null) {
            abort(404);
        }

        Gate::authorize('view', $attachable);

        if (! Storage::disk('local')->exists($attachment->path)) {
            abort(404);
        }

        if ($request->boolean('inline')) {
            return Storage::disk('local')->response($attachment->path, $attachment->original_name, [
                'Content-Type' => $attachment->mime,
            ]);
        }

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
