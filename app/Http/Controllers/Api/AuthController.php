<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * POST /api/register
     * Registro público de usuarios
     */
    public function register(Request $request)
    {
        try {
            // Validación de datos
            $validated = $request->validate([
                'username' => 'required|string|max:50|unique:usuarios,username',
                'password' => 'required|string|min:6',
                'email' => 'nullable|email|max:100',
            ], [
                'username.required' => 'El username es requerido',
                'username.unique' => 'El username ya está en uso',
                'password.required' => 'El password es requerido',
                'password.min' => 'El password debe tener al menos 6 caracteres',
                'email.email' => 'El email debe ser válido',
            ]);

            // Crear usuario con password hasheado
            $usuario = Usuario::create([
                'username' => $validated['username'],
                'password' => Hash::make($validated['password']),
                'email' => $validated['email'] ?? null,
            ]);

            // Retornar usuario creado sin el password
            return response()->json([
                'message' => 'Usuario creado exitosamente',
                'usuario' => [
                    'id' => $usuario->id,
                    'username' => $usuario->username,
                    'email' => $usuario->email,
                    'created_at' => $usuario->created_at,
                ]
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al crear usuario',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * POST /api/login
     * Login de usuarios (lo crearemos después)
     */
    public function login(Request $request)
    {
        try {
            // Validación
            $validated = $request->validate([
                'username' => 'required|string',
                'password' => 'required|string',
            ], [
                'username.required' => 'El username es requerido',
                'password.required' => 'El password es requerido',
            ]);

            // Buscar usuario
            $usuario = Usuario::where('username', $validated['username'])->first();

            // Verificar usuario y password
            if (!$usuario || !Hash::check($validated['password'], $usuario->password)) {
                return response()->json([
                    'message' => 'Credenciales incorrectas'
                ], 401);
            }

            // Crear token de acceso
            $token = $usuario->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Login exitoso',
                'access_token' => $token,
                'token_type' => 'Bearer',
                'usuario' => [
                    'id' => $usuario->id,
                    'username' => $usuario->username,
                    'email' => $usuario->email,
                ]
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al iniciar sesión',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * POST /api/logout
     * Cerrar sesión (revocar token actual)
     */
    public function logout(Request $request)
    {
        try {
            // Revocar el token actual del usuario autenticado
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'message' => 'Sesión cerrada exitosamente'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al cerrar sesión',
                'error' => $e->getMessage()
            ], 500);
        }
    }    
}