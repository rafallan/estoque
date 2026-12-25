<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    KeyRound,
    Lock,
    Pencil,
    Plus,
    Search,
    Shield,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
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

type PermissionItem = {
    id: number;
    name: string;
    guard_name: string;
    module: string;
    is_system: boolean;
    roles: string[];
    roles_count: number;
};

const props = defineProps<{
    permissions: PermissionItem[];
    modules: string[];
    totalCount: number;
    filters: {
        search: string | null;
        module: string | null;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Gestão de Acesso', href: '/acesso/usuarios' },
            { title: 'Permissões', href: '/acesso/permissoes' },
        ],
    },
});

const search = ref(props.filters.search ?? '');
const moduleFilter = ref(props.filters.module ?? 'all');

const modalFormAberto = ref(false);
const editandoPermission = ref<PermissionItem | null>(null);
const permissionParaExcluir = ref<PermissionItem | null>(null);
const modalExcluirAberto = ref(false);
const excluindo = ref(false);

const form = useForm({
    name: '',
});

const hasActiveFilters = computed(() =>
    Boolean(search.value.trim() || moduleFilter.value !== 'all'),
);

function aplicarFiltros(): void {
    router.get(
        '/acesso/permissoes',
        {
            search: search.value.trim() || undefined,
            module: moduleFilter.value === 'all' ? undefined : moduleFilter.value,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limparFiltros(): void {
    search.value = '';
    moduleFilter.value = 'all';
    aplicarFiltros();
}

function abrirNovaPermission(): void {
    editandoPermission.value = null;
    form.reset();
    form.clearErrors();
    modalFormAberto.value = true;
}

function abrirEdicaoPermission(permission: PermissionItem): void {
    editandoPermission.value = permission;
    form.clearErrors();
    form.name = permission.name;
    modalFormAberto.value = true;
}

function salvarPermission(): void {
    if (editandoPermission.value) {
        form.put(`/acesso/permissoes/${editandoPermission.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                modalFormAberto.value = false;
                editandoPermission.value = null;
                form.reset();
            },
        });
    } else {
        form.post('/acesso/permissoes', {
            preserveScroll: true,
            onSuccess: () => {
                modalFormAberto.value = false;
                form.reset();
            },
        });
    }
}

function abrirConfirmacaoExclusao(permission: PermissionItem): void {
    permissionParaExcluir.value = permission;
    modalExcluirAberto.value = true;
}

function confirmarExclusao(): void {
    if (!permissionParaExcluir.value) {
        return;
    }

    excluindo.value = true;
    router.delete(`/acesso/permissoes/${permissionParaExcluir.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            excluindo.value = false;
            modalExcluirAberto.value = false;
            permissionParaExcluir.value = null;
        },
    });
}
</script>

<template>
    <Head title="Permissões — Gestão de Acesso" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Cabeçalho Hero Colorido -->
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-950 via-teal-900 to-indigo-950 p-6 text-white shadow-lg shadow-emerald-950/15 md:p-7">
            <div class="pointer-events-none absolute -top-24 -right-20 size-72 rounded-full bg-violet-400/20 blur-3xl" />
            <div class="pointer-events-none absolute -bottom-24 left-1/4 size-64 rounded-full bg-emerald-400/20 blur-3xl" />

            <div class="relative z-10 flex flex-col justify-between gap-6 xl:flex-row xl:items-center">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-violet-300/30 bg-violet-400/15 px-3 py-0.5 text-xs font-semibold text-violet-100">
                            <KeyRound class="size-3.5" />
                            Gestão de Acesso
                        </span>
                        <span class="rounded-full border border-amber-300/30 bg-amber-400/15 px-2.5 py-0.5 text-[10px] font-bold text-amber-200 uppercase">
                            Exclusivo Admin
                        </span>
                    </div>
                    <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Permissões Granulares</h1>
                    <p class="max-w-2xl text-sm text-emerald-100/80">
                        Consulte e gerencie as chaves de autorização utilizadas nas rotas e telas do sistema.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 px-4 py-2 backdrop-blur-sm">
                        <div class="text-center">
                            <div class="text-[10px] font-semibold tracking-wider text-violet-200 uppercase">Total</div>
                            <div class="text-lg font-extrabold tabular-nums">{{ totalCount }}</div>
                        </div>
                        <div class="h-7 w-px bg-white/20" />
                        <div class="text-center">
                            <div class="text-[10px] font-semibold tracking-wider text-emerald-200 uppercase">Módulos</div>
                            <div class="text-lg font-extrabold tabular-nums">{{ modules.length }}</div>
                        </div>
                    </div>

                    <Button class="bg-emerald-500 font-bold text-white shadow-md shadow-emerald-950/30 hover:bg-emerald-400" @click="abrirNovaPermission">
                        <Plus class="size-4" />
                        Nova permissão
                    </Button>
                </div>
            </div>
        </section>

        <!-- Filtros -->
        <div class="flex flex-col gap-3 rounded-xl border bg-card p-4 shadow-xs sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <Search class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground" />
                <Input
                    v-model="search"
                    placeholder="Buscar por chave ou módulo..."
                    class="pl-9"
                    @keyup.enter="aplicarFiltros"
                />
            </div>

            <Select v-model="moduleFilter" @update:model-value="aplicarFiltros">
                <SelectTrigger class="w-full sm:w-56">
                    <SelectValue placeholder="Filtrar por módulo" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Todos os módulos</SelectItem>
                    <SelectItem v-for="mod in modules" :key="mod" :value="mod">
                        {{ mod }}
                    </SelectItem>
                </SelectContent>
            </Select>

            <div class="flex gap-2">
                <Button variant="default" @click="aplicarFiltros">Filtrar</Button>
                <Button v-if="hasActiveFilters" variant="outline" @click="limparFiltros">
                    <X class="size-4" />
                    Limpar
                </Button>
            </div>
        </div>

        <!-- Tabela -->
        <div class="overflow-hidden rounded-2xl border bg-card shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b bg-gradient-to-r from-violet-500/10 via-muted/40 to-transparent text-xs text-muted-foreground uppercase">
                        <tr>
                            <th class="w-16 px-4 py-3">ID</th>
                            <th class="px-4 py-3">Chave da permissão</th>
                            <th class="px-4 py-3">Módulo</th>
                            <th class="px-4 py-3">Papéis com esta permissão</th>
                            <th class="w-28 px-4 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="permission in permissions" :key="permission.id" class="transition-colors hover:bg-muted/30">
                            <td class="px-4 py-3 font-mono text-xs text-muted-foreground tabular-nums">
                                #{{ permission.id }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="font-mono text-sm font-semibold">{{ permission.name }}</span>
                                    <Badge
                                        v-if="permission.is_system"
                                        variant="outline"
                                        class="gap-1 text-[10px] text-muted-foreground"
                                    >
                                        <Lock class="size-2.5" />
                                        Sistema
                                    </Badge>
                                    <Badge
                                        v-else
                                        variant="outline"
                                        class="border-emerald-500/40 bg-emerald-500/10 text-[10px] text-emerald-700 dark:text-emerald-300"
                                    >
                                        Personalizada
                                    </Badge>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium text-muted-foreground">
                                {{ permission.module }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    <Badge
                                        v-for="roleName in permission.roles"
                                        :key="roleName"
                                        variant="secondary"
                                        class="gap-1 text-[11px]"
                                    >
                                        <Shield class="size-2.5" />
                                        {{ roleName }}
                                    </Badge>
                                    <span v-if="permission.roles.length === 0" class="text-xs text-muted-foreground italic">
                                        Nenhum papel
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        class="size-8"
                                        :disabled="permission.is_system"
                                        :title="permission.is_system ? 'Permissões de sistema são protegidas' : 'Editar permissão'"
                                        @click="abrirEdicaoPermission(permission)"
                                    >
                                        <Pencil class="size-3.5" />
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        class="size-8 border-rose-500/30 text-rose-600 hover:bg-rose-500/10 hover:text-rose-700 disabled:opacity-40 dark:text-rose-400"
                                        :disabled="permission.is_system"
                                        :title="permission.is_system ? 'Permissões de sistema não podem ser excluídas' : 'Excluir permissão'"
                                        @click="abrirConfirmacaoExclusao(permission)"
                                    >
                                        <Trash2 class="size-3.5" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="permissions.length === 0">
                            <td colspan="5" class="px-4 py-12 text-center text-sm text-muted-foreground">
                                Nenhuma permissão encontrada.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="flex items-center justify-between border-t bg-muted/30 px-4 py-2.5 text-xs text-muted-foreground">
                <span class="tabular-nums">{{ permissions.length }} de {{ totalCount }} permissão(ões)</span>
                <span>Novas permissões são vinculadas automaticamente ao papel Admin</span>
            </div>
        </div>
    </div>

    <!-- Modal de Criação / Edição -->
    <Dialog :open="modalFormAberto" @update:open="modalFormAberto = $event">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ editandoPermission ? 'Editar permissão' : 'Nova permissão personalizada' }}</DialogTitle>
                <DialogDescription>
                    Use formato snake_case em minúsculas (ex: <code class="font-mono">export_relatorio_financeiro</code>).
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="salvarPermission">
                <div class="space-y-1.5">
                    <Label for="perm-name">Chave da permissão</Label>
                    <Input
                        id="perm-name"
                        v-model="form.name"
                        required
                        class="font-mono"
                        placeholder="ex: view_caixa_fechamentos"
                    />
                    <p v-if="form.errors.name" class="text-xs text-rose-600">{{ form.errors.name }}</p>
                </div>

                <DialogFooter class="gap-2 pt-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Cancelar</Button>
                    </DialogClose>
                    <Button type="submit" :disabled="form.processing" class="bg-emerald-600 text-white hover:bg-emerald-500">
                        {{ editandoPermission ? 'Salvar alterações' : 'Criar permissão' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Modal de Exclusão -->
    <Dialog :open="modalExcluirAberto" @update:open="modalExcluirAberto = $event">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Excluir permissão</DialogTitle>
                <DialogDescription>
                    Tem certeza que deseja excluir a permissão <strong class="font-mono text-foreground">{{ permissionParaExcluir?.name }}</strong>?
                    Ela será removida de todos os papéis associados.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline" :disabled="excluindo">Cancelar</Button>
                </DialogClose>
                <Button variant="destructive" :disabled="excluindo" @click="confirmarExclusao">
                    {{ excluindo ? 'Excluindo...' : 'Excluir permissão' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
