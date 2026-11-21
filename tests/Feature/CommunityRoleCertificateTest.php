<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\DocumentRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
        $this->assertSame('Issued', $first->document_status);
        $this->assertSame('Signed', $first->signature_status);
        $this->assertSame(1, $first->document_version);
        $this->assertSame(10, $first->template_version);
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
        $this->assertSame(10, $newDocument->template_version);
        $this->assertSame('Revoked', $oldDocument->fresh()->document_status);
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
