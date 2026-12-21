<?php

namespace App\Services;

use App\Models\CommunityMembership;
use App\Models\CommunityCertificateTemplate;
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
    private const TEMPLATE_VERSION = 47;

    public function previewPayload(\App\Models\Community $community): array
    {
        $community->loadMissing(['profileSettings', 'certificateTemplate']);
        $template = new CommunityCertificateTemplate(array_replace_recursive(
            CommunityCertificateTemplate::defaults(),
            $community->certificateTemplate?->toArray() ?? [],
        ));
        $certificateHeight = $this->certificatePageHeight($template->background_path);
        $membership = $community->memberships()
            ->with(['user.profile', 'communityRole'])
            ->where('status', 'active')
            ->where('role', '!=', 'member')
            ->latest('approved_at')
            ->first();
        $profile = $membership?->user?->profile;
        $memberName = $profile?->full_name ?: ($membership?->user?->name ?: 'Sample recipient');
        $memberAddress = collect([
            $profile?->residential_address, $profile?->village_locality, $profile?->city,
            $profile?->district, $profile?->state, $profile?->pin_code,
        ])->filter(fn ($part) => is_string($part) && trim($part) !== '')
            ->map(fn ($part) => trim($part))->unique()->implode(', ') ?: 'Sample community address';
        $issuerName = $template->issuer_name ?: ($community->profileSettings?->leadership_name ?: 'Community Office Bearer');
        $issuerTitle = $template->issuer_title ?: ($community->profileSettings?->leadership_designation ?: 'Authorized Community Office Bearer');
        $issuerMobile = collect($template->issuer_contacts ?: ($community->profileSettings?->leadership_contacts ?? []))->filter()->implode(' / ');
        $previewId = '00000000-0000-0000-0000-000000000000';
        $qrSvg = (new Writer(new ImageRenderer(new RendererStyle(180, 1), new SvgImageBackEnd())))->writeString(
            route('documents.verify', ['locale' => app()->getLocale(), 'document' => $previewId]),
        );

        return [
            'documentId' => $previewId,
            'letterNumber' => 'PREVIEW-'.now()->format('Ymd'),
            'memberName' => $memberName,
            'memberId' => $profile?->member_id ?: 'MEMBER-ID',
            'memberFatherName' => $profile?->father_name ?: 'Father / Guardian name',
            'memberMobile' => $membership?->user?->mobile ?: $profile?->alternate_mobile ?: '0000000000',
            'memberPhotoDataUri' => $this->memberPhotoDataUri($profile?->profile_photo_path),
            'community' => $community,
            'roleTitle' => $membership?->communityRole?->name ?: 'Community Office Bearer',
            'roleTitleHi' => $membership?->communityRole?->name_hi ?: 'सामुदायिक पदाधिकारी',
            'district' => $membership?->district ?: 'District',
            'memberAddress' => $memberAddress,
            'issuerName' => $issuerName,
            'issuerNameHi' => $template->issuer_name_hi ?: $issuerName,
            'issuerTitle' => $issuerTitle,
            'issuerTitleHi' => $template->issuer_title_hi ?: $issuerTitle,
            'issuerMobile' => $issuerMobile,
            'certificateTemplate' => $template,
            'certificateHeight' => $certificateHeight,
            'certificateFontDataUri' => $this->certificateFontDataUri(),
            'issuedAt' => now(),
            'qrDataUri' => 'data:image/svg+xml;base64,'.base64_encode($qrSvg),
            'hindiTitleDataUri' => $this->hindiTitleDataUri(),
            'backgroundDataUri' => $this->backgroundDataUri($template->background_path),
            'logoDataUri' => $this->communityLogoDataUri($template->logo_path ?: $community->logo_path, $community->slug),
            'issuerImageDataUri' => $this->imageDataUri($template->issuer_image_path),
            'signatureDataUri' => $this->imageDataUri($template->signature_path),
        ];
    }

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
                $roleTitleHi = $membership->communityRole?->name_hi ?: 'सामुदायिक पदाधिकारी';
                if (!$roleTitle) {
                    throw new RuntimeException('The assigned community role could not be loaded for certificate issuance.');
                }

                $community = $membership->community;
                $certificateTemplate = new CommunityCertificateTemplate(array_replace_recursive(
                    CommunityCertificateTemplate::defaults(),
                    $community->certificateTemplate?->toArray() ?? [],
                ));
                $templateVersion = self::TEMPLATE_VERSION + (int) $certificateTemplate->version;

                if (
                    $current
                    && $current->document_status === 'Issued'
                    && $current->signature_status === 'Signed'
                    && $current->role_slug === $membership->role
                    && $current->district === $membership->district
                    && $current->template_version === $templateVersion
                    && $this->hasValidPdfHash($current)
                ) {
                    return $current;
                }

                $documentId = (string) Str::uuid();
                $letterNumber = $community->acronym().'-'.now()->format('Y').'-'.Str::upper(Str::random(12));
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
                $communityProfile = $community->profileSettings;
                $certificateHeight = $this->certificatePageHeight($certificateTemplate->background_path);
                $qrSvg = (new Writer(new ImageRenderer(
                    new RendererStyle(180, 1),
                    new SvgImageBackEnd(),
                )))->writeString(route('documents.verify', ['locale' => app()->getLocale(), 'document' => $documentId]));
                $qrDataUri = 'data:image/svg+xml;base64,'.base64_encode($qrSvg);
                $issuerName = $certificateTemplate->issuer_name ?: ($communityProfile?->leadership_name ?: ($actor->profile?->full_name ?: $actor->name));
                $issuerTitle = $certificateTemplate->issuer_title ?: ($communityProfile?->leadership_designation ?: ($actor->is_admin ? 'Portal Administrator' : 'Authorized Community Office Bearer'));
                $issuerNameHi = $certificateTemplate->issuer_name_hi ?: $issuerName;
                $issuerTitleHi = $certificateTemplate->issuer_title_hi ?: $issuerTitle;
                $issuerMobile = collect($certificateTemplate->issuer_contacts ?: ($communityProfile?->leadership_contacts ?? []))->filter()->implode(' / ') ?: $actor->mobile;
                File::ensureDirectoryExists(storage_path('fonts'));
                $certificateFont = resource_path('fonts/Nirmala.ttf');
                if (! is_file($certificateFont) || ! is_readable($certificateFont)) {
                    throw new RuntimeException('The certificate Devanagari font is missing or unreadable: '.$certificateFont);
                }
                $pdf = Pdf::loadView('documents.role-certificate', [
                    'documentId' => $documentId,
                    'letterNumber' => $letterNumber,
                    'memberName' => $memberName,
                    'memberId' => $membership->user->profile?->member_id,
                    'memberFatherName' => $profile?->father_name,
                    'memberMobile' => $membership->user->mobile ?: $profile?->alternate_mobile,
                    'memberPhotoDataUri' => $this->memberPhotoDataUri($profile?->profile_photo_path),
                    'community' => $community,
                    'roleTitle' => $roleTitle,
                    'roleTitleHi' => $roleTitleHi,
                    'district' => $membership->district,
                    'memberAddress' => $memberAddress,
                    'issuerName' => $issuerName,
                    'issuerNameHi' => $issuerNameHi,
                    'issuerMobile' => $issuerMobile,
                    'issuerTitle' => $issuerTitle,
                    'issuerTitleHi' => $issuerTitleHi,
                    'certificateTemplate' => $certificateTemplate,
                    'certificateHeight' => $certificateHeight,
                    'certificateFontDataUri' => $this->certificateFontDataUri(),
                    'issuedAt' => now(),
                    'qrDataUri' => $qrDataUri,
                    'hindiTitleDataUri' => $this->hindiTitleDataUri(),
                    'backgroundDataUri' => $this->backgroundDataUri($certificateTemplate->background_path),
                    'logoDataUri' => $this->communityLogoDataUri($certificateTemplate->logo_path ?: $community->logo_path, $community->slug),
                    'issuerImageDataUri' => $this->imageDataUri($certificateTemplate->issuer_image_path),
                    'signatureDataUri' => $this->imageDataUri($certificateTemplate->signature_path),
                // Keep the PDF page at the uploaded background's aspect ratio.
                ])->setPaper([0, 0, 768, $certificateHeight])->output();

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
                    'template_version' => $templateVersion,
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

    private function memberPhotoDataUri(?string $photoPath): ?string
    {
        if (!$photoPath) {
            return null;
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($photoPath)) {
            return null;
        }

        $mimeType = $disk->mimeType($photoPath);
        if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        return 'data:'.$mimeType.';base64,'.base64_encode($disk->get($photoPath));
    }

    private function imageDataUri(?string $imagePath): ?string
    {
        if (!$imagePath) {
            return null;
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($imagePath)) {
            return null;
        }

        $mimeType = $disk->mimeType($imagePath);
        if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        return 'data:'.$mimeType.';base64,'.base64_encode($disk->get($imagePath));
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

    private function certificateFontDataUri(): string
    {
        $path = resource_path('fonts/Nirmala.ttf');
        if (!File::isReadable($path)) {
            throw new RuntimeException('The certificate Devanagari font is missing or unreadable: '.$path);
        }

        // A filesystem URL is not consistently accessible from the browser preview
        // or from Dompdf on Windows. Embedding the font keeps Devanagari glyphs
        // available in both renderers instead of falling back to missing-glyph boxes.
        return 'data:font/ttf;base64,'.base64_encode(File::get($path));
    }

    private function backgroundDataUri(?string $backgroundPath): ?string
    {
        if (!$backgroundPath) {
            return null;
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($backgroundPath)) {
            return null;
        }

        $mimeType = $disk->mimeType($backgroundPath);
        if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        return 'data:'.$mimeType.';base64,'.base64_encode($disk->get($backgroundPath));
    }

    private function certificatePageHeight(?string $backgroundPath): int
    {
        if (!$backgroundPath) {
            return 835;
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($backgroundPath)) {
            return 835;
        }

        $image = getimagesizefromstring($disk->get($backgroundPath));
        if ($image === false || $image[0] <= 0 || $image[1] <= 0) {
            throw new RuntimeException('The certificate background image dimensions could not be read.');
        }

        return (int) round(768 * $image[1] / $image[0]);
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
