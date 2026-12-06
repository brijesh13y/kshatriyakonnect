<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityCertificateTemplate extends Model
{
    protected $fillable = [
        'community_id', 'version', 'name', 'background_path', 'logo_path', 'issuer_image_path', 'signature_path', 'title_en', 'title_hi',
        'motto', 'subtitle', 'footer_text', 'issuer_name', 'issuer_title', 'issuer_contacts',
        'primary_color', 'secondary_color', 'accent_color', 'show_recipient_photo',
        'show_father_name', 'show_member_id', 'show_contact', 'show_address', 'show_qr', 'show_acceptance',
    ];

    protected function casts(): array
    {
        return [
            'issuer_contacts' => 'array',
            'show_recipient_photo' => 'boolean',
            'show_father_name' => 'boolean',
            'show_member_id' => 'boolean',
            'show_contact' => 'boolean',
            'show_address' => 'boolean',
            'show_qr' => 'boolean',
            'show_acceptance' => 'boolean',
        ];
    }

    public static function defaults(): array
    {
        return [
            'version' => 1,
            'name' => 'Maroon Gold Appointment Certificate',
            'title_en' => 'Community Role Appointment Certificate',
            'title_hi' => 'मनोनयन प्रमाण पत्र',
            'motto' => 'Jai Maa Bhawani · Jai Maharana Pratap · Jai Rajputana',
            'subtitle' => 'An organisation dedicated to the protection and welfare of the Kshatriya community',
            'footer_text' => 'This digitally issued certificate is linked to the community record and can be verified using the certificate number or QR code.',
            'primary_color' => '#641b19',
            'secondary_color' => '#8e211b',
            'accent_color' => '#d9a338',
            'show_recipient_photo' => true,
            'show_father_name' => true,
            'show_member_id' => true,
            'show_contact' => true,
            'show_address' => true,
            'show_qr' => true,
            'show_acceptance' => true,
            'issuer_contacts' => [],
        ];
    }

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }
}
