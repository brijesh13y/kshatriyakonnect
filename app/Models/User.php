<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
class User extends Authenticatable {
    use HasFactory, Notifiable;
    protected $fillable = ['name','email','mobile','password','is_admin','status'];
    protected $hidden = ['password','remember_token'];
    protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed','is_admin'=>'boolean']; }
    public function profile(): HasOne { return $this->hasOne(MemberProfile::class); }
    public function communityMemberships(): HasMany { return $this->hasMany(CommunityMembership::class); }
    public function submittedCommunities(): HasMany { return $this->hasMany(Community::class, 'submitted_by'); }
}
