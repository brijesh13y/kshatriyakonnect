<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class GrievanceController extends Controller {
    public function store(Request $request) {
        $data=$request->validate(['name'=>'required|string|max:120','email'=>'required|email','phone'=>'nullable|string|max:20','subject'=>'required|string|max:180','message'=>'required|string|max:5000']);
        DB::table('grievances')->insert([...$data,'user_id'=>$request->user()?->id,'status'=>'open','created_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Your message has been submitted to the helpdesk.');
    }

    public function feedback(Request $request) {
        $data=$request->validate([
            'name'=>'required|string|max:120',
            'email'=>'required|email|max:255',
            'phone'=>'required|string|max:20',
            'message'=>'required|string|max:5000',
        ]);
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
}
