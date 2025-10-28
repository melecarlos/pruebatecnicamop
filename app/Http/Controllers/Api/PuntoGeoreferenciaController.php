<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PuntoGeoreferencia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PuntoGeoreferenciaController extends Controller
{
    /**
     * GET /api/points
     * Obtener todos los puntos con filtrado opcional
     */
    public function index(Request $request)
    {
        try {
            $query = PuntoGeoreferencia::query();
            
            // Filtro por tipo
            if ($request->has('type')) {
                $type = $request->input('type');
                $validTypes = ['accidente', 'congestion', 'obstruccion', 'otro'];
                
                if (!in_array($type, $validTypes)) {
                    return response()->json([
                        'message' => 'Tipo inválido',
                        'tipos_validos' => $validTypes
                    ], 400);
                }
                
                $query->where('tipo', $type);
            }
            
            // Filtro por proximidad (lat, long, radius)
            if ($request->has(['lat', 'long', 'radius'])) {
                $lat = (float) $request->input('lat');
                $long = (float) $request->input('long');
                $radius = (float) $request->input('radius');
                
                // Validar coordenadas
                if ($lat < -90 || $lat > 90) {
                    return response()->json([
                        'message' => 'Latitud inválida (debe estar entre -90 y 90)'
                    ], 400);
                }
                
                if ($long < -180 || $long > 180) {
                    return response()->json([
                        'message' => 'Longitud inválida (debe estar entre -180 y 180)'
                    ], 400);
                }
                
                if ($radius <= 0) {
                    return response()->json([
                        'message' => 'El radio debe ser mayor a 0'
                    ], 400);
                }
                
                // Consulta con PostGIS - CORREGIDA
                $radiusMetros = $radius * 1000;
                
                // Usar selectRaw con bindings separados
                $query->selectRaw("
                    puntos_georeferencia.*,
                    ROUND(
                        ST_Distance(
                            ubicacion,
                            ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
                        )::numeric / 1000, 2
                    ) AS distancia_km
                ", [$long, $lat])
                ->whereRaw("
                    ST_DWithin(
                        ubicacion,
                        ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography,
                        ?
                    )
                ", [$long, $lat, $radiusMetros])
                ->orderBy('distancia_km', 'asc');
                
            } else {
                // Sin filtro de proximidad, ordenar por fecha
                $query->orderBy('created_at', 'desc');
            }
            
            // Cargar relación de usuario creador
            $query->with('usuarioCreador:id,username,email');
            
            $puntos = $query->get();
            
            // Formatear respuesta
            $puntosFormateados = $puntos->map(function ($punto) {
                $data = [
                    'id' => $punto->id,
                    'latitud' => (float) $punto->latitud,
                    'longitud' => (float) $punto->longitud,
                    'tipo' => $punto->tipo,
                    'descripcion' => $punto->descripcion,
                    'created_at' => $punto->created_at,
                    'usuario_creador' => [
                        'id' => $punto->usuarioCreador->id,
                        'username' => $punto->usuarioCreador->username,
                    ]
                ];
                
                // Agregar distancia si existe
                if (isset($punto->distancia_km)) {
                    $data['distancia_km'] = (float) $punto->distancia_km;
                }
                
                return $data;
            });
            
            return response()->json([
                'total' => $puntosFormateados->count(),
                'puntos' => $puntosFormateados
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al obtener puntos',
                'error' => $e->getMessage()
            ], 500);
        }
    }    
    /**
     * GET /api/points/{id}
     * Obtener un punto específico por ID
     */
    public function show($id)
    {
        try {
            $punto = PuntoGeoreferencia::with('usuarioCreador:id,username,email')
                ->find($id);
            
            if (!$punto) {
                return response()->json([
                    'message' => 'Punto no encontrado'
                ], 404);
            }
            
            return response()->json([
                'punto' => [
                    'id' => $punto->id,
                    'latitud' => (float) $punto->latitud,
                    'longitud' => (float) $punto->longitud,
                    'tipo' => $punto->tipo,
                    'descripcion' => $punto->descripcion,
                    'created_at' => $punto->created_at,
                    'updated_at' => $punto->updated_at,
                    'usuario_creador' => [
                        'id' => $punto->usuarioCreador->id,
                        'username' => $punto->usuarioCreador->username,
                        'email' => $punto->usuarioCreador->email,
                    ]
                ]
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al obtener el punto',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * POST /api/points
     * Crear un nuevo punto de georeferencia
     */
    public function store(Request $request)
    {
        try {
            // Validación
            $validated = $request->validate([
                'latitud' => 'required|numeric|min:-90|max:90',
                'longitud' => 'required|numeric|min:-180|max:180',
                'tipo' => 'required|in:accidente,congestion,obstruccion,otro',
                'descripcion' => 'nullable|string|max:1000',
            ], [
                'latitud.required' => 'La latitud es requerida',
                'latitud.numeric' => 'La latitud debe ser un número',
                'latitud.min' => 'La latitud debe estar entre -90 y 90',
                'latitud.max' => 'La latitud debe estar entre -90 y 90',
                'longitud.required' => 'La longitud es requerida',
                'longitud.numeric' => 'La longitud debe ser un número',
                'longitud.min' => 'La longitud debe estar entre -180 y 180',
                'longitud.max' => 'La longitud debe estar entre -180 y 180',
                'tipo.required' => 'El tipo es requerido',
                'tipo.in' => 'Tipo inválido. Debe ser: accidente, congestion, obstruccion u otro',
            ]);
            
            // Crear punto asociado al usuario autenticado
            $punto = PuntoGeoreferencia::create([
                'latitud' => $validated['latitud'],
                'longitud' => $validated['longitud'],
                'tipo' => $validated['tipo'],
                'descripcion' => $validated['descripcion'] ?? null,
                'usuario_creador' => $request->user()->id,
            ]);
            
            // Cargar relación
            $punto->load('usuarioCreador:id,username,email');
            
            return response()->json([
                'message' => 'Punto creado exitosamente',
                'punto' => [
                    'id' => $punto->id,
                    'latitud' => (float) $punto->latitud,
                    'longitud' => (float) $punto->longitud,
                    'tipo' => $punto->tipo,
                    'descripcion' => $punto->descripcion,
                    'created_at' => $punto->created_at,
                    'usuario_creador' => [
                        'id' => $punto->usuarioCreador->id,
                        'username' => $punto->usuarioCreador->username,
                    ]
                ]
            ], 201);
            
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al crear el punto',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * PUT /api/points/{id}
     * Actualizar un punto existente (solo el creador)
     */
    public function update(Request $request, $id)
    {
        try {
            $punto = PuntoGeoreferencia::find($id);
            
            if (!$punto) {
                return response()->json([
                    'message' => 'Punto no encontrado'
                ], 404);
            }
            
            // Verificar que el usuario sea el creador
            if ($punto->usuario_creador !== $request->user()->id) {
                return response()->json([
                    'message' => 'No tienes permiso para actualizar este punto. Solo el creador puede modificarlo.'
                ], 403);
            }
            
            // Validación
            $validated = $request->validate([
                'latitud' => 'sometimes|numeric|min:-90|max:90',
                'longitud' => 'sometimes|numeric|min:-180|max:180',
                'tipo' => 'sometimes|in:accidente,congestion,obstruccion,otro',
                'descripcion' => 'nullable|string|max:1000',
            ], [
                'latitud.numeric' => 'La latitud debe ser un número',
                'latitud.min' => 'La latitud debe estar entre -90 y 90',
                'latitud.max' => 'La latitud debe estar entre -90 y 90',
                'longitud.numeric' => 'La longitud debe ser un número',
                'longitud.min' => 'La longitud debe estar entre -180 y 180',
                'longitud.max' => 'La longitud debe estar entre -180 y 180',
                'tipo.in' => 'Tipo inválido. Debe ser: accidente, congestion, obstruccion u otro',
            ]);
            
            // Actualizar solo los campos enviados
            $punto->update($validated);
            
            // Recargar con relación
            $punto->load('usuarioCreador:id,username,email');
            
            return response()->json([
                'message' => 'Punto actualizado exitosamente',
                'punto' => [
                    'id' => $punto->id,
                    'latitud' => (float) $punto->latitud,
                    'longitud' => (float) $punto->longitud,
                    'tipo' => $punto->tipo,
                    'descripcion' => $punto->descripcion,
                    'updated_at' => $punto->updated_at,
                    'usuario_creador' => [
                        'id' => $punto->usuarioCreador->id,
                        'username' => $punto->usuarioCreador->username,
                    ]
                ]
            ], 200);
            
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al actualizar el punto',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * DELETE /api/points/{id}
     * Eliminar un punto (solo el creador)
     */
    public function destroy(Request $request, $id)
    {
        try {
            $punto = PuntoGeoreferencia::find($id);
            
            if (!$punto) {
                return response()->json([
                    'message' => 'Punto no encontrado'
                ], 404);
            }
            
            // Verificar que el usuario sea el creador
            if ($punto->usuario_creador !== $request->user()->id) {
                return response()->json([
                    'message' => 'No tienes permiso para eliminar este punto. Solo el creador puede eliminarlo.'
                ], 403);
            }
            
            $punto->delete();
            
            return response()->json([
                'message' => 'Punto eliminado exitosamente'
            ], 200);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al eliminar el punto',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}