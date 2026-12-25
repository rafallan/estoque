<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $usuarios = User::query()
            ->with('roles:id,name')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($roleFilter !== '', function ($query) use ($roleFilter): void {
                $query->whereHas('roles', fn ($q) => $q->where('name', $roleFilter));
            })
            ->orderBy('name')
            ->get()
            ->map(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'roles' => $u->roles->pluck('name')->values()->all(),
                'is_admin' => $u->hasRole('Admin'),
                'is_current' => $u->id === $request->user()?->id,
                'created_at' => $u->created_at?->format('d/m/Y H:i'),
            ]);

        $roles = Role::query()
            ->withCount('permissions')
            ->orderByRaw("CASE WHEN name = 'Admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get()
            ->map(fn (Role $r): array => [
                'id' => $r->id,
                'name' => $r->name,
                'permissions_count' => $r->permissions_count,
            ]);

        return Inertia::render('Admin/Usuarios/Index', [
            'usuarios' => $usuarios,
            'roles' => $roles,
            'filters' => [
                'search' => $search !== '' ? $search : null,
                'role' => $roleFilter !== '' ? $roleFilter : null,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', 'string', 'exists:roles,name'],
        ], [
            'roles.required' => 'Selecione pelo menos um papel para o usuário.',
            'roles.min' => 'Selecione pelo menos um papel para o usuário.',
            'password.confirmed' => 'A confirmação de senha não confere.',
        ]);

        /** @var list<string> $roleNames */
        $roleNames = array_values(array_unique($dados['roles']));

        $user = User::query()->create([
            'name' => $dados['name'],
            'email' => $dados['email'],
            'password' => Hash::make($dados['password']),
            'email_verified_at' => now(),
        ]);

        $user->syncRoles($roleNames);

        return back()->with('success', "Usuário \"{$user->name}\" cadastrado com sucesso.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', 'string', 'exists:roles,name'],
        ], [
            'roles.required' => 'Selecione pelo menos um papel para o usuário.',
            'roles.min' => 'Selecione pelo menos um papel para o usuário.',
            'password.confirmed' => 'A confirmação de senha não confere.',
        ]);

        /** @var list<string> $roleNames */
        $roleNames = array_values(array_unique($dados['roles']));
        $mantemAdmin = in_array('Admin', $roleNames, true);

        if ($user->id === $request->user()?->id && ! $mantemAdmin) {
            return back()->with('error', 'Você não pode remover seu próprio papel de administrador supremo (Admin).');
        }

        if ($user->hasRole('Admin') && ! $mantemAdmin && $this->contarAdmins() <= 1) {
            return back()->with('error', 'O sistema precisa manter pelo menos um usuário com o papel Admin.');
        }

        $updateData = [
            'name' => $dados['name'],
            'email' => $dados['email'],
        ];

        if (! empty($dados['password'])) {
            $updateData['password'] = Hash::make($dados['password']);
        }

        $user->update($updateData);
        $user->syncRoles($roleNames);

        return back()->with('success', "Usuário \"{$user->name}\" atualizado com sucesso.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return back()->with('error', 'Você não pode excluir sua própria conta.');
        }

        if ($user->hasRole('Admin') && $this->contarAdmins() <= 1) {
            return back()->with('error', 'Não é possível excluir o único administrador supremo (Admin) do sistema.');
        }

        if ($user->sessoesCaixa()->exists()) {
            return back()->with('error', 'Não é possível excluir este usuário pois ele possui sessões de caixa vinculadas.');
        }

        $nome = $user->name;
        $user->delete();

        return back()->with('success', "Usuário \"{$nome}\" excluído com sucesso.");
    }

    private function contarAdmins(): int
    {
        return User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', 'Admin'))
            ->count();
    }
}
