<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        // Catálogo
        'view_produtos',
        'create_produtos',
        'edit_produtos',
        'delete_produtos',
        'manage_promocoes',
        // Estoque
        'view_estoque',
        'add_estoque_entrada',
        'add_estoque_perda',
        'manage_lotes',
        // PDV (Frente de Caixa)
        'operate_pdv',
        'cancel_venda',
        'apply_custom_discount',
        // Relatórios
        'view_relatorio_vendas',
        'view_relatorio_estoque',
        // Administrativo (exclusivo do papel supremo Admin)
        'manage_users',
        'manage_roles',
        'manage_permissions',
        'view_auditoria',
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        // 1. Admin (Dono/Administrador) - Acesso total irrestrito
        $adminRole = Role::findOrCreate('Admin', 'web');
        $adminRole->syncPermissions(self::PERMISSIONS);

        // 2. Gerente - Loja, catálogo, preços, promoções, relatórios, PDV e cancelamentos
        $gerenteRole = Role::findOrCreate('Gerente', 'web');
        $gerenteRole->syncPermissions([
            'view_produtos',
            'create_produtos',
            'edit_produtos',
            'delete_produtos',
            'manage_promocoes',
            'view_estoque',
            'add_estoque_entrada',
            'add_estoque_perda',
            'manage_lotes',
            'operate_pdv',
            'cancel_venda',
            'apply_custom_discount',
            'view_relatorio_vendas',
            'view_relatorio_estoque',
        ]);

        // 3. Estoquista - Focado no back-office (recebimento, lotes, perdas, alertas)
        $estoquistaRole = Role::findOrCreate('Estoquista', 'web');
        $estoquistaRole->syncPermissions([
            'view_produtos',
            'view_estoque',
            'add_estoque_entrada',
            'add_estoque_perda',
            'manage_lotes',
        ]);

        // 4. Operador de Caixa - Focado estritamente na Frente de Caixa (PDV)
        $operadorRole = Role::findOrCreate('Operador de Caixa', 'web');
        $operadorRole->syncPermissions([
            'operate_pdv',
        ]);

        // Criar um usuário de teste para cada papel
        $usuariosTeste = [
            [
                'name' => 'Administrador Geral',
                'email' => 'admin@supermercado.com',
                'role' => 'Admin',
            ],
            [
                'name' => 'Carlos Gerente',
                'email' => 'gerente@supermercado.com',
                'role' => 'Gerente',
            ],
            [
                'name' => 'Marcos Estoquista',
                'email' => 'estoquista@supermercado.com',
                'role' => 'Estoquista',
            ],
            [
                'name' => 'Ana Operadora de Caixa',
                'email' => 'caixa@supermercado.com',
                'role' => 'Operador de Caixa',
            ],
        ];

        foreach ($usuariosTeste as $dados) {
            $user = User::query()->updateOrCreate(
                ['email' => $dados['email']],
                [
                    'name' => $dados['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
            $user->syncRoles([$dados['role']]);
        }

        // Garantir que o usuário cadastrado pelo proprietário esteja verificado e com perfil Admin
        $usuarioProprietario = User::query()->where('email', 'rafallan.batalha@gmail.com')->first();
        if ($usuarioProprietario !== null) {
            $usuarioProprietario->update([
                'email_verified_at' => $usuarioProprietario->email_verified_at ?? now(),
            ]);
            if ($usuarioProprietario->roles()->count() === 0) {
                $usuarioProprietario->assignRole('Admin');
            }
        }
    }
}
