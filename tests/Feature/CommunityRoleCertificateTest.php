<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\CommunityCertificateTemplate;
use App\Models\DocumentRecord;
use App\Models\User;
use App\Services\CommunityRoleCertificateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class CommunityRoleCertificateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_approved_leadership_role_issues_private_pdf_with_qr_verification_and_versions(): void
    {
        [$admin, $member, $community] = $this->communitySetup();
        $community->update(['name' => 'Shri Rashtriya Kshatriya Mahasabha Bharat']);
        Storage::fake('public');
        Storage::disk('public')->put(
            'community-logos/certificate-logo.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/r2cAAAAASUVORK5CYII='),
        );
        $community->update(['logo_path' => 'community-logos/certificate-logo.png']);
        $membership = $community->memberships()->create([
            'user_id' => $member->id,
            'status' => 'pending',
            'role' => 'member',
        ]);

        $this->actingAs($admin)->patch(route('communities.members.update', [$community, $member]), [
            'status' => 'active',
            'role' => 'national_president',
        ])->assertRedirect();

        $first = DocumentRecord::where('community_membership_id', $membership->id)->firstOrFail();
        $this->assertSame('SRKMB', $community->acronym());
        $this->assertMatchesRegularExpression(
            '/^SRKMB-'.now()->format('Y').'-[A-Z0-9]{12}$/',
            $first->letter_number,
        );
        $this->assertSame('Issued', $first->document_status);
        $this->assertSame('Signed', $first->signature_status);
        $this->assertSame(1, $first->document_version);
        $this->assertSame(51, $first->template_version);
        $pdfBytes = Storage::disk('local')->get($first->file_storage_key);
        $this->assertSame(hash('sha256', $pdfBytes), $first->file_hash_sha256);
        $this->assertStringStartsWith('%PDF', $pdfBytes);
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b/', $pdfBytes));

        $this->get(route('documents.verify', $first))
            ->assertOk()
            ->assertSee('Issued and verified')
            ->assertSee('SHA-256 hash matches')
            ->assertSee('National President');

        $this->actingAs($member)->get(route('member.documents.download', $first))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get(route('member.dashboard'))->assertOk()->assertSee('Role certificates')->assertSee($first->letter_number);

        $otherUser = $this->user('other@example.test');
        $this->actingAs($otherUser)->get(route('member.documents.download', $first))->assertForbidden();

        Storage::disk('local')->put($first->file_storage_key, $pdfBytes.'tampered');
        $this->get(route('documents.verify', $first))
            ->assertOk()
            ->assertSee('Unable to verify')
            ->assertSee('Could not be verified');
        $this->assertSame('Invalid', $first->fresh()->signature_status);
        Storage::disk('local')->put($first->file_storage_key, $pdfBytes);

        $this->actingAs($admin)->patch(route('communities.members.update', [$community, $member]), [
            'status' => 'active',
            'role' => 'district_president',
            'district' => 'Jaipur',
        ])->assertRedirect();

        $second = DocumentRecord::where('community_membership_id', $membership->id)
            ->where('is_latest_version', true)
            ->firstOrFail();
        $this->assertSame(2, $second->document_version);
        $this->assertSame('Revoked', $first->fresh()->document_status);
        $this->assertFalse($first->fresh()->is_latest_version);
        $this->get(route('documents.verify', $first))->assertSee('Revoked');

        $this->patch(route('communities.members.update', [$community, $member]), [
            'status' => 'active',
            'role' => 'member',
        ])->assertRedirect();

        $this->assertSame('Revoked', $second->fresh()->document_status);
        $this->assertDatabaseCount('document_records', 2);
    }

    public function test_regular_member_role_does_not_issue_a_certificate(): void
    {
        [$admin, $member, $community] = $this->communitySetup();
        $community->memberships()->create([
            'user_id' => $member->id,
            'status' => 'pending',
            'role' => 'member',
        ]);

        $this->actingAs($admin)->patch(route('communities.members.update', [$community, $member]), [
            'status' => 'active',
            'role' => 'member',
        ])->assertRedirect();

        $this->assertDatabaseCount('document_records', 0);
    }

    public function test_certificate_number_uses_the_community_name_initials(): void
    {
        [$admin, $member, $community] = $this->communitySetup();
        $community->update(['name' => 'Shri Rashtriya Kshatriya Mahasabha Bharat']);
        $membership = $community->memberships()->create([
            'user_id' => $member->id,
            'status' => 'active',
            'role' => 'national_president',
        ]);
        $pdf = Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        $pdf->shouldReceive('setPaper')->once()->andReturnSelf();
        $pdf->shouldReceive('output')->once()->andReturn('%PDF-test');
        Pdf::shouldReceive('loadView')->once()->andReturn($pdf);

        $document = app(CommunityRoleCertificateService::class)->synchronize($membership, $admin);

        $this->assertNotNull($document);
        $this->assertSame('SRKMB', $community->acronym());
        $this->assertSame(51, $document->template_version);
        $this->assertMatchesRegularExpression(
            '/^SRKMB-'.now()->format('Y').'-[A-Z0-9]{12}$/',
            $document->letter_number,
        );
    }

    public function test_role_approval_returns_a_form_error_if_gd_is_missing_for_a_community_logo(): void
    {
        if (extension_loaded('gd')) {
            $this->markTestSkipped('This runtime has GD enabled.');
        }

        [$admin, $member, $community] = $this->communitySetup();
        Storage::fake('public');
        Storage::disk('public')->put(
            'community-logos/certificate-logo.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/r2cAAAAASUVORK5CYII='),
        );
        $community->update(['logo_path' => 'community-logos/certificate-logo.png']);
        $membership = $community->memberships()->create([
            'user_id' => $member->id,
            'status' => 'pending',
            'role' => 'member',
        ]);

        $this->actingAs($admin)
            ->patch(route('communities.members.update', [$community, $member]), [
                'status' => 'active',
                'role' => 'national_president',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('certificate');

        $this->assertSame('pending', $membership->fresh()->status);
        $this->assertSame('member', $membership->fresh()->role);
    }

    public function test_certificate_is_reissued_when_the_render_template_version_changes(): void
    {
        [$admin, $member, $community] = $this->communitySetup();
        Storage::fake('public');
        Storage::disk('public')->put(
            'community-logos/certificate-logo.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/r2cAAAAASUVORK5CYII='),
        );
        $community->update(['logo_path' => 'community-logos/certificate-logo.png']);
        $membership = $community->memberships()->create([
            'user_id' => $member->id,
            'status' => 'pending',
            'role' => 'member',
        ]);

        $this->actingAs($admin)->patch(route('communities.members.update', [$community, $member]), [
            'status' => 'active',
            'role' => 'national_president',
        ])->assertRedirect();
        $oldDocument = DocumentRecord::where('community_membership_id', $membership->id)->firstOrFail();
        $oldDocument->update(['template_version' => 2]);

        $this->actingAs($admin)->patch(route('communities.members.update', [$community, $member]), [
            'status' => 'active',
            'role' => 'national_president',
        ])->assertRedirect();

        $newDocument = DocumentRecord::where('community_membership_id', $membership->id)
            ->where('is_latest_version', true)
            ->firstOrFail();
        $this->assertSame(2, $newDocument->document_version);
        $this->assertSame(51, $newDocument->template_version);
        $this->assertSame('Revoked', $oldDocument->fresh()->document_status);
    }

    public function test_certificate_preview_preserves_the_background_artwork_aspect_ratio(): void
    {
        Storage::fake('public');
        $owner = $this->user('background-owner@example.test');
        $community = Community::create([
            'submitted_by' => $owner->id,
            'name' => 'Portrait Certificate Community',
            'slug' => 'portrait-certificate-community',
            'description' => 'Certificate aspect-ratio test.',
            'status' => 'approved',
        ]);
        $backgroundPath = UploadedFile::fake()
            ->image('portrait-background.png', 100, 200)
            ->storePublicly('community-certificate-templates', 'public');
        $recipientPhotoPath = UploadedFile::fake()
            ->image('recipient-photo.png', 100, 100)
            ->storePublicly('member-photos', 'public');
        $issuerImagePath = UploadedFile::fake()
            ->image('issuer-photo.png', 100, 100)
            ->storePublicly('community-certificate-templates', 'public');
        $signaturePath = UploadedFile::fake()
            ->image('issuer-signature.png', 160, 50)
            ->storePublicly('community-certificate-templates', 'public');
        $owner->profile()->create([
            'full_name' => 'Recipient Test Name',
            'profile_photo_path' => $recipientPhotoPath,
        ]);
        $community->memberships()->create([
            'user_id' => $owner->id,
            'status' => 'active',
            'role' => 'national_president',
        ]);
        $community->certificateTemplate()->create([
            'name' => 'Portrait template',
            'title_en' => 'Appointment Certificate',
            'background_path' => $backgroundPath,
            'issuer_image_path' => $issuerImagePath,
            'signature_path' => $signaturePath,
        ]);

        $payload = app(CommunityRoleCertificateService::class)->previewPayload($community);

        $this->assertSame(1536, $payload['certificateHeight']);
        $certificateHtml = view('documents.role-certificate', $payload)->render();
        $this->assertStringContainsString(
            '.certificate-appointment-text{top:205.658683px;height:201.40718562874px}',
            $certificateHtml,
        );
        $this->assertStringContainsString(
            '.certificate-localized .certificate-recipient-panel{position:absolute;z-index:2;top:316.958084px;right:40px;width:126px;height:161.808383px;overflow:hidden;border-radius:10px;text-align:center}',
            $certificateHtml,
        );
        $this->assertStringContainsString(
            '.certificate-localized .certificate-recipient-image{display:block;width:188px;height:138px;object-fit:cover;object-position:center}',
            $certificateHtml,
        );
        $this->assertStringContainsString(
            '.certificate-localized .certificate-panel-signature{position:absolute;top:61.550898px;left:50%;display:block;width:132px;height:72px;transform:translateX(-50%);object-fit:contain}',
            $certificateHtml,
        );
        $this->assertStringContainsString('certificate-header-issuer-image', $certificateHtml);
        $this->assertStringContainsString('certificate-header-issuer-details', $certificateHtml);
        $this->assertStringContainsString('.certificate-brand-logo{height:100px;padding:0;vertical-align:middle;text-align:center}', $certificateHtml);
        $this->assertStringContainsString('.certificate-brand-logo img{margin:0 auto}', $certificateHtml);
        $this->assertStringContainsString('.certificate-brand{top:32px!important;left:6px;width:calc(100% - 38px);border-collapse:collapse}', $certificateHtml);
        $this->assertStringContainsString('class="certificate-brand-title"', $certificateHtml);
        $this->assertStringContainsString('certificate-recipient-panel', $certificateHtml);
        $this->assertStringContainsString('certificate-issuer-panel', $certificateHtml);
        $this->assertStringContainsString('Recipient Test Name', $certificateHtml);
        $this->assertStringContainsString('Authorized Community Office Bearer', $certificateHtml);
        $this->assertStringContainsString(
            'certificate-header-issuer-image"><img src="'.$payload['issuerImageDataUri'].'"',
            $certificateHtml,
        );
        $this->assertStringContainsString(
            'class="certificate-recipient-image" src="'.$payload['memberPhotoDataUri'].'"',
            $certificateHtml,
        );
        $this->assertStringContainsString(
            'class="certificate-panel-signature" src="'.$payload['signatureDataUri'].'"',
            $certificateHtml,
        );
    }

    private function communitySetup(): array
    {
        $admin = $this->user('admin@example.test');
        $member = $this->user('member@example.test');
        $community = Community::create([
            'submitted_by' => $admin->id,
            'name' => 'Certificate Community',
            'slug' => 'certificate-community',
            'description' => 'Community for certificate tests.',
            'status' => 'approved',
        ]);
        $community->memberships()->create([
            'user_id' => $admin->id,
            'status' => 'active',
            'role' => 'community_admin',
        ]);

        return [$admin, $member, $community];
    }

    private function user(string $email): User
    {
        return User::create([
            'name' => 'Certificate Test User',
            'email' => $email,
            'password' => Hash::make('StrongPass1234'),
            'status' => 'active',
        ]);
    }
}
