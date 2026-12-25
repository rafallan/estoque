<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowDownRight,
    ArrowUpRight,
    Boxes,
    Calendar,
    CalendarClock,
    PackageMinus,
    PackagePlus,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Pagination from '@/components/Pagination.vue';
import type { PaginationLink } from '@/components/Pagination.vue';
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

type LoteItem = {
    id: number;
    produto_id: number;
    numero_lote: string;
    data_validade: string;
    produto?: {
        id: number;
        nome: string;
        codigo_barras: string;
        unidade_medida: string;
    };
};

type ProdutoEstoque = {
    id: number;
    codigo_barras: string;
    nome: string;
    unidade_medida: string;
    preco_custo_medio: number;
    preco_venda: number;
    estoque_atual: number;
    estoque_minimo: number;
    abaixo_minimo: boolean;
    lotes: LoteItem[];
};

type MovimentacaoItem = {
    id: number;
    produto_id: number;
    lote_id: number | null;
    venda_id: number | null;
    tipo_movimento: string;
    quantidade: string | number;
    custo_unitario: string | number;
    data_hora: string;
    observacao: string | null;
    produto?: {
        id: number;
        nome: string;
        codigo_barras: string;
        unidade_medida: string;
    };
    lote?: {
        id: number;
        numero_lote: string;
        data_validade: string;
    } | null;
    venda?: {
        id: number;
        numero_cupom: string;
    } | null;
};

const props = defineProps<{
    produtos: ProdutoEstoque[];
    movimentacoes: {
        data: MovimentacaoItem[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    lotes: LoteItem[];
    tiposMovimento: string[];
    filtros: {
        tipo_movimento?: string | null;
        produto_id?: string | number | null;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Controle de Estoque & Lotes', href: '/estoque' }],
    },
});

const page = usePage();
const can = computed(() => page.props.auth?.can ?? {});

const abaAtiva = ref<'movimentacoes' | 'saldos' | 'lotes'>('movimentacoes');
const modalEntradaAberto = ref(false);
const modalPerdaAberto = ref(false);
const loteParaExcluir = ref<LoteItem | null>(null);
const modalExcluirLote = ref(false);

const tipoFiltro = ref(props.filtros.tipo_movimento ?? '');
const produtoFiltro = ref(props.filtros.produto_id ?? '');

const formEntrada = useForm({
    produto_id: '' as number | '',
    quantidade: '',
    custo_unitario: '',
    lote_id: '' as number | '',
    numero_lote: '',
    data_validade: '',
    observacao: '',
});

const formPerda = useForm({
    produto_id: '' as number | '',
    quantidade: '',
    lote_id: '' as number | '',
    observacao: '',
});

const formLote = useForm({
    produto_id: '' as number | '',
    numero_lote: '',
    data_validade: '',
});

const lotesDoProdutoEntrada = computed(() => {
    const prod = props.produtos.find((p) => p.id === Number(formEntrada.produto_id));
    return prod?.lotes ?? [];
});

const lotesDoProdutoPerda = computed(() => {
    const prod = props.produtos.find((p) => p.id === Number(formPerda.produto_id));
    return prod?.lotes ?? [];
});

function aplicarFiltroMovimentacoes(): void {
    router.get(
        '/estoque',
        {
            tipo_movimento: tipoFiltro.value || undefined,
            produto_id: produtoFiltro.value || undefined,
        },
        { preserveState: true, preserveScroll: true },
    );
}

function abrirModalEntrada(): void {
    formEntrada.reset();
    formEntrada.clearErrors();
    modalEntradaAberto.value = true;
}

function fecharModalEntrada(aberto: boolean): void {
    modalEntradaAberto.value = aberto;
    if (!aberto) {
        formEntrada.clearErrors();
    }
}

function registrarEntradaCompra(): void {
    formEntrada.post('/estoque/entrada', {
        preserveScroll: true,
        onSuccess: () => {
            formEntrada.reset();
            fecharModalEntrada(false);
        },
    });
}

function abrirModalPerda(): void {
    formPerda.reset();
    formPerda.clearErrors();
    modalPerdaAberto.value = true;
}

function fecharModalPerda(aberto: boolean): void {
    modalPerdaAberto.value = aberto;
    if (!aberto) {
        formPerda.clearErrors();
    }
}

function registrarBaixaPerda(): void {
    formPerda.post('/estoque/perda', {
        preserveScroll: true,
        onSuccess: () => {
            formPerda.reset();
            fecharModalPerda(false);
        },
    });
}

function cadastrarLote(): void {
    formLote.post('/estoque/lotes', {
        preserveScroll: true,
        onSuccess: () => formLote.reset(),
    });
}

function pedirExclusaoLote(lote: LoteItem): void {
    loteParaExcluir.value = lote;
    modalExcluirLote.value = true;
}

function confirmarExclusaoLote(): void {
    if (!loteParaExcluir.value) {
        return;
    }
    router.delete(`/estoque/lotes/${loteParaExcluir.value.id}`, {
        preserveScroll: true,
        onFinish: () => {
            modalExcluirLote.value = false;
            loteParaExcluir.value = null;
        },
    });
}

function moeda(v: number | string): string {
    return Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function formatarDataHora(iso: string): string {
    return new Date(iso).toLocaleString('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

const criticosCount = computed(() => props.produtos.filter((p) => p.abaixo_minimo).length);

function percentualEstoque(atual: number, minimo: number): number {
    if (minimo <= 0) {
        return 100;
    }
    return Math.max(4, Math.min(100, Math.round((atual / minimo) * 100)));
}
</script>

<template>
    <Head title="Controle de Estoque" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Cabeçalho Hero Colorido -->
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-950 via-teal-900 to-indigo-950 p-6 text-white shadow-lg shadow-emerald-950/15 md:p-7">
            <div class="pointer-events-none absolute -top-24 -right-20 size-72 rounded-full bg-amber-400/20 blur-3xl" />
            <div class="pointer-events-none absolute -bottom-24 left-1/4 size-64 rounded-full bg-teal-400/20 blur-3xl" />

            <div class="relative z-10 flex flex-col justify-between gap-6 xl:flex-row xl:items-center">
                <div class="space-y-2">
                    <div class="inline-flex items-center gap-1.5 rounded-full border border-amber-300/30 bg-amber-400/15 px-3 py-0.5 text-xs font-semibold text-amber-200">
                        <Boxes class="size-3.5" />
                        Logística, Lotes & Auditoria
                    </div>
                    <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">
                        Controle de Estoque & Lotes
                    </h1>
                    <p class="max-w-2xl text-sm text-emerald-100/80">
                        Toda alteração de saldo passa por movimentações auditáveis, com recálculo ponderado de custo médio e controle de validade de perecíveis.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <div class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 px-4 py-2 backdrop-blur-sm">
                        <div class="text-center">
                            <div class="text-[10px] font-semibold tracking-wider text-sky-200 uppercase">Movim.</div>
                            <div class="text-lg font-extrabold tabular-nums">{{ movimentacoes.total }}</div>
                        </div>
                        <div class="h-7 w-px bg-white/20" />
                        <div class="text-center">
                            <div class="text-[10px] font-semibold tracking-wider text-amber-200 uppercase">Críticos</div>
                            <div class="text-lg font-extrabold text-amber-300 tabular-nums">{{ criticosCount }}</div>
                        </div>
                        <div class="h-7 w-px bg-white/20" />
                        <div class="text-center">
                            <div class="text-[10px] font-semibold tracking-wider text-rose-200 uppercase">Lotes</div>
                            <div class="text-lg font-extrabold tabular-nums">{{ lotes.length }}</div>
                        </div>
                    </div>

                    <button
                        v-if="can.add_estoque_entrada"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-500 px-4 py-3 text-xs font-bold text-white shadow-md shadow-emerald-950/30 transition hover:bg-emerald-400"
                        @click="abrirModalEntrada"
                    >
                        <PackagePlus class="size-4" />
                        Entrada de Mercadoria
                    </button>
                    <button
                        v-if="can.add_estoque_perda"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-3 text-xs font-bold text-white shadow-md shadow-rose-950/30 transition hover:bg-rose-500"
                        @click="abrirModalPerda"
                    >
                        <PackageMinus class="size-4" />
                        Registrar Perda
                    </button>
                </div>
            </div>
        </section>

        <!-- Seletor de Abas Coloridas -->
        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-semibold transition"
                :class="
                    abaAtiva === 'movimentacoes'
                        ? 'border-sky-600 bg-gradient-to-r from-sky-600 to-cyan-600 text-white shadow-sm'
                        : 'bg-card hover:border-sky-500/40 hover:bg-sky-500/5'
                "
                @click="abaAtiva = 'movimentacoes'"
            >
                <Boxes class="size-4" />
                Histórico de Movimentações ({{ movimentacoes.total }})
            </button>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-semibold transition"
                :class="
                    abaAtiva === 'saldos'
                        ? 'border-amber-500 bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-sm'
                        : 'bg-card hover:border-amber-500/40 hover:bg-amber-500/5'
                "
                @click="abaAtiva = 'saldos'"
            >
                <AlertTriangle class="size-4" />
                Saldos & Alertas ({{ criticosCount }} críticos)
            </button>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-semibold transition"
                :class="
                    abaAtiva === 'lotes'
                        ? 'border-rose-600 bg-gradient-to-r from-rose-600 to-pink-600 text-white shadow-sm'
                        : 'bg-card hover:border-rose-500/40 hover:bg-rose-500/5'
                "
                @click="abaAtiva = 'lotes'"
            >
                <CalendarClock class="size-4" />
                Lotes & Validades ({{ lotes.length }})
            </button>
        </div>

        <!-- ABA 1: Auditoria de Movimentações -->
        <div v-if="abaAtiva === 'movimentacoes'" class="space-y-4">
            <div class="flex flex-wrap gap-3 rounded-xl border bg-card p-4 shadow-xs">
                <select v-model="produtoFiltro" class="rounded-lg border bg-background px-3 py-2 text-sm" @change="aplicarFiltroMovimentacoes">
                    <option value="">Todos os produtos</option>
                    <option v-for="p in produtos" :key="p.id" :value="p.id">{{ p.nome }}</option>
                </select>

                <select v-model="tipoFiltro" class="rounded-lg border bg-background px-3 py-2 text-sm" @change="aplicarFiltroMovimentacoes">
                    <option value="">Todos os tipos de movimento</option>
                    <option v-for="t in tiposMovimento" :key="t" :value="t">{{ t }}</option>
                </select>
            </div>

            <div class="overflow-x-auto rounded-2xl border bg-card shadow-sm">
                <table class="w-full text-left text-sm">
                    <thead class="border-b bg-gradient-to-r from-sky-500/10 via-muted/40 to-transparent text-xs text-muted-foreground uppercase">
                        <tr>
                            <th class="px-4 py-3">Data/Hora</th>
                            <th class="px-4 py-3">Tipo</th>
                            <th class="px-4 py-3">Produto</th>
                            <th class="px-4 py-3">Lote / Cupom / Obs.</th>
                            <th class="px-4 py-3 text-right">Quantidade</th>
                            <th class="px-4 py-3 text-right">Custo Unit.</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="mov in movimentacoes.data" :key="mov.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3 font-mono text-xs whitespace-nowrap text-muted-foreground">
                                {{ formatarDataHora(mov.data_hora) }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex items-center gap-1 rounded px-2 py-0.5 text-xs font-semibold"
                                    :class="{
                                        'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300': mov.tipo_movimento === 'ENTRADA_COMPRA',
                                        'bg-blue-500/15 text-blue-700 dark:text-blue-300': mov.tipo_movimento === 'SAIDA_VENDA',
                                        'bg-amber-500/15 text-amber-700 dark:text-amber-300': mov.tipo_movimento === 'ESTORNO_VENDA',
                                        'bg-rose-500/15 text-rose-700 dark:text-rose-300': mov.tipo_movimento === 'BAIXA_PERDA',
                                    }"
                                >
                                    <ArrowUpRight
                                        v-if="mov.tipo_movimento === 'ENTRADA_COMPRA' || mov.tipo_movimento === 'ESTORNO_VENDA'"
                                        class="size-3.5"
                                    />
                                    <ArrowDownRight v-else class="size-3.5" />
                                    {{ mov.tipo_movimento }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-medium">
                                {{ mov.produto?.nome }}
                                <span class="ml-1 font-mono text-xs text-muted-foreground">({{ mov.produto?.codigo_barras }})</span>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div class="flex flex-wrap items-center gap-1 font-mono">
                                    <span v-if="mov.lote" class="rounded bg-secondary px-1.5 py-0.5">
                                        Lote: {{ mov.lote.numero_lote }}
                                    </span>
                                    <span v-if="mov.venda" class="rounded bg-secondary px-1.5 py-0.5">
                                        {{ mov.venda.numero_cupom }}
                                    </span>
                                </div>
                                <div v-if="mov.observacao" class="mt-0.5 text-muted-foreground">
                                    {{ mov.observacao }}
                                </div>
                                <span v-if="!mov.lote && !mov.venda && !mov.observacao" class="text-muted-foreground">—</span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold tabular-nums">
                                {{ Number(mov.quantidade).toFixed(mov.produto?.unidade_medida === 'UN' ? 0 : 3) }}
                                {{ mov.produto?.unidade_medida }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs tabular-nums">
                                {{ moeda(mov.custo_unitario) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination
                :links="movimentacoes.links"
                :meta="{ from: movimentacoes.from, to: movimentacoes.to, total: movimentacoes.total }"
            />
        </div>

        <!-- ABA 2: Posição de Saldos -->
        <div v-if="abaAtiva === 'saldos'" class="overflow-x-auto rounded-2xl border bg-card shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-gradient-to-r from-amber-500/10 via-muted/40 to-transparent text-xs text-muted-foreground uppercase">
                    <tr>
                        <th class="px-4 py-3">EAN-13</th>
                        <th class="px-4 py-3">Produto</th>
                        <th class="px-4 py-3 text-right">Custo Médio</th>
                        <th class="px-4 py-3 text-right">Estoque Mínimo</th>
                        <th class="px-4 py-3 text-right">Estoque Atual</th>
                        <th class="w-36 px-4 py-3">Nível</th>
                        <th class="px-4 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="p in produtos" :key="p.id" class="hover:bg-muted/30">
                        <td class="px-4 py-3 font-mono text-xs">{{ p.codigo_barras }}</td>
                        <td class="px-4 py-3 font-medium">{{ p.nome }}</td>
                        <td class="px-4 py-3 text-right font-mono text-xs tabular-nums">{{ moeda(p.preco_custo_medio) }}</td>
                        <td class="px-4 py-3 text-right font-mono text-xs text-muted-foreground tabular-nums">
                            {{ p.estoque_minimo.toFixed(p.unidade_medida === 'UN' ? 0 : 3) }} {{ p.unidade_medida }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-bold tabular-nums">
                            {{ p.estoque_atual.toFixed(p.unidade_medida === 'UN' ? 0 : 3) }} {{ p.unidade_medida }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="h-2 overflow-hidden rounded-full bg-muted">
                                <div
                                    class="h-full rounded-full"
                                    :class="
                                        p.abaixo_minimo
                                            ? 'bg-gradient-to-r from-rose-500 to-amber-400'
                                            : 'bg-gradient-to-r from-emerald-500 to-teal-400'
                                    "
                                    :style="{ width: `${percentualEstoque(p.estoque_atual, p.estoque_minimo)}%` }"
                                />
                            </div>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span
                                v-if="p.abaixo_minimo"
                                class="inline-flex items-center gap-1 rounded-full border border-amber-500/30 bg-amber-500/15 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:text-amber-300"
                            >
                                <AlertTriangle class="size-3" />
                                Reposição Necessária
                            </span>
                            <span
                                v-else
                                class="rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300"
                            >
                                Normal
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- ABA 3: Gestão de Lotes e Validade -->
        <div v-if="abaAtiva === 'lotes'" class="grid gap-6 lg:grid-cols-3">
            <div v-if="can.manage_lotes" class="rounded-xl border bg-card p-5 shadow-xs">
                <h2 class="mb-4 text-base font-semibold">Cadastrar Lote de Perecível</h2>
                <form class="space-y-4" @submit.prevent="cadastrarLote">
                    <div>
                        <label class="mb-1 block text-xs font-medium">Produto</label>
                        <select v-model="formLote.produto_id" required class="w-full rounded-lg border bg-background px-3 py-2 text-sm">
                            <option value="" disabled>Selecione o produto...</option>
                            <option v-for="p in produtos" :key="p.id" :value="p.id">{{ p.nome }}</option>
                        </select>
                        <p v-if="formLote.errors.produto_id" class="mt-1 text-xs text-rose-500">{{ formLote.errors.produto_id }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium">Número / Código do Lote</label>
                        <input
                            v-model="formLote.numero_lote"
                            type="text"
                            required
                            placeholder="Ex: LOTE-2026-A"
                            class="w-full rounded-lg border bg-background px-3 py-2 font-mono text-sm"
                        />
                        <p v-if="formLote.errors.numero_lote" class="mt-1 text-xs text-rose-500">{{ formLote.errors.numero_lote }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium">Data de Validade</label>
                        <input
                            v-model="formLote.data_validade"
                            type="date"
                            required
                            class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                        />
                        <p v-if="formLote.errors.data_validade" class="mt-1 text-xs text-rose-500">{{ formLote.errors.data_validade }}</p>
                    </div>
                    <button
                        type="submit"
                        :disabled="formLote.processing"
                        class="w-full rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground"
                    >
                        Salvar Lote
                    </button>
                </form>
            </div>

            <div class="overflow-hidden rounded-2xl border bg-card shadow-sm lg:col-span-2">
                <div class="border-b bg-gradient-to-r from-rose-500/10 to-transparent px-5 py-4">
                    <h2 class="font-bold">Lotes Cadastrados por Ordem de Vencimento</h2>
                </div>
                <div class="divide-y">
                    <div v-if="lotes.length === 0" class="p-6 text-center text-sm text-muted-foreground">
                        Nenhum lote registrado.
                    </div>
                    <div
                        v-for="lote in lotes"
                        :key="lote.id"
                        class="flex items-center justify-between px-5 py-3.5 text-sm"
                    >
                        <div>
                            <div class="font-medium">{{ lote.produto?.nome }}</div>
                            <div class="font-mono text-xs text-muted-foreground">Lote: {{ lote.numero_lote }}</div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center gap-1 rounded bg-secondary px-2.5 py-1 font-mono text-xs font-semibold">
                                <Calendar class="size-3.5" />
                                Validade: {{ lote.data_validade }}
                            </span>
                            <button
                                v-if="can.manage_lotes"
                                type="button"
                                class="rounded p-1.5 text-rose-600 hover:bg-rose-500/10"
                                @click="pedirExclusaoLote(lote)"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Entrada de Mercadoria -->
    <Dialog :open="modalEntradaAberto" @update:open="fecharModalEntrada">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader>
                <div class="flex items-center gap-3">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-sm">
                        <PackagePlus class="size-5" />
                    </div>
                    <div>
                        <DialogTitle>Entrada de Compra (Recebimento)</DialogTitle>
                        <DialogDescription>
                            O preço de custo médio do produto é recalculado automaticamente de forma ponderada.
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <form class="grid gap-4 pt-2 sm:grid-cols-2" @submit.prevent="registrarEntradaCompra">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium">Produto</label>
                    <select v-model="formEntrada.produto_id" required class="w-full rounded-lg border bg-background px-3 py-2 text-sm" @change="formEntrada.lote_id = ''">
                        <option value="" disabled>Selecione o produto...</option>
                        <option v-for="p in produtos" :key="p.id" :value="p.id">
                            {{ p.nome }} (Atual: {{ p.estoque_atual }} {{ p.unidade_medida }} | Custo Médio: {{ moeda(p.preco_custo_medio) }})
                        </option>
                    </select>
                    <p v-if="formEntrada.errors.produto_id" class="mt-1 text-xs text-rose-500">{{ formEntrada.errors.produto_id }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium">Quantidade Recebida</label>
                    <input
                        v-model="formEntrada.quantidade"
                        type="number"
                        step="0.001"
                        min="0.001"
                        required
                        placeholder="Ex: 50 ou 12.500"
                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                    />
                    <p v-if="formEntrada.errors.quantidade" class="mt-1 text-xs text-rose-500">{{ formEntrada.errors.quantidade }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium">Custo Unitário da Nota (R$)</label>
                    <input
                        v-model="formEntrada.custo_unitario"
                        type="number"
                        step="0.01"
                        min="0"
                        required
                        placeholder="Ex: 19.90"
                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                    />
                    <p v-if="formEntrada.errors.custo_unitario" class="mt-1 text-xs text-rose-500">{{ formEntrada.errors.custo_unitario }}</p>
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium">Lote Existente (Opcional)</label>
                    <select v-model="formEntrada.lote_id" class="w-full rounded-lg border bg-background px-3 py-2 text-sm">
                        <option value="">Sem lote / Criar novo lote abaixo</option>
                        <option v-for="l in lotesDoProdutoEntrada" :key="l.id" :value="l.id">
                            {{ l.numero_lote }} (Val: {{ l.data_validade }})
                        </option>
                    </select>
                    <p v-if="formEntrada.errors.lote_id" class="mt-1 text-xs text-rose-500">{{ formEntrada.errors.lote_id }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium">Ou Novo Número de Lote (Perecíveis)</label>
                    <input
                        v-model="formEntrada.numero_lote"
                        type="text"
                        placeholder="Ex: LOTE-2026-99"
                        class="w-full rounded-lg border bg-background px-3 py-2 font-mono text-sm"
                    />
                    <p v-if="formEntrada.errors.numero_lote" class="mt-1 text-xs text-rose-500">{{ formEntrada.errors.numero_lote }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium">Data de Validade do Novo Lote</label>
                    <input
                        v-model="formEntrada.data_validade"
                        type="date"
                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                    />
                    <p v-if="formEntrada.errors.data_validade" class="mt-1 text-xs text-rose-500">{{ formEntrada.errors.data_validade }}</p>
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium">Observação / NF-e / Fornecedor (Opcional)</label>
                    <input
                        v-model="formEntrada.observacao"
                        type="text"
                        maxlength="500"
                        placeholder="Ex: NF-e 001458 — Distribuidora Sul"
                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                    />
                </div>

                <DialogFooter class="gap-2 pt-2 sm:col-span-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Cancelar</Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        :disabled="formEntrada.processing"
                        class="bg-emerald-600 text-white hover:bg-emerald-500"
                    >
                        Confirmar Entrada no Estoque
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Modal: Baixa por Perda / Avaria -->
    <Dialog :open="modalPerdaAberto" @update:open="fecharModalPerda">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <div class="flex items-center gap-3">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-rose-600 to-red-600 text-white shadow-sm">
                        <PackageMinus class="size-5" />
                    </div>
                    <div>
                        <DialogTitle>Baixa por Perda / Avaria</DialogTitle>
                        <DialogDescription>
                            Deduz imediatamente do estoque atual e grava auditoria com tipo <code class="font-mono">BAIXA_PERDA</code>.
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <form class="space-y-4 pt-2" @submit.prevent="registrarBaixaPerda">
                <div>
                    <label class="mb-1 block text-xs font-medium">Produto</label>
                    <select v-model="formPerda.produto_id" required class="w-full rounded-lg border bg-background px-3 py-2 text-sm" @change="formPerda.lote_id = ''">
                        <option value="" disabled>Selecione o produto...</option>
                        <option v-for="p in produtos" :key="p.id" :value="p.id">
                            {{ p.nome }} (Disponível: {{ p.estoque_atual }} {{ p.unidade_medida }})
                        </option>
                    </select>
                    <p v-if="formPerda.errors.produto_id" class="mt-1 text-xs text-rose-500">{{ formPerda.errors.produto_id }}</p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium">Quantidade Perdida/Avariada</label>
                        <input
                            v-model="formPerda.quantidade"
                            type="number"
                            step="0.001"
                            min="0.001"
                            required
                            class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                        />
                        <p v-if="formPerda.errors.quantidade" class="mt-1 text-xs text-rose-500">{{ formPerda.errors.quantidade }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium">Lote Afetado (Opcional)</label>
                        <select v-model="formPerda.lote_id" class="w-full rounded-lg border bg-background px-3 py-2 text-sm">
                            <option value="">Não especificado</option>
                            <option v-for="l in lotesDoProdutoPerda" :key="l.id" :value="l.id">
                                {{ l.numero_lote }} (Val: {{ l.data_validade }})
                            </option>
                        </select>
                        <p v-if="formPerda.errors.lote_id" class="mt-1 text-xs text-rose-500">{{ formPerda.errors.lote_id }}</p>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium">Motivo / Observação (Opcional)</label>
                    <input
                        v-model="formPerda.observacao"
                        type="text"
                        maxlength="500"
                        placeholder="Ex: Produto vencido, embalagem rasgada, quebra na reposição..."
                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                    />
                </div>

                <DialogFooter class="gap-2 pt-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Cancelar</Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        :disabled="formPerda.processing"
                        class="bg-rose-600 text-white hover:bg-rose-500"
                    >
                        Confirmar Baixa de Perda
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <Dialog :open="modalExcluirLote" @update:open="modalExcluirLote = $event">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Remover lote</DialogTitle>
                <DialogDescription>
                    Deseja remover o lote <strong class="font-mono text-foreground">{{ loteParaExcluir?.numero_lote }}</strong>?
                    Movimentações históricas manterão registro sem vínculo com o lote.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline">Cancelar</Button>
                </DialogClose>
                <Button variant="destructive" @click="confirmarExclusaoLote">Remover Lote</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
