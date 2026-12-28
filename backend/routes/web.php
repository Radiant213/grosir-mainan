<?php

use App\Http\Controllers\Admin\ReportPrintController;
use App\Models\User;
use App\Services\GoogleOAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;

Route::get('/', function () {
    return redirect('/admin');
});

// Redirect legacy /cms bookmarks to unified /admin panel
Route::redirect('/cms', '/admin');
Route::get('/cms/{any}', fn () => redirect('/admin'))->where('any', '.*');

Route::middleware(['web'])->group(function () {
    Route::get('/auth/google/redirect', function (Request $request) {
        $intended = $request->query('intended') === 'admin' ? 'admin' : 'storefront';
        $request->session()->put('google_oauth_intended', $intended);

        /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
        $driver = Socialite::driver('google');

        return $driver->stateless()->redirect();
    })->name('auth.google.redirect');

    Route::get('/auth/google/callback', function (Request $request) {
        $intended = $request->session()->pull('google_oauth_intended', 'storefront');
        $frontendUrl = rtrim((string) config('app.frontend_url'), '/');

        try {
            /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
            $driver = Socialite::driver('google');
            $googleUser = $driver->stateless()->user();

            $email = (string) ($googleUser->getEmail() ?? '');
            if ($email === '') {
                throw new \RuntimeException('Email tidak ditemukan dari akun Google.');
            }

            $user = GoogleOAuthService::resolveUser(
                googleId: (string) $googleUser->getId(),
                email: $email,
                name: (string) ($googleUser->getName() ?: $email),
                avatar: $googleUser->getAvatar(),
                emailVerified: GoogleOAuthService::isGoogleEmailVerified($googleUser),
            );

            $token = $user->createToken('google-oauth-token')->plainTextToken;

            if ($user->role === 'admin') {
                Auth::guard('web')->login($user);
                $request->session()->regenerate();
                return redirect('/admin');
            }

            if ($intended === 'admin') {
                return redirect('/admin/login')->with('status', 'Akun Google Anda tidak terdaftar sebagai admin.');
            }

            return redirect("{$frontendUrl}/login?token={$token}&oauth=success");
        } catch (\Throwable $e) {
            Log::error('Google callback error: ' . $e->getMessage());

            if ($intended === 'admin') {
                return redirect('/admin/login')->with('status', 'Login Google gagal. Silakan coba lagi.');
            }

            return redirect("{$frontendUrl}/login?error=" . urlencode('Login Google gagal. Silakan coba lagi.'));
        }
    })->name('auth.google.callback');

    Route::get('/auth/panel-sso', function (Request $request) {
        $token = $request->query('token');
        if (! $token) {
            return redirect('/');
        }

        $data = Cache::pull("panel_sso:{$token}");
        if (! $data || empty($data['user_id'])) {
            return redirect('/');
        }

        $user = User::find($data['user_id']);
        if (! $user || ! $user->isAdmin()) {
            return redirect('/');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect('/admin');
    })->name('auth.panel-sso');

    Route::get('/admin/orders/{order}/invoice', [ReportPrintController::class, 'invoice'])->name('admin.orders.invoice');
    Route::get('/admin/orders/{order}/invoice-pdf', [ReportPrintController::class, 'invoicePdf'])->name('admin.orders.invoice-pdf');
    Route::get('/admin/reports/print/sales', [ReportPrintController::class, 'salesReport'])->name('admin.reports.print.sales');
    Route::get('/admin/reports/print/inventory', [ReportPrintController::class, 'inventoryReport'])->name('admin.reports.print.inventory');
});
