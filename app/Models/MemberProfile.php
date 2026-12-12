<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class MemberProfile extends Model {
    protected $fillable = ['user_id','member_id','full_name','rajvansh_clan_id','father_name','mother_name','spouse_name','date_of_birth','gender','alternate_mobile','occupation','education','profile_photo_path','government_id_type','government_id_path','referred_by','referred_by_user_id','residential_address','permanent_address','village_locality','city','district','state','country','country_id','state_id','district_id','pin_code','business_name','business_category','designation','organisation_name','industry','work_experience','professional_skills','website','linkedin','membership_type','declaration_accepted','privacy_consent','registration_place','bio','directory_visible','phone_visible'];
    protected function casts(): array { return ['date_of_birth'=>'date','professional_skills'=>'array','declaration_accepted'=>'boolean','privacy_consent'=>'boolean','directory_visible'=>'boolean','phone_visible'=>'boolean']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function referredByUser(): BelongsTo { return $this->belongsTo(User::class, 'referred_by_user_id'); }
    public function rajvanshClan(): BelongsTo { return $this->belongsTo(RajvanshClan::class); }
    public function countryRecord(): BelongsTo { return $this->belongsTo(Country::class, 'country_id'); }
    public function stateRecord(): BelongsTo { return $this->belongsTo(State::class, 'state_id'); }
    public function districtRecord(): BelongsTo { return $this->belongsTo(District::class, 'district_id'); }
}
