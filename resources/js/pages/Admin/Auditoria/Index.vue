<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Activity,
    AlertTriangle,
    Check,
    Clock,
    Code2,
    Copy,
    Eye,
    FilePenLine,
    Globe,
    ScrollText,
    Search,
    ShieldCheck,
    User as UserIcon,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Pagination from '@/components/Pagination.vue';
import type { PaginationLink } from '@/components/Pagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

interface AuditLogItem {
    id: number;
    user_id: number | null;
    user_name: string | null;
    user_email: string | null;
    request_id: string;
    method: string;
    route_name: string | null;
    action_label: string;
    path: string;
    route_parameters: Record<string, unknown> | null;
    request_data: Record<string, unknown> | null;
    status_code: number;
    ip_address: string | null;
    user_agent: string | null;
    duration_ms: number;
    occurred_at: string;
}

const props = defineProps<{
    auditLogs: {
        data: AuditLogItem[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    kpis: {
        total: number;
        mutations_count: number;
        errors_count: number;
        avg_duration_ms: number;
    };
    users: Array<{ id: number; name: string }>;
    filters: Record<string, string | number | null>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Gestão de Acesso', href: '/acesso/usuarios' },
            { title: 'Auditoria', href: '/acesso/auditoria' },
        ],
    },
});

const search = ref(String(props.filters.search ?? ''));
const method = ref(String(props.filters.method ?? 'all'));
const userId = ref(String(props.filters.user_id ?? 'all'));
const statusCode = ref(String(props.filters.status_code ?? ''));
const dateFrom = ref(String(props.filters.date_from ?? ''));
const dateTo = ref(String(props.filters.date_to ?? ''));

const selectedLog = ref<AuditLogItem | null>(null);
const isDetailOpen = ref(false);
const copiedField = ref<string | null>(null);

const activeFilterCount = computed(() => {
    let count = 0;
    if (search.value.trim()) {
        count++;
    }
    if (method.value && method.value !== 'all') {
        count++;
    }
    if (userId.value && userId.value !== 'all') {
        count++;
    }
    if (statusCode.value) {
        count++;
    }
    if (dateFrom.value) {
        count++;
    }
    if (dateTo.value) {
        count++;
    }
    return count;
});

const hasActiveFilters = computed(() => activeFilterCount.value > 0);

function applyFilters(): void {
    router.get(
        '/acesso/auditoria',
        {
            search: search.value.trim() || undefined,
            method: method.value === 'all' ? undefined : method.value,
            user_id: userId.value === 'all' ? undefined : userId.value,
            status_code: statusCode.value || undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function clearFilters(): void {
    search.value = '';
    method.value = 'all';
    userId.value = 'all';
    statusCode.value = '';
    dateFrom.value = '';
    dateTo.value = '';
    applyFilters();
}

function openDetail(log: AuditLogItem): void {
    selectedLog.value = log;
    isDetailOpen.value = true;
}

async function copyToClipboard(text: string, field: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(text);
        copiedField.value = field;
        setTimeout(() => {
            if (copiedField.value === field) {
                copiedField.value = null;
            }
        }, 2000);
    } catch {
        // Ignora erro de clipboard em contextos restritos
    }
}

function methodClass(httpMethod: string): string {
    const classes: Record<string, string> = {
        GET: 'border-sky-500/40 bg-sky-500/10 text-sky-700 dark:text-sky-300',
        POST: 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
        PUT: 'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300',
        PATCH: 'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300',
        DELETE: 'border-rose-500/40 bg-rose-500/10 text-rose-700 dark:text-rose-300',
    };

    return classes[httpMethod] ?? 'border-border bg-muted text-foreground';
}

function statusClass(status: number): string {
    if (status >= 200 && status < 300) {
        return 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
    }
    if (status >= 300 && status < 400) {
        return 'border-sky-500/40 bg-sky-500/10 text-sky-700 dark:text-sky-300';
    }
    if (status >= 400 && status < 500) {
        return 'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300';
    }
    return 'border-rose-500/40 bg-rose-500/10 text-rose-700 dark:text-rose-300';
}

function formatDate(value: string): string {
    return new Intl.DateTimeFormat('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'medium',
    }).format(new Date(value));
}

function formatJson(data: unknown): string {
    return JSON.stringify(data, null, 2);
}
</script>

<template>
    <Head title="Auditoria — Gestão de Acesso" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Cabeçalho Hero Colorido -->
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-950 via-teal-900 to-indigo-950 p-6 text-white shadow-lg shadow-emerald-950/15 md:p-7">
            <div class="pointer-events-none absolute -top-24 -right-20 size-72 rounded-full bg-sky-400/20 blur-3xl" />
            <div class="pointer-events-none absolute -bottom-24 left-1/4 size-64 rounded-full bg-emerald-400/20 blur-3xl" />

            <div class="relative z-10 flex flex-col justify-between gap-6 xl:flex-row xl:items-center">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-300/30 bg-sky-400/15 px-3 py-0.5 text-xs font-semibold text-sky-100">
                            <ScrollText class="size-3.5" />
                            Gestão de Acesso
                        </span>
                        <span class="rounded-full border border-amber-300/30 bg-amber-400/15 px-2.5 py-0.5 text-[10px] font-bold text-amber-200 uppercase">
                            Exclusivo Admin
                        </span>
                    </div>
                    <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Auditoria do Sistema</h1>
                    <p class="max-w-2xl text-sm text-emerald-100/80">
                        Histórico imutável em banco de todas as requisições e ações realizadas por usuários autenticados, com sanitização automática de dados sensíveis.
                    </p>
                </div>

                <div class="flex items-center gap-4 rounded-xl border border-white/15 bg-white/10 px-5 py-3 backdrop-blur-sm">
                    <div class="text-center">
                        <div class="text-[10px] font-semibold tracking-wider text-emerald-200 uppercase">Registros</div>
                        <div class="text-xl font-extrabold tabular-nums">{{ kpis.total }}</div>
                    </div>
                    <div class="h-8 w-px bg-white/20" />
                    <div class="text-center">
                        <div class="text-[10px] font-semibold tracking-wider text-sky-200 uppercase">Filtros ativos</div>
                        <div class="text-xl font-extrabold text-emerald-300 tabular-nums">{{ activeFilterCount }}</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- KPIs Vibrantes -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-700 p-5 text-white shadow-md shadow-emerald-600/20">
                <div class="pointer-events-none absolute -top-8 -right-8 size-24 rounded-full bg-white/10" />
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold tracking-wider text-emerald-100 uppercase">Total registrado</span>
                    <ScrollText class="size-5 text-emerald-100" />
                </div>
                <div class="mt-2.5 text-3xl font-extrabold tabular-nums">{{ kpis.total }}</div>
                <p class="mt-1 text-xs text-emerald-100/90">Ações correspondentes aos filtros</p>
            </div>

            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-sky-600 to-indigo-700 p-5 text-white shadow-md shadow-sky-600/20">
                <div class="pointer-events-none absolute -top-8 -right-8 size-24 rounded-full bg-white/10" />
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold tracking-wider text-sky-100 uppercase">Alterações (Escrita)</span>
                    <FilePenLine class="size-5 text-sky-100" />
                </div>
                <div class="mt-2.5 text-3xl font-extrabold tabular-nums">{{ kpis.mutations_count }}</div>
                <p class="mt-1 text-xs text-sky-100/90">POST, PUT, PATCH e DELETE</p>
            </div>

            <div
                class="relative overflow-hidden rounded-2xl p-5 text-white shadow-md"
                :class="
                    kpis.errors_count > 0
                        ? 'bg-gradient-to-br from-rose-600 to-red-700 shadow-rose-600/20'
                        : 'bg-gradient-to-br from-emerald-500 to-green-600 shadow-emerald-500/20'
                "
            >
                <div class="pointer-events-none absolute -top-8 -right-8 size-24 rounded-full bg-white/10" />
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold tracking-wider text-white/90 uppercase">Alertas HTTP (4xx/5xx)</span>
                    <AlertTriangle class="size-5 text-white/90" />
                </div>
                <div class="mt-2.5 text-3xl font-extrabold tabular-nums">{{ kpis.errors_count }}</div>
                <p class="mt-1 text-xs text-white/90">Bloqueios (403) e erros registrados</p>
            </div>

            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-violet-600 to-purple-700 p-5 text-white shadow-md shadow-violet-600/20">
                <div class="pointer-events-none absolute -top-8 -right-8 size-24 rounded-full bg-white/10" />
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold tracking-wider text-violet-100 uppercase">Latência média</span>
                    <Clock class="size-5 text-violet-100" />
                </div>
                <div class="mt-2.5 text-3xl font-extrabold tabular-nums">
                    {{ kpis.avg_duration_ms }} <span class="text-sm font-semibold text-violet-100">ms</span>
                </div>
                <p class="mt-1 text-xs text-violet-100/90">Tempo médio de resposta no filtro</p>
            </div>
        </div>

        <!-- Filtros -->
        <div class="rounded-xl border bg-card p-4 shadow-xs">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-6">
                <div class="relative md:col-span-2">
                    <Search class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground" />
                    <Input
                        v-model="search"
                        class="pl-9"
                        placeholder="Buscar rota, usuário, e-mail, IP ou UUID..."
                        @keyup.enter="applyFilters"
                    />
                </div>

                <Select v-model="method">
                    <SelectTrigger>
                        <SelectValue placeholder="Método HTTP" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Todos os métodos</SelectItem>
                        <SelectItem value="MUTATIONS">Somente alterações (POST/PUT/PATCH/DELETE)</SelectItem>
                        <SelectItem
                            v-for="verb in ['GET', 'POST', 'PUT', 'PATCH', 'DELETE']"
                            :key="verb"
                            :value="verb"
                        >
                            {{ verb }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <Select v-model="userId">
                    <SelectTrigger>
                        <SelectValue placeholder="Usuário" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Todos os usuários</SelectItem>
                        <SelectItem v-for="u in users" :key="u.id" :value="String(u.id)">
                            {{ u.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <Input
                    v-model="statusCode"
                    type="number"
                    min="100"
                    max="599"
                    placeholder="Status (ex: 200, 403)"
                    class="tabular-nums"
                    @keyup.enter="applyFilters"
                />

                <div class="flex gap-2">
                    <Button class="flex-1 bg-emerald-600 text-white hover:bg-emerald-500" @click="applyFilters">
                        <Search class="size-4" />
                        Filtrar
                    </Button>
                    <Button
                        v-if="hasActiveFilters"
                        variant="outline"
                        size="icon"
                        title="Limpar filtros"
                        @click="clearFilters"
                    >
                        <X class="size-4" />
                    </Button>
                </div>

                <div class="flex items-center gap-3 md:col-span-2 xl:col-span-3">
                    <div class="flex-1 space-y-1">
                        <Label class="text-xs text-muted-foreground">Data inicial</Label>
                        <Input v-model="dateFrom" type="date" />
                    </div>
                    <div class="flex-1 space-y-1">
                        <Label class="text-xs text-muted-foreground">Data final</Label>
                        <Input v-model="dateTo" type="date" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabela de Logs -->
        <div class="overflow-hidden rounded-2xl border bg-card shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b bg-gradient-to-r from-sky-500/10 via-muted/40 to-transparent text-xs text-muted-foreground uppercase">
                        <tr>
                            <th class="w-40 px-4 py-3">Data / Hora</th>
                            <th class="px-4 py-3">Usuário</th>
                            <th class="w-24 px-4 py-3">Método</th>
                            <th class="px-4 py-3">Ação / Rota</th>
                            <th class="w-24 px-4 py-3">Status</th>
                            <th class="w-32 px-4 py-3">IP</th>
                            <th class="w-24 px-4 py-3 text-right">Duração</th>
                            <th class="w-20 px-4 py-3 text-center">Detalhes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="log in auditLogs.data"
                            :key="log.id"
                            class="cursor-pointer transition-colors hover:bg-muted/35"
                            @click="openDetail(log)"
                        >
                            <td class="px-4 py-3 font-mono text-xs whitespace-nowrap text-muted-foreground tabular-nums">
                                {{ formatDate(log.occurred_at) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold">{{ log.user_name ?? 'Usuário removido' }}</div>
                                <div class="max-w-[200px] truncate text-xs text-muted-foreground">
                                    {{ log.user_email ?? '—' }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <Badge variant="outline" :class="['font-mono text-[11px] font-semibold', methodClass(log.method)]">
                                    {{ log.method }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ log.action_label }}</div>
                                <div class="max-w-md truncate font-mono text-xs text-muted-foreground" :title="log.path">
                                    {{ log.path }}
                                    <span v-if="log.route_name" class="opacity-70">({{ log.route_name }})</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <Badge variant="outline" :class="['font-mono text-[11px] font-semibold tabular-nums', statusClass(log.status_code)]">
                                    {{ log.status_code }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-muted-foreground tabular-nums">
                                {{ log.ip_address ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-muted-foreground tabular-nums">
                                {{ log.duration_ms }} ms
                            </td>
                            <td class="px-4 py-3 text-center" @click.stop>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8"
                                    title="Ver detalhes da requisição"
                                    @click="openDetail(log)"
                                >
                                    <Eye class="size-4" />
                                </Button>
                            </td>
                        </tr>

                        <tr v-if="auditLogs.data.length === 0">
                            <td colspan="8" class="px-4 py-16 text-center">
                                <div class="mx-auto flex max-w-sm flex-col items-center gap-3">
                                    <div class="flex size-12 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                        <ShieldCheck class="size-6" />
                                    </div>
                                    <p class="font-semibold">Nenhum registro de auditoria encontrado</p>
                                    <p class="text-xs text-muted-foreground">
                                        Tente ajustar ou limpar os filtros para visualizar outros registros.
                                    </p>
                                    <Button v-if="hasActiveFilters" variant="outline" size="sm" @click="clearFilters">
                                        Limpar filtros
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <Pagination
            :links="auditLogs.links"
            :meta="{
                from: auditLogs.from,
                to: auditLogs.to,
                total: auditLogs.total,
            }"
        />
    </div>

    <!-- Modal de Detalhes -->
    <Dialog :open="isDetailOpen" @update:open="isDetailOpen = $event">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
            <DialogHeader v-if="selectedLog">
                <div class="flex flex-wrap items-center gap-2">
                    <Badge variant="outline" :class="['font-mono font-semibold', methodClass(selectedLog.method)]">
                        {{ selectedLog.method }}
                    </Badge>
                    <Badge variant="outline" :class="['font-mono font-semibold tabular-nums', statusClass(selectedLog.status_code)]">
                        Status {{ selectedLog.status_code }}
                    </Badge>
                    <span class="text-xs text-muted-foreground tabular-nums">
                        {{ selectedLog.duration_ms }} ms
                    </span>
                </div>
                <DialogTitle class="mt-2">{{ selectedLog.action_label }}</DialogTitle>
                <DialogDescription class="flex items-center gap-2 text-xs">
                    <span>UUID:</span>
                    <code class="rounded bg-muted px-1.5 py-0.5 font-mono text-foreground">
                        {{ selectedLog.request_id }}
                    </code>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-6"
                        title="Copiar UUID da requisição"
                        @click="copyToClipboard(selectedLog.request_id, 'request_id')"
                    >
                        <Check v-if="copiedField === 'request_id'" class="size-3 text-emerald-600" />
                        <Copy v-else class="size-3" />
                    </Button>
                </DialogDescription>
            </DialogHeader>

            <div v-if="selectedLog" class="space-y-4 py-2 text-sm">
                <div class="grid gap-4 rounded-xl border bg-muted/40 p-4 sm:grid-cols-2">
                    <div class="space-y-0.5">
                        <span class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                            <UserIcon class="size-3.5 text-emerald-600" />
                            Usuário
                        </span>
                        <p class="font-semibold">{{ selectedLog.user_name ?? 'Desconhecido' }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ selectedLog.user_email ?? '—' }} (ID: {{ selectedLog.user_id ?? '—' }})
                        </p>
                    </div>

                    <div class="space-y-0.5">
                        <span class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                            <Clock class="size-3.5 text-emerald-600" />
                            Data e hora
                        </span>
                        <p class="tabular-nums">{{ formatDate(selectedLog.occurred_at) }}</p>
                    </div>

                    <div class="space-y-0.5">
                        <span class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                            <Globe class="size-3.5 text-emerald-600" />
                            Endereço IP
                        </span>
                        <p class="font-mono tabular-nums">{{ selectedLog.ip_address ?? '—' }}</p>
                    </div>

                    <div class="space-y-0.5">
                        <span class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                            <Activity class="size-3.5 text-emerald-600" />
                            Nome da rota
                        </span>
                        <p class="font-mono text-xs font-medium">{{ selectedLog.route_name ?? '—' }}</p>
                    </div>

                    <div class="space-y-1 sm:col-span-2">
                        <span class="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                            <Code2 class="size-3.5 text-emerald-600" />
                            Caminho da requisição
                        </span>
                        <p class="rounded-lg border bg-background p-2 font-mono text-xs break-all">
                            {{ selectedLog.path }}
                        </p>
                    </div>

                    <div v-if="selectedLog.user_agent" class="space-y-1 sm:col-span-2">
                        <span class="text-xs font-medium text-muted-foreground">User-Agent</span>
                        <p class="font-mono text-xs break-all text-muted-foreground">
                            {{ selectedLog.user_agent }}
                        </p>
                    </div>
                </div>

                <!-- Parâmetros de Rota -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                            Parâmetros da rota
                        </h4>
                        <Button
                            v-if="selectedLog.route_parameters && Object.keys(selectedLog.route_parameters).length > 0"
                            variant="ghost"
                            size="sm"
                            class="h-6 gap-1 text-xs"
                            @click="copyToClipboard(formatJson(selectedLog.route_parameters), 'route_params')"
                        >
                            <Check v-if="copiedField === 'route_params'" class="size-3 text-emerald-600" />
                            <Copy v-else class="size-3" />
                            Copiar
                        </Button>
                    </div>
                    <div
                        v-if="selectedLog.route_parameters && Object.keys(selectedLog.route_parameters).length > 0"
                        class="overflow-x-auto rounded-lg border bg-muted/50 p-3 font-mono text-xs"
                    >
                        <pre>{{ formatJson(selectedLog.route_parameters) }}</pre>
                    </div>
                    <div v-else class="rounded-lg border border-dashed p-3 text-center text-xs text-muted-foreground">
                        Nenhum parâmetro de rota capturado.
                    </div>
                </div>

                <!-- Payload -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <h4 class="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                Carga útil da requisição (Payload)
                            </h4>
                            <Badge
                                v-if="selectedLog.method !== 'GET' && selectedLog.request_data"
                                variant="outline"
                                class="border-emerald-500/40 bg-emerald-500/10 text-[10px] text-emerald-700 dark:text-emerald-300"
                            >
                                Dados protegidos
                            </Badge>
                        </div>
                        <Button
                            v-if="selectedLog.request_data && Object.keys(selectedLog.request_data).length > 0"
                            variant="ghost"
                            size="sm"
                            class="h-6 gap-1 text-xs"
                            @click="copyToClipboard(formatJson(selectedLog.request_data), 'payload')"
                        >
                            <Check v-if="copiedField === 'payload'" class="size-3 text-emerald-600" />
                            <Copy v-else class="size-3" />
                            Copiar JSON
                        </Button>
                    </div>

                    <div
                        v-if="selectedLog.method === 'GET'"
                        class="rounded-lg border border-dashed bg-muted/30 p-4 text-center text-xs text-muted-foreground"
                    >
                        Requisições GET não armazenam payload por política de segurança e desempenho.
                    </div>

                    <div
                        v-else-if="selectedLog.request_data && Object.keys(selectedLog.request_data).length > 0"
                        class="max-h-[300px] overflow-x-auto rounded-lg border bg-zinc-950 p-4 font-mono text-xs text-emerald-100"
                    >
                        <pre>{{ formatJson(selectedLog.request_data) }}</pre>
                    </div>

                    <div v-else class="rounded-lg border border-dashed p-4 text-center text-xs text-muted-foreground">
                        Nenhum dado enviado nesta operação.
                    </div>
                </div>
            </div>

            <DialogFooter>
                <DialogClose as-child>
                    <Button variant="outline">Fechar</Button>
                </DialogClose>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
