<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function saveSetting(Request $request, AuditLogger $audit)
    {
        abort_unless(auth()->user()->role==='Administrator / Owner',403);
        $v=$request->validate([
            'key'=>'required|in:factory_name,factory_address,factory_phone,currency,timezone,document_footer,attendance_method,standard_working_hours,work_start_time,work_end_time',
            'value'=>'nullable|string|max:1000'
        ]);
        if($v['key']==='timezone')$request->validate(['value'=>'required|timezone']);
        $before=DB::table('business_settings')->where('key',$v['key'])->value('value');
        DB::table('business_settings')->updateOrInsert(['key'=>$v['key']],['value'=>$v['value']??'','updated_at'=>now(),'created_at'=>now()]);
        $audit->record('setting_changed','business_setting',null,['key'=>$v['key'],'value'=>$before],$v);
        return back()->with('success','Business setting saved.');
    }





    public function prepareWorkspace(Request $request, string $page, array $data): array
    {
        if ($page === 'settings') { abort_unless($request->user()->role==='Administrator / Owner',403); $data['settings']=DB::table('business_settings')->orderBy('key')->get();         }
        return $data;
    }
}
