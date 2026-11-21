<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SitePreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_header_applies_language_selection_without_a_submit_button_or_community_selector(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-locale-form', false)
            ->assertSee('data-locale-select', false)
            ->assertDontSee(__('site.language.apply'))
            ->assertDontSee('current-community')
            ->assertDontSee(__('site.community.current'))
            ->assertDontSee(__('site.community.use'));
    }

    public function test_hindi_locale_persists_across_requests_and_localizes_the_shared_header(): void
    {
        $this->from(route('home'))
            ->post(route('preferences.locale'), ['locale' => 'hi'])
            ->assertRedirect(route('home'));

        $this->get(route('communities.index'))
            ->assertOk()
            ->assertSee('<html lang="hi">', false)
            ->assertSee('मुखपृष्ठ')
            ->assertSee('समुदाय साथ-साथ।')
            ->assertSee('उच्च कंट्रास्ट चालू/बंद करें');

        foreach ([
            route('home'),
            route('about'),
            route('services'),
            route('matrimony'),
            route('contact'),
            route('communities.apply'),
            route('login'),
            route('register'),
            route('directory', 'events'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_member_can_choose_only_a_community_where_their_membership_is_current(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('community-logos/karni-sena.png', 'logo');

        $user = $this->user('member@example.test');
        $first = $this->community($user, 'Kshatriya Mahasabha', 'kshatriya-mahasabha');
        $second = $this->community($user, 'Karni Sena', 'karni-sena', 'community-logos/karni-sena.png');
        $first->memberships()->create(['user_id' => $user->id, 'status' => 'active', 'role' => 'member']);
        $second->memberships()->create(['user_id' => $user->id, 'status' => 'active', 'role' => 'member']);

        $this->actingAs($user)
            ->from(route('home'))
            ->post(route('preferences.community'), ['community_id' => $second->id])
            ->assertRedirect(route('home'));

        $this->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Karni Sena')
            ->assertSee('src="'.asset('images/kshatriya-connect-warrior-emblem.png').'"', false)
            ->assertSee(Storage::disk('public')->url('community-logos/karni-sena.png'), false);

        $otherUser = $this->user('other@example.test');
        $otherCommunity = $this->community($otherUser, 'Other Community', 'other-community');
        $this->from(route('home'))
            ->post(route('preferences.community'), ['community_id' => $otherCommunity->id])
            ->assertSessionHasErrors('community_id');

        $this->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Karni Sena')
            ->assertDontSee('Other Community');
    }

    public function test_member_portal_keeps_the_main_logo_with_a_pending_community_membership(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('community-logos/pending.png', 'logo');

        $user = $this->user('pending@example.test');
        $community = $this->community($user, 'Pending Community', 'pending-community', 'community-logos/pending.png');
        $community->memberships()->create(['user_id' => $user->id, 'status' => 'pending', 'role' => 'member']);

        $this->actingAs($user)
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Pending Community')
            ->assertSee('src="'.asset('images/kshatriya-connect-warrior-emblem.png').'"', false)
            ->assertSee(Storage::disk('public')->url('community-logos/pending.png'), false);
    }

    private function community(User $owner, string $name, string $slug, ?string $logoPath = null): Community
    {
        return Community::create([
            'submitted_by' => $owner->id,
            'name' => $name,
            'slug' => $slug,
            'description' => 'A test community.',
            'logo_path' => $logoPath,
            'status' => 'approved',
        ]);
    }

    private function user(string $email): User
    {
        return User::create([
            'name' => 'Preference Test User',
            'email' => $email,
            'password' => Hash::make('StrongPass1234'),
            'status' => 'active',
        ]);
    }
}
