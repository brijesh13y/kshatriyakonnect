@php($isHindi = app()->getLocale() === 'hi')
@php($certificateCommunityName = $isHindi && filled($community->name_hi) ? $community->name_hi : $community->name)
@php($certificateMotto = $isHindi && filled($certificateTemplate->motto_hi) ? $certificateTemplate->motto_hi : $certificateTemplate->motto)
@php($certificateTitle = $isHindi && filled($certificateTemplate->title_hi) ? $certificateTemplate->title_hi : $certificateTemplate->title_en)
@php($certificateIssuerName = $isHindi && filled($issuerNameHi) ? $issuerNameHi : $issuerName)
@php($certificateIssuerTitle = $isHindi && filled($issuerTitleHi) ? $issuerTitleHi : $issuerTitle)
@php($certificateRole = $isHindi && filled($roleTitleHi) ? $roleTitleHi : $roleTitle)
@php($certificateFooter = $isHindi && filled($certificateTemplate->footer_text_hi) ? $certificateTemplate->footer_text_hi : $certificateTemplate->footer_text)
<main class="certificate certificate-localized" style="--primary:{{ $certificateTemplate->primary_color }};--secondary:{{ $certificateTemplate->secondary_color }};--accent:{{ $certificateTemplate->accent_color }}"><div class="canvas">
    @if($backgroundDataUri)<img class="background" src="{{ $backgroundDataUri }}" alt="">@endif
    <header class="header">
        <div class="certificate-motto">{{ $certificateMotto }}</div>
        <table class="certificate-brand"><tr><td class="certificate-brand-logo">@if($logoDataUri)<img src="{{ $logoDataUri }}" alt="">@endif</td><td class="certificate-brand-title"><div class="certificate-community-name">{{ $certificateCommunityName }}</div></td></tr></table>
        <div class="certificate-issuer-portrait certificate-header-issuer-image">@if($issuerImageDataUri)<img src="{{ $issuerImageDataUri }}" alt="{{ $certificateIssuerName }}">@else<span class="certificate-issuer-placeholder">✦</span>@endif</div>
        <div class="certificate-issuer-head certificate-header-issuer-details"><strong>{{ $certificateIssuerName }}</strong><span>{{ $certificateIssuerTitle }}</span></div>
    </header>
    <div class="certificate-recipient-panel">
        @if($certificateTemplate->show_recipient_photo && $memberPhotoDataUri)
            <img class="certificate-recipient-image" src="{{ $memberPhotoDataUri }}" alt="{{ $memberName }}">
        @elseif($certificateTemplate->show_recipient_photo)
            <span class="certificate-recipient-placeholder">✦</span>
        @endif
        <span class="certificate-recipient-name">{{ $memberName }}</span>
    </div>
    <div class="certificate-issuer-panel">
        @if($signatureDataUri)<img class="certificate-panel-signature" src="{{ $signatureDataUri }}" alt="{{ $certificateIssuerName }} signature">@endif
        <strong class="certificate-panel-issuer-name">{{ $certificateIssuerName }}</strong>
        <span class="certificate-panel-issuer-title">{{ $certificateIssuerTitle }}</span>
        <span class="certificate-panel-community-name">{{ $certificateCommunityName }}</span>
        @if($issuerMobile)<span class="certificate-panel-issuer-contact">{{ $issuerMobile }}</span>@endif
    </div>
    <table class="meta certificate-meta"><tr><td>{{ $isHindi ? 'प्रमाणपत्र क्रमांक' : 'Certificate No.' }}: <strong>{{ $letterNumber }}</strong></td></tr></table>
    <div class="date-meta">{{ $isHindi ? 'दिनांक' : 'Date' }}: <strong>{{ $issuedAt->format('d M Y') }}</strong></div>
    <div class="title"><div class="title-label">{{ $certificateTitle }}</div></div>
    <section class="content">
        <p class="intro">{{ $isHindi ? 'यह प्रमाणपत्र निम्नलिखित सामुदायिक सदस्य को गर्वपूर्वक प्रदान किया जाता है।' : 'This certificate is proudly presented to the following community member.' }}</p>
        <table class="recipient"><tr>
            <td class="details"><table class="fields">
                <tr><td>{{ $isHindi ? 'सदस्य का नाम' : 'Member Name' }}</td><td class="member-name">{{ $memberName }}</td></tr>
                @if($certificateTemplate->show_address)<tr><td>{{ $isHindi ? 'पता' : 'Address' }}</td><td>{{ $memberAddress }}</td></tr>@endif
                <tr><td>{{ $isHindi ? 'पद / दायित्व' : 'Post / Duty' }}</td><td class="role">{{ $certificateRole }}@if($district) · {{ $district }}@endif</td></tr>
                <tr><td>{{ $isHindi ? 'कार्यकाल' : 'Tenure Period' }}</td><td>{{ $isHindi ? 'समुदाय के नियमों के अनुसार' : 'As per community rules' }}</td></tr>
                @if($certificateTemplate->show_member_id && $memberId)<tr><td>{{ $isHindi ? 'सदस्य आईडी' : 'Member ID' }}</td><td>{{ $memberId }}</td></tr>@endif
                @if($certificateTemplate->show_contact && $memberMobile)<tr><td>{{ $isHindi ? 'संपर्क' : 'Contact' }}</td><td>{{ $memberMobile }}</td></tr>@endif
            </table></td>
            <td class="recipient-photo">@if($certificateTemplate->show_recipient_photo)<div class="photo-frame">@if($memberPhotoDataUri)<img src="{{ $memberPhotoDataUri }}" alt="{{ $memberName }}">@else<span class="photo-placeholder">✦</span>@endif</div>@endif<div class="photo-caption">{{ $memberName }}</div></td>
        </tr></table>
        <div class="certificate-appointment-text">
            @if($isHindi)
                <strong>सम्मानित महोदय/महोदया</strong><br>
                आपको उपरोक्त संगठन का जो दायित्व सौंपा गया है, आपसे अपेक्षा है कि आप दो माह के अन्दर अपनी कार्यकारिणी का गठन करके संगठन को सूचित करेंगें। आप यथा शक्ति से क्षत्रिय समाज के उत्थान, संवर्धन हेतु प्रयासरत रहेंगे/रहेंगी।<br>
                माँ भवानी से प्रार्थना है कि आप इस पद के सम्मान/गरिमा को बनाये रखते हुए संगठन द्वारा दी गई जिम्मेदारी को निष्ठापूर्वक निभायेगें।<br>
                कार्यकाल के दौरान पद का व्यक्तिगत, राजनैतिक उपयोग, अनुशासनहीनता या किसी भी तौर पर संगठन की छवि को धूमिल करने की स्थिति में आपको तत्काल प्रभाव से संगठन के उपरोक्त दायित्व से पद मुक्त कर दिया जायेगा।<br>
                <strong>श्री राष्ट्रीय क्षत्रिय महासभा भारत</strong> आपके सफल, उज्जवल एवं मंगलमय भविष्य की कामना करता है।
            @else
                <strong>Respected Sir/Madam,</strong><br>
                You are expected to constitute your Executive Committee within two months of being entrusted with the above-mentioned organisational responsibility and formally inform the organisation accordingly. You shall make sincere efforts, to the best of your ability, towards the upliftment, development, and welfare of the Kshatriya community.<br>
                We pray to Maa Bhawani that you uphold the honour and dignity of the position entrusted to you and discharge the responsibilities assigned by the organisation with utmost sincerity, dedication, and integrity.<br>
                During your tenure, if you are found misusing your position for personal or political purposes, engaging in any act of indiscipline, or indulging in any activity that tarnishes the image or reputation of the organisation, you shall be relieved of the above-mentioned organisational responsibility with immediate effect.<br>
                <strong>Shri Rashtriya Kshatriya Mahasabha Bharat</strong> wishes you great success and a bright, prosperous, and auspicious future.
            @endif
        </div>
    </section>
    <table class="footer"><tr>
        <td class="seal certificate-qr">@if($certificateTemplate->show_qr)<div class="footer-qr certificate-qr-block"><img class="certificate-qr-image" src="{{ $qrDataUri }}" alt="{{ $isHindi ? 'सत्यापन क्यूआर कोड' : 'Verification QR' }}"><span class="certificate-qr-caption">{{ $isHindi ? 'प्रमाणपत्र सत्यापित करने के लिए स्कैन करें।' : 'Scan to verify this certificate.' }}</span></div>@endif</td>
    </tr></table>
    <div class="bottom">{{ $certificateFooter }}</div>
</div></main>
