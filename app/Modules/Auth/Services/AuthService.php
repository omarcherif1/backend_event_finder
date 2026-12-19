<?php

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Resources\UserResource;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    // -------------------------------------------------------------------------
    // Authentification classique
    // -------------------------------------------------------------------------

    /**
     * Inscrit un nouvel utilisateur et retourne son token Sanctum.
     *
     * @param  array{name: string, email: string, password: string, role?: string}  $data
     * @return array{user: UserResource, token: string}
     */
    public function register(array $data): array
    {
        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => $data['role'] ?? 'user',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user'  => new UserResource($user),
            'token' => $token,
        ];
    }

    /**
     * Authentifie un utilisateur par email et mot de passe.
     *
     * Révoque tous les tokens existants avant d'en créer un nouveau,
     * pour garantir une session unique par utilisateur.
     *
     * @param  array{email: string, password: string}  $credentials
     * @return array{user: UserResource, token: string}
     *
     * @throws AuthenticationException  Si les identifiants sont incorrects.
     */
    public function login(array $credentials): array
    {
        if (! Auth::attempt($credentials)) {
            throw new AuthenticationException('Invalid email or password.');
        }

        /** @var User $user */
        $user = Auth::user();

        if ($user->is_active === false) {
            Auth::logout();
            throw new AuthenticationException('Your account has been deactivated. Please contact support.');
        }

        // Révoque les sessions précédentes (single-session policy)
        $user->tokens()->delete();

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user'  => new UserResource($user),
            'token' => $token,
        ];
    }

    /**
     * Révoque le token actif de l'utilisateur (déconnexion).
     *
     * @param  User  $user  L'utilisateur authentifié via Sanctum.
     * @return void
     */
    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }

    /**
     * Révoque l'ancien token et en génère un nouveau (rotation de token).
     *
     * Utile pour renouveler la session sans forcer une re-authentification.
     *
     * @param  User  $user  L'utilisateur authentifié via Sanctum.
     * @return array{token: string}
     */
    public function refreshToken(User $user): array
    {
        $user->currentAccessToken()->delete();

        $token = $user->createToken('auth_token')->plainTextToken;

        return ['token' => $token];
    }

    // -------------------------------------------------------------------------
    // OAuth (Google, Apple)
    // -------------------------------------------------------------------------

    /**
     * Recherche ou crée un utilisateur à partir des données OAuth.
     *
     * Cas gérés :
     *  1. L'utilisateur existe déjà par provider + provider_id → connexion directe.
     *  2. L'email existe avec un autre provider → liaison des comptes.
     *  3. Nouvel utilisateur → création du compte.
     *
     * @param  array{
     *   provider:    string,
     *   provider_id: string,
     *   email:       string,
     *   name:        string,
     *   avatar?:     string|null,
     * }  $oauthData
     * @return array{user: UserResource, token: string}
     */
    public function handleOAuthLogin(array $oauthData): array
    {
        // Cas 1 — utilisateur déjà connu via ce provider
        $user = User::where('provider', $oauthData['provider'])
            ->where('provider_id', $oauthData['provider_id'])
            ->first();

        if (! $user) {
            // Cas 2 — email déjà enregistré via un autre provider (ou classique)
            $user = User::where('email', $oauthData['email'])->first();

            if ($user) {
                // Lier le provider OAuth au compte existant
                $user->update([
                    'provider'    => $oauthData['provider'],
                    'provider_id' => $oauthData['provider_id'],
                    'avatar'      => $oauthData['avatar'] ?? $user->avatar,
                ]);
            } else {
                // Cas 3 — création d'un nouveau compte OAuth
                $user = User::create([
                    'name'              => $oauthData['name'],
                    'email'             => $oauthData['email'],
                    'password'          => null,
                    'role'              => 'user',
                    'provider'          => $oauthData['provider'],
                    'provider_id'       => $oauthData['provider_id'],
                    'avatar'            => $oauthData['avatar'] ?? null,
                    'email_verified_at' => now(), // OAuth = email vérifié par le provider
                ]);
            }
        }

        // Révoque les anciens tokens et crée un nouveau
        $user->tokens()->delete();
        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user'  => new UserResource($user),
            'token' => $token,
        ];
    }
}
