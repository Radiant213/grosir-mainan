<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GoogleOAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    /**
     * Return Google OAuth redirect URL as JSON for the SPA.
     */
    public function redirectToGoogle(): JsonResponse
    {
        try {
            $url = Socialite::driver('google')
                ->stateless()
                ->redirect()
                ->getTargetUrl();

            return response()->json(['url' => $url]);
        } catch (\Throwable $e) {
            Log::error('Google OAuth redirect error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to generate Google OAuth URL.'], 500);
        }
    }

    /**
     * Exchange authorization code for Sanctum token (API callback flow).
     */
    public function handleGoogleCallback(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string',
        ]);

        try {
            $googleUser = Socialite::driver('google')
                ->stateless()
                ->user();

            $email = $googleUser->getEmail();
            if (! $email) {
                return response()->json(['message' => 'Gagal mendapatkan email dari akun Google.'], 422);
            }

            $user = GoogleOAuthService::resolveUser(
                googleId: (string) $googleUser->getId(),
                email: (string) $email,
                name: (string) ($googleUser->getName() ?: $email),
                avatar: $googleUser->getAvatar(),
                emailVerified: GoogleOAuthService::isGoogleEmailVerified($googleUser),
            );

            $token = $user->createToken('google-oauth-token')->plainTextToken;

            return response()->json([
                'message' => 'Login dengan Google berhasil!',
                'user' => $user,
                'token' => $token,
                'redirect_url' => $user->role === 'admin' ? url('/admin') : null,
            ]);
        } catch (\Laravel\Socialite\Two\InvalidStateException $e) {
            Log::error('Google OAuth invalid state: ' . $e->getMessage());
            return response()->json(['message' => 'OAuth state tidak valid. Coba login lagi.'], 422);
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            Log::error('Google OAuth client error: ' . $e->getMessage());
            return response()->json(['message' => 'Gagal menghubungi server Google. Coba lagi.'], 422);
        } catch (\Throwable $e) {
            Log::error('Google OAuth error: ' . $e->getMessage());
            return response()->json(['message' => 'Login Google gagal.'], 500);
        }
    }

    /**
     * Token-based flow for Google Identity Services (ID token / access token).
     */
    public function handleGoogleToken(Request $request): JsonResponse
    {
        $request->validate([
            'access_token' => 'required_without:credential|string',
            'credential' => 'required_without:access_token|string',
        ]);

        try {
            if ($request->has('credential')) {
                $googleUser = $this->verifyGoogleIdToken((string) $request->input('credential'));
                if (! $googleUser) {
                    return response()->json(['message' => 'Google ID token tidak valid.'], 422);
                }

                $googleId = (string) ($googleUser['sub'] ?? ($googleUser['id'] ?? ''));
                $email = (string) ($googleUser['email'] ?? '');
                $name = (string) ($googleUser['name'] ?? 'User');
                $avatar = $googleUser['picture'] ?? null;
                $emailVerified = GoogleOAuthService::isGoogleEmailVerified($googleUser);
            } else {
                $googleUser = Socialite::driver('google')
                    ->stateless()
                    ->userFromToken((string) $request->input('access_token'));

                $googleId = (string) $googleUser->getId();
                $email = (string) ($googleUser->getEmail() ?? '');
                $name = (string) ($googleUser->getName() ?: 'User');
                $avatar = $googleUser->getAvatar();
                $emailVerified = GoogleOAuthService::isGoogleEmailVerified($googleUser);
            }

            if ($email === '' || $googleId === '') {
                return response()->json(['message' => 'Gagal mendapatkan profil dari akun Google.'], 422);
            }

            $user = GoogleOAuthService::resolveUser(
                googleId: $googleId,
                email: $email,
                name: $name,
                avatar: $avatar,
                emailVerified: $emailVerified,
            );

            $token = $user->createToken('google-oauth-token')->plainTextToken;

            return response()->json([
                'message' => 'Login dengan Google berhasil!',
                'user' => $user,
                'token' => $token,
                'redirect_url' => $user->role === 'admin' ? rtrim((string) config('app.url'), '/') . '/admin' : null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Google token auth error: ' . $e->getMessage());
            return response()->json(['message' => 'Verifikasi token Google gagal.'], 500);
        }
    }

    private function verifyGoogleIdToken(string $idToken): ?array
    {
        try {
            $response = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $idToken,
            ]);

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json();
            if (($data['aud'] ?? null) !== config('services.google.client_id')) {
                Log::warning('Google ID token audience mismatch');
                return null;
            }

            return $data;
        } catch (\Throwable $e) {
            Log::error('Google ID token verification error: ' . $e->getMessage());
            return null;
        }
    }
}
