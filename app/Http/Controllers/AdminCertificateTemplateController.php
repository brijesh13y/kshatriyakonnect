<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\CommunityCertificateTemplate;
use App\Services\CommunityRoleCertificateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AdminCertificateTemplateController extends Controller
{
    public function index()
    {
        $communities = Community::query()
            ->where('status', 'approved')
            ->with('certificateTemplate')
            ->orderBy('name')
            ->get();

        return view('admin.certificates.templates.index', compact('communities'));
    }

    public function edit(Community $community)
    {
        abort_unless($community->status === 'approved', 404);

        $template = $community->certificateTemplate ?: new CommunityCertificateTemplate(
            array_merge(CommunityCertificateTemplate::defaults(), ['community_id' => $community->id]),
        );

        return view('admin.certificates.templates.edit', compact('community', 'template'));
    }

    public function preview(Community $community, CommunityRoleCertificateService $certificateService)
    {
        abort_unless($community->status === 'approved', 404);

        return view('documents.role-certificate', $certificateService->previewPayload($community));
    }

    public function update(Request $request, Community $community)
    {
        abort_unless($community->status === 'approved', 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'title_en' => ['required', 'string', 'max:180'],
            'title_hi' => ['nullable', 'string', 'max:180'],
            'motto' => ['nullable', 'string', 'max:500'],
            'motto_hi' => ['nullable', 'string', 'max:500'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'subtitle_hi' => ['nullable', 'string', 'max:500'],
            'footer_text' => ['nullable', 'string', 'max:1000'],
            'footer_text_hi' => ['nullable', 'string', 'max:1000'],
            'issuer_name' => ['nullable', 'string', 'max:180'],
            'issuer_name_hi' => ['nullable', 'string', 'max:180'],
            'issuer_title' => ['nullable', 'string', 'max:180'],
            'issuer_title_hi' => ['nullable', 'string', 'max:180'],
            'issuer_contacts' => ['nullable', 'array', 'max:4'],
            'issuer_contacts.*' => ['nullable', 'string', 'max:40'],
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'background' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
            'issuer_image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
            'signature' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
            'remove_background' => ['nullable', 'boolean'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_issuer_image' => ['nullable', 'boolean'],
            'remove_signature' => ['nullable', 'boolean'],
        ]);

        foreach (['show_recipient_photo', 'show_father_name', 'show_member_id', 'show_contact', 'show_address', 'show_qr', 'show_acceptance'] as $toggle) {
            $data[$toggle] = $request->boolean($toggle);
        }

        $template = $community->certificateTemplate ?: new CommunityCertificateTemplate(['community_id' => $community->id]);
        $data['issuer_contacts'] = collect($data['issuer_contacts'] ?? [])->filter(fn ($value) => filled($value))->values()->all();
        unset($data['background'], $data['logo'], $data['issuer_image'], $data['signature'], $data['remove_background'], $data['remove_logo'], $data['remove_issuer_image'], $data['remove_signature']);

        $oldBackground = $template->background_path;
        $oldLogo = $template->logo_path;
        $oldIssuerImage = $template->issuer_image_path;
        $oldSignature = $template->signature_path;
        $newBackground = null;
        $newLogo = null;
        $newIssuerImage = null;
        $newSignature = null;

        try {
            if ($request->hasFile('background')) {
                $newBackground = $request->file('background')->storePublicly('community-certificate-templates', 'public');
                $data['background_path'] = $newBackground;
            } elseif ($request->boolean('remove_background')) {
                $data['background_path'] = null;
            }

            if ($request->hasFile('logo')) {
                $newLogo = $request->file('logo')->storePublicly('community-certificate-templates', 'public');
                $data['logo_path'] = $newLogo;
            } elseif ($request->boolean('remove_logo')) {
                $data['logo_path'] = null;
            }

            if ($request->hasFile('issuer_image')) {
                $newIssuerImage = $request->file('issuer_image')->storePublicly('community-certificate-templates', 'public');
                $data['issuer_image_path'] = $newIssuerImage;
            } elseif ($request->boolean('remove_issuer_image')) {
                $data['issuer_image_path'] = null;
            }

            if ($request->hasFile('signature')) {
                $newSignature = $request->file('signature')->storePublicly('community-certificate-templates', 'public');
                $data['signature_path'] = $newSignature;
            } elseif ($request->boolean('remove_signature')) {
                $data['signature_path'] = null;
            }

            $template->fill($data);
            $template->community_id = $community->id;
            $template->version = $template->exists ? ((int) $template->version + 1) : 1;
            $template->save();
        } catch (Throwable $exception) {
            if ($newBackground) Storage::disk('public')->delete($newBackground);
            if ($newLogo) Storage::disk('public')->delete($newLogo);
            if ($newIssuerImage) Storage::disk('public')->delete($newIssuerImage);
            if ($newSignature) Storage::disk('public')->delete($newSignature);
            throw $exception;
        }

        if ($oldBackground && ($newBackground || $request->boolean('remove_background'))) Storage::disk('public')->delete($oldBackground);
        if ($oldLogo && ($newLogo || $request->boolean('remove_logo'))) Storage::disk('public')->delete($oldLogo);
        if ($oldIssuerImage && ($newIssuerImage || $request->boolean('remove_issuer_image'))) Storage::disk('public')->delete($oldIssuerImage);
        if ($oldSignature && ($newSignature || $request->boolean('remove_signature'))) Storage::disk('public')->delete($oldSignature);

        return redirect()->route('admin.certificate-templates.edit', $community)->with('success', 'Certificate template saved. New certificates will use this design.');
    }
}
