<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $moduleFilter = trim((string) $request->query('module', ''));

        $todasPermissoes = Permission::query()
            ->with('roles:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Permission $permission): array => [
                'id' => $permission->id,
                'name' => $permission->name,
                'guard_name' => $permission->guard_name,
                'module' => self::resolveModule($permission->name),
                'is_system' => in_array($permission->name, RolesAndPermissionsSeeder::PERMISSIONS, true),
                'roles' => $permission->roles->pluck('name')->sort()->values()->all(),
                'roles_count' => $permission->roles->count(),
            ]);

        $modules = $todasPermissoes
            ->pluck('module')
            ->unique()
            ->sort()
            ->values()
            ->all();

        $permissions = $todasPermissoes
            ->when($search !== '', fn ($col) => $col->filter(
                fn (array $item): bool => str_contains(strtolower($item['name']), strtolower($search))
                    || str_contains(strtolower($item['module']), strtolower($search))
            ))
            ->when($moduleFilter !== '', fn ($col) => $col->filter(
                fn (array $item): bool => $item['module'] === $moduleFilter
            ))
            ->values()
            ->all();

        return Inertia::render('Admin/Permissoes/Index', [
            'permissions' => $permissions,
            'modules' => $modules,
            'totalCount' => $todasPermissoes->count(),
            'filters' => [
                'search' => $search !== '' ? $search : null,
                'module' => $moduleFilter !== '' ? $moduleFilter : null,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_.-]*$/', 'unique:permissions,name'],
        ], [
            'name.regex' => 'Use apenas letras minúsculas, números, underline (_), ponto (.) ou hífen (-), iniciando com letra.',
            'name.unique' => 'Já existe uma permissão com este nome.',
        ]);

        $permission = Permission::query()->create([
            'name' => $dados['name'],
            'guard_name' => 'web',
        ]);

        // Garante que o papel supremo Admin sempre receba novas permissões automaticamente
        $adminRole = Role::query()->where('name', 'Admin')->where('guard_name', 'web')->first();
        if ($adminRole !== null) {
            $adminRole->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', "Permissão \"{$permission->name}\" criada e vinculada automaticamente ao papel Admin.");
    }

    public function update(Request $request, Permission $permission): RedirectResponse
    {
        if (in_array($permission->name, RolesAndPermissionsSeeder::PERMISSIONS, true)) {
            return back()->with('error', "A permissão de sistema \"{$permission->name}\" não pode ser renomeada, pois protege rotas internas.");
        }

        $dados = $request->validate([
            'name' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_.-]*$/', Rule::unique('permissions', 'name')->ignore($permission->id)],
        ], [
            'name.regex' => 'Use apenas letras minúsculas, números, underline (_), ponto (.) ou hífen (-), iniciando com letra.',
            'name.unique' => 'Já existe uma permissão com este nome.',
        ]);

        $permission->update([
            'name' => $dados['name'],
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', "Permissão atualizada para \"{$permission->name}\".");
    }

    public function destroy(Permission $permission): RedirectResponse
    {
        if (in_array($permission->name, RolesAndPermissionsSeeder::PERMISSIONS, true)) {
            return back()->with('error', "A permissão de sistema \"{$permission->name}\" não pode ser excluída.");
        }

        try {
            $nome = $permission->name;
            $permission->roles()->detach();
            $permission->delete();
        } catch (QueryException) {
            return back()->with('error', 'Não é possível excluir esta permissão, pois ela está em uso.');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', "Permissão \"{$nome}\" excluída com sucesso.");
    }

    public static function resolveModule(string $permissionName): string
    {
        return match ($permissionName) {
            'view_produtos', 'create_produtos', 'edit_produtos', 'delete_produtos', 'manage_promocoes' => 'Catálogo',
            'view_estoque', 'add_estoque_entrada', 'add_estoque_perda', 'manage_lotes' => 'Estoque',
            'operate_pdv', 'cancel_venda', 'apply_custom_discount' => 'PDV (Frente de Caixa)',
            'view_relatorio_vendas', 'view_relatorio_estoque' => 'Relatórios',
            'manage_users', 'manage_roles', 'manage_permissions', 'view_auditoria' => 'Gestão de Acesso',
            default => 'Personalizadas',
        };
    }
}
