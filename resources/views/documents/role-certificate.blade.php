<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="certificate-locale-{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    @php($certificateScaleY = $certificateHeight / 835)
    <style>
        @font-face{font-family:'Nirmala Certificate';src:url("{{ $certificateFontDataUri }}") format('truetype');font-weight:400;font-style:normal}
        @page{margin:0}
        *{box-sizing:border-box}
        html,body{margin:0;padding:0;background:#fff;font-family:'Nirmala Certificate',Nirmala,DejaVu Sans,sans-serif;color:#382821}
        .certificate{width:100%;max-width:768px;margin:0 auto;padding:0;background:var(--accent,#d09a32)}
        .canvas{position:relative;width:100%;height:835px;overflow:hidden;border:6px solid var(--primary,#641b19);background:#fff8e7}
        .background{position:absolute;z-index:0;inset:0;display:block;width:100%;height:100%;object-fit:fill;opacity:1}
        .header,.meta,.date-meta,.title,.content,.footer,.bottom{position:absolute;z-index:2}
        .header{top:12px;left:18px;width:calc(100% - 36px);height:155px;color:#fff8dc;text-align:left}
        .certificate-community-contact{display:none}.certificate-community-name{display:block;max-width:250px;color:#FFF8E7;font-size:16px;font-weight:bold;line-height:1.08;text-align:center;text-shadow:0 1px 2px #4d1110}
        .certificate-motto{position:absolute;top:8px;left:179px;width:100%;font-size:9px;font-weight:bold;letter-spacing:.25px;white-space:nowrap}.certificate-promise{position:absolute;top:13px;left:0;width:100%;color:#ffe09a;font-size:8px;font-weight:bold;white-space:nowrap;display:none}
        .certificate-brand{position:absolute;top:27px;left:19px;width:calc(100% - 38px);border-collapse:collapse}.certificate-brand td{vertical-align:middle}.certificate-brand-logo{width:145px;padding-left:8px;visibility:visible;text-align:left}.certificate-brand-logo img{display:block;width:100px;height:100px;border:3px solid #e7b952;border-radius:50%;background:#fff;object-fit:cover}.certificate-brand-name{max-width:285px;color:#ffd46b;font-size:13px;font-weight:bold;line-height:1.08;text-align:left;text-shadow:0 1px 2px #4d1110}.certificate-brand-subtitle{margin-top:4px;color:#fff6dc;font-size:7px;text-align:left;text-shadow:0 1px 2px #4d1110}.certificate-issuer-head{position:absolute;top:87px;right:10px;width:150px;padding:0;text-align:center}.certificate-issuer-head strong{display:block;color:#641b19;font-size:8px;line-height:1.15;text-shadow:0 1px 2px #4d1110}.certificate-issuer-head span{display:block;color:#641b19;font-size:8px;line-height:1.2;text-shadow:0 1px 2px #4d1110}.certificate-issuer-portrait{position:absolute;top:8px;right:66px;width:84px;height:84px;padding:0;border-radius:10px;overflow:hidden;text-align:center}.certificate-issuer-portrait img{width:100%;height:100%;border-radius:8px;object-fit:cover;object-position:center center}.certificate-issuer-portrait .certificate-issuer-placeholder{display:grid;width:100%;height:100%;place-items:center;color:#8a5a28;font-size:22px}
        .meta{top:165px;left:44px;width:240px;border:0;background:transparent;border-collapse:collapse}.meta td{padding:14px 7px;color:#4d372b;font-size:8px;line-height:1.1;white-space:nowrap}.meta td:last-child{display:none}.date-meta{top:182px;right:60px;padding:2px 5px;color:#4d372b;font-size:10px;line-height:1.1;white-space:nowrap;text-align:center}
        .title{top:184px;left:calc((100% - 180px - 130px)/2);width:350px;height:56px;padding:0;border:0;border-radius:0;background:transparent;box-shadow:none;text-align:center}.title img{display:none}.title-hi{display:none}.title-label{margin-top:22px;color:#fff6d8;font-size:15px;font-weight:bold;line-height:1.15;letter-spacing:.35px;text-shadow:0 1px 1px #4d1415}
        .content{top:274px;left:40px;width:calc(100% - 60px);height:304px;overflow:hidden}.intro{width:calc(100% - 180px);margin:0 0 7px;color:#76231d;font-size:9px;font-weight:bold;text-align:center;white-space:nowrap}.recipient{width:100%;height:255px;border-collapse:collapse}.details{width:calc(100% - 180px);padding-right:18px;vertical-align:top}.fields{width:100%;border-collapse:collapse}.fields td{padding:3px 5px;border-bottom:1px dotted #735743;vertical-align:middle;font-size:9px;line-height:1.18;text-align:left}.fields td:first-child{width:118px;color:#422d25;font-weight:bold;white-space:nowrap}.fields td:last-child{color:#352923}.member-name{color:#9a211b!important;font-size:12px!important;font-weight:bold}.role{color:#76231d!important;font-weight:bold}.description{margin:7px 0 0;color:#3d3029;font-size:8.2px;line-height:1.28;text-align:left}.description strong{color:#8e221b}
        .recipient-photo{position:relative;top:0;width:180px;padding-left:12px;vertical-align:top}.photo-frame{width:144px;height:156px;margin:0 auto;padding:8px;overflow:hidden;border:2px solid #c9953d;border-radius:11px;background:rgba(255,255,255,.35)}.photo-frame img{display:block;width:100%;height:100%;border:0;border-radius:7px;object-fit:cover;object-position:center}.photo-placeholder{display:grid;width:100%;height:100%;place-items:center;border-radius:7px;background:transparent;color:#8a5a28;font-size:27px;font-weight:bold}.photo-caption{width:121px;margin:0 10px 10px 23px;padding:3px;border:1px solid #c58b2c;border-radius:8px;background:#8d221c;color:#fff5d6;font-size:8px;text-align:center}.issuer-card{display:none}
        .wish{position:absolute;left:0;bottom:0;width:calc(100% - 180px);padding:3px 4px;border:1px solid #d1962f;border-radius:11px;color:#a1261d;font-size:7px;line-height:1.15;font-weight:bold;text-align:center}
        .footer{left:22px;top:578px;width:calc(100% - 60px);height:190px;border-collapse:collapse}.footer td{vertical-align:top}.approval{width:42%;height:112px;padding:10px 20px;border:0;background:transparent;color:#49352b;font-size:7px;line-height:1.3;text-align:left}.approval-title{display:block;margin:0 0 5px;color:#8f241c;font-size:9px;font-weight:bold;line-height:1.1;text-align:center}.approval-copy{margin:0 0 7px;text-align:left}.approval-row{display:flex;align-items:baseline;gap:5px;margin-top:3px;white-space:nowrap}.approval-label{width:34px;font-weight:bold}.approval-rule{display:inline-block;width:125px;height:10px;border-bottom:1px solid #6d5145}.seal{width:18%;padding-top:3px;color:#8f211b;font-size:7px;font-weight:bold;text-align:center}.seal-mark{display:none}.footer-qr img{display:block;width:70px;height:70px;margin:0 auto;border:1px solid #c9953d;padding:3px;background:#fff}.footer-qr span{display:block;width:100px;margin:4px auto 0;color:#634b3e;font-size:6px;line-height:1.15;text-align:center}.signature{width:40%;padding-top:5px;text-align:center}.signature-line{display:inline-block;min-width:150px;padding-top:0;border-top:0}.signature-image{display:block;width:120px;height:30px;margin:0 auto 2px;object-fit:contain}.signature-name{display:block;padding-top:3px;border-top:1px solid #765244;color:#8f211b;font-size:11px;font-weight:bold}.signature-title{display:block;color:#44342d;font-size:7px;line-height:1.25}.bottom{position:absolute;left:30px;bottom:5px;width:calc(100% - 60px);padding-top:3px;border-top:1px solid #d3a259;color:#694b39;font-size:6px;text-align:center}
        @media(max-width:600px){.canvas{height:auto;aspect-ratio:768/835}.header{top:1.5%;left:2.5%;width:95%;height:18.5%}.motto{font-size:1.15vw}.promise{font-size:1.15vw}.certificate-brand{top:5%;left:2.5%;width:95%}.certificate-brand-logo{width:11%}.certificate-brand-logo img{width:8vw;height:8vw}.certificate-brand-name{font-size:2.6vw}.certificate-brand-subtitle,.certificate-issuer-head span{font-size:1vw}.certificate-issuer-head{width:23%}.certificate-issuer-head strong{font-size:1.55vw}.meta{top:19.7%;left:4%;width:92%}.meta td{font-size:1.05vw}.title{top:22%;left:calc((100% - 23.5% - 45.5%)/2);width:45.5%;height:6.8%;padding:1%}.title img{width:28vw}.title-hi{font-size:2.4vw}.title-label{font-size:1vw}.content{top:32.8%;left:4%;width:92%;height:36.5%}.intro{font-size:1.05vw}.fields td{font-size:1vw;padding:.45%}.fields td:first-child{width:13%}.member-name{font-size:1.35vw!important}.description{font-size:1vw}.recipient-photo{top:-11%;width:23.5%;padding-left:1.5%}.photo-frame{height:20vw}.photo-caption{font-size:.9vw}.issuer-card{height:20vw;margin-top:3.8vw;padding:1vw}.issuer-card img{width:14vw;height:14vw}.issuer-card .issuer-placeholder{width:14vw;height:14vw}.issuer-card strong{font-size:1.15vw}.issuer-card small{font-size:.9vw}.wish{width:76.5%;font-size:1vw}.footer{left:4%;top:70.7%;width:92%;height:23%}.approval{height:13vw;font-size:.9vw}.approval strong{font-size:1.2vw}.seal{padding-top:4vw}.seal-mark{width:7.5vw;height:7.5vw;font-size:1.1vw}.signature-name{font-size:1.5vw}.signature-title,.qr-note{font-size:.8vw}.qr img{width:5vw;height:5vw}.bottom{left:4%;bottom:.6%;width:92%;font-size:.75vw}}
        .certificate-issuer-head{position:absolute;top:110px;right:30px;width:150px;padding:0;text-align:center}
        .title-hi{display:block!important;font-size:11px!important;line-height:1.15;margin-top:4px}.certificate-motto-hi{display:block;font-size:8px;margin-top:2px}.certificate-issuer-head .hi{font-size:7px}.bilingual-label small,.bilingual-text small{display:block;font-size:7px;line-height:1.1}.description-hi{font-size:7.5px}.description{display:none!important}.certificate-appointment-text{position:absolute;z-index:3;left:0;top:236px;width:100%;height:155px;overflow:hidden;padding-right:0;color:#3d3029;font-size:12px;line-height:1.2;text-align:left;overflow-wrap:anywhere}.certificate-appointment-text strong{color:#76231d}.certificate-appointment-text .hi{position:static;top:auto;right:auto;width:100%;display:block;margin:0;font-size:12px;line-height:1.2;text-align:left;overflow-wrap:anywhere}.certificate-locale-en .certificate-appointment-text .hi{display:none!important}.wish,.approval,.certificate-issuer-head{display:none!important}.content{left:40px;width:calc(100% - 280px);height:390px}.content .recipient{display:block;width:100%;height:255px}.content .details{display:block;width:100%;padding-right:0}.content .fields td{padding:4px 5px;font-size:9.5px;line-height:1.22}.content .member-name{font-size:13px!important}.content .intro{font-size:10px}.content .recipient-photo{position:absolute;left:calc(100% + 20px);top:-38px;width:180px;height:190px;padding:0}.content .recipient-photo .photo-frame{height:156px;padding:8px 18px}.footer{left:40px;width:calc(100% - 280px)}.footer .signature{position:absolute;left:calc(100% + 20px);top:-178px;width:180px;height:150px;padding-top:5px}.footer .seal{position:absolute;left:calc(100% + 20px);top:-5px;width:180px;height:90px;padding-top:3px}.footer .seal .footer-qr img{width:70px;height:70px}.footer .seal .footer-qr span{width:140px}
        .certificate-legacy{display:none!important}
        .title-label{margin-top:-13px;color:#fff6d8;font-size:15px;font-weight:bold;line-height:1.15;letter-spacing:.35px;text-shadow:0 1px 1px #4d1415}
        .date-meta{top:182px;right:60px;padding:2px 5px;color:#4d372b;font-size:10px;line-height:1.1;white-space:nowrap;text-align:center}
        .certificate-meta td:last-child{display:table-cell}
        .footer .certificate-qr{position:absolute;left:calc(100% + 42px);top:-13px;width:180px;height:165px;padding:0}
        .footer .certificate-signature{position:absolute;left:calc(100% + 61px);top:-55px;width:180px;height:150px;padding:0;text-align:center}
        .certificate-qr-block{position:relative;width:180px;height:165px;text-align:left}
        .certificate-qr-block .certificate-qr-image{position:absolute;left:55px;top:82px;display:block;width:70px;height:70px;margin:0;border:1px solid #c9953d;padding:3px;background:#fff}
        .certificate-qr-block .certificate-qr-caption{position:absolute;left:41px;top:156px;width:136px;margin:0;color:#634b3e;font-size:8px;line-height:1.15;text-align:left}
        .certificate-signature-block{display:block;width:180px;min-width:0;margin:0 auto;padding:0;text-align:center!important}
        .certificate-signature-block .certificate-signature-image{display:block;width:120px;height:30px;margin:0 auto 2px;object-fit:contain}
        .certificate-signature-block .certificate-signature-name{display:block;width:160px;margin:0 auto;padding:3px 8px 2px;border-top:1px solid #765244;color:#8f211b;font-size:11px;font-weight:bold;text-align:center}
        .certificate-signature-block .certificate-signature-title{display:block;width:160px;margin:0 auto;padding:2px 8px;color:#44342d;font-size:7px;line-height:1.25;text-align:center}
        .certificate-localized .certificate-issuer-portrait{top:{{ 13 * $certificateScaleY }}px;right:54px;width:92px;height:92px}
        .certificate-localized .certificate-issuer-head{display:block!important;top:{{ 88 * $certificateScaleY }}px;right:8px;width:185px;height:{{ 41 * $certificateScaleY }}px;padding:4px 8px;overflow:hidden;text-align:center}
        .certificate-localized .certificate-issuer-head strong{display:block;color:#641b19;font-size:9px;line-height:1.15;overflow-wrap:anywhere}
        .certificate-localized .certificate-issuer-head span{display:block;color:#641b19;font-size:7px;line-height:1.15;overflow-wrap:anywhere}
        .certificate-localized .certificate-recipient-panel{position:absolute;z-index:2;top:316.958084px;right:40px;width:126px;height:161.808383px;overflow:hidden;border-radius:10px;text-align:center}
        .certificate-localized .certificate-recipient-image{display:block;width:100%;height:138px;object-fit:cover;object-position:center center}
        .certificate-localized .certificate-recipient-placeholder{display:grid;width:100%;height:100%;place-items:center;color:#8a5a28;font-size:24px}
        .certificate-localized .certificate-recipient-name{position:absolute;right:0;bottom:0;left:0;display:block;overflow:hidden;padding:3px 2px;background:rgba(255,248,231,.92);color:#641b19;font-size:8px;font-weight:bold;line-height:1.1;text-overflow:ellipsis;white-space:nowrap}
        .certificate-localized .certificate-issuer-panel{position:absolute;z-index:2;top:{{ 428 * $certificateScaleY }}px;right:26px;width:156px;height:{{ 193 * $certificateScaleY }}px;overflow:hidden;color:#641b19;text-align:center}
        .certificate-localized .certificate-panel-signature{position:absolute;top:61.550898px;left:50%;display:block;width:132px;height:72px;transform:translateX(-50%);object-fit:contain}
        .certificate-localized .certificate-panel-issuer-name{position:absolute;top:{{ 119 * $certificateScaleY }}px;right:4px;left:4px;display:block;font-size:9px;line-height:1.15;overflow-wrap:anywhere}
        .certificate-localized .certificate-panel-issuer-title{position:absolute;top:{{ 137 * $certificateScaleY }}px;right:4px;left:4px;display:block;font-size:7px;line-height:1.15;overflow-wrap:anywhere}
        .certificate-localized .certificate-panel-community-name{position:absolute;top:{{ 151 * $certificateScaleY }}px;right:4px;left:4px;display:block;font-size:6px;line-height:1.15;overflow-wrap:anywhere}
        .certificate-localized .certificate-panel-issuer-contact{position:absolute;top:{{ 164 * $certificateScaleY }}px;right:4px;left:4px;display:block;font-size:6px;line-height:1.15;overflow-wrap:anywhere}
        .certificate-localized .content .recipient-photo{display:none!important}
        .canvas{height:{{ $certificateHeight }}px}
        .header{top:{{ 12 * $certificateScaleY }}px;height:{{ 155 * $certificateScaleY }}px}
        .certificate-brand{top:{{ 27 * $certificateScaleY }}px}
        .certificate-motto{top:{{ 8 * $certificateScaleY }}px}
        .meta{top:{{ 165 * $certificateScaleY }}px}
        .meta td{padding-top:{{ 14 * $certificateScaleY }}px;padding-bottom:{{ 14 * $certificateScaleY }}px}
        .date-meta{top:{{ 182 * $certificateScaleY }}px}
        .title{top:199.08982px}
        .title-label{margin-top:{{ 22 * $certificateScaleY }}px}
        .content{top:{{ 274 * $certificateScaleY }}px;height:{{ 390 * $certificateScaleY }}px}
        .certificate-appointment-text{top:205.658683px;height:201.40718562874px}
        .intro{margin-bottom:{{ 7 * $certificateScaleY }}px}
        .recipient{height:{{ 255 * $certificateScaleY }}px}
        .content .fields td{padding-top:{{ 4 * $certificateScaleY }}px;padding-bottom:{{ 4 * $certificateScaleY }}px}
        .photo-frame{height:{{ 156 * $certificateScaleY }}px;padding-top:{{ 8 * $certificateScaleY }}px;padding-bottom:{{ 8 * $certificateScaleY }}px}
        .photo-caption{margin-bottom:{{ 10 * $certificateScaleY }}px;padding-top:{{ 3 * $certificateScaleY }}px;padding-bottom:{{ 3 * $certificateScaleY }}px}
        .footer{top:{{ 578 * $certificateScaleY }}px;height:{{ 190 * $certificateScaleY }}px}
        .bottom{bottom:{{ 5 * $certificateScaleY }}px}
        .footer .certificate-qr{top:{{ -13 * $certificateScaleY }}px}
        .certificate-qr-block{height:{{ 165 * $certificateScaleY }}px}
        .certificate-qr-block .certificate-qr-image{top:{{ 82 * $certificateScaleY }}px}
        .certificate-qr-block .certificate-qr-caption{top:182.706587px}
        .footer .certificate-signature{top:{{ -55 * $certificateScaleY }}px;height:{{ 150 * $certificateScaleY }}px}
        .certificate-signature-block .certificate-signature-image{margin-bottom:{{ 2 * $certificateScaleY }}px}
        .certificate-signature-block .certificate-signature-name{padding-top:{{ 3 * $certificateScaleY }}px;padding-bottom:{{ 2 * $certificateScaleY }}px}
        .certificate-signature-block .certificate-signature-title{padding-top:{{ 2 * $certificateScaleY }}px}
        @media(max-width:600px){
            .canvas{height:auto;aspect-ratio:768/{{ $certificateHeight }}}
            .header{top:1.44%;height:18.56%}
            .certificate-brand{top:3.23%}
            .certificate-motto{top:.96%}
            .meta{top:19.76%}
            .meta td{padding-top:{{ 14 * $certificateScaleY / 7.68 }}vw;padding-bottom:{{ 14 * $certificateScaleY / 7.68 }}vw}
            .date-meta{top:21.8%}
            .title{top:25.923vw}
            .title-label{margin-top:{{ 22 * $certificateScaleY / 7.68 }}vw}
            .content{top:32.81%;left:4%;width:92%;height:46.71%}
            .certificate-appointment-text{top:24.63%;height:24.12%;font-size:1.56vw}
            .intro{margin-bottom:{{ 7 * $certificateScaleY / 7.68 }}vw}
            .content .recipient{height:{{ 255 * $certificateScaleY / 7.68 }}vw}
            .content .fields td{padding-top:{{ 4 * $certificateScaleY / 7.68 }}vw;padding-bottom:{{ 4 * $certificateScaleY / 7.68 }}vw;font-size:1vw}
            .content .recipient-photo .photo-frame{height:{{ 156 * $certificateScaleY / 7.68 }}vw;padding:{{ 8 * $certificateScaleY / 7.68 }}vw}
            .footer{left:4%;top:69.22%;width:92%;height:22.75%}
            .bottom{bottom:.6%}
            .footer .certificate-qr{left:calc(100% + 5.47vw);top:-6.84%;width:23.44vw;height:21.48vw}
            .certificate-qr-block{width:23.44vw;height:{{ 165 * $certificateScaleY / 7.68 }}vw}
            .footer .certificate-qr .certificate-qr-image{left:7.16vw;top:{{ 82 * $certificateScaleY / 7.68 }}vw;width:9.11vw;height:9.11vw}
            .footer .certificate-qr .certificate-qr-caption{left:5.34vw;top:23.79vw;width:17.7vw;font-size:1.04vw}
            .footer .certificate-signature{left:calc(100% + 7.94vw);top:-28.95%;width:23.44vw;height:{{ 150 * $certificateScaleY / 7.68 }}vw}
            .certificate-signature-block{width:23.44vw}
            .certificate-signature-block .certificate-signature-image{width:15.63vw;height:3.91vw}
            .certificate-signature-block .certificate-signature-name{width:20.83vw;font-size:1.43vw}
            .certificate-signature-block .certificate-signature-title{width:20.83vw;font-size:.91vw}
            .certificate-localized .certificate-issuer-portrait{top:{{ 13 * $certificateScaleY / 7.68 }}vw;right:7.03%;width:12vw;height:12vw}
            .certificate-localized .certificate-issuer-head{top:{{ 88 * $certificateScaleY / 7.68 }}vw;right:1.04%;width:24.09vw;height:{{ 41 * $certificateScaleY / 7.68 }}vw;padding:.52vw 1.04vw}
            .certificate-localized .certificate-issuer-head strong{font-size:1.17vw}
            .certificate-localized .certificate-issuer-head span{font-size:.91vw}
            .certificate-localized .certificate-recipient-panel{top:41.270585vw;right:5.208333vw;width:16.40625vw;height:21.0688vw}
            .certificate-localized .certificate-recipient-image{width:24.479167vw;height:17.96875vw}
            .certificate-localized .certificate-recipient-name{font-size:1.04vw}
            .certificate-localized .certificate-issuer-panel{top:{{ 428 * $certificateScaleY / 7.68 }}vw;right:3.39%;width:20.31vw;height:{{ 193 * $certificateScaleY / 7.68 }}vw}
            .certificate-localized .certificate-panel-signature{top:8.014vw;width:17.1875vw;height:9.375vw}
            .certificate-localized .certificate-panel-issuer-name{top:{{ 119 * $certificateScaleY / 7.68 }}vw;font-size:1.17vw}
            .certificate-localized .certificate-panel-issuer-title{top:{{ 137 * $certificateScaleY / 7.68 }}vw;font-size:.91vw}
            .certificate-localized .certificate-panel-community-name{top:{{ 151 * $certificateScaleY / 7.68 }}vw;font-size:.78vw}
            .certificate-localized .certificate-panel-issuer-contact{top:{{ 164 * $certificateScaleY / 7.68 }}vw;font-size:.78vw}
        }
        .certificate-brand{height:100px}
        .certificate-brand-logo{height:100px;padding:0;vertical-align:middle;text-align:center}
        .certificate-brand-logo img{margin:0 auto}
        .certificate-brand-title{height:100px;padding:0 180px 0 0;vertical-align:middle;text-align:center}
        .certificate-community-name{max-width:290px;margin:0 auto}
        @media(max-width:600px){
            .certificate-brand-title{padding:0 23vw 0 0}
            .certificate-community-name{max-width:43vw;font-size:2.6vw}
        }
        .certificate-brand{top:31px!important;left:6px;width:calc(100% - 38px);border-collapse:collapse}
        /* Dompdf requires table rows to remain inside table layout boxes. */
        .certificate-localized .content .recipient{display:table!important}
        .certificate-localized .content .details{display:table-cell!important}
        /* Stable Dompdf coordinates: calc() positioning differs from the browser preview. */
        .certificate-localized .intro{width:100%;box-sizing:border-box;margin:0 0 7px;padding:0 0 0 8px;color:#76231d;font-size:11px;font-weight:bold;text-align:left;white-space:normal}
        .certificate-localized .certificate-meta{display:block!important;position:absolute;top:226px;left:26px;width:210px;height:30px;z-index:10;box-sizing:border-box;padding:8px 12px;border-radius:18px;color:#5a3026;font-size:6px;line-height:1.1;white-space:nowrap;font-weight:bold}
        .certificate-localized .certificate-meta strong{font-weight:bold}
        .certificate-localized .content{overflow:visible!important}
        .certificate-localized .certificate-recipient-image{width:100%!important;height:138px!important;object-fit:cover!important;object-position:center center!important}
        .certificate-localized .certificate-appointment-text{top:236px;height:300px;overflow:visible;margin-top:0;padding:0 4px;font-size:11px;line-height:1.2}
        .certificate-qr-floating{position:absolute;z-index:10;right:50px;bottom:110px;width:112px;text-align:center}
        .certificate-qr-floating img{display:block;width:78px;height:78px;margin:0 auto;border:1px solid #c9953d;padding:3px;background:#fff}
        .certificate-qr-floating span{display:block;margin-top:4px;color:#634b3e;font-size:8px;line-height:1.15;text-align:center;font-weight:bold}
    </style>
</head>
<body>
@include('documents.localized-role-certificate')
<main class="certificate certificate-legacy" style="--primary:{{ $certificateTemplate->primary_color }};--secondary:{{ $certificateTemplate->secondary_color }};--accent:{{ $certificateTemplate->accent_color }}"><div class="canvas">
    @if($backgroundDataUri)<img class="background" src="{{ $backgroundDataUri }}" alt="">@endif
    <header class="header">
        <div class="certificate-motto">{{ $certificateTemplate->motto }}<span class="certificate-motto-hi">{{ $certificateTemplate->motto_hi }}</span></div><div class="certificate-promise">{{ $certificateTemplate->subtitle }}<br>{{ $certificateTemplate->subtitle_hi }}</div>
        <table class="certificate-brand"><tr><td class="certificate-brand-logo">@if($logoDataUri)<img src="{{ $logoDataUri }}" alt="">@endif</td><td class="certificate-brand-title"><div class="certificate-community-name">{{ $community->name }}</div><div class="certificate-community-contact">@if($community->headquarters){{ $community->headquarters }} @endif @if($community->phone) · {{ $community->phone }}@endif</div></td></tr></table>
        <div class="certificate-issuer-head"><strong>{{ $issuerName }}</strong><strong class="hi">{{ $issuerNameHi }}</strong><span>{{ $issuerTitle }}</span><span class="hi">{{ $issuerTitleHi }}</span>@if($issuerMobile)<span>{{ $issuerMobile }}</span>@endif</div>
        <div class="certificate-issuer-portrait">@if($issuerImageDataUri)<img src="{{ $issuerImageDataUri }}" alt="{{ $issuerName }}">@elseif($logoDataUri)<img src="{{ $logoDataUri }}" alt="{{ $community->name }}">@else<span class="certificate-issuer-placeholder">✦</span>@endif</div>
    </header>
    <table class="meta"><tr><td>Certificate No. / प्रमाणपत्र क्रमांक: <strong>{{ $letterNumber }}</strong></td><td>Date / दिनांक: <strong>{{ $issuedAt->format('d M Y') }}</strong></td></tr></table><div class="date-meta">Date / दिनांक: <strong>{{ $issuedAt->format('d M Y') }}</strong></div>
    <div class="title"><div class="title-hi">{{ $certificateTemplate->title_hi ?: 'मनोनयन प्रमाण पत्र' }}</div><div class="title-label">{{ $certificateTemplate->title_en }}</div></div>
    <section class="content">
        <div class="certificate-appointment-text">
            @if(app()->getLocale() !== 'hi')
            <strong>Respected Sir/Madam,</strong><br>
            You are expected to constitute your Executive Committee within two months of being entrusted with the above-mentioned organisational responsibility and formally inform the organisation accordingly. You shall make sincere efforts, to the best of your ability, towards the upliftment, development, and welfare of the Kshatriya community.<br>
            We pray to Maa Bhawani that you uphold the honour and dignity of the position entrusted to you and discharge the responsibilities assigned by the organisation with utmost sincerity, dedication, and integrity.<br>
            During your tenure, if you are found misusing your position for personal or political purposes, engaging in any act of indiscipline, or indulging in any activity that tarnishes the image or reputation of the organisation, you shall be relieved of the above-mentioned organisational responsibility with immediate effect.<br>
            <strong>Shri Rashtriya Kshatriya Mahasabha Bharat</strong> wishes you great success and a bright, prosperous, and auspicious future.
            @endif
            <span class="hi"><strong>सम्मानित महोदय/महोदया</strong><br>आपको उपरोक्त संगठन का जो दायित्व सौंपा गया है, आपसे अपेक्षा है कि आप दो माह के अन्दर अपनी कार्यकारिणी का गठन करके संगठन को सूचित करेंगें। आप यथा शक्ति से क्षत्रिय समाज के उत्थान, संवर्धन हेतु प्रयासरत रहेंगे/रहेंगी।<br>माँ भवानी से प्रार्थना है कि आप इस पद के सम्मान/गरिमा को बनाये रखते हुए संगठन द्वारा दी गई जिम्मेदारी को निष्ठापूर्वक निभायेगें।<br>कार्यकाल के दौरान पद का व्यक्तिगत, राजनैतिक उपयोग, अनुशासनहीनता या किसी भी तौर पर संगठन की छवि को धूमिल करने की स्थिति में आपको तत्काल प्रभाव से संगठन के उपरोक्त दायित्व से पद मुक्त कर दिया जायेगा।<br><strong>श्री राष्ट्रीय क्षत्रिय महासभा भारत</strong> आपके सफल, उज्जवल एवं मंगलमय भविष्य की कामना करता है।</span>
        </div>
        <p class="intro">This certificate is proudly presented to the following community member.<br>यह प्रमाणपत्र निम्नलिखित सामुदायिक सदस्य को गर्वपूर्वक प्रदान किया जाता है।</p>
        <table class="recipient"><tr>
            <td class="details"><table class="fields"><tr><td>Member Name<br>सदस्य का नाम</td><td class="member-name">{{ $memberName }}</td></tr>@if($certificateTemplate->show_address)<tr><td>Address<br>पता</td><td>{{ $memberAddress }}</td></tr>@endif<tr><td>Post / Duty<br>पद / दायित्व</td><td class="role">{{ $roleTitle }}<br>{{ $roleTitleHi }}@if($district) · {{ $district }}@endif</td></tr><tr><td>Tenure Period<br>कार्यकाल</td><td>As per community rules<br>समुदाय के नियमों के अनुसार</td></tr>@if($certificateTemplate->show_member_id && $memberId)<tr><td>Member ID<br>सदस्य आईडी</td><td>{{ $memberId }}</td></tr>@endif @if($certificateTemplate->show_contact && $memberMobile)<tr><td>Contact<br>संपर्क</td><td>{{ $memberMobile }}</td></tr>@endif</table><p class="description">Dear <strong>{{ $memberName }}</strong>,<br>You are entrusted with this responsibility by <strong>{{ $community->name }}</strong>. Please serve with integrity, discipline and unity, uphold the dignity of the post and work for the welfare of the community.<br><span class="description-hi">प्रिय <strong>{{ $memberName }}</strong>,<br>आपको यह दायित्व <strong>{{ $community->name }}</strong> द्वारा सौंपा गया है। कृपया ईमानदारी, अनुशासन और एकता के साथ समाज की सेवा करें।</span></p></td>
            <td class="recipient-photo">@if($certificateTemplate->show_recipient_photo)<div class="photo-frame">@if($memberPhotoDataUri)<img src="{{ $memberPhotoDataUri }}" alt="{{ $memberName }}">@else<span class="photo-placeholder">✦</span>@endif</div>@endif<div class="photo-caption">{{ $memberName }}</div></td>
        </tr></table>
        <div class="wish">{{ $community->name }} wishes you a successful, bright and meaningful term of service.<br>{{ $community->name_hi ?: $community->name }} आपके सफल, उज्ज्वल और सार्थक कार्यकाल की शुभकामना करता है।</div>
    </section>
    <table class="footer"><tr>@if($certificateTemplate->show_acceptance)<td class="approval"><strong class="approval-title">Acceptance / Acknowledgement<br>स्वीकृति / अभिस्वीकृति</strong><p class="approval-copy">I accept this appointment and agree to follow the community’s rules, objectives and discipline.<br>मैं इस नियुक्ति को स्वीकार करता/करती हूँ और समुदाय के नियमों, उद्देश्यों तथा अनुशासन का पालन करने के लिए सहमत हूँ।</p><div class="approval-row"><span class="approval-label">Signature<br>हस्ताक्षर</span><span class="approval-rule"></span></div><div class="approval-row"><span class="approval-label">Name<br>नाम</span><span>{{ $memberName }}</span></div><div class="approval-row"><span class="approval-label">Date<br>दिनांक</span><span class="approval-rule"></span></div></td>@endif<td class="seal">@if($certificateTemplate->show_qr)<div class="footer-qr"><img src="{{ $qrDataUri }}" alt="Verification QR"><span>Scan to verify this certificate.<br>प्रमाणपत्र सत्यापित करने के लिए स्कैन करें।</span></div>@endif</td><td class="signature"><div class="signature-line">@if($signatureDataUri)<img class="signature-image" src="{{ $signatureDataUri }}" alt="{{ $issuerName }} signature">@endif<span class="signature-name">{{ $issuerName }}<br>{{ $issuerNameHi }}</span><span class="signature-title">{{ $issuerTitle }}<br>{{ $issuerTitleHi }}<br>{{ $community->name }}</span></div></td></tr></table>
    <div class="bottom">{{ $certificateTemplate->footer_text }}<br>{{ $certificateTemplate->footer_text_hi }}</div>
</div></main>
</body>
</html>
