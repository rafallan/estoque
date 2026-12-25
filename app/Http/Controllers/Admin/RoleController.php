<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public const PROTECTED_ROLE = 'Admin';

    public function index(): Response
    {
        $roles = Role::query()
            ->with('permissions:id,name')
            ->withCount('users')
            ->orderByRaw("CASE WHEN name = 'Admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'users_count' => $role->users_count,
                'is_protected' => $role->name === self::PROTECTED_ROLE,
                'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
            ]);

        $permissions = Permission::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Permission $permission): array => [
                'id' => $permission->id,
                'name' => $permission->name,
                'module' => PermissionController::resolveModule($permission->name),
            ]);

        return Inertia::render('Admin/Papeis/Index', [
            'roles' => $roles,
            'permissions' => $permissions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['required', 'string', 'exists:permissions,name'],
        ], [
            'name.unique' => 'Já existe um papel com este nome.',
        ]);

        /** @var list<string> $permissionNames */
        $permissionNames = array_values(array_unique($dados['permissions'] ?? []));

        $role = Role::query()->create([
            'name' => trim($dados['name']),
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($permissionNames);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', "Papel \"{$role->name}\" criado com sucesso.");
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['required', 'string', 'exists:permissions,name'],
        ], [
            'name.unique' => 'Já existe um papel com este nome.',
        ]);

        if ($role->name === self::PROTECTED_ROLE) {
            return back()->with('error', 'O papel supremo Admin é protegido e mantém acesso total irrestrito ao sistema.');
        }

        /** @var list<string> $permissionNames */
        $permissionNames = array_values(array_unique($dados['permissions'] ?? []));

        $role->update([
            'name' => trim($dados['name']),
        ]);

        $role->syncPermissions($permissionNames);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', "Papel \"{$role->name}\" atualizado com sucesso.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->name === self::PROTECTED_ROLE) {
            return back()->with('error', 'O papel supremo Admin não pode ser excluído.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', "Não é possível excluir o papel \"{$role->name}\" porque existem usuários vinculados a ele.");
        }

        $nome = $role->name;
        $role->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', "Papel \"{$nome}\" excluído com sucesso.");
    }
}
