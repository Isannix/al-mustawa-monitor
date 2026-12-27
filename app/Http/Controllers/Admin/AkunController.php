<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AkunController extends Controller
{
    public function index(Request $request): View
    {
        $role = $request->query('role', 'Semua');
        $status = $request->query('status', 'Semua');
        $q = trim((string) $request->query('q', ''));

        $accounts = User::with(['guru.waliKelas', 'anakList.kelas'])
            ->when($role !== 'Semua', fn ($query) => $query->where('role', $role))
            ->when($status === 'Aktif', fn ($query) => $query->where('is_active', true))
            ->when($status === 'Nonaktif', fn ($query) => $query->where('is_active', false))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('username', 'like', "%{$q}%")
                        ->orWhere('nama', 'like', "%{$q}%")
                        ->orWhere('role', 'like', "%{$q}%");
                });
            })
            ->orderByRaw("FIELD(role, 'admin', 'guru', 'wali')")
            ->orderBy('username')
            ->paginate(25)
            ->withQueryString();

        return view('admin.akun', [
            'accounts' => $accounts,
            'totalAkun' => User::count(),
            'role' => $role,
            'status' => $status,
            'q' => $q,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
        ]);

        $tempPass = 'Admin' . Str::random(4) . '!';
        $user = User::create([
            'username' => trim($data['username']),
            'password' => Hash::make($tempPass),
            'nama' => trim($data['nama']),
            'role' => 'admin',
            'is_active' => true,
            'must_change_password' => true,
        ]);

        AuditLog::record('CREATE_ADMIN', 'users', $user->id, null, ['username' => $user->username], $request);

        return back()->with('toast', "Akun admin {$user->username} dibuat. Sandi sementara: {$tempPass}");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ((int) $user->id === (int) $request->user()->id) {
            return back()->withErrors(['akun' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $old = ['is_active' => $user->is_active];
        $user->update(['is_active' => ! $user->is_active]);

        AuditLog::record('TOGGLE_USER_ACTIVE', 'users', $user->id, $old, ['is_active' => $user->is_active], $request);

        return back()->with('toast', "Akun {$user->username} " . ($user->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $tempPass = 'Almustawa' . random_int(100, 999);
        $user->update([
            'password' => Hash::make($tempPass),
            'must_change_password' => true,
        ]);

        AuditLog::record('RESET_PASSWORD', 'users', $user->id, null, ['username' => $user->username], $request);

        return back()->with('toast', "Sandi {$user->username} direset menjadi: {$tempPass} (wajib diganti saat login).");
    }
}
