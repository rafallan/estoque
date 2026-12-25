<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Edit2, FolderPlus, Layers, Package, Plus, Search, Tag, Trash2 } from '@lucide/vue';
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

type CategoriaItem = {
    id: number;
    nome: string;
    produtos_count?: number;
};

type PromocaoItem = {
    id: number;
    produto_id: number;
    preco_promocional: number;
    data_inicio: string;
    data_fim: string;
    ativa: boolean;
    produto?: {
        id: number;
        nome: string;
        codigo_barras: string;
        preco_venda: string | number;
        unidade_medida: string;
    };
};

type ProdutoItem = {
    id: number;
    codigo_barras: string;
    nome: string;
    unidade_medida: string;
    preco_custo_medio: number;
    preco_venda: number;
    preco_vigente: number;
    em_promocao: boolean;
    estoque_atual: number;
    estoque_minimo: number;
    categorias: CategoriaItem[];
};

type ProdutoSelect = {
    id: number;
    nome: string;
    codigo_barras: string;
    preco_venda: number;
    unidade_medida: string;
};

const props = defineProps<{
    produtos: {
        data: ProdutoItem[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
    };
    produtosSelect: ProdutoSelect[];
    categorias: CategoriaItem[];
    promocoes: PromocaoItem[];
    unidadesMedida: string[];
    filtros: {
        busca?: string;
        categoria_id?: string | number | null;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Catálogo & Promoções', href: '/catalogo' }],
    },
});

const page = usePage();
const can = computed(() => page.props.auth?.can ?? {});

const abaAtiva = ref<'produtos' | 'promocoes' | 'categorias'>('produtos');
const busca = ref(props.filtros.busca ?? '');
const categoriaFiltro = ref(props.filtros.categoria_id ?? '');

const editandoProdutoId = ref<number | null>(null);
const modalProdutoAberto = ref(false);
const editandoCategoriaId = ref<number | null>(null);
const modalCategoriaAberto = ref(false);
const editandoPromocaoId = ref<number | null>(null);
const modalPromocaoAberto = ref(false);

const dialogConfirm = ref<{
    aberto: boolean;
    titulo: string;
    descricao: string;
    url: string;
}>({
    aberto: false,
    titulo: '',
    descricao: '',
    url: '',
});

function toLocalDateTimeInput(date: Date): string {
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

const formProduto = useForm({
    codigo_barras: '',
    nome: '',
    unidade_medida: 'UN',
    preco_venda: '',
    estoque_minimo: '10',
    categorias: [] as number[],
    estoque_inicial: '0',
    custo_unitario_inicial: '0',
});

const formCategoria = useForm({
    nome: '',
});

const formPromocao = useForm({
    produto_id: '' as number | '',
    preco_promocional: '',
    data_inicio: toLocalDateTimeInput(new Date()),
    data_fim: toLocalDateTimeInput(new Date(Date.now() + 7 * 86400000)),
});

function filtrarCatalogo(): void {
    router.get(
        '/catalogo',
        {
            busca: busca.value || undefined,
            categoria_id: categoriaFiltro.value || undefined,
        },
        { preserveState: true, preserveScroll: true },
    );
}

function abrirNovoProduto(): void {
    editandoProdutoId.value = null;
    formProduto.reset();
    formProduto.clearErrors();
    formProduto.unidade_medida = 'UN';
    formProduto.estoque_minimo = '10';
    formProduto.estoque_inicial = '0';
    formProduto.custo_unitario_inicial = '0';
    modalProdutoAberto.value = true;
}

function abrirEdicaoProduto(produto: ProdutoItem): void {
    editandoProdutoId.value = produto.id;
    formProduto.clearErrors();
    formProduto.codigo_barras = produto.codigo_barras;
    formProduto.nome = produto.nome;
    formProduto.unidade_medida = produto.unidade_medida;
    formProduto.preco_venda = String(produto.preco_venda);
    formProduto.estoque_minimo = String(produto.estoque_minimo);
    formProduto.categorias = produto.categorias.map((c) => c.id);
    modalProdutoAberto.value = true;
}

function fecharModalProduto(aberto: boolean): void {
    modalProdutoAberto.value = aberto;
    if (!aberto) {
        editandoProdutoId.value = null;
        formProduto.clearErrors();
    }
}

function salvarProduto(): void {
    if (editandoProdutoId.value !== null) {
        formProduto.put(`/catalogo/produtos/${editandoProdutoId.value}`, {
            preserveScroll: true,
            onSuccess: () => {
                fecharModalProduto(false);
            },
        });
    } else {
        formProduto.post('/catalogo/produtos', {
            preserveScroll: true,
            onSuccess: () => {
                fecharModalProduto(false);
                formProduto.reset();
            },
        });
    }
}

function pedirExclusao(titulo: string, descricao: string, url: string): void {
    dialogConfirm.value = { aberto: true, titulo, descricao, url };
}

function confirmarExclusao(): void {
    router.delete(dialogConfirm.value.url, {
        preserveScroll: true,
        onFinish: () => {
            dialogConfirm.value.aberto = false;
        },
    });
}

function abrirNovaCategoria(): void {
    editandoCategoriaId.value = null;
    formCategoria.reset();
    formCategoria.clearErrors();
    modalCategoriaAberto.value = true;
}

function editarCategoria(cat: CategoriaItem): void {
    editandoCategoriaId.value = cat.id;
    formCategoria.clearErrors();
    formCategoria.nome = cat.nome;
    modalCategoriaAberto.value = true;
}

function fecharModalCategoria(aberto: boolean): void {
    modalCategoriaAberto.value = aberto;
    if (!aberto) {
        editandoCategoriaId.value = null;
        formCategoria.reset();
        formCategoria.clearErrors();
    }
}

function salvarCategoria(): void {
    if (editandoCategoriaId.value !== null) {
        formCategoria.put(`/catalogo/categorias/${editandoCategoriaId.value}`, {
            preserveScroll: true,
            onSuccess: () => fecharModalCategoria(false),
        });
    } else {
        formCategoria.post('/catalogo/categorias', {
            preserveScroll: true,
            onSuccess: () => fecharModalCategoria(false),
        });
    }
}

function abrirNovaPromocao(): void {
    editandoPromocaoId.value = null;
    formPromocao.clearErrors();
    formPromocao.produto_id = '';
    formPromocao.preco_promocional = '';
    formPromocao.data_inicio = toLocalDateTimeInput(new Date());
    formPromocao.data_fim = toLocalDateTimeInput(new Date(Date.now() + 7 * 86400000));
    modalPromocaoAberto.value = true;
}

function editarPromocao(promo: PromocaoItem): void {
    editandoPromocaoId.value = promo.id;
    formPromocao.clearErrors();
    formPromocao.produto_id = promo.produto_id;
    formPromocao.preco_promocional = String(promo.preco_promocional);
    formPromocao.data_inicio = promo.data_inicio;
    formPromocao.data_fim = promo.data_fim;
    modalPromocaoAberto.value = true;
}

function fecharModalPromocao(aberto: boolean): void {
    modalPromocaoAberto.value = aberto;
    if (!aberto) {
        editandoPromocaoId.value = null;
        formPromocao.clearErrors();
        formPromocao.produto_id = '';
        formPromocao.preco_promocional = '';
        formPromocao.data_inicio = toLocalDateTimeInput(new Date());
        formPromocao.data_fim = toLocalDateTimeInput(new Date(Date.now() + 7 * 86400000));
    }
}

function salvarPromocao(): void {
    if (editandoPromocaoId.value !== null) {
        formPromocao.put(`/catalogo/promocoes/${editandoPromocaoId.value}`, {
            preserveScroll: true,
            onSuccess: () => fecharModalPromocao(false),
        });
    } else {
        formPromocao.post('/catalogo/promocoes', {
            preserveScroll: true,
            onSuccess: () => fecharModalPromocao(false),
        });
    }
}

const produtoSelecionadoPromocao = computed(() => {
    const id = Number(formPromocao.produto_id);
    if (!id) {
        return null;
    }
    return props.produtosSelect.find((p) => p.id === id) ?? null;
});

const descontoPrevistoPromocao = computed<number | null>(() => {
    const prod = produtoSelecionadoPromocao.value;
    const promo = Number(formPromocao.preco_promocional);
    if (!prod || !Number.isFinite(promo) || promo <= 0 || prod.preco_venda <= 0 || promo >= prod.preco_venda) {
        return null;
    }
    return Math.round(((prod.preco_venda - promo) / prod.preco_venda) * 100);
});

function toggleCategoriaNoForm(catId: number): void {
    const idx = formProduto.categorias.indexOf(catId);
    if (idx >= 0) {
        formProduto.categorias.splice(idx, 1);
    } else {
        formProduto.categorias.push(catId);
    }
}

function moeda(v: number | string): string {
    return Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

const promocoesAtivasCount = computed(() => props.promocoes.filter((p) => p.ativa).length);
</script>

<template>
    <Head title="Catálogo & Promoções" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Cabeçalho Hero Colorido -->
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-emerald-950 via-teal-900 to-indigo-950 p-6 text-white shadow-lg shadow-emerald-950/15 md:p-7">
            <div class="pointer-events-none absolute -top-24 -right-20 size-72 rounded-full bg-indigo-400/20 blur-3xl" />
            <div class="pointer-events-none absolute -bottom-24 left-1/4 size-64 rounded-full bg-emerald-400/20 blur-3xl" />

            <div class="relative z-10 flex flex-col justify-between gap-6 xl:flex-row xl:items-center">
                <div class="space-y-2">
                    <div class="inline-flex items-center gap-1.5 rounded-full border border-indigo-300/30 bg-indigo-400/15 px-3 py-0.5 text-xs font-semibold text-indigo-100">
                        <Package class="size-3.5" />
                        Gestão Comercial & Preços
                    </div>
                    <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">
                        Catálogo de Produtos & Promoções
                    </h1>
                    <p class="max-w-2xl text-sm text-emerald-100/80">
                        Cadastre produtos EAN-13 (UN, KG, L), organize categorias N:N e ative promoções temporárias refletidas automaticamente no PDV e na vitrine.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <div class="flex items-center gap-3 rounded-xl border border-white/15 bg-white/10 px-4 py-2 backdrop-blur-sm">
                        <div class="text-center">
                            <div class="text-[10px] font-semibold tracking-wider text-indigo-200 uppercase">Produtos</div>
                            <div class="text-lg font-extrabold tabular-nums">{{ produtos.total }}</div>
                        </div>
                        <div class="h-7 w-px bg-white/20" />
                        <div class="text-center">
                            <div class="text-[10px] font-semibold tracking-wider text-emerald-200 uppercase">Ofertas Ativas</div>
                            <div class="text-lg font-extrabold text-emerald-300 tabular-nums">{{ promocoesAtivasCount }}</div>
                        </div>
                        <div class="h-7 w-px bg-white/20" />
                        <div class="text-center">
                            <div class="text-[10px] font-semibold tracking-wider text-violet-200 uppercase">Categorias</div>
                            <div class="text-lg font-extrabold tabular-nums">{{ categorias.length }}</div>
                        </div>
                    </div>

                    <button
                        v-if="abaAtiva === 'produtos' && can.create_produtos"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-500 px-4 py-3 text-xs font-bold text-white shadow-md shadow-emerald-950/30 transition hover:bg-emerald-400"
                        @click="abrirNovoProduto"
                    >
                        <Plus class="size-4" />
                        Novo Produto
                    </button>
                    <button
                        v-else-if="abaAtiva === 'promocoes' && can.manage_promocoes"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-500 px-4 py-3 text-xs font-bold text-white shadow-md shadow-emerald-950/30 transition hover:bg-emerald-400"
                        @click="abrirNovaPromocao"
                    >
                        <Plus class="size-4" />
                        Nova Promoção
                    </button>
                    <button
                        v-else-if="abaAtiva === 'categorias' && can.create_produtos"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-violet-500 px-4 py-3 text-xs font-bold text-white shadow-md shadow-violet-950/30 transition hover:bg-violet-400"
                        @click="abrirNovaCategoria"
                    >
                        <FolderPlus class="size-4" />
                        Nova Categoria
                    </button>
                </div>
            </div>
        </section>

        <!-- Abas Coloridas -->
        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-semibold transition"
                :class="
                    abaAtiva === 'produtos'
                        ? 'border-indigo-600 bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-sm'
                        : 'bg-card hover:border-indigo-500/40 hover:bg-indigo-500/5'
                "
                @click="abaAtiva = 'produtos'"
            >
                <Package class="size-4" />
                Produtos ({{ produtos.total }})
            </button>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-semibold transition"
                :class="
                    abaAtiva === 'promocoes'
                        ? 'border-emerald-600 bg-gradient-to-r from-emerald-600 to-teal-600 text-white shadow-sm'
                        : 'bg-card hover:border-emerald-500/40 hover:bg-emerald-500/5'
                "
                @click="abaAtiva = 'promocoes'"
            >
                <Tag class="size-4" />
                Promoções ({{ promocoes.length }})
            </button>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-semibold transition"
                :class="
                    abaAtiva === 'categorias'
                        ? 'border-violet-600 bg-gradient-to-r from-violet-600 to-fuchsia-600 text-white shadow-sm'
                        : 'bg-card hover:border-violet-500/40 hover:bg-violet-500/5'
                "
                @click="abaAtiva = 'categorias'"
            >
                <Layers class="size-4" />
                Categorias ({{ categorias.length }})
            </button>
        </div>

        <!-- ABA 1: Produtos -->
        <div v-if="abaAtiva === 'produtos'" class="space-y-4">
            <form class="flex flex-wrap gap-3 rounded-xl border bg-card p-4 shadow-xs" @submit.prevent="filtrarCatalogo">
                <div class="relative min-w-[220px] flex-1">
                    <Search class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground" />
                    <input
                        v-model="busca"
                        type="text"
                        placeholder="Buscar por código de barras EAN-13 ou nome..."
                        class="w-full rounded-lg border bg-background py-2 pr-3 pl-9 text-sm"
                    />
                </div>
                <select v-model="categoriaFiltro" class="rounded-lg border bg-background px-3 py-2 text-sm" @change="filtrarCatalogo">
                    <option value="">Todas as categorias</option>
                    <option v-for="cat in categorias" :key="cat.id" :value="cat.id">{{ cat.nome }}</option>
                </select>
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
                    Filtrar
                </button>
            </form>

            <div class="overflow-x-auto rounded-2xl border bg-card shadow-sm">
                <table class="w-full text-left text-sm">
                    <thead class="border-b bg-gradient-to-r from-indigo-500/10 via-muted/40 to-transparent text-xs text-muted-foreground uppercase">
                        <tr>
                            <th class="px-4 py-3">EAN-13</th>
                            <th class="px-4 py-3">Produto</th>
                            <th class="px-4 py-3">Categorias</th>
                            <th class="px-4 py-3 text-center">Unid.</th>
                            <th class="px-4 py-3 text-right">Custo Médio</th>
                            <th class="px-4 py-3 text-right">Preço Venda</th>
                            <th class="px-4 py-3 text-right">Estoque Atual</th>
                            <th v-if="can.edit_produtos || can.delete_produtos" class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="prod in produtos.data" :key="prod.id" class="hover:bg-muted/30">
                            <td class="px-4 py-3 font-mono text-xs">{{ prod.codigo_barras }}</td>
                            <td class="px-4 py-3 font-medium">
                                <div>{{ prod.nome }}</div>
                                <span
                                    v-if="prod.em_promocao"
                                    class="mt-0.5 inline-flex items-center gap-1 rounded bg-emerald-500/15 px-1.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300"
                                >
                                    <Tag class="size-3" />
                                    Oferta ativa: {{ moeda(prod.preco_vigente) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        v-for="cat in prod.categorias"
                                        :key="cat.id"
                                        class="rounded bg-secondary px-2 py-0.5 text-xs"
                                    >
                                        {{ cat.nome }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center font-mono text-xs font-semibold">{{ prod.unidade_medida }}</td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-muted-foreground tabular-nums">
                                {{ moeda(prod.preco_custo_medio) }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                <div v-if="prod.em_promocao">
                                    <span class="text-xs text-muted-foreground line-through">{{ moeda(prod.preco_venda) }}</span>
                                    <div class="font-bold text-emerald-600 dark:text-emerald-400">{{ moeda(prod.preco_vigente) }}</div>
                                </div>
                                <div v-else class="font-semibold">{{ moeda(prod.preco_venda) }}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono">
                                <span
                                    class="rounded px-2 py-0.5 text-xs font-semibold"
                                    :class="
                                        prod.estoque_atual <= prod.estoque_minimo
                                            ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300'
                                            : 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                    "
                                >
                                    {{ prod.estoque_atual.toFixed(prod.unidade_medida === 'UN' ? 0 : 3) }}
                                </span>
                            </td>
                            <td v-if="can.edit_produtos || can.delete_produtos" class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <button
                                        v-if="can.edit_produtos"
                                        type="button"
                                        class="rounded p-1.5 text-muted-foreground hover:bg-accent hover:text-foreground"
                                        title="Editar produto"
                                        @click="abrirEdicaoProduto(prod)"
                                    >
                                        <Edit2 class="size-4" />
                                    </button>
                                    <button
                                        v-if="can.delete_produtos"
                                        type="button"
                                        class="rounded p-1.5 text-rose-600 hover:bg-rose-500/10"
                                        title="Excluir produto"
                                        @click="
                                            pedirExclusao(
                                                'Excluir produto',
                                                `Deseja realmente excluir o produto &quot;${prod.nome}&quot;?`,
                                                `/catalogo/produtos/${prod.id}`,
                                            )
                                        "
                                    >
                                        <Trash2 class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <Pagination
                :links="produtos.links"
                :meta="{ from: produtos.from, to: produtos.to, total: produtos.total }"
            />
        </div>

        <!-- ABA 2: Promoções -->
        <div v-if="abaAtiva === 'promocoes'" class="overflow-hidden rounded-2xl border bg-card shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b bg-gradient-to-r from-emerald-500/10 to-transparent px-5 py-4">
                <div>
                    <h2 class="font-bold">Promoções Cadastradas</h2>
                    <p class="text-xs text-muted-foreground">
                        {{ promocoesAtivasCount }} oferta(s) vigente(s) no PDV e na vitrine pública.
                    </p>
                </div>
                <button
                    v-if="can.manage_promocoes"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-500"
                    @click="abrirNovaPromocao"
                >
                    <Plus class="size-4" />
                    Nova Promoção
                </button>
            </div>
            <div class="divide-y">
                <div v-if="promocoes.length === 0" class="p-10 text-center text-sm text-muted-foreground">
                    Nenhuma promoção cadastrada.
                </div>
                <div
                    v-for="promo in promocoes"
                    :key="promo.id"
                    class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 text-sm transition hover:bg-muted/30"
                >
                    <div>
                        <div class="flex flex-wrap items-center gap-2 font-medium">
                            <span>{{ promo.produto?.nome }}</span>
                            <span
                                class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase"
                                :class="promo.ativa ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-muted text-muted-foreground'"
                            >
                                {{ promo.ativa ? 'Vigente no PDV' : 'Expirada / Agendada' }}
                            </span>
                        </div>
                        <div class="mt-0.5 text-xs text-muted-foreground">
                            De {{ promo.data_inicio.replace('T', ' ') }} até {{ promo.data_fim.replace('T', ' ') }}
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="text-right tabular-nums">
                            <div class="text-xs text-muted-foreground line-through">
                                {{ moeda(promo.produto?.preco_venda ?? 0) }}
                            </div>
                            <div class="font-bold text-emerald-600 dark:text-emerald-400">{{ moeda(promo.preco_promocional) }}</div>
                        </div>
                        <button
                            v-if="can.manage_promocoes"
                            type="button"
                            class="rounded p-1.5 text-muted-foreground hover:bg-accent hover:text-foreground"
                            title="Editar promoção"
                            @click="editarPromocao(promo)"
                        >
                            <Edit2 class="size-4" />
                        </button>
                        <button
                            v-if="can.manage_promocoes"
                            type="button"
                            class="rounded p-1.5 text-rose-600 hover:bg-rose-500/10"
                            title="Excluir promoção"
                            @click="
                                pedirExclusao(
                                    'Remover promoção',
                                    `Encerrar/remover a promoção de &quot;${promo.produto?.nome}&quot;?`,
                                    `/catalogo/promocoes/${promo.id}`,
                                )
                            "
                        >
                            <Trash2 class="size-4" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ABA 3: Categorias -->
        <div v-if="abaAtiva === 'categorias'" class="overflow-hidden rounded-2xl border bg-card shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b bg-gradient-to-r from-violet-500/10 to-transparent px-5 py-4">
                <div>
                    <h2 class="font-bold">Categorias do Supermercado</h2>
                    <p class="text-xs text-muted-foreground">
                        Organização muitos-para-muitos vinculada aos produtos do catálogo.
                    </p>
                </div>
                <button
                    v-if="can.create_produtos"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-violet-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-violet-500"
                    @click="abrirNovaCategoria"
                >
                    <FolderPlus class="size-4" />
                    Nova Categoria
                </button>
            </div>
            <div v-if="categorias.length === 0" class="p-10 text-center text-sm text-muted-foreground">
                Nenhuma categoria cadastrada.
            </div>
            <div v-else class="grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="cat in categorias"
                    :key="cat.id"
                    class="flex items-center justify-between rounded-xl border bg-background/60 px-4 py-3 text-sm transition hover:border-violet-500/40 hover:bg-violet-500/5"
                >
                    <div class="min-w-0">
                        <div class="truncate font-semibold">{{ cat.nome }}</div>
                        <div class="text-xs text-muted-foreground">{{ cat.produtos_count ?? 0 }} produto(s)</div>
                    </div>
                    <div class="ml-2 flex shrink-0 items-center gap-1">
                        <button
                            v-if="can.edit_produtos"
                            type="button"
                            class="rounded p-1.5 text-muted-foreground hover:bg-accent hover:text-foreground"
                            title="Editar categoria"
                            @click="editarCategoria(cat)"
                        >
                            <Edit2 class="size-4" />
                        </button>
                        <button
                            v-if="can.delete_produtos"
                            type="button"
                            class="rounded p-1.5 text-rose-600 hover:bg-rose-500/10"
                            title="Excluir categoria"
                            @click="
                                pedirExclusao(
                                    'Excluir categoria',
                                    `Excluir a categoria &quot;${cat.nome}&quot;? Os ${cat.produtos_count ?? 0} produto(s) vinculados perderão apenas esta etiqueta.`,
                                    `/catalogo/categorias/${cat.id}`,
                                )
                            "
                        >
                            <Trash2 class="size-4" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Cadastro / Edição de Produto -->
    <Dialog :open="modalProdutoAberto" @update:open="fecharModalProduto">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader>
                <div class="flex items-center gap-3">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-sm">
                        <Package class="size-5" />
                    </div>
                    <div>
                        <DialogTitle>
                            {{ editandoProdutoId ? 'Editar Produto' : 'Novo Produto no Catálogo' }}
                        </DialogTitle>
                        <DialogDescription>
                            Preencha os dados EAN-13, preço de venda, unidade e categorias do produto.
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <form class="grid gap-4 pt-2 sm:grid-cols-2" @submit.prevent="salvarProduto">
                <div>
                    <label class="mb-1 block text-xs font-medium">Código de Barras (EAN-13)</label>
                    <input
                        v-model="formProduto.codigo_barras"
                        type="text"
                        inputmode="numeric"
                        maxlength="13"
                        minlength="13"
                        required
                        placeholder="7891000100103"
                        class="w-full rounded-lg border bg-background px-3 py-2 font-mono text-sm"
                    />
                    <p v-if="formProduto.errors.codigo_barras" class="mt-1 text-xs text-rose-500">{{ formProduto.errors.codigo_barras }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium">Unidade de Medida</label>
                    <select v-model="formProduto.unidade_medida" class="w-full rounded-lg border bg-background px-3 py-2 text-sm">
                        <option v-for="um in unidadesMedida" :key="um" :value="um">{{ um }}</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs font-medium">Nome / Descrição do Produto</label>
                    <input
                        v-model="formProduto.nome"
                        type="text"
                        required
                        placeholder="Ex: Arroz Tipo 1 5kg"
                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                    />
                    <p v-if="formProduto.errors.nome" class="mt-1 text-xs text-rose-500">{{ formProduto.errors.nome }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium">Preço de Venda (R$)</label>
                    <input
                        v-model="formProduto.preco_venda"
                        type="number"
                        step="0.01"
                        min="0.01"
                        required
                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                    />
                    <p v-if="formProduto.errors.preco_venda" class="mt-1 text-xs text-rose-500">{{ formProduto.errors.preco_venda }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium">Estoque Mínimo ({{ formProduto.unidade_medida }})</label>
                    <input
                        v-model="formProduto.estoque_minimo"
                        type="number"
                        step="0.001"
                        min="0"
                        required
                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                    />
                    <p v-if="formProduto.errors.estoque_minimo" class="mt-1 text-xs text-rose-500">{{ formProduto.errors.estoque_minimo }}</p>
                </div>

                <template v-if="!editandoProdutoId && can.add_estoque_entrada">
                    <div>
                        <label class="mb-1 block text-xs font-medium">Entrada Inicial Opcional ({{ formProduto.unidade_medida }})</label>
                        <input
                            v-model="formProduto.estoque_inicial"
                            type="number"
                            step="0.001"
                            min="0"
                            class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                        />
                        <p v-if="formProduto.errors.estoque_inicial" class="mt-1 text-xs text-rose-500">{{ formProduto.errors.estoque_inicial }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium">Custo Unitário Inicial (R$)</label>
                        <input
                            v-model="formProduto.custo_unitario_inicial"
                            type="number"
                            step="0.01"
                            min="0"
                            class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                        />
                        <p v-if="formProduto.errors.custo_unitario_inicial" class="mt-1 text-xs text-rose-500">{{ formProduto.errors.custo_unitario_inicial }}</p>
                    </div>
                </template>

                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-xs font-medium">Categorias (Muitos-para-Muitos)</label>
                    <div v-if="categorias.length === 0" class="text-xs text-muted-foreground">
                        Nenhuma categoria cadastrada ainda.
                    </div>
                    <div v-else class="flex flex-wrap gap-2">
                        <button
                            v-for="cat in categorias"
                            :key="cat.id"
                            type="button"
                            class="rounded-full border px-3 py-1 text-xs font-medium transition"
                            :class="
                                formProduto.categorias.includes(cat.id)
                                    ? 'border-emerald-600 bg-emerald-600 text-white'
                                    : 'bg-background hover:bg-accent'
                            "
                            @click="toggleCategoriaNoForm(cat.id)"
                        >
                            {{ cat.nome }}
                        </button>
                    </div>
                </div>

                <DialogFooter class="gap-2 pt-2 sm:col-span-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Cancelar</Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        :disabled="formProduto.processing"
                        class="bg-emerald-600 text-white hover:bg-emerald-500"
                    >
                        {{ editandoProdutoId ? 'Salvar Alterações' : 'Cadastrar Produto' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Modal: Cadastro / Edição de Promoção -->
    <Dialog :open="modalPromocaoAberto" @update:open="fecharModalPromocao">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <div class="flex items-center gap-3">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-600 to-teal-600 text-white shadow-sm">
                        <Tag class="size-5" />
                    </div>
                    <div>
                        <DialogTitle>
                            {{ editandoPromocaoId ? 'Editar Promoção' : 'Nova Promoção Temporária' }}
                        </DialogTitle>
                        <DialogDescription>
                            O preço promocional é aplicado automaticamente no PDV durante a vigência.
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <form class="space-y-4 pt-2" @submit.prevent="salvarPromocao">
                <div>
                    <label class="mb-1 block text-xs font-medium">Produto</label>
                    <select v-model="formPromocao.produto_id" required class="w-full rounded-lg border bg-background px-3 py-2 text-sm">
                        <option value="" disabled>Selecione um produto...</option>
                        <option v-for="p in produtosSelect" :key="p.id" :value="p.id">
                            {{ p.nome }} (Normal: {{ moeda(p.preco_venda) }})
                        </option>
                    </select>
                    <p v-if="formPromocao.errors.produto_id" class="mt-1 text-xs text-rose-500">{{ formPromocao.errors.produto_id }}</p>
                </div>

                <div>
                    <div class="mb-1 flex items-center justify-between">
                        <label class="block text-xs font-medium">Preço Promocional (R$)</label>
                        <span
                            v-if="descontoPrevistoPromocao !== null"
                            class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-300"
                        >
                            -{{ descontoPrevistoPromocao }}% OFF
                        </span>
                    </div>
                    <input
                        v-model="formPromocao.preco_promocional"
                        type="number"
                        step="0.01"
                        min="0.01"
                        required
                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                    />
                    <p v-if="formPromocao.errors.preco_promocional" class="mt-1 text-xs text-rose-500">
                        {{ formPromocao.errors.preco_promocional }}
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium">Início da Vigência</label>
                        <input
                            v-model="formPromocao.data_inicio"
                            type="datetime-local"
                            required
                            class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                        />
                        <p v-if="formPromocao.errors.data_inicio" class="mt-1 text-xs text-rose-500">{{ formPromocao.errors.data_inicio }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium">Fim da Vigência</label>
                        <input
                            v-model="formPromocao.data_fim"
                            type="datetime-local"
                            required
                            class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                        />
                        <p v-if="formPromocao.errors.data_fim" class="mt-1 text-xs text-rose-500">{{ formPromocao.errors.data_fim }}</p>
                    </div>
                </div>

                <DialogFooter class="gap-2 pt-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Cancelar</Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        :disabled="formPromocao.processing"
                        class="bg-emerald-600 text-white hover:bg-emerald-500"
                    >
                        {{ editandoPromocaoId ? 'Salvar Promoção' : 'Ativar Promoção' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Modal: Cadastro / Edição de Categoria -->
    <Dialog :open="modalCategoriaAberto" @update:open="fecharModalCategoria">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <div class="flex items-center gap-3">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-violet-600 to-fuchsia-600 text-white shadow-sm">
                        <FolderPlus class="size-5" />
                    </div>
                    <div>
                        <DialogTitle>
                            {{ editandoCategoriaId ? 'Editar Categoria' : 'Nova Categoria' }}
                        </DialogTitle>
                        <DialogDescription>
                            Organize os departamentos do catálogo e da vitrine pública.
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <form class="space-y-4 pt-2" @submit.prevent="salvarCategoria">
                <div>
                    <label class="mb-1 block text-xs font-medium">Nome da Categoria</label>
                    <input
                        v-model="formCategoria.nome"
                        type="text"
                        required
                        placeholder="Ex: Padaria & Confeitaria"
                        class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                    />
                    <p v-if="formCategoria.errors.nome" class="mt-1 text-xs text-rose-500">{{ formCategoria.errors.nome }}</p>
                </div>

                <DialogFooter class="gap-2 pt-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Cancelar</Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        :disabled="formCategoria.processing"
                        class="bg-violet-600 text-white hover:bg-violet-500"
                    >
                        {{ editandoCategoriaId ? 'Salvar Categoria' : 'Criar Categoria' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Diálogo Reutilizável de Exclusão -->
    <Dialog :open="dialogConfirm.aberto" @update:open="dialogConfirm.aberto = $event">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>{{ dialogConfirm.titulo }}</DialogTitle>
                <DialogDescription>{{ dialogConfirm.descricao }}</DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline">Cancelar</Button>
                </DialogClose>
                <Button variant="destructive" @click="confirmarExclusao">Confirmar Exclusão</Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
