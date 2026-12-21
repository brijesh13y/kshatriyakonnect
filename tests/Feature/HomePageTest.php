<?php
namespace Tests\Feature;

use App\Http\Controllers\GrievanceController;
use App\Services\SiteMailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;
class HomePageTest extends TestCase {
 use RefreshDatabase;

 public function test_homepage_loads(): void {
  $response = $this->get('/');

  $response
   ->assertOk()
   ->assertSee('Rooted in tradition.')
   ->assertSee('data-slider', false)
   ->assertSee('class="heritage-welcome-gallery"', false)
   ->assertSee('images/heritage/maharana-pratap.jpg')
   ->assertSee('alt="Chhatrapati Shivaji Maharaj"', false)
   ->assertSee('images/heritage/prithviraj-chauhan.jpg')
   ->assertSeeInOrder(['class="heritage-slider"', 'class="heritage-welcome"', 'class="heritage-glance"', 'class="heritage-quicklinks"'], false)
   ->assertSee('id="heritage-glance-heading"', false)
   ->assertSee('class="heritage-glance-card"', false)
   ->assertSee('contact-form', false)
   ->assertSee('Everything you need to', false)
   ->assertSee('Opportunities that', false)
   ->assertSee('Good conversations start when we come together.')
   ->assertSee('How can we help?')
   ->assertSee('Matrimony')
   ->assertSee('Government schemes');

  $this->assertSame(9, substr_count($response->getContent(), '<svg viewBox="0 0 48 48"'));
 }

 public function test_public_pages_load(): void {
  foreach (['/about','/services','/matrimony','/contact','/login','/register','/directory/events'] as $path) {
   $this->get($path)->assertOk();
  }
 }

 public function test_homepage_contact_form_saves_a_helpdesk_message(): void {
  $mailer = Mockery::mock(SiteMailer::class);
  $mailer->shouldReceive('adminAddress')->twice()->andReturn('kshatriyakonnect@gmail.com');
  $mailer->shouldReceive('send')->once()->withArgs(function (...$args): bool {
   return $args[0] === 'kshatriyakonnect@gmail.com'
    && $args[1] === 'New contact enquiry: Community enquiry'
    && str_contains($args[2], 'Please share more information about upcoming activities.')
    && $args[3] === 'visitor@example.test';
  });
  $mailer->shouldReceive('send')->once()->with(
   'visitor@example.test',
   'We received your message',
   Mockery::type('string')
  );
  $this->app->instance(SiteMailer::class, $mailer);

  $data = [
   'name' => 'Community Visitor',
   'email' => 'visitor@example.test',
   'subject' => 'Community enquiry',
   'message' => 'Please share more information about upcoming activities.',
  ];
  $response = app(GrievanceController::class)->store(
   Request::create('/grievance', 'POST', $data),
   $mailer
  );
  $this->assertSame(302, $response->getStatusCode());

  $this->assertDatabaseHas('grievances', [
   'email' => 'visitor@example.test',
   'subject' => 'Community enquiry',
  ]);
 }

 public function test_footer_shows_social_icons_without_inventing_profile_links(): void {
  $this->get('/')
   ->assertOk()
   ->assertSee('aria-label="Back to top"', false)
   ->assertSee('aria-label="Facebook profile coming soon"', false)
   ->assertSee('aria-label="Instagram profile coming soon"', false)
   ->assertSee('Our social profiles are coming soon.');
 }

 public function test_configured_social_profile_links_open_safely(): void {
  config(['site.social.facebook' => 'https://www.facebook.com/kshatriyaconnect']);

  $this->get('/')
   ->assertOk()
   ->assertSee('href="https://www.facebook.com/kshatriyaconnect"', false)
   ->assertSee('rel="noopener noreferrer"', false);
 }

 public function test_public_storage_images_are_served_when_the_symlink_is_missing(): void {
  Storage::fake('public');
  Storage::disk('public')->put('community-certificate-templates/issuer.png', 'image-content');

  $this->get('/storage/community-certificate-templates/issuer.png')
   ->assertOk()
   ->assertStreamedContent('image-content')
   ->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; sandbox");
 }
}
