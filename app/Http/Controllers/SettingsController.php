<?php

namespace App\Http\Controllers;

use Session;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Traits\GeneralTrait;

class SettingsController extends Controller
{    
    use GeneralTrait;
    public function viewForm($platform){
        return view('settings.api', compact('platform'));
    }

    public function saveForm($platform, Request $request){
        try {
            $values = $request->except('_token');

            foreach($values as $key => $value){
                $this->saveConfig(strtoupper($platform."_".$key), $value);
            }

            return redirect()->back()->with("success", "API Configuration Updated!");
        } catch (\Throwable $th) {
            return redirect()->back()->with("error", "API Configuration Updated!");
        }
    }
}
