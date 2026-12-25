<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CashierManagementController extends Controller
{
    public function index(): View
    {
        return view('admin.cashiers', ['cashiers' => User::query()->where('role', 'cashier')->orderBy('name')->paginate(35)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'alpha_dash', 'max:100', Rule::unique('users', 'username')],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $cashier = User::query()->create([
                'name' => $data['name'], 'username' => $data['username'], 'password' => Hash::make($data['password']),
                'role' => 'cashier', 'is_active' => true,
            ]);
            AuditLog::query()->create([
                'user_id' => $request->user()->id, 'action' => 'cashier.created', 'model_type' => User::class, 'model_id' => $cashier->id,
                'new_values' => $cashier->only(['id', 'name', 'username', 'role', 'is_active']), 'description' => 'Akun kasir dibuat.',
            ]);
        });

        return back()->with('success', 'Akun kasir berhasil dibuat.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'cashier', 404);
        $wasActive = $user->is_active;

        DB::transaction(function () use ($request, $user, $wasActive): void {
            $user->update(['is_active' => ! $wasActive]);
            AuditLog::query()->create([
                'user_id' => $request->user()->id, 'action' => 'cashier.status_updated', 'model_type' => User::class, 'model_id' => $user->id,
                'old_values' => ['is_active' => $wasActive], 'new_values' => ['is_active' => $user->is_active], 'description' => 'Status akun kasir diperbarui.',
            ]);
        });

        return back()->with('success', 'Status akun kasir berhasil diperbarui.');
    }
}
