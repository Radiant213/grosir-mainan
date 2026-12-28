<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

class GoogleOAuthService
{
    public static function getWhitelistedAdminEmails(): array
    {
        $raw = config('services.admin_whitelist_emails', []);
        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }

        return array_values(array_filter(array_map(
            static fn ($email): string => strtolower(trim((string) $email)),
            (array) $raw
        )));
    }

    public static function isWhitelistedAdmin(?string $email): bool
    {
        if (blank($email)) {
            return false;
        }

        return in_array(strtolower(trim($email)), self::getWhitelistedAdminEmails(), true);
    }

    public static function isGoogleEmailVerified(mixed $googleUser): bool
    {
        if (is_array($googleUser)) {
            return filter_var($googleUser['email_verified'] ?? $googleUser['verified_email'] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        $raw = is_object($googleUser) && property_exists($googleUser, 'user') && is_array($googleUser->user)
            ? $googleUser->user
            : [];

        if (array_key_exists('email_verified', $raw)) {
            return filter_var($raw['email_verified'], FILTER_VALIDATE_BOOLEAN);
        }

        if (array_key_exists('verified_email', $raw)) {
            return filter_var($raw['verified_email'], FILTER_VALIDATE_BOOLEAN);
        }

        return false;
    }

    /**
     * Find or create a user from verified Google OAuth claims and promote
     * whitelisted emails to `admin` ONLY when Google reports email_verified = true.
     */
    public static function resolveUser(
        string $googleId,
        string $email,
        string $name,
        ?string $avatar = null,
        bool $emailVerified = false
    ): User {
        $normalizedEmail = strtolower(trim($email));
        $shouldPromoteAdmin = $emailVerified && self::isWhitelistedAdmin($normalizedEmail);

        $user = User::where('google_id', $googleId)->first();

        if (! $user) {
            $user = User::whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();
        }

        if ($user) {
            $updates = [];

            if ($user->google_id !== $googleId) {
                $updates['google_id'] = $googleId;
            }

            if (filled($avatar) && ($user->google_id === $googleId || blank($user->avatar))) {
                $updates['avatar'] = $avatar;
            }

            if ($emailVerified && ! $user->email_verified_at) {
                $updates['email_verified_at'] = now();
            }

            if ($shouldPromoteAdmin) {
                $updates['role'] = 'admin';
                $updates['email_verified_at'] = $user->email_verified_at ?? now();
            }

            if (! empty($updates)) {
                $user->update($updates);
            }

            return $user->fresh();
        }

        return User::create([
            'name' => filled($name) ? $name : $normalizedEmail,
            'email' => $normalizedEmail,
            'google_id' => $googleId,
            'avatar' => $avatar,
            'password' => Str::random(40),
            'email_verified_at' => $emailVerified ? now() : null,
            'role' => $shouldPromoteAdmin ? 'admin' : 'customer',
        ]);
    }
}
