<?php

namespace App\Http\Controllers;

use App\Models\DocumentRecord;
use App\Models\Community;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function verify(DocumentRecord $document)
    {
        abort_unless(in_array($document->document_status, ['Issued', 'Revoked'], true), 404);

        $integrityValid = $this->hasValidPdfHash($document);
        $verified = $document->document_status === 'Issued'
            && $document->signature_status === 'Signed'
            && $document->is_latest_version
            && $integrityValid;

        return response()
            ->view('documents.verify', compact('document', 'integrityValid', 'verified'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function download(Request $request, DocumentRecord $document)
    {
        $user = $request->user();
        $isCommunityManager = $document->community_id
            && $user->communityMemberships()
                ->where('community_id', $document->community_id)
                ->where('status', 'active')
                ->where('role', 'community_admin')
                ->exists();
        abort_unless($user->is_admin || $user->id === $document->user_id || $isCommunityManager, 403);

        abort_unless(
            $document->document_status === 'Issued'
                && $document->is_latest_version
                && $this->hasValidPdfHash($document),
            410,
            'This certificate is no longer available or failed integrity verification.',
        );

        return Storage::disk('local')->download(
            $document->file_storage_key,
            $document->letter_number.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function tenantDownload(Request $request, string $tenant, DocumentRecord $document)
    {
        $community = $request->attributes->get('community_tenant');
        abort_unless(
            $community instanceof Community
                && $community->matchesTenantPath($tenant)
                && $document->community_id === $community->id,
            404,
        );

        return $this->download($request, $document);
    }

    private function hasValidPdfHash(DocumentRecord $document): bool
    {
        $disk = Storage::disk('local');
        $actualHash = null;
        if (
            $document->file_storage_key
            && $document->file_hash_sha256
            && $disk->exists($document->file_storage_key)
        ) {
            $actualHash = hash_file('sha256', $disk->path($document->file_storage_key));
        }

        $valid = is_string($actualHash) && hash_equals($document->file_hash_sha256, $actualHash);
        if (
            !$valid
            && $document->document_status === 'Issued'
            && $document->signature_status !== 'Invalid'
        ) {
            $document->update(['signature_status' => 'Invalid']);
        }

        return $valid;
    }
}
