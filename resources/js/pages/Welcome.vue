<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    BadgeCheck,
    Clock,
    CreditCard,
    LayoutDashboard,
    LogIn,
    Search,
    ShoppingBasket,
    ShoppingCart,
    Sparkles,
    Store,
    Tag,
    Truck,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';

type OfertaVitrine = {
    id: number;
    produto_id: number;
    nome: string;
    unidade_medida: 'UN' | 'KG' | 'L';
    preco_normal: number;
    preco_promocional: number;
    desconto_percentual: number;
    data_fim: string;
    disponivel: boolean;
    categorias: string[];
};

type CategoriaVitrine = {
    id: number;
    nome: string;
    produtos_count: number;
};

type ProdutoVitrine = {
    id: number;
    nome: string;
    unidade_medida: 'UN' | 'KG' | 'L';
    preco_normal: number;
    preco_vigente: number;
    em_promocao: boolean;
    desconto_percentual: number;
    disponivel: boolean;
    categorias: number[];
    categoria_nomes: string[];
};

const props = defineProps<{
    ofertas: OfertaVitrine[];
    categorias: CategoriaVitrine[];
    produtos: ProdutoVitrine[];
    loja: {
        nome: string;
        horario_semana: string;
        horario_domingo: string;
        formas_pagamento: string[];
    };
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const canOperatePdv = computed(() => Boolean(page.props.auth?.can?.operate_pdv));

const busca = ref('');
const categoriaSelecionada = ref<number | null>(null);
const apenasOfertas = ref(false);

const produtosFiltrados = computed(() => {
    const termo = busca.value.trim().toLowerCase();

    return props.produtos.filter((produto) => {
        if (categoriaSelecionada.value !== null && !produto.categorias.includes(categoriaSelecionada.value)) {
            return false;
        }
        if (apenasOfertas.value && !produto.em_promocao) {
            return false;
        }
        if (termo !== '') {
            const matchNome = produto.nome.toLowerCase().includes(termo);
            const matchCat = produto.categoria_nomes.some((c) => c.toLowerCase().includes(termo));
            return matchNome || matchCat;
        }
        return true;
    });
});

const maiorDesconto = computed(() =>
    props.ofertas.reduce((max, o) => Math.max(max, o.desconto_percentual), 0),
);

function moeda(valor: number): string {
    return valor.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function labelUnidade(unidade: string): string {
    if (unidade === 'KG') {
        return 'kg';
    }
    if (unidade === 'L') {
        return 'litro';
    }
    return 'un';
}

function formatarValidade(iso: string): string {
    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: '2-digit',
    }).format(new Date(iso));
}

function limparFiltros(): void {
    busca.value = '';
    categoriaSelecionada.value = null;
    apenasOfertas.value = false;
}
</script>

<template>
    <Head :title="`${loja.nome} — Ofertas da Semana e Catálogo`" />

    <div class="min-h-screen bg-[#FAFBF9] text-zinc-900 dark:bg-[#0B0F0D] dark:text-zinc-100">
        <!-- Faixa Superior de Horário -->
        <div class="bg-emerald-900 px-4 py-2 text-center text-xs font-medium text-emerald-50 dark:bg-emerald-950">
            <span class="inline-flex flex-wrap items-center justify-center gap-x-4 gap-y-1">
                <span class="inline-flex items-center gap-1.5">
                    <Clock class="size-3.5 text-emerald-300" />
                    {{ loja.horario_semana }}
                </span>
                <span class="hidden opacity-40 sm:inline">•</span>
                <span>{{ loja.horario_domingo }}</span>
            </span>
        </div>

        <!-- Header Fixo -->
        <header class="sticky top-0 z-40 border-b border-zinc-200/80 bg-white/90 backdrop-blur-md dark:border-zinc-800/80 dark:bg-[#0B0F0D]/90">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
                <a href="#topo" class="flex items-center gap-2.5">
                    <div class="flex size-10 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm shadow-emerald-600/25">
                        <ShoppingBasket class="size-5" />
                    </div>
                    <div class="leading-tight">
                        <span class="block text-base font-bold tracking-tight">{{ loja.nome }}</span>
                        <span class="block text-[11px] font-medium text-emerald-700 dark:text-emerald-400">
                            Frescor, economia e qualidade todos os dias
                        </span>
                    </div>
                </a>

                <nav class="hidden items-center gap-6 text-sm font-medium text-zinc-600 md:flex dark:text-zinc-300">
                    <a href="#ofertas" class="transition hover:text-emerald-600 dark:hover:text-emerald-400">Ofertas</a>
                    <a href="#catalogo" class="transition hover:text-emerald-600 dark:hover:text-emerald-400">Departamentos</a>
                    <a href="#diferenciais" class="transition hover:text-emerald-600 dark:hover:text-emerald-400">Sobre a Loja</a>
                    <a href="#pagamentos" class="transition hover:text-emerald-600 dark:hover:text-emerald-400">Pagamentos</a>
                </nav>

                <div class="flex items-center gap-2">
                    <template v-if="user">
                        <Link
                            v-if="canOperatePdv"
                            href="/pdv"
                            class="hidden items-center gap-1.5 rounded-full border border-emerald-600/30 bg-emerald-500/10 px-4 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-500/20 sm:inline-flex dark:text-emerald-300"
                        >
                            <ShoppingCart class="size-3.5" />
                            Abrir PDV
                        </Link>
                        <Link
                            href="/dashboard"
                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-500"
                        >
                            <LayoutDashboard class="size-3.5" />
                            Dashboard
                        </Link>
                    </template>
                    <Link
                        v-else
                        href="/login"
                        class="inline-flex items-center gap-1.5 rounded-full bg-zinc-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-zinc-700 dark:bg-emerald-500 dark:text-zinc-950 dark:hover:bg-emerald-400"
                    >
                        <LogIn class="size-3.5" />
                        Área do Colaborador
                    </Link>
                </div>
            </div>
        </header>

        <!-- Hero Section -->
        <section id="topo" class="relative overflow-hidden border-b border-zinc-200/70 bg-gradient-to-br from-emerald-50 via-[#FAFBF9] to-amber-50/40 dark:border-zinc-800/70 dark:from-emerald-950/45 dark:via-[#0B0F0D] dark:to-zinc-950">
            <div class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-emerald-400/15 blur-3xl" />
            <div class="pointer-events-none absolute -bottom-24 -left-24 size-80 rounded-full bg-amber-300/15 blur-3xl" />

            <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 md:py-20 lg:grid-cols-12 lg:px-8">
                <div class="space-y-6 lg:col-span-7">
                    <div class="inline-flex items-center gap-2 rounded-full border border-emerald-600/25 bg-emerald-500/10 px-3.5 py-1 text-xs font-semibold text-emerald-800 dark:border-emerald-400/30 dark:text-emerald-300">
                        <Sparkles class="size-3.5" />
                        <span v-if="ofertas.length > 0">
                            {{ ofertas.length }} oferta(s) ativa(s) com até {{ maiorDesconto }}% de desconto
                        </span>
                        <span v-else>
                            Preços atualizados direto do nosso sistema
                        </span>
                    </div>

                    <h1 class="text-4xl font-extrabold tracking-tight text-zinc-950 sm:text-5xl dark:text-white">
                        Seu supermercado completo, com <span class="text-emerald-600 dark:text-emerald-400">ofertas reais</span> todos os dias.
                    </h1>

                    <p class="max-w-xl text-base leading-relaxed text-zinc-600 sm:text-lg dark:text-zinc-300">
                        Consulte nossas promoções vigentes, confira preços atualizados por departamento e aproveite produtos selecionados com qualidade garantida.
                    </p>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <a
                            href="#ofertas"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3.5 text-sm font-bold text-white shadow-md shadow-emerald-600/20 transition hover:bg-emerald-500"
                        >
                            <Tag class="size-4" />
                            Ver Ofertas da Semana
                        </a>
                        <a
                            href="#catalogo"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-zinc-300 bg-white px-6 py-3.5 text-sm font-semibold text-zinc-800 transition hover:border-emerald-500 hover:text-emerald-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                        >
                            <Search class="size-4" />
                            Pesquisar no Catálogo
                        </a>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <span
                            v-for="fp in loja.formas_pagamento"
                            :key="fp"
                            class="inline-flex items-center gap-1 rounded-md border border-zinc-200 bg-white/80 px-2.5 py-1 text-xs font-medium text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900/80 dark:text-zinc-300"
                        >
                            <CreditCard class="size-3 text-emerald-600 dark:text-emerald-400" />
                            {{ fp }}
                        </span>
                    </div>
                </div>

                <!-- Destaque Visual das Ofertas (Encarte Rápido) -->
                <div class="lg:col-span-5">
                    <div class="rounded-2xl border border-emerald-600/20 bg-white p-5 shadow-xl shadow-emerald-950/5 dark:border-emerald-500/20 dark:bg-zinc-900/90">
                        <div class="mb-4 flex items-center justify-between border-b border-zinc-100 pb-3 dark:border-zinc-800">
                            <div class="flex items-center gap-2">
                                <span class="flex size-8 items-center justify-center rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                    <Tag class="size-4" />
                                </span>
                                <div>
                                    <h2 class="text-sm font-bold">Encarte em Destaque</h2>
                                    <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Atualizado em tempo real</p>
                                </div>
                            </div>
                            <span class="rounded-full bg-amber-400/20 px-2.5 py-0.5 text-[11px] font-bold text-amber-800 dark:text-amber-300">
                                Hoje
                            </span>
                        </div>

                        <div v-if="ofertas.length > 0" class="space-y-3">
                            <div
                                v-for="oferta in ofertas.slice(0, 4)"
                                :key="oferta.id"
                                class="flex items-center justify-between gap-3 rounded-xl border border-zinc-100 bg-zinc-50/70 p-3 dark:border-zinc-800 dark:bg-zinc-950/60"
                            >
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            v-if="oferta.desconto_percentual > 0"
                                            class="rounded bg-rose-600 px-1.5 py-0.5 text-[10px] font-extrabold text-white"
                                        >
                                            -{{ oferta.desconto_percentual }}%
                                        </span>
                                        <span class="truncate text-sm font-semibold">{{ oferta.nome }}</span>
                                    </div>
                                    <p class="mt-0.5 text-[11px] text-zinc-500 dark:text-zinc-400">
                                        Válido até {{ formatarValidade(oferta.data_fim) }}
                                        <span v-if="!oferta.disponivel" class="ml-1 font-semibold text-rose-500">• Esgotado</span>
                                    </p>
                                </div>

                                <div class="shrink-0 text-right">
                                    <div class="text-[11px] text-zinc-400 line-through tabular-nums">
                                        {{ moeda(oferta.preco_normal) }}
                                    </div>
                                    <div class="text-base font-extrabold text-emerald-600 tabular-nums dark:text-emerald-400">
                                        {{ moeda(oferta.preco_promocional) }}
                                        <span class="text-[10px] font-medium text-zinc-500">/{{ labelUnidade(oferta.unidade_medida) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Em breve novas ofertas especiais aqui! Confira o catálogo completo abaixo.
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Ofertas da Semana -->
        <section id="ofertas" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="mb-8 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <div>
                    <span class="text-xs font-bold tracking-wider text-emerald-600 uppercase dark:text-emerald-400">
                        Aproveite enquanto durarem os estoques
                    </span>
                    <h2 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">
                        Ofertas da Semana
                    </h2>
                </div>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                    Preços promocionais aplicados automaticamente no caixa.
                </p>
            </div>

            <div v-if="ofertas.length > 0" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="oferta in ofertas"
                    :key="oferta.id"
                    class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-emerald-500/25 bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:border-emerald-500/60 hover:shadow-md dark:bg-zinc-900"
                >
                    <div>
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <span
                                v-if="oferta.desconto_percentual > 0"
                                class="inline-flex items-center gap-1 rounded-full bg-rose-600 px-2.5 py-1 text-xs font-extrabold text-white"
                            >
                                -{{ oferta.desconto_percentual }}% OFF
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 rounded-full bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white"
                            >
                                OFERTA
                            </span>

                            <span
                                class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                :class="
                                    oferta.disponivel
                                        ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                        : 'bg-zinc-200 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400'
                                "
                            >
                                {{ oferta.disponivel ? 'Disponível na loja' : 'Temporariamente esgotado' }}
                            </span>
                        </div>

                        <h3 class="text-lg font-bold tracking-tight text-zinc-900 dark:text-white">
                            {{ oferta.nome }}
                        </h3>

                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <span
                                v-for="cat in oferta.categorias"
                                :key="cat"
                                class="rounded-md bg-zinc-100 px-2 py-0.5 text-[11px] font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300"
                            >
                                {{ cat }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-5 flex items-end justify-between border-t border-zinc-100 pt-4 dark:border-zinc-800">
                        <div>
                            <div class="text-xs text-zinc-400 line-through tabular-nums">
                                De {{ moeda(oferta.preco_normal) }}
                            </div>
                            <div class="text-2xl font-extrabold text-emerald-600 tabular-nums dark:text-emerald-400">
                                {{ moeda(oferta.preco_promocional) }}
                                <span class="text-xs font-medium text-zinc-500">/{{ labelUnidade(oferta.unidade_medida) }}</span>
                            </div>
                        </div>
                        <span class="text-[11px] font-medium text-zinc-500 dark:text-zinc-400">
                            Até {{ formatarValidade(oferta.data_fim) }}
                        </span>
                    </div>
                </article>
            </div>

            <div
                v-else
                class="rounded-2xl border border-dashed border-zinc-300 bg-white p-12 text-center dark:border-zinc-700 dark:bg-zinc-900"
            >
                <Tag class="mx-auto size-8 text-zinc-400" />
                <p class="mt-3 text-sm font-medium text-zinc-600 dark:text-zinc-300">
                    Nenhuma promoção ativa neste momento. Explore todos os produtos no catálogo abaixo!
                </p>
            </div>
        </section>

        <!-- Catálogo por Departamentos -->
        <section id="catalogo" class="border-t border-zinc-200/70 bg-white py-14 dark:border-zinc-800/70 dark:bg-zinc-950/60">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-6 flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
                    <div>
                        <span class="text-xs font-bold tracking-wider text-emerald-600 uppercase dark:text-emerald-400">
                            Consulte preços antes de sair de casa
                        </span>
                        <h2 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">
                            Produtos por Departamento
                        </h2>
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <div class="relative w-full sm:w-80">
                            <Search class="pointer-events-none absolute top-3 left-3 size-4 text-zinc-400" />
                            <input
                                v-model="busca"
                                type="text"
                                placeholder="Buscar arroz, leite, frutas..."
                                class="w-full rounded-xl border border-zinc-300 bg-zinc-50 py-2.5 pr-9 pl-9 text-sm focus:border-emerald-500 focus:bg-white focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:focus:bg-zinc-900"
                            />
                            <button
                                v-if="busca"
                                type="button"
                                class="absolute top-2.5 right-2.5 text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200"
                                aria-label="Limpar busca"
                                @click="busca = ''"
                            >
                                <X class="size-4" />
                            </button>
                        </div>

                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl border px-4 py-2.5 text-sm font-semibold transition"
                            :class="
                                apenasOfertas
                                    ? 'border-emerald-600 bg-emerald-600 text-white'
                                    : 'border-zinc-300 bg-white text-zinc-700 hover:border-emerald-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200'
                            "
                            @click="apenasOfertas = !apenasOfertas"
                        >
                            <Tag class="size-4" />
                            Só ofertas
                        </button>
                    </div>
                </div>

                <!-- Chips de Categorias -->
                <div class="mb-6 flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="rounded-full border px-4 py-1.5 text-xs font-semibold transition"
                        :class="
                            categoriaSelecionada === null
                                ? 'border-emerald-600 bg-emerald-600 text-white'
                                : 'border-zinc-300 bg-zinc-50 text-zinc-700 hover:border-emerald-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300'
                        "
                        @click="categoriaSelecionada = null"
                    >
                        Todos ({{ produtos.length }})
                    </button>
                    <button
                        v-for="cat in categorias"
                        :key="cat.id"
                        type="button"
                        class="rounded-full border px-4 py-1.5 text-xs font-semibold transition"
                        :class="
                            categoriaSelecionada === cat.id
                                ? 'border-emerald-600 bg-emerald-600 text-white'
                                : 'border-zinc-300 bg-zinc-50 text-zinc-700 hover:border-emerald-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300'
                        "
                        @click="categoriaSelecionada = cat.id"
                    >
                        {{ cat.nome }} ({{ cat.produtos_count }})
                    </button>
                </div>

                <!-- Grade de Produtos -->
                <div v-if="produtosFiltrados.length > 0" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <article
                        v-for="prod in produtosFiltrados"
                        :key="prod.id"
                        class="flex flex-col justify-between rounded-xl border border-zinc-200 bg-[#FAFBF9] p-4 transition hover:border-emerald-500/60 hover:bg-white hover:shadow-sm dark:border-zinc-800 dark:bg-zinc-900 dark:hover:bg-zinc-900/90"
                    >
                        <div>
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <span
                                    v-if="prod.em_promocao"
                                    class="rounded bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white"
                                >
                                    -{{ prod.desconto_percentual }}%
                                </span>
                                <span v-else class="text-[11px] font-medium text-zinc-400">
                                    {{ prod.categoria_nomes[0] ?? 'Loja' }}
                                </span>

                                <span
                                    class="size-2 rounded-full"
                                    :class="prod.disponivel ? 'bg-emerald-500' : 'bg-zinc-400'"
                                    :title="prod.disponivel ? 'Disponível' : 'Esgotado'"
                                />
                            </div>
                            <h3 class="line-clamp-2 text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                {{ prod.nome }}
                            </h3>
                        </div>

                        <div class="mt-4 flex items-baseline justify-between border-t border-zinc-200/70 pt-3 dark:border-zinc-800">
                            <div>
                                <div v-if="prod.em_promocao" class="text-[11px] text-zinc-400 line-through tabular-nums">
                                    {{ moeda(prod.preco_normal) }}
                                </div>
                                <div class="text-lg font-extrabold text-emerald-700 tabular-nums dark:text-emerald-400">
                                    {{ moeda(prod.preco_vigente) }}
                                </div>
                            </div>
                            <span class="text-xs font-medium text-zinc-500">
                                por {{ labelUnidade(prod.unidade_medida) }}
                            </span>
                        </div>
                    </article>
                </div>

                <div v-else class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                        Nenhum produto encontrado para essa combinação de filtro.
                    </p>
                    <button
                        type="button"
                        class="mt-3 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-500"
                        @click="limparFiltros"
                    >
                        Mostrar todos os produtos
                    </button>
                </div>
            </div>
        </section>

        <!-- Diferenciais -->
        <section id="diferenciais" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid gap-5 md:grid-cols-3">
                <div class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="mb-4 flex size-11 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                        <BadgeCheck class="size-6" />
                    </div>
                    <h3 class="text-base font-bold">Validade Controlada</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                        Acompanhamento rigoroso de lotes e datas de vencimento para garantir sempre produtos frescos nas gôndolas.
                    </p>
                </div>

                <div class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="mb-4 flex size-11 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                        <Store class="size-6" />
                    </div>
                    <h3 class="text-base font-bold">Atendimento Ágil no Caixa</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                        Leitura precisa por código de barras e balança para unidades, quilos e litros, sem demora na fila.
                    </p>
                </div>

                <div id="pagamentos" class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
                    <div class="mb-4 flex size-11 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                        <Truck class="size-6" />
                    </div>
                    <h3 class="text-base font-bold">Pague do Seu Jeito</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                        Combine mais de uma forma de pagamento na mesma compra: PIX, Crédito, Débito, Dinheiro ou Vale Alimentação.
                    </p>
                </div>
            </div>
        </section>

        <!-- Rodapé -->
        <footer class="border-t border-zinc-200 bg-zinc-950 text-zinc-300 dark:border-zinc-800">
            <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-6 px-4 py-10 sm:px-6 md:flex-row md:items-center lg:px-8">
                <div>
                    <div class="flex items-center gap-2 text-white">
                        <ShoppingBasket class="size-5 text-emerald-400" />
                        <span class="font-bold">{{ loja.nome }}</span>
                    </div>
                    <p class="mt-1 text-xs text-zinc-400">
                        {{ loja.horario_semana }} • {{ loja.horario_domingo }}
                    </p>
                    <p class="mt-1 text-xs text-zinc-500">
                        Preços sujeitos a alteração sem aviso prévio. Consulte disponibilidade na loja física.
                    </p>
                </div>

                <div class="flex flex-col items-start gap-2 md:items-end">
                    <Link
                        :href="user ? '/dashboard' : '/login'"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-700 bg-zinc-900 px-4 py-2 text-xs font-semibold text-zinc-200 transition hover:border-emerald-500 hover:text-emerald-400"
                    >
                        <LogIn class="size-3.5" />
                        {{ user ? 'Ir para o Sistema Interno' : 'Acesso Restrito — Colaboradores' }}
                    </Link>
                    <span class="text-[11px] text-zinc-500">
                        © {{ new Date().getFullYear() }} {{ loja.nome }}. Todos os direitos reservados.
                    </span>
                </div>
            </div>
        </footer>
    </div>
</template>
