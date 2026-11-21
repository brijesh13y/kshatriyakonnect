<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder; use App\Models\User; use App\Models\ContentItem;
class DatabaseSeeder extends Seeder {
 public function run():void {
  $this->call(LocationMasterSeeder::class);
  $this->call(RajvanshClanSeeder::class);
  $admin=User::firstOrCreate(['email'=>'admin@kshatriyaconnect.local'],['name'=>'Platform Administrator','password'=>'ChangeMe#2026','is_admin'=>true,'status'=>'active']);
  $samples=[
   ['businesses','Community Business Network','Discover community-owned businesses and services.','Connect with local enterprises, suppliers and service providers.','featured'],
   ['professionals','Lawyer & CA Directory','Find independent professional service providers.','Browse approved listings and submit a consultation enquiry.','featured'],
   ['jobs','Career Opportunities','Explore job openings and internships.','Employers can share opportunities for community members.',''],
   ['scholarships','Scholarships & Education','Education support and scholarship updates.','Review eligibility, deadlines and official application information.',''],
   ['schemes','Government Schemes','Central and state scheme information.','Every published scheme should include an official source and last-reviewed date.',''],
   ['events','Community Meet-up','Community meetings, programmes and conferences.','Event details, venue and registration information will appear here.','featured'],
   ['news','Welcome to Kshatriya Connect','One community. Multiple opportunities.','A shared digital platform for education, enterprise, careers and community development.','']
  ];
  foreach($samples as $s){ContentItem::firstOrCreate(['slug'=>\Illuminate\Support\Str::slug($s[1])],['module'=>$s[0],'title'=>$s[1],'summary'=>$s[2],'body'=>$s[3],'status'=>'published','featured'=>$s[4]==='featured','published_at'=>now(),'created_by'=>$admin->id]);}
 }
}
