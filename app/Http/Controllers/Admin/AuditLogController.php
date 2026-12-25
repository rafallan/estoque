<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AuditLogIndexRequest;
use App\Models\AuditLog;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    /** @var array<string, string> */
    private const ACTION_LABELS = [
        'login' => 'Login no sistema',
        'login.store' => 'Login no sistema',
        'logout' => 'Logout do sistema',
        'register.store' => 'Cadastro de conta',
        'dashboard' => 'Visualizar dashboard',
        'catalogo.index' => 'Visualizar catálogo',
        'catalogo.produtos.store' => 'Cadastrar produto',
        'catalogo.produtos.update' => 'Atualizar produto',
        'catalogo.produtos.destroy' => 'Excluir produto',
        'catalogo.categorias.store' => 'Criar categoria',
        'catalogo.categorias.destroy' => 'Excluir categoria',
        'catalogo.promocoes.store' => 'Cadastrar promoção',
        'catalogo.promocoes.destroy' => 'Remover promoção',
        'estoque.index' => 'Visualizar estoque',
        'estoque.entrada.store' => 'Registrar entrada de compra',
        'estoque.perda.store' => 'Registrar baixa por perda/avaria',
        'estoque.lotes.store' => 'Cadastrar lote',
        'estoque.lotes.destroy' => 'Remover lote',
        'pdv.index' => 'Acessar PDV',
        'pdv.caixa.abrir' => 'Abrir sessão de caixa',
        'pdv.caixa.fechar' => 'Fechar sessão de caixa',
        'pdv.caixas.store' => 'Cadastrar terminal de caixa',
        'pdv.vendas.store' => 'Finalizar venda',
        'pdv.vendas.cancelar' => 'Cancelar venda',
        'relatorios.index' => 'Visualizar relatórios',
        'acesso.usuarios.index' => 'Listar usuários',
        'acesso.usuarios.store' => 'Cadastrar usuário',
        'acesso.usuarios.update' => 'Atualizar usuário',
        'acesso.usuarios.destroy' => 'Excluir usuário',
        'acesso.papeis.index' => 'Listar papéis',
        'acesso.papeis.store' => 'Criar papel',
        'acesso.papeis.update' => 'Atualizar papel',
        'acesso.papeis.destroy' => 'Excluir papel',
        'acesso.permissoes.index' => 'Listar permissões',
        'acesso.permissoes.store' => 'Criar permissão',
        'acesso.permissoes.update' => 'Atualizar permissão',
        'acesso.permissoes.destroy' => 'Excluir permissão',
        'acesso.auditoria.index' => 'Consultar auditoria',
        'profile.edit' => 'Visualizar perfil',
        'profile.update' => 'Atualizar perfil',
        'profile.destroy' => 'Excluir conta',
        'security.edit' => 'Visualizar segurança',
        'user-password.update' => 'Alterar senha',
    ];

    public function __invoke(AuditLogIndexRequest $request): Response
    {
        $filters = $request->validated();

        $baseQuery = AuditLog::query()
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('path', 'like', "%{$search}%")
                        ->orWhere('route_name', 'like', "%{$search}%")
                        ->orWhere('user_name', 'like', "%{$search}%")
                        ->orWhere('user_email', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhere('request_id', 'like', "%{$search}%");
                });
            })
            ->when($filters['method'] ?? null, function ($query, string $method): void {
                if ($method === 'MUTATIONS') {
                    $query->where('method', '!=', 'GET');
                } else {
                    $query->where('method', $method);
                }
            })
            ->when($filters['user_id'] ?? null, fn ($query, int|string $userId) => $query->where('user_id', (int) $userId))
            ->when($filters['status_code'] ?? null, fn ($query, int|string $statusCode) => $query->where('status_code', (int) $statusCode))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('occurred_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('occurred_at', '<=', $date));

        $kpis = [
            'total' => (clone $baseQuery)->count(),
            'mutations_count' => (clone $baseQuery)->where('method', '!=', 'GET')->count(),
            'errors_count' => (clone $baseQuery)->where('status_code', '>=', 400)->count(),
            'avg_duration_ms' => (int) round((float) ((clone $baseQuery)->avg('duration_ms') ?? 0)),
        ];

        $auditLogs = (clone $baseQuery)
            ->with('user:id,name,email')
            ->latest('occurred_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(function (AuditLog $log): array {
                return [
                    'id' => $log->id,
                    'user_id' => $log->user_id,
                    'user_name' => $log->user_name,
                    'user_email' => $log->user_email,
                    'request_id' => $log->request_id,
                    'method' => $log->method,
                    'route_name' => $log->route_name,
                    'action_label' => self::resolveActionLabel($log->route_name, $log->method, $log->path),
                    'path' => $log->path,
                    'route_parameters' => $log->route_parameters,
                    'request_data' => $log->request_data,
                    'status_code' => $log->status_code,
                    'ip_address' => $log->ip_address,
                    'user_agent' => $log->user_agent,
                    'duration_ms' => $log->duration_ms,
                    'occurred_at' => $log->occurred_at->toIso8601String(),
                ];
            });

        return Inertia::render('Admin/Auditoria/Index', [
            'auditLogs' => $auditLogs,
            'kpis' => $kpis,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public static function resolveActionLabel(?string $routeName, string $method, string $path): string
    {
        if ($routeName !== null && isset(self::ACTION_LABELS[$routeName])) {
            return self::ACTION_LABELS[$routeName];
        }

        if ($path === '/login' && $method === 'POST') {
            return 'Login no sistema';
        }

        if ($path === '/logout' && $method === 'POST') {
            return 'Logout do sistema';
        }

        return match ($method) {
            'GET' => 'Consulta / Visualização',
            'POST' => 'Criação / Ação',
            'PUT', 'PATCH' => 'Atualização de registro',
            'DELETE' => 'Exclusão de registro',
            default => $method,
        };
    }
}
