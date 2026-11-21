<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\ContentItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_community_admin_manages_only_their_community_content(): void
    {
        $admin = $this->user('community-admin@example.test');
        $owner = $this->user('other-owner@example.test');
        $community = $this->community($owner, 'Karni Sena', 'karni-sena');
        $otherCommunity = $this->community($owner, 'Another Community', 'another-community');
        $community->memberships()->create([
            'user_id' => $admin->id,
            'status' => 'active',
            'role' => 'community_admin',
        ]);
        $otherItem = $otherCommunity->contentItems()->create([
            'module' => 'businesses',
            'title' => 'Other Community Business',
            'slug' => 'other-community-business',
            'body' => 'Private to its own community.',
            'status' => 'published',
        ]);

        $this->actingAs($admin)
            ->get(route('communities.content.index', $community))
            ->assertOk()
            ->assertDontSee('Other Community Business')
            ->assertDontSee('<option value="businesses"', false)
            ->assertDontSee('<option value="professionals"', false)
            ->assertDontSee('<option value="education"', false)
            ->assertDontSee('<option value="pages"', false);

        $this->actingAs($admin)
            ->get(route('communities.content.create', $community))
            ->assertOk()
            ->assertSee('Add website content')
            ->assertSee('data-rich-editor-surface', false)
            ->assertSee('data-rich-command="bold"', false)
            ->assertSee('data-rich-editor-source', false);

        $this->actingAs($admin)
            ->post(route('communities.content.store', $community), [
                'module' => 'events',
                'title' => 'Community Meetup',
                'summary' => 'A community gathering.',
                'body' => 'A published community event.',
                'status' => 'published',
            ])
            ->assertRedirect(route('communities.content.index', $community));

        $created = ContentItem::where('title', 'Community Meetup')->firstOrFail();
        $this->assertSame($community->id, $created->community_id);

        $this->actingAs($admin)
            ->get(route('communities.content.edit', [$community, $created]))
            ->assertOk()
            ->assertSee('Community Meetup')
            ->assertSee('value="events" selected', false);

        $this->actingAs($admin)
            ->post(route('communities.content.store', $community), [
                'module' => 'businesses',
                'title' => 'Community Marketplace',
                'body' => 'This type is no longer available to community admins.',
                'status' => 'published',
            ])
            ->assertSessionHasErrors('module');
        $this->assertDatabaseMissing('content_items', ['title' => 'Community Marketplace']);

        $this->actingAs($admin)
            ->get(route('communities.content.edit', [$community, $otherItem]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('communities.content.index', $otherCommunity))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('communities.settings.update', $community), [
                'name' => 'Karni Sena Website',
                'description' => 'Updated community website details.',
                'email' => 'contact@karni.test',
                'phone' => '9876543210',
            ])
            ->assertRedirect(route('communities.settings.edit', $community));
        $this->assertDatabaseHas('communities', [
            'id' => $community->id,
            'name' => 'Karni Sena Website',
            'email' => 'contact@karni.test',
        ]);
    }

    public function test_super_admin_can_publish_on_behalf_of_a_community_and_public_pages_are_scoped(): void
    {
        $superAdmin = $this->user('platform-admin@example.test', true);
        $owner = $this->user('community-owner@example.test');
        $community = $this->community($owner, 'Kshatriya Mahasabha', 'kshatriya-mahasabha');
        $otherCommunity = $this->community($owner, 'Karni Sena', 'karni-sena');

        $this->actingAs($superAdmin)
            ->get(route('admin.content.create'))
            ->assertOk()
            ->assertSee('Kshatriya Mahasabha');

        $this->actingAs($superAdmin)
            ->post(route('admin.content.store'), [
                'community_id' => $community->id,
                'module' => 'pages',
                'title' => 'Community About',
                'summary' => 'About our organization.',
                'body' => 'Community-specific website page.',
                'status' => 'published',
            ])
            ->assertRedirect(route('admin.content'));

        $page = ContentItem::where('title', 'Community About')->firstOrFail();
        $this->assertSame($community->id, $page->community_id);

        $this->actingAs($superAdmin)
            ->put(route('admin.content.update', $page), [
                'community_id' => $community->id,
                'module' => 'pages',
                'title' => 'Community About',
                'summary' => 'About our organization.',
                'body' => 'Updated by a super admin on behalf of this community.',
                'status' => 'published',
            ])
            ->assertRedirect(route('admin.content'));

        $community->contentItems()->create([
            'module' => 'businesses',
            'title' => 'Kshatriya Local Business',
            'slug' => 'kshatriya-local-business',
            'body' => 'Community business details.',
            'status' => 'published',
        ]);
        $otherCommunity->contentItems()->create([
            'module' => 'businesses',
            'title' => 'Karni Sena Business',
            'slug' => 'karni-sena-business',
            'body' => 'A different community listing.',
            'status' => 'published',
        ]);
        $rejectedCommunity = $this->community($owner, 'Rejected Community', 'rejected-community');
        $rejectedCommunity->update(['status' => 'rejected']);
        $rejectedCommunity->contentItems()->create([
            'module' => 'businesses',
            'title' => 'Rejected Community Business',
            'slug' => 'rejected-community-business',
            'body' => 'Not publicly available.',
            'status' => 'published',
        ]);
        $community->contentItems()->create([
            'module' => 'news',
            'title' => 'Unpublished Community News',
            'slug' => 'unpublished-community-news',
            'body' => 'Draft.',
            'status' => 'draft',
        ]);

        $this->get(route('communities.show', $community))
            ->assertOk()
            ->assertSee('Community About')
            ->assertSee('Kshatriya Local Business')
            ->assertDontSee('Karni Sena Business')
            ->assertDontSee('Rejected Community Business')
            ->assertDontSee('Unpublished Community News');

        $this->get(route('communities.pages.show', [$community, $page->slug]))
            ->assertOk()
            ->assertSee('Updated by a super admin on behalf of this community.');
        $this->get(route('communities.pages.index', $community))
            ->assertOk()
            ->assertSee('Community About');

        $this->get(route('directory', ['module' => 'businesses', 'community' => $community->slug]))
            ->assertOk()
            ->assertSee('Kshatriya Local Business')
            ->assertDontSee('Karni Sena Business');

        $this->getJson('/api/v1/businesses?community='.$community->slug)
            ->assertOk()
            ->assertJsonFragment(['title' => 'Kshatriya Local Business'])
            ->assertJsonMissing(['title' => 'Karni Sena Business'])
            ->assertJsonMissing(['title' => 'Rejected Community Business']);

        $this->getJson('/api/v1/businesses')
            ->assertOk()
            ->assertJsonMissing(['title' => 'Rejected Community Business']);
    }

    public function test_community_admin_can_manage_profile_modules_and_gallery_images(): void
    {
        Storage::fake('public');
        $admin = $this->user('profile-admin@example.test');
        $owner = $this->user('profile-owner@example.test');
        $community = $this->community($owner, 'Kshatriya Mahasabha', 'kshatriya-mahasabha');
        $community->memberships()->create([
            'user_id' => $admin->id,
            'status' => 'active',
            'role' => 'community_admin',
        ]);
        $tenantUrl = route('communities.show', $community);

        $this->actingAs($admin)
            ->get(route('communities.manage', $community))
            ->assertOk()
            ->assertSee(__('site.community.about'))
            ->assertSee(__('site.directory.modules.history'))
            ->assertSee(__('site.directory.modules.leadership'))
            ->assertSee(__('site.directory.modules.organization'))
            ->assertSee(__('site.directory.modules.gallery'));

        $this->actingAs($admin)
            ->get(route('communities.content.create', ['community' => $community, 'module' => 'gallery']))
            ->assertOk()
            ->assertSee('option value="gallery" selected', false)
            ->assertDontSee('<optgroup', false)
            ->assertSee(__('site.directory.modules.history'))
            ->assertSee(__('site.directory.modules.organization'))
            ->assertSee(__('site.directory.modules.events'))
            ->assertDontSee('<option value="businesses"', false)
            ->assertDontSee('<option value="professionals"', false)
            ->assertDontSee('<option value="education"', false)
            ->assertDontSee('<option value="pages"', false)
            ->assertSee('enctype="multipart/form-data"', false);

        $this->actingAs($admin)
            ->post(route('communities.content.store', $community), [
                'module' => 'organization',
                'title' => 'State Committee',
                'body' => 'State-level leadership.',
                'status' => 'published',
            ])
            ->assertRedirect(route('communities.content.index', $community));
        $stateUnit = ContentItem::where('title', 'State Committee')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('communities.content.store', $community), [
                'module' => 'organization',
                'parent_id' => $stateUnit->id,
                'title' => 'Jaipur District Committee',
                'body' => 'District-level leadership.',
                'status' => 'published',
            ])
            ->assertRedirect(route('communities.content.index', $community));

        $this->actingAs($admin)
            ->post(route('communities.content.store', $community), [
                'module' => 'gallery',
                'title' => 'Community Foundation Day',
                'summary' => 'Founding day celebration.',
                'body' => 'Community members gathered to mark the occasion.',
                'status' => 'published',
                'image' => UploadedFile::fake()->image('foundation-day.jpg', 640, 480),
            ])
            ->assertRedirect(route('communities.content.index', $community));

        $galleryItem = ContentItem::where('title', 'Community Foundation Day')->firstOrFail();
        $this->assertSame($community->id, $galleryItem->community_id);
        $this->assertSame('gallery', $galleryItem->module);
        Storage::disk('public')->assertExists($galleryItem->image_path);

        $this->actingAs($admin)
            ->post(route('communities.content.store', $community), [
                'module' => 'history',
                'title' => 'Our founding story',
                'summary' => 'A lasting community legacy.',
                'body' => 'The community began in Jaipur.',
                'status' => 'published',
            ])
            ->assertRedirect(route('communities.content.index', $community));

        $this->actingAs($admin)
            ->post(route('communities.content.store', $community), [
                'module' => 'leadership',
                'title' => 'Community President',
                'summary' => 'Serving the community since 2024.',
                'body' => 'Leads the community council.',
                'location' => 'Jaipur',
                'status' => 'published',
            ])
            ->assertRedirect(route('communities.content.index', $community));

        $this->get($tenantUrl)
            ->assertOk()
            ->assertSee('Community Foundation Day')
            ->assertSee('Our founding story')
            ->assertSee('The community began in Jaipur.')
            ->assertSee('Community President')
            ->assertSee('Leads the community council.')
            ->assertSee(__('site.directory.modules.history'))
            ->assertSee(__('site.directory.modules.organization'))
            ->assertSee(__('site.directory.modules.leadership'))
            ->assertSee(__('site.directory.modules.gallery'))
            ->assertSee(__('site.community.hierarchy_reports_to', ['name' => 'State Committee']))
            ->assertSee('community-hierarchy-list', false)
            ->assertSee('community-leadership-grid', false)
            ->assertSee('community-gallery-image', false);

        $this->get(route('tenant.home', ['tenant' => $community->tenant_slug]))
            ->assertOk()
            ->assertSee('Our founding story')
            ->assertSee('Community President')
            ->assertSee('community-hierarchy-list', false)
            ->assertSee('community-gallery-grid', false);

        $this->get(route('directory.show', ['module' => 'gallery', 'slug' => $galleryItem->slug]))
            ->assertOk()
            ->assertSee('community-article-image', false);

        $storedImagePath = $galleryItem->image_path;
        $this->actingAs($admin)
            ->put(route('communities.content.update', [$community, $galleryItem]), [
                'module' => 'gallery',
                'title' => $galleryItem->title,
                'summary' => $galleryItem->summary,
                'body' => $galleryItem->body,
                'status' => 'published',
                'remove_image' => '1',
            ])
            ->assertRedirect(route('communities.content.index', $community));

        $this->assertNull($galleryItem->fresh()->image_path);
        Storage::disk('public')->assertMissing($storedImagePath);
    }

    public function test_rich_text_content_is_sanitized_before_it_is_rendered(): void
    {
        $owner = $this->user('rich-content-owner@example.test');
        $community = $this->community($owner, 'Rich Content Community', 'rich-content-community');
        $item = $community->contentItems()->create([
            'module' => 'businesses',
            'title' => 'Formatted listing',
            'slug' => 'formatted-listing',
            'body' => '<p onclick="alert(1)">A <strong>formatted</strong> body.</p>'
                .'<script>alert(2)</script>'
                .'<a href="javascript:alert(3)">Unsafe link</a>'
                .'<a href="https://example.test/">Safe link</a>',
            'status' => 'published',
        ]);

        $this->assertStringContainsString('<strong>formatted</strong>', $item->body);
        $this->assertStringContainsString('href="https://example.test/"', $item->body);
        $this->assertStringNotContainsString('onclick', $item->body);
        $this->assertStringNotContainsString('<script', $item->body);
        $this->assertStringNotContainsString('javascript:', $item->body);

        $this->get(route('directory.show', ['module' => 'businesses', 'slug' => $item->slug]))
            ->assertOk()
            ->assertSee('<strong>formatted</strong>', false)
            ->assertSee('Safe link')
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertDontSee('javascript:', false);
    }

    private function community(User $owner, string $name, string $slug): Community
    {
        return Community::create([
            'submitted_by' => $owner->id,
            'name' => $name,
            'slug' => $slug,
            'description' => 'Community content test.',
            'status' => 'approved',
        ]);
    }

    private function user(string $email, bool $isAdmin = false): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => Hash::make('StrongPass1234'),
            'status' => 'active',
            'is_admin' => $isAdmin,
        ]);
    }
}
