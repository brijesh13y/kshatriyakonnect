<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\SiteMailer;
class GrievanceController extends Controller {
    public function store(Request $request, SiteMailer $mailer) {
        $data=$request->validate([
            '_website' => ['prohibited'],
            'name'=>'required|string|max:120',
            'email'=>'required|email|max:255',
            'phone'=>'nullable|string|max:20',
            'subject'=>'required|string|max:180',
            'message'=>'required|string|max:5000',
        ]);
        unset($data['_website']);
        $this->rejectSpam($request, ['subject', 'message']);
        DB::table('grievances')->insert([...$data,'user_id'=>$request->user()?->id,'status'=>'open','created_at'=>now(),'updated_at'=>now()]);
        if ($mailer->adminAddress()) {
            $mailer->send($mailer->adminAddress(), 'New contact enquiry: '.$data['subject'], "Name: {$data['name']}\nEmail: {$data['email']}\nPhone: ".($data['phone'] ?? 'Not provided')."\n\n{$data['message']}", $data['email']);
        }
        $mailer->send($data['email'], 'We received your message', "Hello {$data['name']},\n\nThank you for contacting Kshatriya Connect. Our helpdesk has received your message and will respond soon.\n\nSubject: {$data['subject']}");
        return back()->with('success','Your message has been submitted to the helpdesk.');
    }

    public function feedback(Request $request) {
        $data=$request->validate([
            '_website' => ['prohibited'],
            'name'=>'required|string|max:120',
            'email'=>'required|email|max:255',
            'phone'=>'required|string|max:20',
            'message'=>'required|string|max:5000',
        ]);
        unset($data['_website']);
        $this->rejectSpam($request, ['message']);
        DB::table('grievances')->insert([
            ...$data,
            'subject'=>'Portal feedback',
            'user_id'=>$request->user()?->id,
            'status'=>'open',
            'created_at'=>now(),
            'updated_at'=>now(),
        ]);

        return back()->with('success', __('site.social.submitted'));
    }

    private function rejectSpam(Request $request, array $fields): void
    {
        $spamPattern = '/(?:https?:\/\/|www\.|<\s*\/?(?:a|script|iframe|img|object|embed)\b)/iu';

        foreach ($fields as $field) {
            if (preg_match($spamPattern, (string) $request->input($field))) {
                abort(422, 'Links and HTML are not allowed in this form.');
            }
        }
    }
}
