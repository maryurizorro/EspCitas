<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    //
    public function login(Request $request){

        $validate= Validator::make($request->all(),[
            "email" => "required|email",
            "password" => "required|string",

        ]);

        if($validate->fails()){
            return response()->json(["error" => $validate->errors()]);

        }
        $credenciales=$request->only("email" , "password");
        if(!$token = JWTAuth::attempt($credenciales)){
            return response()->json(["message" => "Credenciales invalidas"],401);
        }

        return response()->json(["succes"=> true, "message"=> "bienvenido", "token"=>$token]);
    }
}
