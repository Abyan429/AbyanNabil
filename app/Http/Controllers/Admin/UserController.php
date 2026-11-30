<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'role' => ['nullable', 'string', Rule::in(array_column(UserRole::cases(), 'value'))],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $query = User::query()
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['role'] ?? null, fn (Builder $query, string $role): Builder => $query->where('role', $role));

        if (isset($filters['is_active'])) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        $users = (clone $query)->orderBy('name')->paginate(15)->withQueryString();

        $metrics = [
            'total' => User::query()->count(),
            'active' => User::query()->where('is_active', true)->count(),
            'staff' => User::query()->whereIn('role', UserRole::staffValues())->count(),
            'super_admins' => $this->superAdminCount(),
        ];

        $roles = UserRole::options();

        return view('admin.users.index', compact('users', 'filters', 'metrics', 'roles'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        $user = new User(['is_active' => true]);
        $roles = UserRole::options();

        return view('admin.users.create', compact('user', 'roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => UserRole::from($data['role']),
            'phone' => $data['phone'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        return redirect()->route('admin.users.show', $user)->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->load('permissions');

        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $roles = UserRole::options();

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->validated();
        $role = UserRole::from($data['role']);
        $isActive = (bool) ($data['is_active'] ?? false);
        $actor = $request->user();

        if ($actor instanceof User && $user->is($actor) && ($role !== UserRole::SuperAdmin || ! $isActive)) {
            return redirect()->back()->withInput()->with('error', 'Super admin tidak dapat menonaktifkan atau menurunkan perannya sendiri.');
        }

        if ($user->hasRole(UserRole::SuperAdmin) && ($role !== UserRole::SuperAdmin || ! $isActive) && $this->superAdminCount() <= 1) {
            return redirect()->back()->withInput()->with('error', 'Minimal harus ada satu super admin aktif.');
        }

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $role,
            'phone' => $data['phone'] ?? null,
            'is_active' => $isActive,
        ]);

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return redirect()->route('admin.users.show', $user)->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $actor = auth()->user();

        if ($actor instanceof User && $user->is($actor)) {
            return redirect()->back()->with('error', 'Akun sendiri tidak dapat dihapus.');
        }

        if ($user->hasRole(UserRole::SuperAdmin) && $this->superAdminCount() <= 1) {
            return redirect()->back()->with('error', 'Super admin terakhir tidak dapat dihapus.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil dihapus.');
    }

    private function superAdminCount(): int
    {
        return User::query()->where('role', UserRole::SuperAdmin->value)->count();
    }
}
