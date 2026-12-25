<?php

namespace Tests\Feature;

use App\Actions\Auditing\RecordHttpAudit;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessManagementAndAuditTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_secao_gestao_de_acesso_e_exclusiva_do_papel_supremo_admin(): void
    {
        // Convidado é redirecionado para login
        $this->get('/acesso/auditoria')->assertRedirect('/login');

        $gerente = User::query()->where('email', 'gerente@supermercado.com')->firstOrFail();
        $estoquista = User::query()->where('email', 'estoquista@supermercado.com')->firstOrFail();
        $operador = User::query()->where('email', 'caixa@supermercado.com')->firstOrFail();

        // Mesmo que um Gerente receba acidentalmente permissões administrativas diretas,
        // o acesso à Gestão de Acesso continua bloqueado porque a rota exige role:Admin.
        $gerente->givePermissionTo(['manage_users', 'manage_roles', 'manage_permissions', 'view_auditoria']);

        $rotas = [
            '/usuarios',
            '/acesso/usuarios',
            '/acesso/papeis',
            '/acesso/permissoes',
            '/acesso/auditoria',
        ];

        foreach ([$gerente, $estoquista, $operador] as $user) {
            foreach ($rotas as $rota) {
                $this->actingAs($user)->get($rota)->assertForbidden();
            }
        }

        // Admin acessa todas as páginas sem bloqueio e /usuarios redireciona para /acesso/usuarios
        $admin = User::query()->where('email', 'admin@supermercado.com')->firstOrFail();
        $this->actingAs($admin)->get('/usuarios')->assertRedirect('/acesso/usuarios');
        $this->actingAs($admin)->get('/acesso/usuarios')->assertOk()->assertInertia(
            fn (Assert $page) => $page->component('Admin/Usuarios/Index')->where('auth.is_admin', true)
        );
        $this->actingAs($admin)->get('/acesso/papeis')->assertOk()->assertInertia(
            fn (Assert $page) => $page->component('Admin/Papeis/Index')
        );
        $this->actingAs($admin)->get('/acesso/permissoes')->assertOk()->assertInertia(
            fn (Assert $page) => $page->component('Admin/Permissoes/Index')
        );
        $this->actingAs($admin)->get('/acesso/auditoria')->assertOk()->assertInertia(
            fn (Assert $page) => $page->component('Admin/Auditoria/Index')
        );
    }

    public function test_admin_gerencia_usuarios_e_nao_pode_excluir_a_si_mesmo_ou_remover_proprio_admin(): void
    {
        $admin = User::query()->where('email', 'admin@supermercado.com')->firstOrFail();

        $this->actingAs($admin)->post('/acesso/usuarios', [
            'name' => 'Novo Supervisor',
            'email' => 'supervisor.teste@supermercado.com',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
            'roles' => ['Gerente', 'Estoquista'],
        ])->assertRedirect();

        $novo = User::query()->where('email', 'supervisor.teste@supermercado.com')->firstOrFail();
        $this->assertTrue($novo->hasRole('Gerente'));
        $this->assertTrue($novo->hasRole('Estoquista'));

        // Não pode remover o próprio papel Admin
        $this->actingAs($admin)->put("/acesso/usuarios/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'roles' => ['Gerente'],
        ])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->hasRole('Admin'));

        // Não pode excluir a si mesmo
        $this->actingAs($admin)->delete("/acesso/usuarios/{$admin->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Atualizar e excluir usuário criado
        $this->actingAs($admin)->put("/acesso/usuarios/{$novo->id}", [
            'name' => 'Supervisor Editado',
            'email' => 'supervisor.teste@supermercado.com',
            'roles' => ['Estoquista'],
        ])->assertRedirect();
        $this->assertFalse($novo->fresh()->hasRole('Gerente'));
        $this->assertTrue($novo->fresh()->hasRole('Estoquista'));

        $this->actingAs($admin)->delete("/acesso/usuarios/{$novo->id}")->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $novo->id]);
    }

    public function test_admin_gerencia_papeis_e_papel_supremo_admin_e_protegido(): void
    {
        $admin = User::query()->where('email', 'admin@supermercado.com')->firstOrFail();
        $adminRole = Role::query()->where('name', 'Admin')->firstOrFail();

        // Papel Admin não pode ser renomeado nem excluído
        $this->actingAs($admin)->put("/acesso/papeis/{$adminRole->id}", [
            'name' => 'OutroNome',
            'permissions' => [],
        ])->assertSessionHas('error');
        $this->assertEquals('Admin', $adminRole->fresh()->name);

        $this->actingAs($admin)->delete("/acesso/papeis/{$adminRole->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('roles', ['name' => 'Admin']);

        // Criar papel personalizado
        $this->actingAs($admin)->post('/acesso/papeis', [
            'name' => 'Fiscal de Caixa',
            'permissions' => ['operate_pdv', 'view_produtos'],
        ])->assertRedirect();

        $fiscal = Role::query()->where('name', 'Fiscal de Caixa')->firstOrFail();
        $this->assertTrue($fiscal->hasPermissionTo('operate_pdv'));

        // Atualizar papel personalizado
        $this->actingAs($admin)->put("/acesso/papeis/{$fiscal->id}", [
            'name' => 'Fiscal Senior',
            'permissions' => ['operate_pdv', 'cancel_venda'],
        ])->assertRedirect();
        $this->assertEquals('Fiscal Senior', $fiscal->fresh()->name);
        $this->assertTrue($fiscal->fresh()->hasPermissionTo('cancel_venda'));

        // Excluir papel personalizado sem usuários vinculados
        $this->actingAs($admin)->delete("/acesso/papeis/{$fiscal->id}")->assertRedirect();
        $this->assertDatabaseMissing('roles', ['id' => $fiscal->id]);
    }

    public function test_admin_gerencia_permissoes_e_novas_permissoes_sao_concedidas_ao_admin(): void
    {
        $admin = User::query()->where('email', 'admin@supermercado.com')->firstOrFail();
        $systemPerm = Permission::query()->where('name', 'view_auditoria')->firstOrFail();

        // Permissão de sistema é protegida
        $this->actingAs($admin)->put("/acesso/permissoes/{$systemPerm->id}", [
            'name' => 'auditoria_modificada',
        ])->assertSessionHas('error');
        $this->actingAs($admin)->delete("/acesso/permissoes/{$systemPerm->id}")->assertSessionHas('error');

        // Criar permissão personalizada -> automaticamente atribuída ao papel Admin
        $this->actingAs($admin)->post('/acesso/permissoes', [
            'name' => 'export_auditoria_csv',
        ])->assertRedirect();

        $customPerm = Permission::query()->where('name', 'export_auditoria_csv')->firstOrFail();
        $adminRole = Role::query()->where('name', 'Admin')->firstOrFail();
        $this->assertTrue($adminRole->hasPermissionTo($customPerm));

        // Renomear e excluir permissão personalizada
        $this->actingAs($admin)->put("/acesso/permissoes/{$customPerm->id}", [
            'name' => 'export_auditoria_pdf',
        ])->assertRedirect();
        $this->assertEquals('export_auditoria_pdf', $customPerm->fresh()->name);

        $this->actingAs($admin)->delete("/acesso/permissoes/{$customPerm->id}")->assertRedirect();
        $this->assertDatabaseMissing('permissions', ['id' => $customPerm->id]);
    }

    public function test_middleware_auditoria_grava_acoes_no_banco_e_oculta_campos_sensiveis(): void
    {
        $admin = User::query()->where('email', 'admin@supermercado.com')->firstOrFail();
        $gerente = User::query()->where('email', 'gerente@supermercado.com')->firstOrFail();

        // Requisição GET não armazena payload
        $this->actingAs($admin)->get('/dashboard?filtro=abc')->assertOk();

        $getLog = AuditLog::query()
            ->where('user_id', $admin->id)
            ->where('path', '/dashboard')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('GET', $getLog->method);
        $this->assertSame(200, $getLog->status_code);
        $this->assertNull($getLog->request_data);
        $this->assertSame($admin->email, $getLog->user_email);

        // Requisição POST sanitiza senhas e tokens e registra metadados de arquivo
        $this->actingAs($admin)->post('/acesso/usuarios', [
            'name' => 'Auditado Teste',
            'email' => 'auditado@supermercado.com',
            'password' => 'SuperSenha123!',
            'password_confirmation' => 'SuperSenha123!',
            'roles' => ['Estoquista'],
            'comprovante' => UploadedFile::fake()->create('doc.pdf', 12, 'application/pdf'),
        ])->assertRedirect();

        $postLog = AuditLog::query()
            ->where('user_id', $admin->id)
            ->where('method', 'POST')
            ->where('path', '/acesso/usuarios')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('[REDACTED]', $postLog->request_data['password'] ?? null);
        $this->assertSame('[REDACTED]', $postLog->request_data['password_confirmation'] ?? null);
        $this->assertSame('auditado@supermercado.com', $postLog->request_data['email'] ?? null);
        $this->assertSame('doc.pdf', $postLog->request_data['comprovante']['name'] ?? null);

        // Tentativa negada (403) também é auditada
        $this->actingAs($gerente)->get('/acesso/auditoria')->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $gerente->id,
            'path' => '/acesso/auditoria',
            'status_code' => 403,
        ]);

        // Filtros da tela de auditoria (ex: somente alterações e busca por rota)
        $this->actingAs($admin)->get('/acesso/auditoria?method=MUTATIONS&search=/acesso/usuarios&user_id='.$admin->id)->assertOk()->assertInertia(
            fn (Assert $page) => $page
                ->component('Admin/Auditoria/Index')
                ->where('kpis.mutations_count', fn (int $count): bool => $count >= 1)
                ->has('auditLogs.data', fn (Assert $rows) => $rows->each(
                    fn (Assert $row) => $row->where('method', fn (string $m): bool => $m !== 'GET')->etc()
                ))
        );

        // Falha no serviço de auditoria não deve derrubar a requisição do usuário
        $this->mock(RecordHttpAudit::class)
            ->shouldReceive('execute')
            ->once()
            ->andThrow(new RuntimeException('Falha simulada no log de auditoria'));

        $this->actingAs($admin)->get('/dashboard')->assertOk();
    }
}
