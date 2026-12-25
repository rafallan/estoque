<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowDownRight,
    ArrowUpRight,
    Award,
    BarChart3,
    Boxes,
    CalendarClock,
    CalendarRange,
    Clock,
    CreditCard,
    DollarSign,
    Download,
    Eye,
    Filter,
    Layers,
    Package,
    Printer,
    Receipt,
    Store,
    TrendingUp,
    Users,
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

type ResumoVendas = {
    faturamento_total: number;
    faturamento_anterior: number;
    variacao_faturamento: number | null;
    descontos_concedidos: number;
    qtd_concluidas: number;
    qtd_anterior: number;
    variacao_cupons: number | null;
    qtd_canceladas: number;
    ticket_medio: number;
    variacao_ticket: number | null;
    custo_estimado: number;
    lucro_bruto_estimado: number;
    margem_percentual: number;
    dias_periodo: number;
};

type FormaPagamentoResumo = {
    forma_pagamento: string;
    total_liquido: number;
    quantidade_transacoes: number;
    percentual: number;
};

type VendaPorDia = {
    dia: string;
    total: number;
    cupons: number;
};

type VendaPorHora = {
    hora: number;
    label: string;
    total: number;
    cupons: number;
};

type TopProduto = {
    id: number;
    nome: string;
    codigo_barras: string;
    unidade_medida: string;
    quantidade_vendida: number;
    receita_total: number;
    custo_total: number;
    lucro_estimado: number;
    margem_percentual: number;
    participacao: number;
};

type VendaCategoria = {
    id: number;
    nome: string;
    receita_total: number;
    itens_vendidos: number;
    participacao: number;
};

type RankingOperador = {
    id: number;
    name: string;
    email: string;
    qtd_concluidas: number;
    qtd_canceladas: number;
    total_vendido: number;
    ticket_medio: number;
};

type SessaoCaixaItem = {
    id: number;
    guiche: number;
    operador: string;
    data_abertura: string;
    data_fechamento: string | null;
    saldo_inicial: number;
    saldo_esperado: number | null;
    saldo_final: number | null;
    diferenca_caixa: number | null;
    observacao_fechamento: string | null;
    status: string;
};

type VendaDetalhada = {
    id: number;
    numero_cupom: string;
    data_hora: string;
    subtotal: string | number;
    valor_desconto: string | number;
    valor_total: string | number;
    status: string;
    sessao_caixa?: {
        caixa?: { numero_guiche: number };
        operador?: { name: string };
    };
    pagamentos?: Array<{
        id?: number;
        forma_pagamento: string;
        valor_pago: string | number;
        troco?: string | number;
    }>;
    itens?: Array<{
        id?: number;
        quantidade: string | number;
        preco_unitario_praticado: string | number;
        valor_desconto_item?: string | number;
        subtotal_item: string | number;
        produto?: { nome: string; codigo_barras?: string; unidade_medida: string };
    }>;
};

type ResumoEstoque = {
    custo_total_imobilizado: number;
    venda_potencial_total: number;
    margem_potencial_bruta: number;
    markup_percentual: number;
    total_skus: number;
    produtos_abaixo_minimo: number;
    perdas_periodo: number;
    lotes_alerta_count: number;
};

type ResumoMovimentacao = {
    tipo_movimento: string;
    total_registros: number;
    total_unidades: number;
    valor_custo_movimentado: number;
};

type ProdutoReposicao = {
    id: number;
    nome: string;
    codigo_barras: string;
    unidade_medida: string;
    estoque_atual: number;
    estoque_minimo: number;
    custo_reposicao_estimado: number;
};

type LoteAlerta = {
    id: number;
    numero_lote: string;
    data_validade: string;
    dias_restantes: number;
    produto_nome: string;
    codigo_barras: string;
};

const props = defineProps<{
    filtros: {
        data_inicio: string;
        data_fim: string;
    };
    resumoVendas: ResumoVendas | null;
    porFormaPagamento: FormaPagamentoResumo[];
    vendasPorDia: VendaPorDia[];
    vendasPorHora: VendaPorHora[];
    topProdutos: TopProduto[];
    vendasPorCategoria: VendaCategoria[];
    rankingOperadores: RankingOperador[];
    sessoesCaixaPeriodo: SessaoCaixaItem[];
    vendasDetalhadas: {
        data: VendaDetalhada[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    } | null;
    resumoEstoque: ResumoEstoque | null;
    resumoMovimentacoes: ResumoMovimentacao[];
    produtosReposicao: ProdutoReposicao[];
    lotesAlerta: LoteAlerta[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Relatórios Gerenciais', href: '/relatorios' },
        ],
    },
});

const page = usePage();
const can = computed(() => page.props.auth?.can ?? {});

const abaAtiva = ref<'geral' | 'produtos' | 'operadores' | 'estoque' | 'cupons'>(
    can.value.view_relatorio_vendas ? 'geral' : 'estoque',
);

const dataInicio = ref(props.filtros.data_inicio);
const dataFim = ref(props.filtros.data_fim);
const cupomSelecionado = ref<VendaDetalhada | null>(null);
const modalCupomAberto = ref(false);

const maxTotalDia = computed(() => props.vendasPorDia.reduce((max, row) => Math.max(max, row.total), 0) || 1);
const maxTotalHora = computed(() => props.vendasPorHora.reduce((max, row) => Math.max(max, row.total), 0) || 1);
const horaPico = computed(() => {
    if (props.vendasPorHora.length === 0) {
        return null;
    }
    const sorted = [...props.vendasPorHora].sort((a, b) => b.total - a.total);
    return sorted[0].total > 0 ? sorted[0] : null;
});
const maxReceitaProduto = computed(() => props.topProdutos[0]?.receita_total || 1);
const maxReceitaCategoria = computed(() => props.vendasPorCategoria[0]?.receita_total || 1);
const maxTotalOperador = computed(() => props.rankingOperadores[0]?.total_vendido || 1);

const urlExportarVendasCsv = computed(
    () => `/relatorios/exportar-vendas?data_inicio=${encodeURIComponent(dataInicio.value)}&data_fim=${encodeURIComponent(dataFim.value)}`,
);

// Cores temáticas por forma de pagamento (hex para SVG + classes Tailwind)
const PAYMENT_COLORS: Record<string, { hex: string; bar: string; badge: string; label: string }> = {
    PIX: {
        hex: '#10b981',
        bar: 'bg-emerald-500',
        badge: 'bg-emerald-500/15 text-emerald-700 border-emerald-500/30 dark:text-emerald-300',
        label: 'PIX',
    },
    CARTAO_CREDITO: {
        hex: '#6366f1',
        bar: 'bg-indigo-500',
        badge: 'bg-indigo-500/15 text-indigo-700 border-indigo-500/30 dark:text-indigo-300',
        label: 'Cartão de Crédito',
    },
    CARTAO_DEBITO: {
        hex: '#0ea5e9',
        bar: 'bg-sky-500',
        badge: 'bg-sky-500/15 text-sky-700 border-sky-500/30 dark:text-sky-300',
        label: 'Cartão de Débito',
    },
    DINHEIRO: {
        hex: '#f59e0b',
        bar: 'bg-amber-500',
        badge: 'bg-amber-500/15 text-amber-700 border-amber-500/30 dark:text-amber-300',
        label: 'Dinheiro',
    },
    VALE_ALIMENTACAO: {
        hex: '#ec4899',
        bar: 'bg-pink-500',
        badge: 'bg-pink-500/15 text-pink-700 border-pink-500/30 dark:text-pink-300',
        label: 'Vale Alimentação',
    },
};

const CATEGORY_GRADIENTS = [
    'from-emerald-500 to-teal-500',
    'from-indigo-500 to-violet-500',
    'from-sky-500 to-cyan-500',
    'from-amber-500 to-orange-500',
    'from-pink-500 to-rose-500',
    'from-lime-500 to-emerald-500',
];

// Segmentos do gráfico Donut SVG
const donutSegments = computed(() => {
    const radius = 56;
    const circumference = 2 * Math.PI * radius;
    const total = props.porFormaPagamento.reduce((acc, fp) => acc + fp.total_liquido, 0);
    if (total <= 0) {
        return [];
    }

    let accumulatedOffset = 0;
    return props.porFormaPagamento.map((fp) => {
        const ratio = fp.total_liquido / total;
        const dashLength = ratio * circumference;
        const segment = {
            key: fp.forma_pagamento,
            label: paymentMeta(fp.forma_pagamento).label,
            color: paymentMeta(fp.forma_pagamento).hex,
            dashArray: `${dashLength} ${circumference - dashLength}`,
            dashOffset: -accumulatedOffset,
            percentual: fp.percentual,
            valor: fp.total_liquido,
        };
        accumulatedOffset += dashLength;
        return segment;
    });
});

function paymentMeta(key: string) {
    return (
        PAYMENT_COLORS[key] ?? {
            hex: '#64748b',
            bar: 'bg-slate-500',
            badge: 'bg-slate-500/15 text-slate-700 border-slate-500/30 dark:text-slate-300',
            label: key,
        }
    );
}

function movementMeta(tipo: string) {
    switch (tipo) {
        case 'ENTRADA_COMPRA':
            return {
                label: 'Entradas de Compra',
                card: 'border-emerald-500/35 bg-gradient-to-br from-emerald-500/12 to-teal-500/5',
                text: 'text-emerald-700 dark:text-emerald-300',
                dot: 'bg-emerald-500',
            };
        case 'SAIDA_VENDA':
            return {
                label: 'Saídas por Venda',
                card: 'border-sky-500/35 bg-gradient-to-br from-sky-500/12 to-indigo-500/5',
                text: 'text-sky-700 dark:text-sky-300',
                dot: 'bg-sky-500',
            };
        case 'ESTORNO_VENDA':
            return {
                label: 'Estornos de Venda',
                card: 'border-amber-500/35 bg-gradient-to-br from-amber-500/12 to-orange-500/5',
                text: 'text-amber-700 dark:text-amber-300',
                dot: 'bg-amber-500',
            };
        case 'BAIXA_PERDA':
            return {
                label: 'Perdas / Avarias',
                card: 'border-rose-500/35 bg-gradient-to-br from-rose-500/12 to-pink-500/5',
                text: 'text-rose-700 dark:text-rose-300',
                dot: 'bg-rose-500',
            };
        default:
            return {
                label: tipo,
                card: 'border-border bg-card',
                text: 'text-foreground',
                dot: 'bg-muted-foreground',
            };
    }
}

function toIsoDate(d: Date): string {
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

function aplicarPreset(preset: 'hoje' | '7d' | '30d' | 'mes' | 'mes_anterior'): void {
    const hoje = new Date();
    let inicio = new Date(hoje);
    let fim = new Date(hoje);

    if (preset === '7d') {
        inicio.setDate(hoje.getDate() - 6);
    } else if (preset === '30d') {
        inicio.setDate(hoje.getDate() - 29);
    } else if (preset === 'mes') {
        inicio = new Date(hoje.getFullYear(), hoje.getMonth(), 1);
    } else if (preset === 'mes_anterior') {
        inicio = new Date(hoje.getFullYear(), hoje.getMonth() - 1, 1);
        fim = new Date(hoje.getFullYear(), hoje.getMonth(), 0);
    }

    dataInicio.value = toIsoDate(inicio);
    dataFim.value = toIsoDate(fim);
    aplicarFiltroPeriodo();
}

function aplicarFiltroPeriodo(): void {
    router.get(
        '/relatorios',
        {
            data_inicio: dataInicio.value,
            data_fim: dataFim.value,
        },
        { preserveState: true, preserveScroll: true },
    );
}

function abrirCupom(venda: VendaDetalhada): void {
    cupomSelecionado.value = venda;
    modalCupomAberto.value = true;
}

function imprimirRelatorio(): void {
    window.print();
}

function moeda(v: number | string | null | undefined): string {
    return Number(v ?? 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function formatarDiaCurto(dia: string): string {
    const [, mes, d] = dia.split('-');
    return `${d}/${mes}`;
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
</script>

<template>
    <Head title="Relatórios Gerenciais" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Cabeçalho Executivo Colorido -->
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-950 via-teal-900 to-indigo-950 p-6 text-white shadow-lg shadow-emerald-950/15 md:p-7">
            <div class="pointer-events-none absolute -top-24 -right-20 size-72 rounded-full bg-emerald-400/20 blur-3xl" />
            <div class="pointer-events-none absolute -bottom-24 left-1/4 size-64 rounded-full bg-indigo-400/20 blur-3xl" />

            <div class="relative z-10 flex flex-col justify-between gap-6 xl:flex-row xl:items-center">
                <div class="space-y-2">
                    <div class="inline-flex items-center gap-1.5 rounded-full border border-emerald-300/30 bg-emerald-400/15 px-3 py-0.5 text-xs font-semibold text-emerald-200">
                        <BarChart3 class="size-3.5" />
                        Central de Inteligência Gerencial
                    </div>
                    <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">
                        Relatórios Financeiros & Estoque
                    </h1>
                    <p class="max-w-2xl text-sm text-emerald-100/80">
                        Acompanhe faturamento, lucro estimado, horários de pico, ranking de produtos, desempenho dos operadores e saúde dos lotes em tempo real.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 print:hidden">
                    <a
                        v-if="can.view_relatorio_vendas"
                        :href="urlExportarVendasCsv"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                    >
                        <Download class="size-3.5" />
                        Vendas CSV
                    </a>
                    <a
                        v-if="can.view_relatorio_estoque"
                        href="/relatorios/exportar-estoque"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                    >
                        <Download class="size-3.5" />
                        Estoque CSV
                    </a>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-400 px-3.5 py-2 text-xs font-bold text-emerald-950 transition hover:bg-emerald-300"
                        @click="imprimirRelatorio"
                    >
                        <Printer class="size-3.5" />
                        Imprimir
                    </button>
                </div>
            </div>

            <!-- Barra de Período e Atalhos Rápidos -->
            <div class="relative z-10 mt-6 flex flex-col gap-3 rounded-xl border border-white/15 bg-white/10 p-3.5 backdrop-blur-md lg:flex-row lg:items-center lg:justify-between print:hidden">
                <div class="flex flex-wrap items-center gap-1.5">
                    <CalendarRange class="mr-1 size-4 text-emerald-300" />
                    <button
                        type="button"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition hover:bg-white/20"
                        @click="aplicarPreset('hoje')"
                    >
                        Hoje
                    </button>
                    <button
                        type="button"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition hover:bg-white/20"
                        @click="aplicarPreset('7d')"
                    >
                        7 dias
                    </button>
                    <button
                        type="button"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition hover:bg-white/20"
                        @click="aplicarPreset('30d')"
                    >
                        30 dias
                    </button>
                    <button
                        type="button"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition hover:bg-white/20"
                        @click="aplicarPreset('mes')"
                    >
                        Este mês
                    </button>
                    <button
                        type="button"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition hover:bg-white/20"
                        @click="aplicarPreset('mes_anterior')"
                    >
                        Mês anterior
                    </button>
                </div>

                <form class="flex flex-wrap items-center gap-2" @submit.prevent="aplicarFiltroPeriodo">
                    <input
                        v-model="dataInicio"
                        type="date"
                        class="rounded-lg border border-white/20 bg-emerald-950/60 px-2.5 py-1.5 text-xs text-white focus:border-emerald-300 focus:outline-none"
                    />
                    <span class="text-xs text-emerald-200">até</span>
                    <input
                        v-model="dataFim"
                        type="date"
                        class="rounded-lg border border-white/20 bg-emerald-950/60 px-2.5 py-1.5 text-xs text-white focus:border-emerald-300 focus:outline-none"
                    />
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3.5 py-1.5 text-xs font-bold text-emerald-950 transition hover:bg-emerald-100"
                    >
                        <Filter class="size-3.5" />
                        Aplicar
                    </button>
                </form>
            </div>
        </section>

        <!-- Abas de Navegação Coloridas -->
        <div class="flex flex-wrap gap-2 print:hidden">
            <button
                v-if="can.view_relatorio_vendas"
                type="button"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition"
                :class="
                    abaAtiva === 'geral'
                        ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/30'
                        : 'border bg-card text-muted-foreground hover:border-emerald-500/40 hover:text-foreground'
                "
                @click="abaAtiva = 'geral'"
            >
                <TrendingUp class="size-4" />
                Visão Geral
            </button>

            <button
                v-if="can.view_relatorio_vendas"
                type="button"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition"
                :class="
                    abaAtiva === 'produtos'
                        ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/30'
                        : 'border bg-card text-muted-foreground hover:border-indigo-500/40 hover:text-foreground'
                "
                @click="abaAtiva = 'produtos'"
            >
                <Package class="size-4" />
                Produtos & Departamentos
            </button>

            <button
                v-if="can.view_relatorio_vendas"
                type="button"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition"
                :class="
                    abaAtiva === 'operadores'
                        ? 'bg-sky-600 text-white shadow-sm shadow-sky-600/30'
                        : 'border bg-card text-muted-foreground hover:border-sky-500/40 hover:text-foreground'
                "
                @click="abaAtiva = 'operadores'"
            >
                <Users class="size-4" />
                Operadores & Caixas
            </button>

            <button
                v-if="can.view_relatorio_estoque"
                type="button"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition"
                :class="
                    abaAtiva === 'estoque'
                        ? 'bg-amber-500 text-zinc-950 shadow-sm shadow-amber-500/30'
                        : 'border bg-card text-muted-foreground hover:border-amber-500/40 hover:text-foreground'
                "
                @click="abaAtiva = 'estoque'"
            >
                <Boxes class="size-4" />
                Estoque & Perdas
            </button>

            <button
                v-if="can.view_relatorio_vendas"
                type="button"
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition"
                :class="
                    abaAtiva === 'cupons'
                        ? 'bg-violet-600 text-white shadow-sm shadow-violet-600/30'
                        : 'border bg-card text-muted-foreground hover:border-violet-500/40 hover:text-foreground'
                "
                @click="abaAtiva = 'cupons'"
            >
                <Receipt class="size-4" />
                Cupons ({{ vendasDetalhadas?.total ?? 0 }})
            </button>
        </div>

        <!-- ======================= ABA 1: VISÃO GERAL ======================= -->
        <div v-if="abaAtiva === 'geral' && can.view_relatorio_vendas && resumoVendas" class="space-y-6">
            <!-- KPIs Vibrantes com Comparação do Período Anterior -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl border border-emerald-500/30 bg-gradient-to-br from-emerald-500/12 via-card to-card p-5 shadow-xs">
                    <div class="flex items-start justify-between">
                        <span class="text-xs font-semibold tracking-wider text-emerald-700 uppercase dark:text-emerald-300">
                            Faturamento Líquido
                        </span>
                        <div class="flex size-10 items-center justify-center rounded-xl bg-emerald-500 text-white shadow-sm shadow-emerald-500/30">
                            <DollarSign class="size-5" />
                        </div>
                    </div>
                    <div class="mt-3 text-2xl font-extrabold tracking-tight tabular-nums">
                        {{ moeda(resumoVendas.faturamento_total) }}
                    </div>
                    <div class="mt-2 flex items-center gap-2 text-xs">
                        <span
                            v-if="resumoVendas.variacao_faturamento !== null"
                            class="inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 font-bold"
                            :class="
                                resumoVendas.variacao_faturamento >= 0
                                    ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                    : 'bg-rose-500/15 text-rose-700 dark:text-rose-300'
                            "
                        >
                            <ArrowUpRight v-if="resumoVendas.variacao_faturamento >= 0" class="size-3" />
                            <ArrowDownRight v-else class="size-3" />
                            {{ resumoVendas.variacao_faturamento >= 0 ? '+' : '' }}{{ resumoVendas.variacao_faturamento }}%
                        </span>
                        <span class="text-muted-foreground">vs. {{ resumoVendas.dias_periodo }}d anteriores</span>
                    </div>
                </div>

                <div class="rounded-2xl border border-indigo-500/30 bg-gradient-to-br from-indigo-500/12 via-card to-card p-5 shadow-xs">
                    <div class="flex items-start justify-between">
                        <span class="text-xs font-semibold tracking-wider text-indigo-700 uppercase dark:text-indigo-300">
                            Lucro Bruto Estimado
                        </span>
                        <div class="flex size-10 items-center justify-center rounded-xl bg-indigo-500 text-white shadow-sm shadow-indigo-500/30">
                            <TrendingUp class="size-5" />
                        </div>
                    </div>
                    <div class="mt-3 text-2xl font-extrabold tracking-tight tabular-nums">
                        {{ moeda(resumoVendas.lucro_bruto_estimado) }}
                    </div>
                    <div class="mt-2 flex items-center gap-2 text-xs">
                        <span class="rounded-full bg-indigo-500/15 px-2 py-0.5 font-bold text-indigo-700 dark:text-indigo-300">
                            Margem {{ resumoVendas.margem_percentual }}%
                        </span>
                        <span class="text-muted-foreground">CMV {{ moeda(resumoVendas.custo_estimado) }}</span>
                    </div>
                </div>

                <div class="rounded-2xl border border-sky-500/30 bg-gradient-to-br from-sky-500/12 via-card to-card p-5 shadow-xs">
                    <div class="flex items-start justify-between">
                        <span class="text-xs font-semibold tracking-wider text-sky-700 uppercase dark:text-sky-300">
                            Ticket Médio
                        </span>
                        <div class="flex size-10 items-center justify-center rounded-xl bg-sky-500 text-white shadow-sm shadow-sky-500/30">
                            <Receipt class="size-5" />
                        </div>
                    </div>
                    <div class="mt-3 text-2xl font-extrabold tracking-tight tabular-nums">
                        {{ moeda(resumoVendas.ticket_medio) }}
                    </div>
                    <div class="mt-2 flex items-center gap-2 text-xs">
                        <span
                            v-if="resumoVendas.variacao_ticket !== null"
                            class="inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 font-bold"
                            :class="
                                resumoVendas.variacao_ticket >= 0
                                    ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                    : 'bg-rose-500/15 text-rose-700 dark:text-rose-300'
                            "
                        >
                            <ArrowUpRight v-if="resumoVendas.variacao_ticket >= 0" class="size-3" />
                            <ArrowDownRight v-else class="size-3" />
                            {{ resumoVendas.variacao_ticket >= 0 ? '+' : '' }}{{ resumoVendas.variacao_ticket }}%
                        </span>
                        <span class="text-muted-foreground">{{ resumoVendas.qtd_concluidas }} cupons</span>
                    </div>
                </div>

                <div class="rounded-2xl border border-amber-500/30 bg-gradient-to-br from-amber-500/12 via-card to-card p-5 shadow-xs">
                    <div class="flex items-start justify-between">
                        <span class="text-xs font-semibold tracking-wider text-amber-700 uppercase dark:text-amber-300">
                            Descontos & Cancelamentos
                        </span>
                        <div class="flex size-10 items-center justify-center rounded-xl bg-amber-500 text-white shadow-sm shadow-amber-500/30">
                            <AlertTriangle class="size-5" />
                        </div>
                    </div>
                    <div class="mt-3 text-2xl font-extrabold tracking-tight tabular-nums">
                        {{ moeda(resumoVendas.descontos_concedidos) }}
                    </div>
                    <div class="mt-2 flex items-center gap-2 text-xs">
                        <span
                            class="rounded-full px-2 py-0.5 font-bold"
                            :class="
                                resumoVendas.qtd_canceladas > 0
                                    ? 'bg-rose-500/15 text-rose-700 dark:text-rose-300'
                                    : 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                            "
                        >
                            {{ resumoVendas.qtd_canceladas }} cancelado(s)
                        </span>
                        <span class="text-muted-foreground">no período</span>
                    </div>
                </div>
            </div>

            <!-- Gráfico Diário + Donut de Pagamentos -->
            <div class="grid gap-6 lg:grid-cols-12">
                <div class="rounded-2xl border bg-card p-5 shadow-xs lg:col-span-7">
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold">Evolução Diária de Vendas</h3>
                            <p class="text-xs text-muted-foreground">Passe o mouse nas barras para ver o detalhe de cada dia</p>
                        </div>
                        <Badge variant="outline" class="border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                            {{ vendasPorDia.length }} dia(s) com venda
                        </Badge>
                    </div>

                    <div v-if="vendasPorDia.length > 0" class="flex h-56 items-end gap-2.5 overflow-x-auto pb-2">
                        <div
                            v-for="item in vendasPorDia"
                            :key="item.dia"
                            class="group flex min-w-[46px] flex-1 flex-col items-center justify-end gap-1.5"
                        >
                            <span class="text-[10px] font-bold text-emerald-700 opacity-90 transition group-hover:opacity-100 tabular-nums dark:text-emerald-300">
                                {{ moeda(item.total) }}
                            </span>
                            <div
                                class="w-full max-w-[48px] rounded-t-lg bg-gradient-to-t from-emerald-600 via-teal-500 to-cyan-400 shadow-xs transition-all duration-200 group-hover:scale-x-105 group-hover:brightness-110"
                                :style="{ height: `${Math.max(12, Math.round((item.total / maxTotalDia) * 150))}px` }"
                                :title="`${formatarDiaCurto(item.dia)}: ${moeda(item.total)} — ${item.cupons} cupom(ns)`"
                            />
                            <div class="text-center leading-tight">
                                <div class="font-mono text-[10px] font-semibold text-foreground">{{ formatarDiaCurto(item.dia) }}</div>
                                <div class="text-[9px] text-muted-foreground">{{ item.cupons }} cup.</div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="flex h-56 flex-col items-center justify-center rounded-xl border border-dashed text-center text-sm text-muted-foreground">
                        <BarChart3 class="mb-2 size-8 opacity-40" />
                        Nenhuma venda concluída no período selecionado.
                    </div>
                </div>

                <!-- Gráfico Donut SVG de Formas de Pagamento -->
                <div class="rounded-2xl border bg-card p-5 shadow-xs lg:col-span-5">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold">Mix de Pagamentos</h3>
                            <p class="text-xs text-muted-foreground">Distribuição líquida por método</p>
                        </div>
                        <CreditCard class="size-5 text-indigo-500" />
                    </div>

                    <div v-if="donutSegments.length > 0" class="flex flex-col items-center gap-5 sm:flex-row">
                        <div class="relative size-40 shrink-0">
                            <svg viewBox="0 0 140 140" class="size-full -rotate-90">
                                <circle
                                    cx="70"
                                    cy="70"
                                    r="56"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="20"
                                    class="text-muted/60"
                                />
                                <circle
                                    v-for="seg in donutSegments"
                                    :key="seg.key"
                                    cx="70"
                                    cy="70"
                                    r="56"
                                    fill="none"
                                    :stroke="seg.color"
                                    stroke-width="20"
                                    :stroke-dasharray="seg.dashArray"
                                    :stroke-dashoffset="seg.dashOffset"
                                    class="transition-all duration-300 hover:opacity-85"
                                />
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                <span class="text-[10px] font-medium text-muted-foreground uppercase">Total</span>
                                <span class="text-xs font-extrabold tabular-nums">
                                    {{ moeda(resumoVendas.faturamento_total) }}
                                </span>
                            </div>
                        </div>

                        <div class="w-full flex-1 space-y-2.5">
                            <div v-for="fp in porFormaPagamento" :key="fp.forma_pagamento" class="space-y-1">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="flex items-center gap-1.5 font-semibold">
                                        <span class="size-2.5 rounded-full" :class="paymentMeta(fp.forma_pagamento).bar" />
                                        {{ paymentMeta(fp.forma_pagamento).label }}
                                    </span>
                                    <span class="font-mono font-bold tabular-nums">{{ fp.percentual }}%</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                    <div
                                        class="h-full rounded-full transition-all duration-300"
                                        :class="paymentMeta(fp.forma_pagamento).bar"
                                        :style="{ width: `${Math.max(3, fp.percentual)}%` }"
                                    />
                                </div>
                                <div class="flex justify-between text-[11px] text-muted-foreground tabular-nums">
                                    <span>{{ fp.quantidade_transacoes }} transação(ões)</span>
                                    <span class="font-medium text-foreground">{{ moeda(fp.total_liquido) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="flex h-48 items-center justify-center rounded-xl border border-dashed text-sm text-muted-foreground">
                        Sem pagamentos registrados no período.
                    </div>
                </div>
            </div>

            <!-- Horários de Pico + Top 5 Produtos -->
            <div class="grid gap-6 lg:grid-cols-12">
                <div class="rounded-2xl border bg-card p-5 shadow-xs lg:col-span-6">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h3 class="flex items-center gap-2 text-base font-bold">
                                <Clock class="size-4 text-violet-500" />
                                Horários de Pico
                            </h3>
                            <p class="text-xs text-muted-foreground">
                                Apoie o planejamento de escalas de operadores de caixa
                            </p>
                        </div>
                        <Badge
                            v-if="horaPico"
                            variant="outline"
                            class="border-violet-500/40 bg-violet-500/10 text-violet-700 dark:text-violet-300"
                        >
                            Pico: {{ horaPico.label }} ({{ horaPico.cupons }} cup.)
                        </Badge>
                    </div>

                    <div v-if="vendasPorHora.length > 0" class="flex h-44 items-end gap-1.5 overflow-x-auto pb-1">
                        <div
                            v-for="h in vendasPorHora"
                            :key="h.hora"
                            class="group flex min-w-[26px] flex-1 flex-col items-center justify-end gap-1"
                        >
                            <div
                                class="w-full rounded-t-md transition-all duration-200"
                                :class="
                                    horaPico && h.hora === horaPico.hora
                                        ? 'bg-gradient-to-t from-violet-600 to-fuchsia-400 shadow-sm shadow-violet-500/40'
                                        : h.total > 0
                                          ? 'bg-gradient-to-t from-indigo-500/80 to-sky-400/80 group-hover:brightness-110'
                                          : 'bg-muted'
                                "
                                :style="{ height: `${h.total > 0 ? Math.max(10, Math.round((h.total / maxTotalHora) * 124)) : 6}px` }"
                                :title="`${h.label}: ${moeda(h.total)} (${h.cupons} cupons)`"
                            />
                            <span class="font-mono text-[9px] text-muted-foreground">{{ h.label }}</span>
                        </div>
                    </div>

                    <div v-else class="flex h-44 items-center justify-center rounded-xl border border-dashed text-sm text-muted-foreground">
                        Sem movimentação horária no período.
                    </div>
                </div>

                <!-- Mini Ranking Top 5 Produtos -->
                <div class="rounded-2xl border bg-card p-5 shadow-xs lg:col-span-6">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h3 class="flex items-center gap-2 text-base font-bold">
                                <Award class="size-4 text-amber-500" />
                                Campeões de Venda
                            </h3>
                            <p class="text-xs text-muted-foreground">Os 5 produtos com maior faturamento no período</p>
                        </div>
                        <button
                            type="button"
                            class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400"
                            @click="abaAtiva = 'produtos'"
                        >
                            Ver todos →
                        </button>
                    </div>

                    <div v-if="topProdutos.length > 0" class="space-y-3">
                        <div v-for="(prod, idx) in topProdutos.slice(0, 5)" :key="prod.id" class="space-y-1">
                            <div class="flex items-center justify-between gap-2 text-sm">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span
                                        class="flex size-6 shrink-0 items-center justify-center rounded-full text-[11px] font-extrabold text-white"
                                        :class="
                                            idx === 0
                                                ? 'bg-amber-500'
                                                : idx === 1
                                                  ? 'bg-slate-400'
                                                  : idx === 2
                                                    ? 'bg-amber-700'
                                                    : 'bg-zinc-600'
                                        "
                                    >
                                        {{ idx + 1 }}
                                    </span>
                                    <span class="truncate font-semibold">{{ prod.nome }}</span>
                                </div>
                                <span class="shrink-0 font-mono text-xs font-bold text-emerald-700 tabular-nums dark:text-emerald-300">
                                    {{ moeda(prod.receita_total) }}
                                </span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                <div
                                    class="h-full rounded-full bg-gradient-to-r"
                                    :class="CATEGORY_GRADIENTS[idx % CATEGORY_GRADIENTS.length]"
                                    :style="{ width: `${Math.max(4, Math.round((prod.receita_total / maxReceitaProduto) * 100))}%` }"
                                />
                            </div>
                        </div>
                    </div>

                    <div v-else class="flex h-40 items-center justify-center rounded-xl border border-dashed text-sm text-muted-foreground">
                        Nenhum produto vendido no período.
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================= ABA 2: PRODUTOS & DEPARTAMENTOS ======================= -->
        <div v-if="abaAtiva === 'produtos' && can.view_relatorio_vendas" class="grid gap-6 lg:grid-cols-12">
            <!-- Vendas por Departamento -->
            <div class="rounded-2xl border bg-card p-5 shadow-xs lg:col-span-5">
                <div class="mb-4 flex items-center gap-2">
                    <div class="flex size-9 items-center justify-center rounded-lg bg-indigo-500/15 text-indigo-600 dark:text-indigo-400">
                        <Layers class="size-5" />
                    </div>
                    <div>
                        <h3 class="font-bold">Faturamento por Departamento</h3>
                        <p class="text-xs text-muted-foreground">Receita agrupada por categorias do catálogo</p>
                    </div>
                </div>

                <div v-if="vendasPorCategoria.length > 0" class="space-y-4">
                    <div v-for="(cat, idx) in vendasPorCategoria" :key="cat.id" class="space-y-1.5">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-semibold">{{ cat.nome }}</span>
                            <div class="text-right font-mono text-xs tabular-nums">
                                <span class="font-bold">{{ moeda(cat.receita_total) }}</span>
                                <span class="ml-1.5 text-muted-foreground">({{ cat.participacao }}%)</span>
                            </div>
                        </div>
                        <div class="h-3 w-full overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-gradient-to-r transition-all duration-300"
                                :class="CATEGORY_GRADIENTS[idx % CATEGORY_GRADIENTS.length]"
                                :style="{ width: `${Math.max(5, Math.round((cat.receita_total / maxReceitaCategoria) * 100))}%` }"
                            />
                        </div>
                    </div>
                </div>

                <div v-else class="py-12 text-center text-sm text-muted-foreground">
                    Nenhuma venda categorizada no período.
                </div>
            </div>

            <!-- Top 10 Produtos com Lucro & Margem -->
            <div class="overflow-hidden rounded-2xl border bg-card shadow-xs lg:col-span-7">
                <div class="border-b bg-gradient-to-r from-indigo-500/10 to-violet-500/5 px-5 py-4">
                    <h3 class="font-bold">Top 10 Produtos Mais Vendidos (Receita & Margem)</h3>
                    <p class="text-xs text-muted-foreground">Lucro bruto estimado usando o preço de custo médio atual</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b bg-muted/50 text-xs text-muted-foreground uppercase">
                            <tr>
                                <th class="px-4 py-3">#</th>
                                <th class="px-4 py-3">Produto</th>
                                <th class="px-4 py-3 text-right">Qtd.</th>
                                <th class="px-4 py-3 text-right">Receita</th>
                                <th class="px-4 py-3 text-right">Lucro Est.</th>
                                <th class="px-4 py-3 text-center">Margem</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="(prod, idx) in topProdutos" :key="prod.id" class="hover:bg-muted/30">
                                <td class="px-4 py-3 font-mono text-xs font-bold text-muted-foreground">{{ idx + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold">{{ prod.nome }}</div>
                                    <div class="font-mono text-[11px] text-muted-foreground">{{ prod.codigo_barras }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs tabular-nums">
                                    {{ prod.quantidade_vendida.toFixed(prod.unidade_medida === 'UN' ? 0 : 3) }} {{ prod.unidade_medida }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-bold tabular-nums">
                                    {{ moeda(prod.receita_total) }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-semibold text-emerald-600 tabular-nums dark:text-emerald-400">
                                    {{ moeda(prod.lucro_estimado) }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <Badge
                                        variant="outline"
                                        class="font-mono text-[11px] font-bold"
                                        :class="
                                            prod.margem_percentual >= 25
                                                ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                                : prod.margem_percentual >= 10
                                                  ? 'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300'
                                                  : 'border-rose-500/40 bg-rose-500/10 text-rose-700 dark:text-rose-300'
                                        "
                                    >
                                        {{ prod.margem_percentual }}%
                                    </Badge>
                                </td>
                            </tr>
                            <tr v-if="topProdutos.length === 0">
                                <td colspan="6" class="px-4 py-12 text-center text-sm text-muted-foreground">
                                    Sem dados de produtos vendidos no período.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ======================= ABA 3: OPERADORES & CAIXAS ======================= -->
        <div v-if="abaAtiva === 'operadores' && can.view_relatorio_vendas" class="space-y-6">
            <div class="rounded-2xl border bg-card p-5 shadow-xs">
                <div class="mb-4 flex items-center gap-2">
                    <div class="flex size-9 items-center justify-center rounded-lg bg-sky-500/15 text-sky-600 dark:text-sky-400">
                        <Users class="size-5" />
                    </div>
                    <div>
                        <h3 class="font-bold">Ranking de Desempenho por Operador</h3>
                        <p class="text-xs text-muted-foreground">Volume vendido, ticket médio e taxa de cancelamento</p>
                    </div>
                </div>

                <div v-if="rankingOperadores.length > 0" class="grid gap-4 md:grid-cols-2">
                    <div
                        v-for="(op, idx) in rankingOperadores"
                        :key="op.id"
                        class="rounded-xl border bg-muted/20 p-4"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div
                                    class="flex size-9 items-center justify-center rounded-full text-sm font-extrabold text-white"
                                    :class="idx === 0 ? 'bg-amber-500' : 'bg-sky-600'"
                                >
                                    {{ idx + 1 }}
                                </div>
                                <div>
                                    <div class="font-bold">{{ op.name }}</div>
                                    <div class="text-xs text-muted-foreground">{{ op.email }}</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-mono text-base font-extrabold text-sky-700 tabular-nums dark:text-sky-300">
                                    {{ moeda(op.total_vendido) }}
                                </div>
                                <div class="text-[11px] text-muted-foreground tabular-nums">
                                    Ticket {{ moeda(op.ticket_medio) }}
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-sky-500 to-indigo-500"
                                :style="{ width: `${Math.max(4, Math.round((op.total_vendido / maxTotalOperador) * 100))}%` }"
                            />
                        </div>

                        <div class="mt-2.5 flex items-center justify-between text-xs">
                            <span class="font-medium text-emerald-700 dark:text-emerald-300">
                                {{ op.qtd_concluidas }} venda(s) concluída(s)
                            </span>
                            <span :class="op.qtd_canceladas > 0 ? 'font-bold text-rose-600 dark:text-rose-400' : 'text-muted-foreground'">
                                {{ op.qtd_canceladas }} cancelamento(s)
                            </span>
                        </div>
                    </div>
                </div>

                <div v-else class="py-10 text-center text-sm text-muted-foreground">
                    Nenhuma venda por operador registrada no período.
                </div>
            </div>

            <!-- Conferência de Sessões de Caixa (Quebra / Sobra) -->
            <div class="overflow-hidden rounded-2xl border bg-card shadow-xs">
                <div class="flex items-center gap-2 border-b bg-gradient-to-r from-sky-500/10 to-indigo-500/5 px-5 py-4">
                    <Store class="size-5 text-sky-600 dark:text-sky-400" />
                    <div>
                        <h3 class="font-bold">Conferência de Abertura e Fechamento de Caixas</h3>
                        <p class="text-xs text-muted-foreground">Histórico de sessões com comparativo entre saldo esperado e apurado</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b bg-muted/50 text-xs text-muted-foreground uppercase">
                            <tr>
                                <th class="px-4 py-3">Guichê / Operador</th>
                                <th class="px-4 py-3">Abertura / Fechamento</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Troco Inic.</th>
                                <th class="px-4 py-3 text-right">Esperado</th>
                                <th class="px-4 py-3 text-right">Apurado</th>
                                <th class="px-4 py-3 text-right">Diferença</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="s in sessoesCaixaPeriodo" :key="s.id" class="hover:bg-muted/30">
                                <td class="px-4 py-3">
                                    <div class="font-semibold">Guichê #{{ s.guiche }}</div>
                                    <div class="text-xs text-muted-foreground">{{ s.operador }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-muted-foreground">
                                    <div>Abr.: {{ formatarDataHora(s.data_abertura) }}</div>
                                    <div v-if="s.data_fechamento">Fec.: {{ formatarDataHora(s.data_fechamento) }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        variant="outline"
                                        :class="
                                            s.status === 'ABERTA'
                                                ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                                : 'border-border bg-secondary text-secondary-foreground'
                                        "
                                    >
                                        {{ s.status }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs tabular-nums">{{ moeda(s.saldo_inicial) }}</td>
                                <td class="px-4 py-3 text-right font-mono text-xs tabular-nums">
                                    {{ s.saldo_esperado !== null ? moeda(s.saldo_esperado) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs font-semibold tabular-nums">
                                    {{ s.saldo_final !== null ? moeda(s.saldo_final) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span
                                        v-if="s.diferenca_caixa !== null"
                                        class="rounded-full px-2 py-0.5 font-mono text-xs font-bold tabular-nums"
                                        :class="
                                            s.diferenca_caixa === 0
                                                ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                                : s.diferenca_caixa > 0
                                                  ? 'bg-sky-500/15 text-sky-700 dark:text-sky-300'
                                                  : 'bg-rose-500/15 text-rose-700 dark:text-rose-300'
                                        "
                                    >
                                        {{ s.diferenca_caixa > 0 ? '+' : '' }}{{ moeda(s.diferenca_caixa) }}
                                    </span>
                                    <span v-else class="text-xs text-muted-foreground">—</span>
                                    <p v-if="s.observacao_fechamento" class="mt-0.5 max-w-[180px] truncate text-[10px] text-muted-foreground" :title="s.observacao_fechamento">
                                        {{ s.observacao_fechamento }}
                                    </p>
                                </td>
                            </tr>
                            <tr v-if="sessoesCaixaPeriodo.length === 0">
                                <td colspan="7" class="px-4 py-12 text-center text-sm text-muted-foreground">
                                    Nenhuma sessão de caixa aberta no período selecionado.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ======================= ABA 4: ESTOQUE & PERDAS ======================= -->
        <div v-if="abaAtiva === 'estoque' && can.view_relatorio_estoque && resumoEstoque" class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl border border-blue-500/30 bg-gradient-to-br from-blue-500/12 via-card to-card p-5 shadow-xs">
                    <span class="text-xs font-semibold tracking-wider text-blue-700 uppercase dark:text-blue-300">
                        Custo Total Imobilizado
                    </span>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ moeda(resumoEstoque.custo_total_imobilizado) }}</div>
                    <p class="mt-1 text-xs text-muted-foreground">{{ resumoEstoque.total_skus }} produto(s) no catálogo</p>
                </div>

                <div class="rounded-2xl border border-violet-500/30 bg-gradient-to-br from-violet-500/12 via-card to-card p-5 shadow-xs">
                    <span class="text-xs font-semibold tracking-wider text-violet-700 uppercase dark:text-violet-300">
                        Valor Potencial de Venda
                    </span>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ moeda(resumoEstoque.venda_potencial_total) }}</div>
                    <p class="mt-1 text-xs text-muted-foreground">Markup médio: {{ resumoEstoque.markup_percentual }}%</p>
                </div>

                <div class="rounded-2xl border border-emerald-500/30 bg-gradient-to-br from-emerald-500/12 via-card to-card p-5 shadow-xs">
                    <span class="text-xs font-semibold tracking-wider text-emerald-700 uppercase dark:text-emerald-300">
                        Margem Bruta Potencial
                    </span>
                    <div class="mt-2 text-2xl font-extrabold text-emerald-600 tabular-nums dark:text-emerald-400">
                        {{ moeda(resumoEstoque.margem_potencial_bruta) }}
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">Projeção sobre saldo atual</p>
                </div>

                <div class="rounded-2xl border border-rose-500/30 bg-gradient-to-br from-rose-500/12 via-card to-card p-5 shadow-xs">
                    <span class="text-xs font-semibold tracking-wider text-rose-700 uppercase dark:text-rose-300">
                        Perdas & Avarias no Período
                    </span>
                    <div class="mt-2 text-2xl font-extrabold text-rose-600 tabular-nums dark:text-rose-400">
                        {{ moeda(resumoEstoque.perdas_periodo) }}
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ resumoEstoque.produtos_abaixo_minimo }} crítico(s) • {{ resumoEstoque.lotes_alerta_count }} lote(s) em alerta
                    </p>
                </div>
            </div>

            <!-- Movimentações Consolidadas com Cards Coloridos -->
            <div class="rounded-2xl border bg-card p-5 shadow-xs">
                <h3 class="mb-4 font-bold">Consolidado por Tipo de Movimento no Período</h3>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="rm in resumoMovimentacoes"
                        :key="rm.tipo_movimento"
                        class="rounded-xl border p-4"
                        :class="movementMeta(rm.tipo_movimento).card"
                    >
                        <div class="flex items-center gap-2 text-xs font-bold uppercase" :class="movementMeta(rm.tipo_movimento).text">
                            <span class="size-2 rounded-full" :class="movementMeta(rm.tipo_movimento).dot" />
                            {{ movementMeta(rm.tipo_movimento).label }}
                        </div>
                        <div class="mt-2 text-xl font-extrabold tabular-nums">
                            {{ moeda(rm.valor_custo_movimentado) }}
                        </div>
                        <div class="mt-1 text-xs text-muted-foreground tabular-nums">
                            {{ rm.total_registros }} lançamento(s) • {{ rm.total_unidades }} un/kg/l
                        </div>
                    </div>
                    <div v-if="resumoMovimentacoes.length === 0" class="col-span-full py-8 text-center text-sm text-muted-foreground">
                        Nenhuma movimentação de estoque no período selecionado.
                    </div>
                </div>
            </div>

            <!-- Alertas de Reposição e Lotes Perecíveis -->
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-amber-500/30 bg-card shadow-xs">
                    <div class="flex items-center gap-2 border-b bg-amber-500/10 px-5 py-3.5">
                        <AlertTriangle class="size-4 text-amber-600 dark:text-amber-400" />
                        <h3 class="font-bold">Itens em Nível Crítico de Reposição</h3>
                    </div>
                    <div class="divide-y">
                        <div v-for="item in produtosReposicao" :key="item.id" class="space-y-1.5 px-5 py-3.5">
                            <div class="flex items-center justify-between gap-2 text-sm">
                                <div class="min-w-0">
                                    <div class="truncate font-semibold">{{ item.nome }}</div>
                                    <div class="font-mono text-[11px] text-muted-foreground">
                                        {{ item.codigo_barras }} • Est. reposição: {{ moeda(item.custo_reposicao_estimado) }}
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-md bg-amber-500/15 px-2 py-0.5 font-mono text-xs font-bold text-amber-700 dark:text-amber-300">
                                    {{ item.estoque_atual }} / {{ item.estoque_minimo }} {{ item.unidade_medida }}
                                </span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                <div
                                    class="h-full rounded-full bg-gradient-to-r from-rose-500 to-amber-400"
                                    :style="{
                                        width: `${item.estoque_minimo > 0 ? Math.min(100, Math.max(4, Math.round((item.estoque_atual / item.estoque_minimo) * 100))) : 0}%`,
                                    }"
                                />
                            </div>
                        </div>
                        <div v-if="produtosReposicao.length === 0" class="p-8 text-center text-sm text-muted-foreground">
                            Todos os produtos estão acima do estoque mínimo!
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-rose-500/30 bg-card shadow-xs">
                    <div class="flex items-center gap-2 border-b bg-rose-500/10 px-5 py-3.5">
                        <CalendarClock class="size-4 text-rose-600 dark:text-rose-400" />
                        <h3 class="font-bold">Lotes Próximos do Vencimento (≤ 15 dias)</h3>
                    </div>
                    <div class="divide-y">
                        <div v-for="lote in lotesAlerta" :key="lote.id" class="flex items-center justify-between gap-3 px-5 py-3.5 text-sm">
                            <div class="min-w-0">
                                <div class="truncate font-semibold">{{ lote.produto_nome }}</div>
                                <div class="font-mono text-xs text-muted-foreground">Lote: {{ lote.numero_lote }}</div>
                            </div>
                            <div class="shrink-0 text-right">
                                <Badge
                                    variant="outline"
                                    class="font-bold"
                                    :class="
                                        lote.dias_restantes < 0
                                            ? 'border-rose-600 bg-rose-600 text-white'
                                            : lote.dias_restantes <= 7
                                              ? 'border-orange-500/40 bg-orange-500/15 text-orange-700 dark:text-orange-300'
                                              : 'border-amber-500/40 bg-amber-500/15 text-amber-700 dark:text-amber-300'
                                    "
                                >
                                    {{
                                        lote.dias_restantes < 0
                                            ? 'VENCIDO'
                                            : lote.dias_restantes === 0
                                              ? 'Vence HOJE'
                                              : `Vence em ${lote.dias_restantes}d`
                                    }}
                                </Badge>
                                <div class="mt-0.5 font-mono text-[11px] text-muted-foreground">{{ lote.data_validade }}</div>
                            </div>
                        </div>
                        <div v-if="lotesAlerta.length === 0" class="p-8 text-center text-sm text-muted-foreground">
                            Nenhum lote vencido ou próximo do vencimento!
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ======================= ABA 5: CUPONS DETALHADOS ======================= -->
        <div v-if="abaAtiva === 'cupons' && can.view_relatorio_vendas && vendasDetalhadas" class="space-y-4">
            <div class="overflow-hidden rounded-2xl border bg-card shadow-xs">
                <div class="flex items-center justify-between border-b bg-gradient-to-r from-violet-500/10 to-indigo-500/5 px-5 py-4">
                    <div class="flex items-center gap-2">
                        <Receipt class="size-5 text-violet-600 dark:text-violet-400" />
                        <h3 class="font-bold">Histórico de Cupons do Período ({{ vendasDetalhadas.total }})</h3>
                    </div>
                    <span class="text-xs text-muted-foreground">Clique em um cupom para inspecionar itens e pagamentos</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b bg-muted/50 text-xs text-muted-foreground uppercase">
                            <tr>
                                <th class="px-4 py-3">Cupom</th>
                                <th class="px-4 py-3">Data/Hora</th>
                                <th class="px-4 py-3">Operador / Guichê</th>
                                <th class="px-4 py-3">Pagamentos</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="w-16 px-4 py-3 text-center">Ver</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="v in vendasDetalhadas.data"
                                :key="v.id"
                                class="cursor-pointer transition hover:bg-muted/35"
                                @click="abrirCupom(v)"
                            >
                                <td class="px-4 py-3 font-mono text-xs font-bold">{{ v.numero_cupom }}</td>
                                <td class="px-4 py-3 text-xs text-muted-foreground tabular-nums">{{ formatarDataHora(v.data_hora) }}</td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-medium text-foreground">{{ v.sessao_caixa?.operador?.name }}</div>
                                    <div class="text-muted-foreground">Guichê #{{ v.sessao_caixa?.caixa?.numero_guiche }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <Badge
                                            v-for="(p, idx) in v.pagamentos"
                                            :key="idx"
                                            variant="outline"
                                            class="text-[10px] font-semibold"
                                            :class="paymentMeta(p.forma_pagamento).badge"
                                        >
                                            {{ paymentMeta(p.forma_pagamento).label }}
                                        </Badge>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        variant="outline"
                                        class="text-[10px] font-bold uppercase"
                                        :class="
                                            v.status === 'CONCLUIDA'
                                                ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                                : 'border-rose-500/40 bg-rose-500/10 text-rose-700 dark:text-rose-300'
                                        "
                                    >
                                        {{ v.status }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-bold tabular-nums">{{ moeda(v.valor_total) }}</td>
                                <td class="px-4 py-3 text-center" @click.stop>
                                    <Button variant="ghost" size="icon" class="size-8" @click="abrirCupom(v)">
                                        <Eye class="size-4" />
                                    </Button>
                                </td>
                            </tr>
                            <tr v-if="vendasDetalhadas.data.length === 0">
                                <td colspan="7" class="px-4 py-12 text-center text-sm text-muted-foreground">
                                    Nenhum cupom encontrado no período selecionado.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Pagination
                :links="vendasDetalhadas.links"
                :meta="{
                    from: vendasDetalhadas.from,
                    to: vendasDetalhadas.to,
                    total: vendasDetalhadas.total,
                }"
            />
        </div>
    </div>

    <!-- Modal de Detalhes do Cupom -->
    <Dialog :open="modalCupomAberto" @update:open="modalCupomAberto = $event">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader v-if="cupomSelecionado">
                <div class="flex items-center gap-2">
                    <Badge
                        variant="outline"
                        class="font-bold uppercase"
                        :class="
                            cupomSelecionado.status === 'CONCLUIDA'
                                ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                : 'border-rose-500/40 bg-rose-500/10 text-rose-700 dark:text-rose-300'
                        "
                    >
                        {{ cupomSelecionado.status }}
                    </Badge>
                    <span class="font-mono text-xs text-muted-foreground">
                        {{ formatarDataHora(cupomSelecionado.data_hora) }}
                    </span>
                </div>
                <DialogTitle class="font-mono">{{ cupomSelecionado.numero_cupom }}</DialogTitle>
                <DialogDescription>
                    Operador: {{ cupomSelecionado.sessao_caixa?.operador?.name }} • Guichê #{{ cupomSelecionado.sessao_caixa?.caixa?.numero_guiche }}
                </DialogDescription>
            </DialogHeader>

            <div v-if="cupomSelecionado" class="space-y-4 text-sm">
                <div class="rounded-xl border">
                    <div class="border-b bg-muted/40 px-4 py-2 text-xs font-bold text-muted-foreground uppercase">
                        Itens vendidos ({{ cupomSelecionado.itens?.length ?? 0 }})
                    </div>
                    <div class="divide-y">
                        <div v-for="(item, i) in cupomSelecionado.itens" :key="i" class="flex items-center justify-between gap-2 px-4 py-2.5">
                            <div class="min-w-0">
                                <div class="truncate font-medium">{{ item.produto?.nome }}</div>
                                <div class="font-mono text-[11px] text-muted-foreground">
                                    {{ item.quantidade }} {{ item.produto?.unidade_medida }} × {{ moeda(item.preco_unitario_praticado) }}
                                </div>
                            </div>
                            <span class="shrink-0 font-mono font-bold tabular-nums">{{ moeda(item.subtotal_item) }}</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border bg-muted/30 p-4 space-y-1.5">
                    <div class="flex justify-between text-xs text-muted-foreground">
                        <span>Subtotal</span>
                        <span class="font-mono tabular-nums">{{ moeda(cupomSelecionado.subtotal) }}</span>
                    </div>
                    <div v-if="Number(cupomSelecionado.valor_desconto) > 0" class="flex justify-between text-xs text-amber-600">
                        <span>Desconto</span>
                        <span class="font-mono tabular-nums">-{{ moeda(cupomSelecionado.valor_desconto) }}</span>
                    </div>
                    <div class="flex justify-between border-t pt-2 text-base font-extrabold">
                        <span>Total</span>
                        <span class="font-mono text-emerald-600 tabular-nums dark:text-emerald-400">
                            {{ moeda(cupomSelecionado.valor_total) }}
                        </span>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="text-xs font-bold text-muted-foreground uppercase">Pagamentos</div>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <div
                            v-for="(pag, i) in cupomSelecionado.pagamentos"
                            :key="i"
                            class="flex items-center justify-between rounded-lg border p-2.5 text-xs"
                            :class="paymentMeta(pag.forma_pagamento).badge"
                        >
                            <span class="font-semibold">{{ paymentMeta(pag.forma_pagamento).label }}</span>
                            <span class="font-mono font-bold tabular-nums">
                                {{ moeda(pag.valor_pago) }}
                                <span v-if="Number(pag.troco) > 0" class="opacity-80"> (troco {{ moeda(pag.troco) }})</span>
                            </span>
                        </div>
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
