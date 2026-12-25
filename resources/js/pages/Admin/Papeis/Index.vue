<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Crown,
    KeyRound,
    Lock,
    Pencil,
    Plus,
    ShieldCheck,
    Trash2,
    Users,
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

type RoleItem = {
    id: number;
    name: string;
    users_count: number;
    is_protected: boolean;
    permissions: string[];
};

type PermissionItem = {
    id: number;
    name: string;
    module: string;
};

const props = defineProps<{
    roles: RoleItem[];
    permissions: PermissionItem[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Gestão de Acesso', href: '/acesso/usuarios' },
            { title: 'Papéis', href: '/acesso/papeis' },
        ],
    },
});

const modalFormAberto = ref(false);
const editandoRole = ref<RoleItem | null>(null);
const roleParaExcluir = ref<RoleItem | null>(null);
const modalExcluirAberto = ref(false);
const excluindo = ref(false);

const form = useForm({
    name: '',
    permissions: [] as string[],
});

const permissionsByModule = computed(() => {
    const grouped: Record<string, PermissionItem[]> = {};
    for (const permission of props.permissions) {
        if (!grouped[permission.module]) {
            grouped[permission.module] = [];
        }
        grouped[permission.module].push(permission);
    }
    return Object.entries(grouped).sort(([a], [b]) => a.localeCompare(b));
});

function abrirNovoRole(): void {
    editandoRole.value = null;
    form.reset();
    form.clearErrors();
    form.permissions = [];
    modalFormAberto.value = true;
}

function abrirEdicaoRole(role: RoleItem): void {
    editandoRole.value = role;
    form.clearErrors();
    form.name = role.name;
    form.permissions = [...role.permissions];
    modalFormAberto.value = true;
}

function togglePermission(permissionName: string): void {
    const idx = form.permissions.indexOf(permissionName);
    if (idx >= 0) {
        form.permissions.splice(idx, 1);
    } else {
        form.permissions.push(permissionName);
    }
}

function moduleFullySelected(items: PermissionItem[]): boolean {
    return items.length > 0 && items.every((item) => form.permissions.includes(item.name));
}

function toggleModule(items: PermissionItem[]): void {
    if (moduleFullySelected(items)) {
        const names = new Set(items.map((item) => item.name));
        form.permissions = form.permissions.filter((p) => !names.has(p));
    } else {
        const next = new Set(form.permissions);
        for (const item of items) {
            next.add(item.name);
        }
        form.permissions = Array.from(next);
    }
}

function salvarRole(): void {
    if (editandoRole.value) {
        form.put(`/acesso/papeis/${editandoRole.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                modalFormAberto.value = false;
                editandoRole.value = null;
                form.reset();
            },
        });
    } else {
        form.post('/acesso/papeis', {
            preserveScroll: true,
            onSuccess: () => {
                modalFormAberto.value = false;
                form.reset();
            },
        });
    }
}

function abrirConfirmacaoExclusao(role: RoleItem): void {
    roleParaExcluir.value = role;
    modalExcluirAberto.value = true;
}

function confirmarExclusao(): void {
    if (!roleParaExcluir.value) {
        return;
    }

    excluindo.value = true;
    router.delete(`/acesso/papeis/${roleParaExcluir.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            excluindo.value = false;
            modalExcluirAberto.value = false;
            roleParaExcluir.value = null;
        },
    });
}
</script>

<template>
    <Head title="Papéis (Roles) — Gestão de Acesso" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Cabeçalho Hero Colorido -->
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-950 via-teal-900 to-indigo-950 p-6 text-white shadow-lg shadow-emerald-950/15 md:p-7">
            <div class="pointer-events-none absolute -top-24 -right-20 size-72 rounded-full bg-indigo-400/20 blur-3xl" />
            <div class="pointer-events-none absolute -bottom-24 left-1/4 size-64 rounded-full bg-emerald-400/20 blur-3xl" />

            <div class="relative z-10 flex flex-col justify-between gap-6 xl:flex-row xl:items-center">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-indigo-300/30 bg-indigo-400/15 px-3 py-0.5 text-xs font-semibold text-indigo-100">
                            <ShieldCheck class="size-3.5" />
                            Gestão de Acesso
                        </span>
                        <span class="rounded-full border border-amber-300/30 bg-amber-400/15 px-2.5 py-0.5 text-[10px] font-bold text-amber-200 uppercase">
                            Exclusivo Admin
                        </span>
                    </div>
                    <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Papéis (Roles)</h1>
                    <p class="max-w-2xl text-sm text-emerald-100/80">
                        Organize perfis de acesso e defina com precisão quais permissões cada papel concede.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 px-4 py-2 backdrop-blur-sm">
                        <div class="text-center">
                            <div class="text-[10px] font-semibold tracking-wider text-indigo-200 uppercase">Papéis</div>
                            <div class="text-lg font-extrabold tabular-nums">{{ roles.length }}</div>
                        </div>
                        <div class="h-7 w-px bg-white/20" />
                        <div class="text-center">
                            <div class="text-[10px] font-semibold tracking-wider text-emerald-200 uppercase">Permissões</div>
                            <div class="text-lg font-extrabold tabular-nums">{{ permissions.length }}</div>
                        </div>
                    </div>

                    <Button class="bg-emerald-500 font-bold text-white shadow-md shadow-emerald-950/30 hover:bg-emerald-400" @click="abrirNovoRole">
                        <Plus class="size-4" />
                        Novo papel
                    </Button>
                </div>
            </div>
        </section>

        <div class="grid gap-4 md:grid-cols-2">
            <div
                v-for="role in roles"
                :key="role.id"
                class="flex flex-col overflow-hidden rounded-2xl border bg-card shadow-sm transition hover:shadow-md"
                :class="role.is_protected ? 'border-emerald-500/40' : ''"
            >
                <div
                    class="h-1.5 w-full shrink-0"
                    :class="
                        role.is_protected
                            ? 'bg-gradient-to-r from-emerald-500 via-teal-500 to-indigo-500'
                            : role.name === 'Gerente'
                              ? 'bg-gradient-to-r from-sky-500 to-indigo-500'
                              : role.name === 'Estoquista'
                                ? 'bg-gradient-to-r from-amber-500 to-orange-500'
                                : 'bg-gradient-to-r from-violet-500 to-fuchsia-500'
                    "
                />
                <div class="flex-1 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-lg"
                                :class="
                                    role.is_protected
                                        ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                                        : 'bg-secondary text-secondary-foreground'
                                "
                            >
                                <Crown v-if="role.is_protected" class="size-5" />
                                <ShieldCheck v-else class="size-5" />
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="font-bold">{{ role.name }}</h2>
                                    <Badge
                                        v-if="role.is_protected"
                                        variant="outline"
                                        class="gap-1 border-emerald-500/40 bg-emerald-500/10 text-[10px] text-emerald-700 dark:text-emerald-300"
                                    >
                                        <Lock class="size-2.5" />
                                        Supremo (Protegido)
                                    </Badge>
                                </div>
                                <div class="mt-0.5 flex items-center gap-3 text-xs text-muted-foreground">
                                    <span class="inline-flex items-center gap-1 tabular-nums">
                                        <Users class="size-3" />
                                        {{ role.users_count }} usuário(s)
                                    </span>
                                    <span class="inline-flex items-center gap-1 tabular-nums">
                                        <KeyRound class="size-3" />
                                        {{ role.permissions.length }} permissão(ões)
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div v-if="!role.is_protected" class="flex items-center gap-1.5">
                            <Button
                                variant="outline"
                                size="icon"
                                class="size-8"
                                title="Editar papel"
                                @click="abrirEdicaoRole(role)"
                            >
                                <Pencil class="size-3.5" />
                            </Button>
                            <Button
                                variant="outline"
                                size="icon"
                                class="size-8 border-rose-500/30 text-rose-600 hover:bg-rose-500/10 hover:text-rose-700 disabled:opacity-40 dark:text-rose-400"
                                :disabled="role.users_count > 0"
                                :title="role.users_count > 0 ? 'Desvincule os usuários antes de excluir' : 'Excluir papel'"
                                @click="abrirConfirmacaoExclusao(role)"
                            >
                                <Trash2 class="size-3.5" />
                            </Button>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-1.5">
                        <Badge
                            v-for="perm in role.permissions"
                            :key="perm"
                            variant="secondary"
                            class="font-mono text-[11px] font-medium"
                        >
                            {{ perm }}
                        </Badge>
                        <span v-if="role.permissions.length === 0" class="text-xs text-muted-foreground italic">
                            Nenhuma permissão vinculada.
                        </span>
                    </div>
                </div>

                <p v-if="role.is_protected" class="border-t bg-emerald-500/5 px-5 py-3 text-xs text-muted-foreground">
                    O papel <strong>Admin</strong> possui privilégio irrestrito garantido em nível de servidor (Gate) e acesso exclusivo à seção Gestão de Acesso.
                </p>
            </div>
        </div>
    </div>

    <!-- Modal de Criação / Edição de Papel -->
    <Dialog :open="modalFormAberto" @update:open="modalFormAberto = $event">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>{{ editandoRole ? `Editar papel: ${editandoRole.name}` : 'Criar novo papel' }}</DialogTitle>
                <DialogDescription>
                    Defina o nome do papel e selecione as permissões concedidas por módulo.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-5" @submit.prevent="salvarRole">
                <div class="space-y-1.5">
                    <Label for="role-name">Nome do papel</Label>
                    <Input id="role-name" v-model="form.name" required placeholder="Ex: Supervisor de Loja" />
                    <p v-if="form.errors.name" class="text-xs text-rose-600">{{ form.errors.name }}</p>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <Label>Permissões vinculadas ({{ form.permissions.length }}/{{ permissions.length }})</Label>
                    </div>

                    <div class="space-y-3">
                        <div
                            v-for="[moduleName, modulePermissions] in permissionsByModule"
                            :key="moduleName"
                            class="rounded-lg border p-3"
                        >
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                                    {{ moduleName }}
                                </span>
                                <button
                                    type="button"
                                    class="text-xs font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                                    @click="toggleModule(modulePermissions)"
                                >
                                    {{ moduleFullySelected(modulePermissions) ? 'Desmarcar módulo' : 'Selecionar módulo' }}
                                </button>
                            </div>
                            <div class="grid gap-2 sm:grid-cols-2">
                                <button
                                    v-for="perm in modulePermissions"
                                    :key="perm.id"
                                    type="button"
                                    class="flex items-center gap-2 rounded-md border px-2.5 py-1.5 text-left font-mono text-xs transition"
                                    :class="
                                        form.permissions.includes(perm.name)
                                            ? 'border-emerald-600 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                            : 'bg-background hover:bg-accent'
                                    "
                                    @click="togglePermission(perm.name)"
                                >
                                    <KeyRound class="size-3 shrink-0" />
                                    <span class="truncate">{{ perm.name }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <DialogFooter class="gap-2 pt-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Cancelar</Button>
                    </DialogClose>
                    <Button type="submit" :disabled="form.processing" class="bg-emerald-600 text-white hover:bg-emerald-500">
                        {{ editandoRole ? 'Salvar alterações' : 'Criar papel' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Modal de Exclusão -->
    <Dialog :open="modalExcluirAberto" @update:open="modalExcluirAberto = $event">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Excluir papel</DialogTitle>
                <DialogDescription>
                    Tem certeza que deseja excluir o papel <strong class="text-foreground">{{ roleParaExcluir?.name }}</strong>?
                    Essa ação não poderá ser desfeita.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline" :disabled="excluindo">Cancelar</Button>
                </DialogClose>
                <Button variant="destructive" :disabled="excluindo" @click="confirmarExclusao">
                    {{ excluindo ? 'Excluindo...' : 'Excluir papel' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
