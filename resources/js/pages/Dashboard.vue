<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowDownRight,
    ArrowUpRight,
    BarChart3,
    Boxes,
    CalendarClock,
    CreditCard,
    DollarSign,
    Lock,
    PackageSearch,
    Receipt,
    ShoppingCart,
    Sparkles,
    Store,
    Tag,
    TrendingDown,
    TrendingUp,
    Unlock,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';

type ProdutoAlerta = {
    id: number;
    codigo_barras: string;
    nome: string;
    unidade_medida: string;
    estoque_atual: string | number;
    estoque_minimo: string | number;
};

type LoteAlerta = {
    id: number;
    numero_lote: string;
    data_validade: string;
    dias_restantes: number;
    produto?: {
        id: number;
        nome: string;
        codigo_barras: string;
        estoque_atual: string | number;
        unidade_medida: string;
    } | null;
};

type SessaoAberta = {
    id: number;
    data_abertura: string;
    saldo_inicial: string | number;
    caixa?: { id: number; numero_guiche: number };
    operador?: { id: number; name: string; email: string };
};

type MovimentacaoResumo = {
    id: number;
    tipo_movimento: string;
    quantidade: string | number;
    custo_unitario: string | number;
    data_hora: string;
    produto?: { id: number; nome: string; unidade_medida: string };
    lote?: { id: number; numero_lote: string } | null;
};

type VendaResumo = {
    id: number;
    numero_cupom: string;
    data_hora: string;
    valor_total: string | number;
    status: string;
    sessao_caixa?: {
        caixa?: { numero_guiche: number };
        operador?: { name: string };
    };
    pagamentos?: Array<{
        id: number;
        forma_pagamento: string;
        valor_pago: string | number;
    }>;
};

type DiaSerie = {
    dia: string;
    label: string;
    weekday: string;
    total: number;
    cupons: number;
    is_hoje: boolean;
};

type FormaPagamentoHoje = {
    forma_pagamento: string;
    total_liquido: number;
    qtd: number;
    percentual: number;
};

const props = defineProps<{
    kpis: {
        total_produtos: number | null;
        produtos_estoque_critico_count: number | null;
        lotes_alerta_count: number | null;
        lotes_vencidos_count: number | null;
        faturamento_hoje: number | null;
        faturamento_ontem: number | null;
        variacao_faturamento_hoje: number | null;
        ticket_medio_hoje: number | null;
        cupons_hoje: number | null;
        caixas_abertos_count: number | null;
        promocoes_ativas_count: number | null;
    };
    minhaSessaoAberta: SessaoAberta | null;
    produtosEstoqueCritico: ProdutoAlerta[];
    lotesProximosVencimento: LoteAlerta[];
    sessoesAbertas: SessaoAberta[];
    ultimasMovimentacoes: MovimentacaoResumo[];
    resumoMovimentacoesHoje: {
        ENTRADA_COMPRA: number;
        SAIDA_VENDA: number;
        ESTORNO_VENDA: number;
        BAIXA_PERDA: number;
    } | null;
    ultimasVendas: VendaResumo[];
    vendasUltimos7Dias: DiaSerie[];
    porFormaPagamentoHoje: FormaPagamentoHoje[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard Operacional', href: '/dashboard' }],
    },
});

const page = usePage();
const can = computed(() => page.props.auth?.can ?? {});
const roles = computed(() => page.props.auth?.roles ?? []);

const dataAtualFormatada = computed(() =>
    new Date().toLocaleDateString('pt-BR', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }),
);

const maxVenda7Dias = computed(() => {
    const valores = props.vendasUltimos7Dias.map((d) => d.total);
    return Math.max(1, ...valores);
});

const total7Dias = computed(() =>
    props.vendasUltimos7Dias.reduce((acc, d) => acc + d.total, 0),
);

const cupons7Dias = computed(() =>
    props.vendasUltimos7Dias.reduce((acc, d) => acc + d.cupons, 0),
);

function moeda(valor: string | number | null | undefined): string {
    return Number(valor ?? 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function qtd(valor: string | number, unidade = 'UN'): string {
    const dec = unidade === 'UN' ? 0 : 3;
    return `${Number(valor).toLocaleString('pt-BR', { minimumFractionDigits: dec, maximumFractionDigits: 3 })} ${unidade}`;
}

function formatarDataHora(iso: string): string {
    return new Date(iso).toLocaleString('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function percentualEstoque(atual: string | number, minimo: string | number): number {
    const min = Number(minimo);
    if (min <= 0) {
        return 0;
    }
    return Math.max(4, Math.min(100, Math.round((Number(atual) / min) * 100)));
}

function paymentMeta(forma: string): { label: string; bg: string; badge: string } {
    switch (forma) {
        case 'PIX':
            return {
                label: 'PIX',
                bg: 'bg-emerald-500',
                badge: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
            };
        case 'CARTAO_CREDITO':
            return {
                label: 'Crédito',
                bg: 'bg-indigo-500',
                badge: 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300',
            };
        case 'CARTAO_DEBITO':
            return {
                label: 'Débito',
                bg: 'bg-sky-500',
                badge: 'bg-sky-500/15 text-sky-700 dark:text-sky-300',
            };
        case 'DINHEIRO':
            return {
                label: 'Dinheiro',
                bg: 'bg-amber-500',
                badge: 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
            };
        case 'VALE_ALIMENTACAO':
            return {
                label: 'Vale Aliment.',
                bg: 'bg-violet-500',
                badge: 'bg-violet-500/15 text-violet-700 dark:text-violet-300',
            };
        default:
            return {
                label: forma,
                bg: 'bg-slate-400',
                badge: 'bg-muted text-muted-foreground',
            };
    }
}

function movMeta(tipo: string): { label: string; iconBg: string; badge: string; entrada: boolean } {
    switch (tipo) {
        case 'ENTRADA_COMPRA':
            return {
                label: 'Entrada',
                iconBg: 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                badge: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
                entrada: true,
            };
        case 'SAIDA_VENDA':
            return {
                label: 'Saída Venda',
                iconBg: 'bg-sky-500/15 text-sky-600 dark:text-sky-400',
                badge: 'bg-sky-500/15 text-sky-700 dark:text-sky-300',
                entrada: false,
            };
        case 'ESTORNO_VENDA':
            return {
                label: 'Estorno',
                iconBg: 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
                badge: 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
                entrada: true,
            };
        case 'BAIXA_PERDA':
            return {
                label: 'Perda / Avaria',
                iconBg: 'bg-rose-500/15 text-rose-600 dark:text-rose-400',
                badge: 'bg-rose-500/15 text-rose-700 dark:text-rose-300',
                entrada: false,
            };
        default:
            return {
                label: tipo,
                iconBg: 'bg-muted text-muted-foreground',
                badge: 'bg-muted text-muted-foreground',
                entrada: false,
            };
    }
}

function loteBadge(dias: number): { label: string; cls: string } {
    if (dias < 0) {
        return {
            label: `Vencido há ${Math.abs(dias)}d`,
            cls: 'border-rose-500/40 bg-rose-500/15 text-rose-700 dark:text-rose-300',
        };
    }
    if (dias === 0) {
        return {
            label: 'Vence hoje',
            cls: 'border-rose-500/40 bg-rose-500/15 text-rose-700 dark:text-rose-300',
        };
    }
    if (dias <= 7) {
        return {
            label: `Vence em ${dias}d`,
            cls: 'border-orange-500/40 bg-orange-500/15 text-orange-700 dark:text-orange-300',
        };
    }
    return {
        label: `Vence em ${dias}d`,
        cls: 'border-amber-500/40 bg-amber-500/15 text-amber-700 dark:text-amber-300',
    };
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Hero Executivo Colorido -->
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-950 via-teal-900 to-indigo-950 p-6 text-white shadow-lg shadow-emerald-950/15 md:p-7">
            <div class="pointer-events-none absolute -top-24 -right-20 size-72 rounded-full bg-emerald-400/20 blur-3xl" />
            <div class="pointer-events-none absolute -bottom-24 left-1/4 size-64 rounded-full bg-indigo-400/20 blur-3xl" />

            <div class="relative z-10 flex flex-col justify-between gap-6 xl:flex-row xl:items-center">
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-300/30 bg-emerald-400/15 px-3 py-0.5 text-xs font-semibold text-emerald-200">
                            <Sparkles class="size-3.5" />
                            Centro de Operações
                        </span>
                        <span class="rounded-full border border-white/15 bg-white/10 px-2.5 py-0.5 text-[11px] font-medium text-emerald-50/90 capitalize">
                            {{ dataAtualFormatada }}
                        </span>
                    </div>
                    <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">
                        Olá, {{ page.props.auth.user?.name }}!
                    </h1>
                    <p class="max-w-2xl text-sm text-emerald-100/80">
                        Visão em tempo real da operação do supermercado
                        <span v-if="roles.length > 0">
                            • Perfil ativo:
                            <strong class="text-white">{{ roles.join(', ') }}</strong>
                        </span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        v-if="can.operate_pdv"
                        href="/pdv"
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-emerald-950/30 transition hover:bg-emerald-400"
                    >
                        <ShoppingCart class="size-4" />
                        Frente de Caixa (PDV)
                    </Link>
                    <Link
                        v-if="can.view_estoque"
                        href="/estoque"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2.5 text-xs font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                    >
                        <Boxes class="size-4" />
                        Estoque
                    </Link>
                    <Link
                        v-if="can.view_produtos"
                        href="/catalogo"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2.5 text-xs font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                    >
                        <PackageSearch class="size-4" />
                        Catálogo
                    </Link>
                    <Link
                        v-if="can.view_relatorio_vendas || can.view_relatorio_estoque"
                        href="/relatorios"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-300/30 bg-indigo-500/25 px-3.5 py-2.5 text-xs font-semibold text-indigo-100 backdrop-blur-sm transition hover:bg-indigo-500/40"
                    >
                        <BarChart3 class="size-4" />
                        Relatórios
                    </Link>
                </div>
            </div>
        </section>

        <!-- Status rápido do caixa para operadores sem acesso a relatórios -->
        <div
            v-if="can.operate_pdv && !can.view_relatorio_vendas"
            class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border p-5 shadow-sm"
            :class="
                minhaSessaoAberta
                    ? 'border-emerald-500/40 bg-gradient-to-r from-emerald-500/15 via-teal-500/10 to-transparent'
                    : 'border-amber-500/40 bg-gradient-to-r from-amber-500/15 via-orange-500/10 to-transparent'
            "
        >
            <div class="flex items-center gap-4">
                <div
                    class="flex size-12 items-center justify-center rounded-xl text-white shadow-sm"
                    :class="minhaSessaoAberta ? 'bg-gradient-to-br from-emerald-500 to-teal-600' : 'bg-gradient-to-br from-amber-500 to-orange-600'"
                >
                    <Unlock v-if="minhaSessaoAberta" class="size-6" />
                    <Lock v-else class="size-6" />
                </div>
                <div>
                    <h2 class="text-base font-bold">
                        {{ minhaSessaoAberta ? `Seu caixa está ABERTO — Guichê #${minhaSessaoAberta.caixa?.numero_guiche}` : 'Seu caixa está FECHADO' }}
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        {{
                            minhaSessaoAberta
                                ? `Aberto em ${formatarDataHora(minhaSessaoAberta.data_abertura)} • Troco inicial: ${moeda(minhaSessaoAberta.saldo_inicial)}`
                                : 'Acesse o PDV para vincular-se a um guichê e iniciar as vendas.'
                        }}
                    </p>
                </div>
            </div>
            <Link
                href="/pdv"
                class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-500"
            >
                {{ minhaSessaoAberta ? 'Voltar ao PDV' : 'Abrir Meu Caixa' }}
            </Link>
        </div>

        <!-- Cards KPI Vibrantes (filtrados estritamente por permissão) -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Vendas Hoje -->
            <div
                v-if="kpis.faturamento_hoje !== null"
                class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-700 p-5 text-white shadow-md shadow-emerald-600/20"
            >
                <div class="pointer-events-none absolute -top-8 -right-8 size-28 rounded-full bg-white/10" />
                <div class="relative z-10 flex items-center justify-between">
                    <span class="text-xs font-semibold tracking-wider text-emerald-100 uppercase">Vendas Hoje</span>
                    <div class="flex size-9 items-center justify-center rounded-xl bg-white/15">
                        <DollarSign class="size-5" />
                    </div>
                </div>
                <div class="relative z-10 mt-3 text-3xl font-extrabold tracking-tight tabular-nums">
                    {{ moeda(kpis.faturamento_hoje) }}
                </div>
                <div class="relative z-10 mt-2 flex flex-wrap items-center gap-2 text-xs text-emerald-100">
                    <span
                        v-if="kpis.variacao_faturamento_hoje !== null"
                        class="inline-flex items-center gap-0.5 rounded-full bg-white/20 px-2 py-0.5 font-bold text-white"
                    >
                        <TrendingUp v-if="kpis.variacao_faturamento_hoje >= 0" class="size-3" />
                        <TrendingDown v-else class="size-3" />
                        {{ kpis.variacao_faturamento_hoje >= 0 ? '+' : '' }}{{ kpis.variacao_faturamento_hoje }}%
                    </span>
                    <span>{{ kpis.cupons_hoje }} cupom(ns) • Ticket {{ moeda(kpis.ticket_medio_hoje) }}</span>
                </div>
            </div>

            <!-- Catálogo & Ofertas -->
            <div
                v-if="kpis.total_produtos !== null"
                class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-700 p-5 text-white shadow-md shadow-indigo-600/20"
            >
                <div class="pointer-events-none absolute -top-8 -right-8 size-28 rounded-full bg-white/10" />
                <div class="relative z-10 flex items-center justify-between">
                    <span class="text-xs font-semibold tracking-wider text-indigo-100 uppercase">Catálogo & Ofertas</span>
                    <div class="flex size-9 items-center justify-center rounded-xl bg-white/15">
                        <Tag class="size-5" />
                    </div>
                </div>
                <div class="relative z-10 mt-3 text-3xl font-extrabold tracking-tight tabular-nums">
                    {{ kpis.total_produtos }} <span class="text-base font-semibold text-indigo-100">SKUs</span>
                </div>
                <div class="relative z-10 mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-indigo-100">
                    <span class="shrink-0 whitespace-nowrap rounded-full bg-white/20 px-2 py-0.5 font-bold text-white">
                        {{ kpis.promocoes_ativas_count }} ativa(s)
                    </span>
                    <span class="whitespace-nowrap">promoção(ões) agora</span>
                </div>
            </div>

            <!-- Estoque Crítico -->
            <div
                v-if="kpis.produtos_estoque_critico_count !== null"
                class="relative overflow-hidden rounded-2xl p-5 text-white shadow-md"
                :class="
                    kpis.produtos_estoque_critico_count > 0
                        ? 'bg-gradient-to-br from-amber-500 to-orange-600 shadow-amber-500/20'
                        : 'bg-gradient-to-br from-emerald-500 to-green-600 shadow-emerald-500/20'
                "
            >
                <div class="pointer-events-none absolute -top-8 -right-8 size-28 rounded-full bg-white/10" />
                <div class="relative z-10 flex items-center justify-between">
                    <span class="text-xs font-semibold tracking-wider text-white/90 uppercase">Estoque Crítico</span>
                    <div class="flex size-9 items-center justify-center rounded-xl bg-white/15">
                        <AlertTriangle class="size-5" />
                    </div>
                </div>
                <div class="relative z-10 mt-3 text-3xl font-extrabold tracking-tight tabular-nums">
                    {{ kpis.produtos_estoque_critico_count }} <span class="text-base font-semibold text-white/90">item(ns)</span>
                </div>
                <p class="relative z-10 mt-2 text-xs text-white/90">
                    {{
                        kpis.produtos_estoque_critico_count > 0
                            ? 'Abaixo ou igual ao estoque mínimo'
                            : 'Todos os produtos abastecidos!'
                    }}
                </p>
            </div>

            <!-- Caixas Abertos -->
            <div
                v-if="kpis.caixas_abertos_count !== null"
                class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-sky-600 to-cyan-700 p-5 text-white shadow-md shadow-sky-600/20"
            >
                <div class="pointer-events-none absolute -top-8 -right-8 size-28 rounded-full bg-white/10" />
                <div class="relative z-10 flex items-center justify-between">
                    <span class="text-xs font-semibold tracking-wider text-sky-100 uppercase">Caixas Abertos</span>
                    <div class="flex size-9 items-center justify-center rounded-xl bg-white/15">
                        <Store class="size-5" />
                    </div>
                </div>
                <div class="relative z-10 mt-3 text-3xl font-extrabold tracking-tight tabular-nums">
                    {{ kpis.caixas_abertos_count }} <span class="text-base font-semibold text-sky-100">guichê(s)</span>
                </div>
                <p v-if="kpis.lotes_alerta_count !== null" class="relative z-10 mt-2 text-xs text-sky-100">
                    {{ kpis.lotes_alerta_count }} lote(s) em alerta
                    <span v-if="kpis.lotes_vencidos_count && kpis.lotes_vencidos_count > 0" class="font-bold text-rose-200">
                        ({{ kpis.lotes_vencidos_count }} vencido(s))
                    </span>
                </p>
                <p v-else class="relative z-10 mt-2 text-xs text-sky-100">
                    Sessões ativas no momento
                </p>
            </div>

            <!-- Validade de Lotes (para Estoquista que não vê caixas) -->
            <div
                v-if="kpis.lotes_alerta_count !== null && kpis.caixas_abertos_count === null"
                class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-rose-600 to-pink-700 p-5 text-white shadow-md shadow-rose-600/20"
            >
                <div class="pointer-events-none absolute -top-8 -right-8 size-28 rounded-full bg-white/10" />
                <div class="relative z-10 flex items-center justify-between">
                    <span class="text-xs font-semibold tracking-wider text-rose-100 uppercase">Validade de Lotes</span>
                    <div class="flex size-9 items-center justify-center rounded-xl bg-white/15">
                        <CalendarClock class="size-5" />
                    </div>
                </div>
                <div class="relative z-10 mt-3 text-3xl font-extrabold tracking-tight tabular-nums">
                    {{ kpis.lotes_alerta_count }} <span class="text-base font-semibold text-rose-100">lote(s)</span>
                </div>
                <p class="relative z-10 mt-2 text-xs text-rose-100">
                    {{ kpis.lotes_vencidos_count ? `${kpis.lotes_vencidos_count} já vencido(s) • ` : '' }}Vencendo em até 15 dias
                </p>
            </div>
        </div>

        <!-- Painel Analítico: Gráfico 7 dias + Pagamentos Hoje (apenas view_relatorio_vendas) -->
        <div v-if="can.view_relatorio_vendas" class="grid gap-6 lg:grid-cols-12">
            <!-- Gráfico dos últimos 7 dias -->
            <div class="rounded-2xl border bg-card p-5 shadow-sm lg:col-span-8">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="flex items-center gap-2 font-bold">
                            <span class="flex size-8 items-center justify-center rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                <TrendingUp class="size-4" />
                            </span>
                            Faturamento dos Últimos 7 Dias
                        </h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Acumulado: <strong class="text-foreground">{{ moeda(total7Dias) }}</strong> em {{ cupons7Dias }} cupom(ns)
                        </p>
                    </div>
                    <Link
                        href="/relatorios"
                        class="inline-flex items-center gap-1 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-500/20 dark:text-emerald-300"
                    >
                        Relatório completo →
                    </Link>
                </div>

                <div class="grid h-52 grid-cols-7 items-end gap-2 sm:gap-3">
                    <div
                        v-for="dia in vendasUltimos7Dias"
                        :key="dia.dia"
                        class="group flex h-full flex-col items-center justify-end gap-1.5"
                    >
                        <div class="text-[10px] font-bold text-muted-foreground opacity-0 transition group-hover:opacity-100 tabular-nums sm:text-[11px]">
                            {{ moeda(dia.total) }}
                        </div>
                        <div class="relative flex h-36 w-full max-w-14 items-end justify-center overflow-hidden rounded-t-xl bg-muted/60">
                            <div
                                class="w-full rounded-t-xl transition-all duration-500"
                                :class="
                                    dia.is_hoje
                                        ? 'bg-gradient-to-t from-emerald-600 via-teal-500 to-emerald-400 shadow-sm shadow-emerald-500/40'
                                        : 'bg-gradient-to-t from-indigo-600/80 to-sky-400/90 group-hover:from-emerald-600 group-hover:to-teal-400'
                                "
                                :style="{ height: `${dia.total > 0 ? Math.max(8, Math.round((dia.total / maxVenda7Dias) * 100)) : 2}%` }"
                                :title="`${dia.label}: ${moeda(dia.total)} (${dia.cupons} cupons)`"
                            />
                        </div>
                        <div class="text-center leading-tight">
                            <div
                                class="text-[11px] font-bold"
                                :class="dia.is_hoje ? 'text-emerald-600 dark:text-emerald-400' : 'text-foreground'"
                            >
                                {{ dia.is_hoje ? 'Hoje' : dia.weekday }}
                            </div>
                            <div class="text-[10px] text-muted-foreground tabular-nums">{{ dia.label }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mix de Pagamentos Hoje + Caixas Ativos -->
            <div class="flex flex-col gap-5 lg:col-span-4">
                <div class="rounded-2xl border bg-card p-5 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="flex items-center gap-2 font-bold">
                            <span class="flex size-8 items-center justify-center rounded-lg bg-indigo-500/15 text-indigo-600 dark:text-indigo-400">
                                <CreditCard class="size-4" />
                            </span>
                            Pagamentos Hoje
                        </h2>
                        <span class="text-xs font-semibold text-muted-foreground tabular-nums">
                            {{ moeda(kpis.faturamento_hoje) }}
                        </span>
                    </div>

                    <div v-if="porFormaPagamentoHoje.length === 0" class="rounded-xl border border-dashed py-6 text-center text-xs text-muted-foreground">
                        Nenhuma venda concluída hoje ainda.
                    </div>

                    <template v-else>
                        <!-- Barra empilhada -->
                        <div class="mb-4 flex h-3.5 overflow-hidden rounded-full bg-muted">
                            <div
                                v-for="fp in porFormaPagamentoHoje"
                                :key="fp.forma_pagamento"
                                :class="paymentMeta(fp.forma_pagamento).bg"
                                :style="{ width: `${Math.max(4, fp.percentual)}%` }"
                                :title="`${paymentMeta(fp.forma_pagamento).label}: ${moeda(fp.total_liquido)} (${fp.percentual}%)`"
                            />
                        </div>

                        <div class="space-y-2.5">
                            <div
                                v-for="fp in porFormaPagamentoHoje"
                                :key="fp.forma_pagamento"
                                class="flex items-center justify-between text-xs"
                            >
                                <div class="flex items-center gap-2">
                                    <span class="size-2.5 rounded-full" :class="paymentMeta(fp.forma_pagamento).bg" />
                                    <span class="font-semibold">{{ paymentMeta(fp.forma_pagamento).label }}</span>
                                    <span class="text-muted-foreground">({{ fp.qtd }})</span>
                                </div>
                                <div class="flex items-center gap-2 tabular-nums">
                                    <span class="font-bold">{{ moeda(fp.total_liquido) }}</span>
                                    <span class="rounded bg-muted px-1.5 py-0.5 text-[10px] font-semibold">{{ fp.percentual }}%</span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Guichês Abertos Agora -->
                <div class="rounded-2xl border bg-card p-5 shadow-sm">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="flex items-center gap-2 text-sm font-bold">
                            <span class="flex size-7 items-center justify-center rounded-lg bg-sky-500/15 text-sky-600 dark:text-sky-400">
                                <Users class="size-3.5" />
                            </span>
                            Guichês Operando
                        </h3>
                        <Link href="/pdv" class="text-xs font-semibold text-sky-600 hover:underline dark:text-sky-400">
                            Ver PDV →
                        </Link>
                    </div>
                    <div v-if="sessoesAbertas.length === 0" class="text-xs text-muted-foreground">
                        Nenhum caixa aberto no momento.
                    </div>
                    <div v-else class="space-y-2">
                        <div
                            v-for="s in sessoesAbertas"
                            :key="s.id"
                            class="flex items-center justify-between rounded-xl border border-sky-500/20 bg-sky-500/5 px-3 py-2 text-xs"
                        >
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 font-bold">
                                    <span class="size-2 rounded-full bg-emerald-500" />
                                    Guichê #{{ s.caixa?.numero_guiche }}
                                </div>
                                <div class="truncate text-muted-foreground">{{ s.operador?.name }}</div>
                            </div>
                            <span class="shrink-0 font-mono text-[11px] font-semibold text-sky-700 dark:text-sky-300">
                                {{ moeda(s.saldo_inicial) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mini resumo de movimentações do dia (para Estoque) -->
        <div v-if="can.view_estoque && resumoMovimentacoesHoje" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="flex items-center justify-between rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3">
                <div>
                    <div class="text-[11px] font-semibold tracking-wider text-emerald-700 uppercase dark:text-emerald-300">Entradas Hoje</div>
                    <div class="text-xl font-extrabold text-emerald-800 tabular-nums dark:text-emerald-200">{{ resumoMovimentacoesHoje.ENTRADA_COMPRA }}</div>
                </div>
                <ArrowUpRight class="size-6 text-emerald-600/70" />
            </div>
            <div class="flex items-center justify-between rounded-2xl border border-sky-500/30 bg-sky-500/10 px-4 py-3">
                <div>
                    <div class="text-[11px] font-semibold tracking-wider text-sky-700 uppercase dark:text-sky-300">Saídas por Venda</div>
                    <div class="text-xl font-extrabold text-sky-800 tabular-nums dark:text-sky-200">{{ resumoMovimentacoesHoje.SAIDA_VENDA }}</div>
                </div>
                <ShoppingCart class="size-6 text-sky-600/70" />
            </div>
            <div class="flex items-center justify-between rounded-2xl border border-amber-500/30 bg-amber-500/10 px-4 py-3">
                <div>
                    <div class="text-[11px] font-semibold tracking-wider text-amber-700 uppercase dark:text-amber-300">Estornos Hoje</div>
                    <div class="text-xl font-extrabold text-amber-800 tabular-nums dark:text-amber-200">{{ resumoMovimentacoesHoje.ESTORNO_VENDA }}</div>
                </div>
                <ArrowUpRight class="size-6 text-amber-600/70" />
            </div>
            <div class="flex items-center justify-between rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3">
                <div>
                    <div class="text-[11px] font-semibold tracking-wider text-rose-700 uppercase dark:text-rose-300">Perdas / Avarias</div>
                    <div class="text-xl font-extrabold text-rose-800 tabular-nums dark:text-rose-200">{{ resumoMovimentacoesHoje.BAIXA_PERDA }}</div>
                </div>
                <ArrowDownRight class="size-6 text-rose-600/70" />
            </div>
        </div>

        <!-- Alertas Operacionais (apenas para quem tem permissão de estoque) -->
        <div v-if="can.view_estoque" class="grid gap-6 lg:grid-cols-2">
            <!-- Reposição -->
            <div class="overflow-hidden rounded-2xl border bg-card shadow-sm">
                <div class="flex items-center justify-between border-b bg-gradient-to-r from-amber-500/10 to-transparent px-5 py-4">
                    <div class="flex items-center gap-2.5">
                        <div class="flex size-8 items-center justify-center rounded-lg bg-amber-500/20 text-amber-600 dark:text-amber-400">
                            <AlertTriangle class="size-4" />
                        </div>
                        <h2 class="font-bold">Alertas de Reposição</h2>
                    </div>
                    <Link href="/estoque" class="text-xs font-semibold text-amber-700 hover:underline dark:text-amber-300">
                        Registrar entrada →
                    </Link>
                </div>
                <div class="divide-y">
                    <div v-if="produtosEstoqueCritico.length === 0" class="p-8 text-center text-sm text-muted-foreground">
                        Todos os produtos estão acima do estoque mínimo.
                    </div>
                    <div
                        v-for="prod in produtosEstoqueCritico"
                        :key="prod.id"
                        class="px-5 py-3.5 text-sm transition hover:bg-muted/30"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="truncate font-semibold">{{ prod.nome }}</div>
                                <div class="font-mono text-[11px] text-muted-foreground">EAN: {{ prod.codigo_barras }}</div>
                            </div>
                            <div class="shrink-0 text-right">
                                <span class="inline-flex items-center rounded-full border border-amber-500/30 bg-amber-500/15 px-2.5 py-0.5 text-xs font-bold text-amber-700 tabular-nums dark:text-amber-300">
                                    {{ qtd(prod.estoque_atual, prod.unidade_medida) }}
                                </span>
                                <div class="mt-0.5 text-[11px] text-muted-foreground tabular-nums">
                                    Mín.: {{ qtd(prod.estoque_minimo, prod.unidade_medida) }}
                                </div>
                            </div>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-rose-500 via-orange-500 to-amber-400"
                                :style="{ width: `${percentualEstoque(prod.estoque_atual, prod.estoque_minimo)}%` }"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lotes Perecíveis -->
            <div class="overflow-hidden rounded-2xl border bg-card shadow-sm">
                <div class="flex items-center justify-between border-b bg-gradient-to-r from-rose-500/10 to-transparent px-5 py-4">
                    <div class="flex items-center gap-2.5">
                        <div class="flex size-8 items-center justify-center rounded-lg bg-rose-500/20 text-rose-600 dark:text-rose-400">
                            <CalendarClock class="size-4" />
                        </div>
                        <h2 class="font-bold">Lotes Perecíveis (15 dias)</h2>
                    </div>
                    <Link href="/estoque" class="text-xs font-semibold text-rose-700 hover:underline dark:text-rose-300">
                        Ver lotes →
                    </Link>
                </div>
                <div class="divide-y">
                    <div v-if="lotesProximosVencimento.length === 0" class="p-8 text-center text-sm text-muted-foreground">
                        Nenhum lote próximo do vencimento nos próximos 15 dias.
                    </div>
                    <div
                        v-for="lote in lotesProximosVencimento"
                        :key="lote.id"
                        class="flex items-center justify-between gap-3 px-5 py-3.5 text-sm transition hover:bg-muted/30"
                    >
                        <div class="min-w-0">
                            <div class="truncate font-semibold">{{ lote.produto?.nome }}</div>
                            <div class="text-xs text-muted-foreground">
                                Lote: <span class="font-mono font-semibold text-foreground">{{ lote.numero_lote }}</span>
                                • Val: {{ lote.data_validade }}
                            </div>
                        </div>
                        <span
                            class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                            :class="loteBadge(lote.dias_restantes).cls"
                        >
                            {{ loteBadge(lote.dias_restantes).label }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Últimas Movimentações e Últimos Cupons -->
        <div v-if="can.view_estoque || can.view_relatorio_vendas" class="grid gap-6 lg:grid-cols-2">
            <div v-if="can.view_estoque" class="overflow-hidden rounded-2xl border bg-card shadow-sm">
                <div class="flex items-center justify-between border-b bg-gradient-to-r from-sky-500/10 to-transparent px-5 py-4">
                    <h2 class="flex items-center gap-2 font-bold">
                        <span class="flex size-8 items-center justify-center rounded-lg bg-sky-500/20 text-sky-600 dark:text-sky-400">
                            <Boxes class="size-4" />
                        </span>
                        Últimas Movimentações
                    </h2>
                    <Link href="/estoque" class="text-xs font-semibold text-sky-700 hover:underline dark:text-sky-300">
                        Histórico →
                    </Link>
                </div>
                <div class="divide-y">
                    <div v-if="ultimasMovimentacoes.length === 0" class="p-8 text-center text-sm text-muted-foreground">
                        Nenhuma movimentação registrada.
                    </div>
                    <div
                        v-for="mov in ultimasMovimentacoes"
                        :key="mov.id"
                        class="flex items-center justify-between gap-3 px-5 py-3 text-sm transition hover:bg-muted/30"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="flex size-9 shrink-0 items-center justify-center rounded-xl"
                                :class="movMeta(mov.tipo_movimento).iconBg"
                            >
                                <ArrowUpRight v-if="movMeta(mov.tipo_movimento).entrada" class="size-4" />
                                <ArrowDownRight v-else class="size-4" />
                            </div>
                            <div class="min-w-0">
                                <div class="truncate font-semibold">{{ mov.produto?.nome }}</div>
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-muted-foreground">
                                    <span class="rounded px-1.5 py-0.5 font-semibold" :class="movMeta(mov.tipo_movimento).badge">
                                        {{ movMeta(mov.tipo_movimento).label }}
                                    </span>
                                    <span>{{ formatarDataHora(mov.data_hora) }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="shrink-0 text-right font-mono text-xs font-bold tabular-nums">
                            {{ qtd(mov.quantidade, mov.produto?.unidade_medida ?? 'UN') }}
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="can.view_relatorio_vendas" class="overflow-hidden rounded-2xl border bg-card shadow-sm">
                <div class="flex items-center justify-between border-b bg-gradient-to-r from-violet-500/10 to-transparent px-5 py-4">
                    <h2 class="flex items-center gap-2 font-bold">
                        <span class="flex size-8 items-center justify-center rounded-lg bg-violet-500/20 text-violet-600 dark:text-violet-400">
                            <Receipt class="size-4" />
                        </span>
                        Últimos Cupons Emitidos
                    </h2>
                    <Link href="/relatorios" class="text-xs font-semibold text-violet-700 hover:underline dark:text-violet-300">
                        Ver todos →
                    </Link>
                </div>
                <div class="divide-y">
                    <div v-if="ultimasVendas.length === 0" class="p-8 text-center text-sm text-muted-foreground">
                        Nenhuma venda realizada até o momento.
                    </div>
                    <div
                        v-for="venda in ultimasVendas"
                        :key="venda.id"
                        class="flex items-center justify-between gap-3 px-5 py-3 text-sm transition hover:bg-muted/30"
                    >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 font-mono font-bold">
                                <span>{{ venda.numero_cupom }}</span>
                                <span
                                    class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase"
                                    :class="
                                        venda.status === 'CONCLUIDA'
                                            ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                            : 'bg-rose-500/15 text-rose-700 dark:text-rose-300'
                                    "
                                >
                                    {{ venda.status }}
                                </span>
                            </div>
                            <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-muted-foreground">
                                <span>Guichê #{{ venda.sessao_caixa?.caixa?.numero_guiche }}</span>
                                <span>•</span>
                                <span>{{ venda.sessao_caixa?.operador?.name }}</span>
                                <span>•</span>
                                <span>{{ formatarDataHora(venda.data_hora) }}</span>
                            </div>
                            <div v-if="venda.pagamentos && venda.pagamentos.length > 0" class="mt-1 flex flex-wrap gap-1">
                                <span
                                    v-for="pag in venda.pagamentos"
                                    :key="pag.id"
                                    class="rounded px-1.5 py-0.5 text-[10px] font-semibold"
                                    :class="paymentMeta(pag.forma_pagamento).badge"
                                >
                                    {{ paymentMeta(pag.forma_pagamento).label }}
                                </span>
                            </div>
                        </div>
                        <div class="shrink-0 font-mono text-sm font-extrabold tabular-nums">
                            {{ moeda(venda.valor_total) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
