<?php

namespace App\Http\Controllers;

use Validator;
use Illuminate\Http\Request;
use App\Traits\GeneralTrait;
use App\Traits\LazadaTrait;

class SettingsController extends Controller
{    
    use LazadaTrait;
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
            return redirect()->back()->with("error", "An error occured. Please try again!");
        }
    }

    public function generateAccessToken($platform, Request $request){
        try {
            $validator = Validator::make($request->all(), ['auth_code' => 'required']);

            if ($validator->fails()) {
                throw new \ErrorException('Authentication Code is required');
            }

            $response = $this->lazGenerateAccessToken($request->auth_code);

            if($response->code != 0){
                throw new \ErrorException('An error occured. Please try again.');
            }

            return response()->json(['success' => 1, 'message' => 'Lazada access token has been generated!']);
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}
