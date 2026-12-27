<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('auth.login', [
            'stats' => [
                'kelas' => Kelas::count(),
                'siswa' => Siswa::where('is_active', true)->count(),
                'guru' => Guru::count(),
                'ekskul' => Ekstrakurikuler::where('is_active', true)->count(),
            ],
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::where('username', trim($credentials['username']))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            AuditLog::record('LOGIN_FAILED', 'users', $user?->id, null, [
                'username' => trim($credentials['username']),
            ], $request);

            return back()
                ->withInput($request->only('username', 'remember'))
                ->withErrors(['username' => 'Username atau kata sandi tidak sesuai.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Akun dinonaktifkan. Silakan hubungi admin madrasah.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->update(['last_login_at' => now()]);
        AuditLog::record('LOGIN_SUCCESS', 'users', $user->id, null, ['role' => $user->role], $request);

        if ($user->must_change_password) {
            return redirect()->route('password.force.show');
        }

        return $this->redirectByRole($user)->with('toast', 'Selamat datang, ' . $user->nama);
    }

    public function showForcePassword(): View
    {
        return view('auth.force-password');
    }

    public function updateForcePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ]);

        AuditLog::record('CHANGE_INITIAL_PASSWORD', 'users', $user->id);

        return $this->redirectByRole($user)->with('toast', 'Kata sandi berhasil diperbarui.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $nama = $request->user()?->nama;
        AuditLog::record('LOGOUT', 'users', $request->user()?->id, null, null, $request);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('toast', 'Anda telah keluar' . ($nama ? " ({$nama})" : '') . '.');
    }

    private function redirectByRole(User $user): RedirectResponse
    {
        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'guru' => redirect()->route('guru.dashboard'),
            'wali' => redirect()->route('wali.monitoring'),
            default => redirect()->route('login'),
        };
    }
}
