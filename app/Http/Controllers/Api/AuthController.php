<?php

namespace App\Http\Controllers\Api;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ShippingAddressRules;
use App\Http\Controllers\Controller;
use App\Models\Level;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use PasswordValidationRules;
    use ShippingAddressRules;

    /**
     * Registrar un nuevo visitante.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'string',
                self::visitorPasswordRule(),
                'confirmed',
            ],
            // Declara tener 13 años o más, o la autorización de madre, padre o tutor.
            'age_confirmed' => [
                'accepted',
            ],
            'marketing_consent' => [
                'nullable',
                'boolean',
            ],
            'statistics_consent' => [
                'nullable',
                'boolean',
            ],
            // Opcionales: dirección para enviar el diploma a domicilio.
            ...$this->shippingAddressRules(),
        ], [
            'age_confirmed.accepted' => 'Debes confirmar que tienes 13 años o más, o la autorización de tu madre, padre o tutor.',
            ...$this->shippingAddressMessages(),
        ]);

        $level = Level::where('name', 'Bronce')->first();

        if (! $level) {
            return response()->json([
                'success' => false,
                'message' => 'El nivel Bronce no está configurado.',
            ], 500);
        }

        // La app no sabe qué versión de los textos leyó: se guarda la vigente.
        $user = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'level_id' => $level->id,
            'points' => 0,
            'age_confirmed_at' => now(),
            'privacy_version' => config('legal.privacy_version'),
            'terms_version' => config('legal.terms_version'),
            'legal_accepted_at' => now(),
        ]);
        $user->setConsent('marketing_consent_at', (bool) ($validated['marketing_consent'] ?? false));
        $user->setConsent('statistics_consent_at', (bool) ($validated['statistics_consent'] ?? false));
        $user->save();

        if (filled($validated['address'] ?? null) || filled($validated['postal_code'] ?? null)) {
            $user->profile()->create([
                'address' => $validated['address'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
            ]);
        }

        $user->assignRole('visitor');

        $token = $user->createToken('zooapp')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Usuario registrado correctamente.',
            'token' => $token,
            'user' => $user->load('level'),
        ], 201);
    }

    /**
     * Iniciar sesión.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => [
                'required',
                'email',
            ],
            'password' => [
                'required',
                'string',
            ],
        ]);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => [
                    'Las credenciales proporcionadas no son correctas.',
                ],
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        $token = $user->createToken('zooapp')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Inicio de sesión exitoso.',
            'token' => $token,
            'user' => $user->load('level'),
        ]);
    }

    /**
     * Obtener el usuario autenticado.
     */
    public function user(Request $request): JsonResponse
    {
        $user = $request->user()->load('level');

        return response()->json([
            'success' => true,
            // has_password: false en cuentas creadas con Google o Apple; la app no
            // pide contraseña para borrarlas.
            'user' => [...$user->toArray(), 'has_password' => $user->hasPassword()],
        ]);
    }

    /**
     * Cerrar sesión.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }
}
