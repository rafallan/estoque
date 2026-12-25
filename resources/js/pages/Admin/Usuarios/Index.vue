<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Crown,
    Mail,
    Pencil,
    Plus,
    Search,
    Shield,
    Trash2,
    UserCog,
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

type UsuarioItem = {
    id: number;
    name: string;
    email: string;
    roles: string[];
    is_admin: boolean;
    is_current: boolean;
    created_at: string | null;
};

type RoleOption = {
    id: number;
    name: string;
    permissions_count: number;
};

const props = defineProps<{
    usuarios: UsuarioItem[];
    roles: RoleOption[];
    filters: {
        search: string | null;
        role: string | null;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Gestão de Acesso', href: '/acesso/usuarios' },
            { title: 'Usuários', href: '/acesso/usuarios' },
        ],
    },
});

const search = ref(props.filters.search ?? '');
const roleFilter = ref(props.filters.role ?? 'all');

const modalFormAberto = ref(false);
const editandoUsuario = ref<UsuarioItem | null>(null);
const usuarioParaExcluir = ref<UsuarioItem | null>(null);
const modalExcluirAberto = ref(false);
const excluindo = ref(false);

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    roles: ['Operador de Caixa'] as string[],
});

const hasActiveFilters = computed(() =>
    Boolean(search.value.trim() || roleFilter.value !== 'all'),
);

function aplicarFiltros(): void {
    router.get(
        '/acesso/usuarios',
        {
            search: search.value.trim() || undefined,
            role: roleFilter.value === 'all' ? undefined : roleFilter.value,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limparFiltros(): void {
    search.value = '';
    roleFilter.value = 'all';
    aplicarFiltros();
}

function abrirNovoUsuario(): void {
    editandoUsuario.value = null;
    form.reset();
    form.clearErrors();
    const defaultRole = props.roles.find((r) => r.name === 'Operador de Caixa')?.name
        ?? props.roles[0]?.name;
    form.roles = defaultRole ? [defaultRole] : [];
    modalFormAberto.value = true;
}

function abrirEdicao(usuario: UsuarioItem): void {
    editandoUsuario.value = usuario;
    form.clearErrors();
    form.name = usuario.name;
    form.email = usuario.email;
    form.password = '';
    form.password_confirmation = '';
    form.roles = [...usuario.roles];
    modalFormAberto.value = true;
}

function toggleRole(roleName: string): void {
    const idx = form.roles.indexOf(roleName);
    if (idx >= 0) {
        form.roles.splice(idx, 1);
    } else {
        form.roles.push(roleName);
    }
}

function salvarUsuario(): void {
    if (editandoUsuario.value) {
        form.put(`/acesso/usuarios/${editandoUsuario.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                modalFormAberto.value = false;
                editandoUsuario.value = null;
                form.reset();
            },
        });
    } else {
        form.post('/acesso/usuarios', {
            preserveScroll: true,
            onSuccess: () => {
                modalFormAberto.value = false;
                form.reset();
            },
        });
    }
}

function abrirConfirmacaoExclusao(usuario: UsuarioItem): void {
    usuarioParaExcluir.value = usuario;
    modalExcluirAberto.value = true;
}

function confirmarExclusao(): void {
    if (!usuarioParaExcluir.value) {
        return;
    }

    excluindo.value = true;
    router.delete(`/acesso/usuarios/${usuarioParaExcluir.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            excluindo.value = false;
            modalExcluirAberto.value = false;
            usuarioParaExcluir.value = null;
        },
    });
}

function iniciais(nome: string): string {
    const partes = nome.trim().split(/\s+/).filter(Boolean);
    if (partes.length === 0) {
        return '?';
    }
    if (partes.length === 1) {
        return partes[0].slice(0, 2).toUpperCase();
    }
    return `${partes[0][0]}${partes[partes.length - 1][0]}`.toUpperCase();
}

function badgeClassRole(roleName: string): string {
    if (roleName === 'Admin') {
        return 'border-emerald-500/40 bg-emerald-500/15 text-emerald-700 dark:text-emerald-300';
    }
    if (roleName === 'Gerente') {
        return 'border-sky-500/40 bg-sky-500/15 text-sky-700 dark:text-sky-300';
    }
    if (roleName === 'Estoquista') {
        return 'border-amber-500/40 bg-amber-500/15 text-amber-700 dark:text-amber-300';
    }
    return 'border-border bg-secondary text-secondary-foreground';
}
</script>

<template>
    <Head title="Usuários — Gestão de Acesso" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Cabeçalho Hero Colorido -->
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-950 via-teal-900 to-indigo-950 p-6 text-white shadow-lg shadow-emerald-950/15 md:p-7">
            <div class="pointer-events-none absolute -top-24 -right-20 size-72 rounded-full bg-emerald-400/20 blur-3xl" />
            <div class="pointer-events-none absolute -bottom-24 left-1/4 size-64 rounded-full bg-sky-400/20 blur-3xl" />

            <div class="relative z-10 flex flex-col justify-between gap-6 xl:flex-row xl:items-center">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-300/30 bg-emerald-400/15 px-3 py-0.5 text-xs font-semibold text-emerald-200">
                            <UserCog class="size-3.5" />
                            Gestão de Acesso
                        </span>
                        <span class="rounded-full border border-amber-300/30 bg-amber-400/15 px-2.5 py-0.5 text-[10px] font-bold text-amber-200 uppercase">
                            Exclusivo Admin
                        </span>
                    </div>
                    <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Usuários do Sistema</h1>
                    <p class="max-w-2xl text-sm text-emerald-100/80">
                        Gerencie contas, senhas e atribua múltiplos papéis aos funcionários da operação.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 px-4 py-2 backdrop-blur-sm">
                        <div class="text-center">
                            <div class="text-[10px] font-semibold tracking-wider text-emerald-200 uppercase">Exibidos</div>
                            <div class="text-lg font-extrabold tabular-nums">{{ usuarios.length }}</div>
                        </div>
                        <div class="h-7 w-px bg-white/20" />
                        <div class="text-center">
                            <div class="text-[10px] font-semibold tracking-wider text-sky-200 uppercase">Papéis</div>
                            <div class="text-lg font-extrabold tabular-nums">{{ roles.length }}</div>
                        </div>
                    </div>

                    <Button class="bg-emerald-500 font-bold text-white shadow-md shadow-emerald-950/30 hover:bg-emerald-400" @click="abrirNovoUsuario">
                        <Plus class="size-4" />
                        Novo usuário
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
                    placeholder="Buscar por nome ou e-mail..."
                    class="pl-9"
                    @keyup.enter="aplicarFiltros"
                />
            </div>

            <Select v-model="roleFilter" @update:model-value="aplicarFiltros">
                <SelectTrigger class="w-full sm:w-56">
                    <SelectValue placeholder="Filtrar por papel" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="all">Todos os papéis</SelectItem>
                    <SelectItem v-for="r in roles" :key="r.id" :value="r.name">
                        {{ r.name }}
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
                    <thead class="border-b bg-gradient-to-r from-emerald-500/10 via-muted/40 to-transparent text-xs text-muted-foreground uppercase">
                        <tr>
                            <th class="w-16 px-4 py-3">ID</th>
                            <th class="px-4 py-3">Usuário</th>
                            <th class="px-4 py-3">Papéis atribuídos</th>
                            <th class="px-4 py-3">Cadastro</th>
                            <th class="w-28 px-4 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="usuario in usuarios" :key="usuario.id" class="transition-colors hover:bg-muted/30">
                            <td class="px-4 py-3 font-mono text-xs text-muted-foreground tabular-nums">
                                #{{ usuario.id }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex size-9 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                        :class="
                                            usuario.is_admin
                                                ? 'bg-emerald-500/15 text-emerald-700 ring-1 ring-emerald-500/30 dark:text-emerald-300'
                                                : 'bg-secondary text-secondary-foreground'
                                        "
                                    >
                                        {{ iniciais(usuario.name) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="truncate font-semibold">{{ usuario.name }}</span>
                                            <Badge v-if="usuario.is_current" variant="secondary" class="text-[10px]">
                                                Você
                                            </Badge>
                                        </div>
                                        <div class="flex items-center gap-1.5 text-xs text-muted-foreground">
                                            <Mail class="size-3 shrink-0" />
                                            <span class="truncate">{{ usuario.email }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    <Badge
                                        v-for="roleName in usuario.roles"
                                        :key="roleName"
                                        variant="outline"
                                        class="gap-1 text-xs font-semibold"
                                        :class="badgeClassRole(roleName)"
                                    >
                                        <Crown v-if="roleName === 'Admin'" class="size-3" />
                                        <Shield v-else class="size-3" />
                                        {{ roleName }}
                                    </Badge>
                                    <span v-if="usuario.roles.length === 0" class="text-xs text-muted-foreground italic">
                                        Sem papel
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-muted-foreground tabular-nums">
                                {{ usuario.created_at ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        class="size-8"
                                        title="Editar usuário"
                                        @click="abrirEdicao(usuario)"
                                    >
                                        <Pencil class="size-3.5" />
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        class="size-8 border-rose-500/30 text-rose-600 hover:bg-rose-500/10 hover:text-rose-700 disabled:opacity-40 dark:text-rose-400"
                                        :disabled="usuario.is_current"
                                        :title="usuario.is_current ? 'Você não pode excluir sua própria conta' : 'Excluir usuário'"
                                        @click="abrirConfirmacaoExclusao(usuario)"
                                    >
                                        <Trash2 class="size-3.5" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="usuarios.length === 0">
                            <td colspan="5" class="px-4 py-12 text-center text-sm text-muted-foreground">
                                Nenhum usuário encontrado com os filtros aplicados.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="flex items-center justify-between border-t bg-muted/30 px-4 py-2.5 text-xs text-muted-foreground">
                <span class="tabular-nums">{{ usuarios.length }} usuário(s) exibido(s)</span>
            </div>
        </div>
    </div>

    <!-- Modal de Criação / Edição -->
    <Dialog :open="modalFormAberto" @update:open="modalFormAberto = $event">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{ editandoUsuario ? 'Editar usuário' : 'Cadastrar novo usuário' }}</DialogTitle>
                <DialogDescription>
                    {{ editandoUsuario ? 'Atualize os dados e papéis atribuídos a esta conta.' : 'A conta já é criada verificada e pronta para login imediato.' }}
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="salvarUsuario">
                <div class="space-y-1.5">
                    <Label for="user-name">Nome completo</Label>
                    <Input id="user-name" v-model="form.name" required />
                    <p v-if="form.errors.name" class="text-xs text-rose-600">{{ form.errors.name }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label for="user-email">E-mail</Label>
                    <Input id="user-email" v-model="form.email" type="email" required />
                    <p v-if="form.errors.email" class="text-xs text-rose-600">{{ form.errors.email }}</p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="user-password">{{ editandoUsuario ? 'Nova senha (opcional)' : 'Senha' }}</Label>
                        <Input
                            id="user-password"
                            v-model="form.password"
                            type="password"
                            :required="!editandoUsuario"
                            minlength="6"
                            :placeholder="editandoUsuario ? 'Manter atual' : 'Mínimo 6 caracteres'"
                        />
                        <p v-if="form.errors.password" class="text-xs text-rose-600">{{ form.errors.password }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="user-password-confirm">Confirmar senha</Label>
                        <Input
                            id="user-password-confirm"
                            v-model="form.password_confirmation"
                            type="password"
                            :required="!editandoUsuario || form.password.length > 0"
                        />
                    </div>
                </div>

                <div class="space-y-2">
                    <Label>Papéis (Roles)</Label>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <button
                            v-for="role in roles"
                            :key="role.id"
                            type="button"
                            class="flex items-center justify-between rounded-lg border px-3 py-2.5 text-left text-sm transition"
                            :class="
                                form.roles.includes(role.name)
                                    ? 'border-emerald-600 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                    : 'bg-background hover:bg-accent'
                            "
                            @click="toggleRole(role.name)"
                        >
                            <span class="flex items-center gap-2 font-medium">
                                <Crown v-if="role.name === 'Admin'" class="size-3.5" />
                                <Shield v-else class="size-3.5" />
                                {{ role.name }}
                            </span>
                            <span class="text-[11px] opacity-75">{{ role.permissions_count }} perm.</span>
                        </button>
                    </div>
                    <p v-if="form.errors.roles" class="text-xs text-rose-600">{{ form.errors.roles }}</p>
                </div>

                <DialogFooter class="gap-2 pt-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Cancelar</Button>
                    </DialogClose>
                    <Button type="submit" :disabled="form.processing" class="bg-emerald-600 text-white hover:bg-emerald-500">
                        {{ editandoUsuario ? 'Salvar alterações' : 'Cadastrar usuário' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Modal de Exclusão -->
    <Dialog :open="modalExcluirAberto" @update:open="modalExcluirAberto = $event">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Excluir usuário</DialogTitle>
                <DialogDescription>
                    Tem certeza que deseja excluir <strong class="text-foreground">{{ usuarioParaExcluir?.name }}</strong>
                    ({{ usuarioParaExcluir?.email }})? Os registros de auditoria anteriores serão preservados.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline" :disabled="excluindo">Cancelar</Button>
                </DialogClose>
                <Button variant="destructive" :disabled="excluindo" @click="confirmarExclusao">
                    {{ excluindo ? 'Excluindo...' : 'Excluir usuário' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
