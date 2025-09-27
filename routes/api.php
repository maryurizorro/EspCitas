<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SpecialtyController;
use App\Models\Specialty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::post("login",[AuthController::class, "login"]);
Route::post("crearEspecialidad", [SpecialtyController::class, "create"]);
Route::get("especialidadById/{id}", [SpecialtyController::class, "show"]);
Route::get("updateEspecialidad/{id}", [SpecialtyController::class, "update"]);
Route::get("deleteEspecialidad/{id}", [SpecialtyController::class, "destroy"]);


Route::middleware("auth:api")->group(function(){
    Route::get("especialidad",[SpecialtyController::class, "index"])->middleware("role:admin");

});