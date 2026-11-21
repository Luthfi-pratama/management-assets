<?php

namespace App\Http\Controllers\Users;

use App\Enums\TechnicianField;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UserRequest;
use App\Models\Unit;
use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(private UserAccountService $accounts) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', 'all');

        $users = User::query()
            ->with(['roles:id,name', 'units:id,code,name'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('nip', 'like', "%{$search}%")))
            ->when($role !== '', fn (Builder $query) => $query->role($role))
            ->when(in_array($status, ['active', 'inactive'], true), fn (Builder $query) => $query->where('is_active', $status === 'active'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'nip' => $user->nip,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'is_locked' => $user->isLocked(),
                'must_change_password' => $user->must_change_password,
                'last_login_at' => $user->last_login_at?->toIso8601String(),
                'roles' => $user->roles->pluck('name')->values(),
                'units' => $user->units->map(fn (Unit $unit) => ['id' => $unit->id, 'code' => $unit->code, 'name' => $unit->name])->values(),
                'technician_field' => $user->technician_field?->value,
                'is_ticket_coordinator' => $user->is_ticket_coordinator,
            ]);

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => ['q' => $search, 'role' => $role, 'status' => $status],
            'options' => [
                'roles' => Role::query()->orderBy('id')->pluck('name'),
                'units' => Unit::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
                'technician_fields' => collect(TechnicianField::cases())->map(fn (TechnicianField $field) => ['value' => $field->value, 'label' => $field->label()]),
            ],
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        ['user' => $user, 'temporary_password' => $password] = $this->accounts->create($request->validated());

        return back()
            ->with('success', "Akun {$user->username} berhasil dibuat.")
            ->with('temporary_password', ['username' => $user->username, 'password' => $password]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->accounts->update($user, $request->validated(), $request->user());

        return back()->with('success', "Akun {$user->username} berhasil diperbarui.");
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $active = $request->validate(['is_active' => ['required', 'boolean']])['is_active'];

        $this->accounts->setActive($user, (bool) $active, $request->user());

        return back()->with('success', $active ? "Akun {$user->username} diaktifkan." : "Akun {$user->username} dinonaktifkan.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $password = $this->accounts->resetPassword($user, $request->user());

        return back()
            ->with('success', "Kata sandi {$user->username} berhasil direset.")
            ->with('temporary_password', ['username' => $user->username, 'password' => $password]);
    }
}
