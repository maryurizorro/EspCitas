<?php

namespace App\Http\Controllers;

use App\Models\Specialty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SpecialtyController extends Controller
{
    /**
     * Mostrar todas las especialidades.
     */
    public function index()
    {
        $especialidades = Specialty::all();
        return response()->json([
            "success" => true,
            "data" => $especialidades
        ], 200);
    }

    /**
     * Guardar una nueva especialidad en la base de datos.
     */
    public function store(Request $request)
    {
        $validation = Validator::make($request->all(), [
            "name" => "required|string|max:255"
        ]);

        if ($validation->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validation->errors()
            ], 422);
        }

        $especialidad = Specialty::create($validation->validated());

        return response()->json([
            "success" => true,
            "message" => "Especialidad creada correctamente",
            "data" => $especialidad
        ], 201);
    }

    /**
     * Crear una nueva especialidad (alias para store).
     */
    public function create(Request $request)
    {
        return $this->store($request);
    }

    /**
     * Mostrar una especialidad específica.
     */
    public function show(string $id)
    {
        $especialidad = Specialty::find($id);

        if (!$especialidad) {
            return response()->json([
                "success" => false,
                "message" => "No se encontró la especialidad"
            ], 404);
        }

        return response()->json([
            "success" => true,
            "data" => $especialidad
        ], 200);
    }

    /**
     * Actualizar una especialidad.
     */
    public function update(Request $request, string $id)
    {
        $especialidad = Specialty::find($id);

        if (!$especialidad) {
            return response()->json([
                "success" => false,
                "message" => "No se encontró la especialidad"
            ], 404);
        }

        $validacion = Validator::make($request->all(), [
            "name" => "required|string|max:255"
        ]);

        if ($validacion->fails()) {
            return response()->json([
                "success" => false,
                "errors" => $validacion->errors()
            ], 422);
        }

        $especialidad->update($validacion->validated());

        return response()->json([
            "success" => true,
            "message" => "Especialidad actualizada correctamente",
            "data" => $especialidad
        ], 200);
    }

    /**
     * Eliminar una especialidad.
     */
    public function destroy(string $id)
    {
        $especialidad = Specialty::find($id);

        if (!$especialidad) {
            return response()->json([
                "success" => false,
                "message" => "No se encontró la especialidad"
            ], 404);
        }

        $especialidad->delete();

        return response()->json([
            "success" => true,
            "message" => "Especialidad eliminada correctamente"
        ], 200);
    }
}
