<?php

namespace App\Services;

use App\Models\CommunityMembership;
use App\Models\DocumentRecord;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Illuminate\Validation\ValidationException;
use Throwable;

class CommunityRoleCertificateService
{
    // Increment whenever the visual certificate template changes so issued
    // certificates are regenerated with the latest approved design.
    private const TEMPLATE_VERSION = 11;

    public function synchronize(CommunityMembership $membership, User $actor): ?DocumentRecord
    {
        $storedKey = null;

        try {
            return DB::transaction(function () use ($membership, $actor, &$storedKey) {
                $membership = CommunityMembership::with(['community', 'user.profile', 'communityRole'])
                    ->lockForUpdate()
                    ->findOrFail($membership->getKey());

                $current = $membership->documents()
                    ->where('is_latest_version', true)
                    ->lockForUpdate()
                    ->first();

                if (
                    $membership->status !== 'active'
                    || $membership->role === 'member'
                    || $membership->community->status !== 'approved'
                ) {
                    $current?->update(['document_status' => 'Revoked']);

                    return null;
                }

                $roleTitle = $membership->communityRole?->name;
                if (!$roleTitle) {
                    throw new RuntimeException('The assigned community role could not be loaded for certificate issuance.');
                }

                if (
                    $current
                    && $current->document_status === 'Issued'
                    && $current->signature_status === 'Signed'
                    && $current->role_slug === $membership->role
                    && $current->district === $membership->district
                    && $current->template_version === self::TEMPLATE_VERSION
                    && $this->hasValidPdfHash($current)
                ) {
                    return $current;
                }

                $documentId = (string) Str::uuid();
                $letterNumber = 'KC-'.now()->format('Y').'-'.Str::upper(Str::random(12));
                $profile = $membership->user->profile;
                $memberName = $profile?->full_name ?: $membership->user->name;
                $memberAddress = collect([
                    $profile?->residential_address,
                    $profile?->village_locality,
                    $profile?->city,
                    $profile?->district,
                    $profile?->state,
                    $profile?->pin_code,
                ])->filter(fn ($part) => is_string($part) && trim($part) !== '')
                    ->map(fn ($part) => trim($part))
                    ->unique()
                    ->implode(', ') ?: '—';
                $community = $membership->community;
                $qrSvg = (new Writer(new ImageRenderer(
                    new RendererStyle(180, 1),
                    new SvgImageBackEnd(),
                )))->writeString(route('documents.verify', $documentId));
                $qrDataUri = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);
                File::ensureDirectoryExists(storage_path('fonts'));
                $pdf = Pdf::loadView('documents.role-certificate', [
                    'documentId' => $documentId,
                    'letterNumber' => $letterNumber,
                    'memberName' => $memberName,
                    'memberId' => $membership->user->profile?->member_id,
                    'community' => $community,
                    'roleTitle' => $roleTitle,
                    'district' => $membership->district,
                    'memberAddress' => $memberAddress,
                    'issuerName' => $actor->profile?->full_name ?: $actor->name,
                    'issuerTitle' => $actor->is_admin
                        ? 'पोर्टल प्रशासक / Portal Administrator'
                        : 'समुदाय के अधिकृत पदाधिकारी / Authorized Community Office Bearer',
                    'issuerMobile' => $actor->mobile,
                    'issuedAt' => now(),
                    'qrDataUri' => $qrDataUri,
                    'hindiTitleDataUri' => $this->hindiTitleDataUri(),
                    'watermarkDataUri' => $this->watermarkDataUri(),
                    'logoDataUri' => $this->communityLogoDataUri($community->logo_path, $community->slug),
                ])->setPaper('a4', 'portrait')->output();

                $storedKey = 'community-certificates/'.$documentId.'.pdf';
                if (!Storage::disk('local')->put($storedKey, $pdf)) {
                    throw new RuntimeException('The community role certificate PDF could not be saved to private storage.');
                }

                $current?->update([
                    'is_latest_version' => false,
                    'document_status' => 'Revoked',
                ]);

                return $membership->documents()->create([
                    'document_id' => $documentId,
                    'member_id' => $membership->user->profile?->member_id,
                    'user_id' => $membership->user_id,
                    'community_id' => $community->id,
                    'document_type' => 'Appointment',
                    'letter_number' => $letterNumber,
                    'document_title_en' => 'Community Role Appointment Certificate',
                    'document_title_hi' => 'समुदाय पद नियुक्ति प्रमाणपत्र',
                    'member_name' => $memberName,
                    'community_name' => $community->name,
                    'role_slug' => $membership->role,
                    'role_title' => $roleTitle,
                    'district' => $membership->district,
                    'file_storage_key' => $storedKey,
                    'file_hash_sha256' => hash('sha256', $pdf),
                    'document_version' => $membership->documents()->max('document_version') + 1,
                    'template_version' => self::TEMPLATE_VERSION,
                    'signature_status' => 'Signed',
                    'document_status' => 'Issued',
                    'issued_at' => now(),
                    'signed_at' => now(),
                    'created_by' => $actor->id,
                    'approved_by' => $actor->id,
                    'is_latest_version' => true,
                ]);
            });
        } catch (Throwable $exception) {
            if ($storedKey && !Storage::disk('local')->delete($storedKey)) {
                throw new RuntimeException(
                    'Certificate issuance failed and its temporary PDF could not be removed from private storage.',
                    0,
                    $exception,
                );
            }

            throw $exception;
        }
    }

    private function communityLogoDataUri(?string $logoPath, ?string $communitySlug = null): ?string
    {
        $disk = Storage::disk('public');
        if ($logoPath && $disk->exists($logoPath)) {
            $mimeType = $disk->mimeType($logoPath);
            if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                throw ValidationException::withMessages([
                    'certificate' => 'The community logo must be a JPEG, PNG, or WebP image to issue a certificate.',
                ]);
            }

            $logoContents = $disk->get($logoPath);
        } else {
            // Keep certificate issuance available when an older community record
            // points to a logo that was removed from public storage.
            $fallbackPath = $communitySlug === 'kshatriya-mahasabha-lhmyzx'
                ? public_path('images/kshatriya-mahasabha-logo.jpg')
                : public_path('images/kshatriya-connect-warrior-emblem.png');
            if (!File::exists($fallbackPath)) {
                throw ValidationException::withMessages([
                    'certificate' => 'The community logo and the main Kshatriya Konnect logo are both missing.',
                ]);
            }

            $mimeType = File::mimeType($fallbackPath) ?: 'image/png';
            $logoContents = File::get($fallbackPath);
        }

        if (!extension_loaded('gd')) {
            throw ValidationException::withMessages([
                'certificate' => 'Certificate PDFs with community logos require PHP GD. Enable extension=gd in php.ini and restart the web server.',
            ]);
        }

        return 'data:'.$mimeType.';base64,'.base64_encode($logoContents);
    }

    private function hindiTitleDataUri(): string
    {
        // Dompdf does not shape Devanagari text reliably, so the fixed title is pre-rendered.
        $path = resource_path('images/certificate-hindi-title.png');
        if (!File::exists($path)) {
            throw new RuntimeException('The Devanagari certificate title image is missing.');
        }

        return 'data:image/png;base64,'.base64_encode(File::get($path));
    }

    private function watermarkDataUri(): ?string
    {
        $path = public_path('images/heritage/maharana-pratap.jpg');
        if (!File::exists($path)) {
            return null;
        }

        return 'data:image/jpeg;base64,'.base64_encode(File::get($path));
    }

    private function hasValidPdfHash(DocumentRecord $document): bool
    {
        if (!$document->file_storage_key || !$document->file_hash_sha256) {
            return false;
        }

        $disk = Storage::disk('local');
        if (!$disk->exists($document->file_storage_key)) {
            return false;
        }

        $actualHash = hash_file('sha256', $disk->path($document->file_storage_key));

        return is_string($actualHash) && hash_equals($document->file_hash_sha256, $actualHash);
    }
}
