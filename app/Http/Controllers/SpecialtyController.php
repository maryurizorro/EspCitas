<?php

namespace App\Http\Controllers;

use App\Models\Specialty;
use GuzzleHttp\Psr7\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SpecialtyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
        $especialidad= Specialty::all();
        return response()->json(["especialidad" => $especialidad]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        //
        $validation = Validator::make($request->all(), [

            "name" => "required|string"

        ]);

        if($validation->fails()){
            return response()->json(["error" => $validation->errors()]);
        }

        $especialidad = Specialty::create([
            "name" => $request->name
        ]);
        
         return response()->json(["Succes" => true, "message" =>"muy bien", "especialidad" => $especialidad]);
    }


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
        $especialidad = Specialty::find($id);
        if(!$especialidad){
            return response()->json(["error" => "No se encontro la especialidad"]);
        }
        return response()->json(["especialidad" => $especialidad]);
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
        $especialidad = Specialty::find($id);
        if(!$especialidad){
            return response()->json(["error" => "No se encontro la especialidad"]);
        }

        $validacion = Validator::make($request->all(), [
            "name" => "required|string"
        ]);
        if($validacion->fails()){
            return response()->json(["error" => $validacion->errors()]);
        }

        $especialidad->update($validacion->validated());
        return response()->json(["succes"=> true, "message" => "actualizado correctamente", "especialidad" => $especialidad]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
        $especialidad = Specialty::find($id);
        if(!$especialidad){
            return response()->json(["error" => "No se encontro la especialidad"]);
        }

        $especialidad->delete();

        return response()->json(["message" => "Eliminado correctamente"]);
    }
}
