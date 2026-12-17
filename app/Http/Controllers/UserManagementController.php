<?php

namespace App\Http\Controllers;

use App\Models\RoleMenuPermission;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index()
    {
        $users = User::orderByRaw("
            CASE role
                WHEN 'ADMINISTRATOR' THEN 1
                WHEN 'ADMIN_UTAMA' THEN 2
                WHEN 'ADMIN' THEN 3
                WHEN 'CREW' THEN 4
                ELSE 5
            END
        ")->orderBy('name')->get();

        return view('users.index', [
            'users'            => $users,
            'roles'            => User::ROLES,
            'availableMenus'   => User::AVAILABLE_MENUS,
            'defaultRoleMenus' => User::DEFAULT_ROLE_MENUS,
            'roleMenuMap'      => RoleMenuPermission::map(),
        ]);
    }

    public function roleMenus()
    {
        $groupedMenus = collect(User::AVAILABLE_MENUS)
            ->groupBy('group');

        return view('users.role-menus', [
            'roles'        => User::ROLES,
            'crudRoles'    => User::CRUD_ROLES,
            'groupedMenus' => $groupedMenus,
            'roleMenuMap'  => RoleMenuPermission::map(),
        ]);
    }

    public function updateRoleMenus(Request $request)
    {
        abort_unless(
            $request->user()->isAdministrator(),
            403,
            'Hanya Administrator yang dapat mengatur akses menu setiap role.'
        );

        $validMenuKeys = array_keys(User::AVAILABLE_MENUS);

        $validated = $request->validate([
            'menus'     => ['nullable', 'array'],
            'menus.*'   => ['nullable', 'array'],
            'menus.*.*' => [Rule::in($validMenuKeys)],
        ]);

        $submitted = $validated['menus'] ?? [];

        foreach (array_keys(User::ROLES) as $roleKey) {
            if ($roleKey === User::ROLE_ADMINISTRATOR) {
                $allowed = $validMenuKeys;
            } else {
                // Menu Manajemen User & Akses Menu dikunci khusus Administrator
                $raw = array_values(array_unique($submitted[$roleKey] ?? []));
                $allowed = array_values(array_filter($raw, fn(string $k) => $k !== 'users'));
            }

            $permission = RoleMenuPermission::withTrashed()->updateOrCreate(
                ['role' => $roleKey],
                [
                    'allowed_menus' => $allowed,
                    'updated_by'    => $request->user()->id,
                ]
            );

            if ($permission->trashed()) {
                $permission->restore();
            }
        }

        RoleMenuPermission::flushCache();

        return back()->with('success', 'Pengaturan akses menu untuk seluruh role berhasil disimpan.');
    }


    public function store(Request $request)
    {
        abort_unless($request->user()->isAdministrator(), 403, 'Hanya Administrator yang dapat menambah user.');

        $validRoles = array_keys(User::ROLES);

        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'username'  => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password'  => ['required', 'string', 'min:6'],
            'role'      => ['required', Rule::in($validRoles)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        User::create([
            'name'          => $validated['name'],
            'username'      => strtolower($validated['username']),
            'password'      => Hash::make($validated['password']),
            'role'          => $validated['role'],
            'allowed_menus' => null,
            'is_active'     => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Akun {$validated['name']} berhasil dibuat. Menu tampil otomatis mengikuti pengaturan role.");
    }

    public function update(Request $request, User $user)
    {
        abort_unless($request->user()->isAdministrator(), 403, 'Hanya Administrator yang dapat mengubah user.');

        $validRoles = array_keys(User::ROLES);

        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'username'  => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users,username')->ignore($user->id)],
            'password'  => ['nullable', 'string', 'min:6'],
            'role'      => ['required', Rule::in($validRoles)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isSelf   = (string) $request->user()->id === (string) $user->id;
        $newRole  = $isSelf ? $user->normalizedRole() : $validated['role'];
        $isActive = $isSelf ? true : $request->boolean('is_active', false);

        $updateData = [
            'name'      => $validated['name'],
            'username'  => strtolower($validated['username']),
            'role'      => $newRole,
            'is_active' => $isActive,
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        return back()->with('success', "Perubahan akun {$user->name} berhasil disimpan.");
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($request->user()->isAdministrator(), 403, 'Hanya Administrator yang dapat menghapus user.');

        if ((string) $user->id === (string) $request->user()->id) {
            return back()->withErrors([
                'user' => 'Anda tidak dapat menghapus atau menonaktifkan akun yang sedang digunakan login.',
            ]);
        }

        $name = $user->name;
        $user->is_active = false;
        $user->save();
        $user->delete();

        return back()->with('success', "Akun {$name} berhasil dihapus sementara (soft delete). Riwayat shift & transaksi tetap aman.");
    }

    public function restore(Request $request, string $id)
    {
        abort_unless($request->user()->isAdministrator(), 403, 'Hanya Administrator yang dapat memulihkan user.');

        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();
        $user->is_active = true;
        $user->save();

        return back()->with('success', "Akun {$user->name} berhasil dipulihkan dan diaktifkan kembali.");
    }


    private function deactivateOrRejectUser(User $user)
    {
        if (Schema::hasColumn('users', 'is_active')) {
            $user->is_active = false;
            $user->save();

            return back()->with(
                'success',
                "Akun {$user->name} memiliki riwayat shift/transaksi sehingga otomatis dinonaktifkan (tidak dihapus permanen) agar data laporan tetap aman."
            );
        }

        return back()->withErrors([
            'user' => "Akun {$user->name} tidak dapat dihapus karena sudah tercatat pada riwayat shift atau transaksi.",
        ]);
    }
}
