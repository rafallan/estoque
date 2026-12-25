<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    Barcode,
    CheckCircle2,
    CreditCard,
    Lock,
    Plus,
    Printer,
    Receipt,
    ShoppingCart,
    Tag,
    Trash2,
    Unlock,
    XCircle,
} from '@lucide/vue';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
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

type ProdutoPdv = {
    id: number;
    codigo_barras: string;
    nome: string;
    unidade_medida: 'UN' | 'KG' | 'L';
    preco_tabela: number;
    preco_vigente: number;
    em_promocao: boolean;
    estoque_atual: number;
};

type ResumoSessao = {
    saldo_inicial: number;
    total_vendas_concluidas: number;
    qtd_vendas_concluidas: number;
    qtd_vendas_canceladas: number;
    total_dinheiro_liquido: number;
    saldo_esperado: number;
    por_forma_pagamento: Record<string, number>;
};

type CaixaTerminal = {
    id: number;
    numero_guiche: number;
    sessao_aberta?: {
        id: number;
        user_id: number;
        data_abertura: string;
        saldo_inicial: number;
        operador?: { id: number; name: string; email: string };
        resumo?: ResumoSessao | null;
    } | null;
};

type SessaoCaixaAtiva = {
    id: number;
    caixa_id: number;
    user_id: number;
    data_abertura: string;
    saldo_inicial: string | number;
    status: string;
    caixa?: { id: number; numero_guiche: number };
    operador?: { id: number; name: string };
};

type ItemCarrinho = {
    produto: ProdutoPdv;
    quantidade: number;
    preco_unitario_praticado: number;
    valor_desconto_item: number;
};

type PagamentoLinha = {
    forma_pagamento: string;
    valor_pago: number;
};

type VendaRecente = {
    id: number;
    numero_cupom: string;
    data_hora: string;
    subtotal: string | number;
    valor_desconto: string | number;
    valor_total: string | number;
    status: 'CONCLUIDA' | 'CANCELADA';
    sessao_caixa?: {
        caixa?: { numero_guiche: number };
        operador?: { name: string };
    };
    itens?: Array<{
        id: number;
        quantidade: string | number;
        preco_unitario_praticado: string | number;
        subtotal_item: string | number;
        produto?: { nome: string; unidade_medida: string };
    }>;
    pagamentos?: Array<{
        id: number;
        forma_pagamento: string;
        valor_pago: string | number;
        troco: string | number;
    }>;
};

type CupomImpressao = {
    id: number;
    numero_cupom: string;
    data_hora: string;
    guiche: number | null;
    operador: string | null;
    subtotal: number;
    valor_desconto: number;
    valor_total: number;
    itens: Array<{
        nome: string;
        codigo_barras: string;
        unidade_medida: string;
        quantidade: number;
        preco_unitario_praticado: number;
        valor_desconto_item: number;
        subtotal_item: number;
    }>;
    pagamentos: Array<{
        forma_pagamento: string;
        valor_pago: number;
        troco: number;
    }>;
};

const props = defineProps<{
    sessaoAtiva: SessaoCaixaAtiva | null;
    resumoSessao: ResumoSessao | null;
    caixas: CaixaTerminal[];
    produtos: ProdutoPdv[];
    vendasRecentes: VendaRecente[];
    formasPagamento: string[];
    podeGerenciarCaixas: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Frente de Caixa (PDV)', href: '/pdv' }],
    },
});

const page = usePage();
const can = computed(() => page.props.auth?.can ?? {});
const nomeLoja = computed(() => String(page.props.name ?? 'SuperMercado PDV'));

// Refs de teclado e inputs do PDV
const inputCodigoBarrasRef = ref<HTMLInputElement | null>(null);
const termoBusca = ref('');
const quantidadeInput = ref<number>(1);
const descontoGeral = ref<number>(0);

const carrinho = ref<ItemCarrinho[]>([]);
const modalPagamentoAberto = ref(false);
const modalFecharCaixaAberto = ref(false);
const modalNovoGuicheAberto = ref(false);
const modalCancelarVendaAberto = ref(false);
const modalCupomAberto = ref(false);

const erroVenda = ref<string | null>(null);
const vendaParaCancelar = ref<VendaRecente | null>(null);
const cupomRecente = ref<CupomImpressao | null>(null);
const sessaoParaFechar = ref<{
    id: number;
    numero_guiche?: number;
    operador_nome?: string;
    resumo?: ResumoSessao | null;
} | null>(null);

// Pagamentos múltiplos
const pagamentos = ref<PagamentoLinha[]>([
    { forma_pagamento: 'PIX', valor_pago: 0 },
]);

// Forms Inertia
const formAbrirCaixa = useForm({
    caixa_id: '' as number | '',
    saldo_inicial: '200.00',
});

const formFecharCaixa = useForm({
    saldo_final: '',
    observacao: '',
});

const formNovoGuiche = useForm({
    numero_guiche: '',
});

const processandoVenda = ref(false);

const flashVendaConcluida = computed(
    () => (page.props.flash as { venda_concluida?: CupomImpressao | null } | undefined)?.venda_concluida ?? null,
);

watch(
    flashVendaConcluida,
    (cupom) => {
        if (cupom) {
            cupomRecente.value = cupom;
            modalCupomAberto.value = true;
        }
    },
    { immediate: true },
);

const sugestoesProdutos = computed(() => {
    const q = termoBusca.value.trim().toLowerCase();
    if (!q) {
        return props.produtos.slice(0, 8);
    }
    return props.produtos
        .filter(
            (p) =>
                p.codigo_barras.toLowerCase().includes(q) ||
                p.nome.toLowerCase().includes(q),
        )
        .slice(0, 10);
});

const subtotalCarrinho = computed(() =>
    carrinho.value.reduce((acc, item) => {
        const bruto = Number((item.preco_unitario_praticado * item.quantidade).toFixed(2));
        const desc = Math.max(0, Math.min(bruto, Number(item.valor_desconto_item) || 0));
        return Number((acc + Number((bruto - desc).toFixed(2))).toFixed(2));
    }, 0),
);

const valorTotalVenda = computed(() => {
    const desc = Math.max(0, Math.min(subtotalCarrinho.value, Number(descontoGeral.value) || 0));
    return Math.max(0, Number((subtotalCarrinho.value - desc).toFixed(2)));
});

const totalPagoInformado = computed(() =>
    pagamentos.value.reduce((acc, p) => Number((acc + (Number(p.valor_pago) || 0)).toFixed(2)), 0),
);

const totalPagoDinheiro = computed(() =>
    pagamentos.value.reduce(
        (acc, p) => (p.forma_pagamento === 'DINHEIRO' ? Number((acc + (Number(p.valor_pago) || 0)).toFixed(2)) : acc),
        0,
    ),
);

const valorFaltante = computed(() =>
    Math.max(0, Number((valorTotalVenda.value - totalPagoInformado.value).toFixed(2))),
);

const trocoCalculado = computed(() =>
    Math.max(0, Number((totalPagoInformado.value - valorTotalVenda.value).toFixed(2))),
);

const erroTroco = computed<string | null>(() => {
    if (trocoCalculado.value <= 0) {
        return null;
    }
    if (totalPagoDinheiro.value <= 0) {
        return 'Troco só é permitido quando há pagamento em Dinheiro.';
    }
    if (trocoCalculado.value > totalPagoDinheiro.value) {
        const excesso = moeda(trocoCalculado.value - totalPagoDinheiro.value);
        return `O troco (${moeda(trocoCalculado.value)}) excede o valor pago em Dinheiro (${moeda(totalPagoDinheiro.value)}). Reduza os demais métodos em ${excesso}.`;
    }
    return null;
});

const temErroItemCarrinho = computed(() =>
    carrinho.value.some((item) => Boolean(validarItemCarrinho(item))),
);

const diferencaFechamentoLive = computed(() => {
    const esperado = sessaoParaFechar.value?.resumo?.saldo_esperado;
    const informado = Number(formFecharCaixa.saldo_final);
    if (esperado === undefined || formFecharCaixa.saldo_final === '' || Number.isNaN(informado)) {
        return null;
    }
    return Number((informado - esperado).toFixed(2));
});

const algumModalAberto = computed(
    () =>
        modalPagamentoAberto.value
        || modalFecharCaixaAberto.value
        || modalNovoGuicheAberto.value
        || modalCancelarVendaAberto.value
        || modalCupomAberto.value,
);

function validarItemCarrinho(item: ItemCarrinho): string | null {
    const q = Number(item.quantidade);
    if (!Number.isFinite(q) || q <= 0) {
        return 'Qtd deve ser maior que 0.';
    }
    if (item.produto.unidade_medida === 'UN' && Math.abs(q - Math.round(q)) > 0.0001) {
        return 'Produto UN exige qtd inteira.';
    }
    if (q > item.produto.estoque_atual) {
        return `Máximo disponível: ${item.produto.estoque_atual} ${item.produto.unidade_medida}.`;
    }
    const bruto = Number((item.preco_unitario_praticado * q).toFixed(2));
    if (Number(item.valor_desconto_item) > bruto) {
        return 'Desconto maior que o valor do item.';
    }
    return null;
}

function focarLeitorCodigoBarras(): void {
    void nextTick(() => {
        inputCodigoBarrasRef.value?.focus();
        inputCodigoBarrasRef.value?.select();
    });
}

function adicionarProdutoAoCarrinho(produto: ProdutoPdv): void {
    const qtd = Number(quantidadeInput.value) > 0 ? Number(quantidadeInput.value) : 1;

    if (produto.unidade_medida === 'UN' && Math.abs(qtd - Math.round(qtd)) > 0.0001) {
        toast.error(`O produto "${produto.nome}" é vendido por Unidade (UN) e exige quantidade inteira.`);
        return;
    }

    const existente = carrinho.value.find((i) => i.produto.id === produto.id);
    const novaQtdTotal = existente ? Number((existente.quantidade + qtd).toFixed(3)) : Number(qtd.toFixed(3));

    if (novaQtdTotal > produto.estoque_atual) {
        toast.error(`Estoque insuficiente para "${produto.nome}". Disponível: ${produto.estoque_atual} ${produto.unidade_medida}.`);
        return;
    }

    if (existente) {
        existente.quantidade = novaQtdTotal;
    } else {
        carrinho.value.push({
            produto,
            quantidade: novaQtdTotal,
            preco_unitario_praticado: produto.preco_vigente,
            valor_desconto_item: 0,
        });
    }

    termoBusca.value = '';
    quantidadeInput.value = 1;
    focarLeitorCodigoBarras();
}

function processarEnterCodigoBarras(): void {
    const codigo = termoBusca.value.trim();
    if (!codigo) {
        return;
    }

    const matchExato = props.produtos.find((p) => p.codigo_barras === codigo);
    if (matchExato) {
        adicionarProdutoAoCarrinho(matchExato);
        return;
    }

    if (sugestoesProdutos.value.length > 0) {
        adicionarProdutoAoCarrinho(sugestoesProdutos.value[0]);
    } else {
        toast.error(`Nenhum produto encontrado para "${codigo}".`);
    }
}

function removerItemCarrinho(idx: number): void {
    carrinho.value.splice(idx, 1);
    focarLeitorCodigoBarras();
}

function limparCupom(): void {
    carrinho.value = [];
    descontoGeral.value = 0;
    erroVenda.value = null;
    modalPagamentoAberto.value = false;
    focarLeitorCodigoBarras();
}

function abrirModalPagamento(): void {
    if (!props.sessaoAtiva) {
        toast.error('Abra uma sessão de caixa antes de finalizar vendas.');
        return;
    }
    if (carrinho.value.length === 0) {
        toast.error('Adicione pelo menos um produto ao cupom.');
        return;
    }
    if (temErroItemCarrinho.value) {
        toast.error('Corrija as quantidades ou descontos inválidos no cupom antes de receber.');
        return;
    }
    erroVenda.value = null;
    pagamentos.value = [
        { forma_pagamento: 'PIX', valor_pago: valorTotalVenda.value },
    ];
    modalPagamentoAberto.value = true;
}

function adicionarFormaPagamento(): void {
    pagamentos.value.push({
        forma_pagamento: 'DINHEIRO',
        valor_pago: valorFaltante.value,
    });
}

function removerFormaPagamento(index: number): void {
    if (pagamentos.value.length > 1) {
        pagamentos.value.splice(index, 1);
    }
}

function preencherRestanteNoPagamento(index: number): void {
    const somaOutros = pagamentos.value.reduce(
        (acc, p, i) => (i === index ? acc : Number((acc + (Number(p.valor_pago) || 0)).toFixed(2))),
        0,
    );
    pagamentos.value[index].valor_pago = Math.max(0, Number((valorTotalVenda.value - somaOutros).toFixed(2)));
}

function concluirVenda(): void {
    if (processandoVenda.value || valorFaltante.value > 0 || erroTroco.value !== null) {
        return;
    }
    erroVenda.value = null;
    processandoVenda.value = true;

    router.post(
        '/pdv/vendas',
        {
            sessao_caixa_id: props.sessaoAtiva?.id,
            valor_desconto: descontoGeral.value || 0,
            itens: carrinho.value.map((item) => ({
                produto_id: item.produto.id,
                quantidade: item.quantidade,
                valor_desconto_item: item.valor_desconto_item || 0,
            })),
            pagamentos: pagamentos.value.map((p) => ({
                forma_pagamento: p.forma_pagamento,
                valor_pago: Number(p.valor_pago),
            })),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                limparCupom();
            },
            onError: (errors) => {
                const firstMessage = Object.values(errors)[0];
                const msg = typeof firstMessage === 'string' ? firstMessage : 'Não foi possível concluir a venda. Verifique os dados.';
                erroVenda.value = msg;
                toast.error(msg);
            },
            onFinish: () => {
                processandoVenda.value = false;
            },
        },
    );
}

function submeterAberturaCaixa(): void {
    formAbrirCaixa.post('/pdv/caixa/abrir', {
        preserveScroll: true,
        onSuccess: () => focarLeitorCodigoBarras(),
    });
}

function prepararFechamentoCaixa(sessao: {
    id: number;
    numero_guiche?: number;
    operador_nome?: string;
    resumo?: ResumoSessao | null;
}): void {
    sessaoParaFechar.value = sessao;
    formFecharCaixa.reset();
    formFecharCaixa.clearErrors();
    if (sessao.resumo) {
        formFecharCaixa.saldo_final = sessao.resumo.saldo_esperado.toFixed(2);
    }
    modalFecharCaixaAberto.value = true;
}

function submeterFechamentoCaixa(): void {
    if (!sessaoParaFechar.value) {
        return;
    }
    formFecharCaixa.post(`/pdv/caixa/${sessaoParaFechar.value.id}/fechar`, {
        preserveScroll: true,
        onSuccess: () => {
            modalFecharCaixaAberto.value = false;
            sessaoParaFechar.value = null;
        },
    });
}

function salvarNovoGuiche(): void {
    formNovoGuiche.post('/pdv/caixas', {
        preserveScroll: true,
        onSuccess: () => {
            formNovoGuiche.reset();
            modalNovoGuicheAberto.value = false;
        },
    });
}

function abrirCancelamentoVenda(venda: VendaRecente): void {
    vendaParaCancelar.value = venda;
    modalCancelarVendaAberto.value = true;
}

function confirmarCancelamentoVenda(): void {
    if (!vendaParaCancelar.value) {
        return;
    }
    router.post(
        `/pdv/vendas/${vendaParaCancelar.value.id}/cancelar`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                modalCancelarVendaAberto.value = false;
                vendaParaCancelar.value = null;
            },
            onError: (errors) => {
                const msg = Object.values(errors)[0];
                toast.error(typeof msg === 'string' ? msg : 'Erro ao cancelar a venda.');
            },
        },
    );
}

function imprimirCupom(): void {
    window.print();
}

function listenerAtalhosTeclado(e: KeyboardEvent): void {
    if (e.key === 'Escape') {
        if (modalPagamentoAberto.value) {
            modalPagamentoAberto.value = false;
            focarLeitorCodigoBarras();
        }
        return;
    }

    if (algumModalAberto.value) {
        return;
    }

    if (e.key === 'F2') {
        e.preventDefault();
        focarLeitorCodigoBarras();
    } else if (e.key === 'F4') {
        e.preventDefault();
        abrirModalPagamento();
    } else if (e.key === 'F8') {
        e.preventDefault();
        limparCupom();
    }
}

onMounted(() => {
    window.addEventListener('keydown', listenerAtalhosTeclado);
    if (props.sessaoAtiva) {
        focarLeitorCodigoBarras();
    }
});

onUnmounted(() => {
    window.removeEventListener('keydown', listenerAtalhosTeclado);
});

function moeda(v: number | string): string {
    return Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function labelPagamento(forma: string): string {
    const map: Record<string, string> = {
        PIX: 'PIX',
        CARTAO_CREDITO: 'Cartão de Crédito',
        CARTAO_DEBITO: 'Cartão de Débito',
        DINHEIRO: 'Dinheiro (Espécie)',
        VALE_ALIMENTACAO: 'Vale Alimentação',
    };
    return map[forma] ?? forma;
}
</script>

<template>
    <Head title="Frente de Caixa (PDV)" />

    <div class="flex flex-1 flex-col gap-5 p-4 md:p-6">
        <!-- Barra Superior Hero Colorida de Status do Caixa e Atalhos -->
        <section
            class="relative overflow-hidden rounded-2xl p-5 text-white shadow-lg md:px-6 md:py-5"
            :class="
                sessaoAtiva
                    ? 'bg-gradient-to-br from-emerald-950 via-teal-900 to-indigo-950 shadow-emerald-950/15'
                    : 'bg-gradient-to-br from-amber-950 via-orange-900 to-slate-900 shadow-amber-950/15'
            "
        >
            <div
                class="pointer-events-none absolute -top-20 -right-16 size-64 rounded-full blur-3xl"
                :class="sessaoAtiva ? 'bg-emerald-400/20' : 'bg-amber-400/20'"
            />
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div
                        class="flex size-12 items-center justify-center rounded-xl border border-white/20 bg-white/15 backdrop-blur-sm"
                    >
                        <Unlock v-if="sessaoAtiva" class="size-6 text-emerald-200" />
                        <Lock v-else class="size-6 text-amber-200" />
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-lg font-extrabold tracking-tight">
                                {{ sessaoAtiva ? `CAIXA ABERTO — GUICHÊ #${sessaoAtiva.caixa?.numero_guiche}` : 'CAIXA FECHADO' }}
                            </span>
                            <span
                                class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase"
                                :class="
                                    sessaoAtiva
                                        ? 'border border-emerald-300/40 bg-emerald-400/25 text-emerald-100'
                                        : 'border border-amber-300/40 bg-amber-400/25 text-amber-100'
                                "
                            >
                                {{ sessaoAtiva ? 'Operacional' : 'Aguardando Abertura' }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-white/80">
                            <template v-if="sessaoAtiva">
                                Operador: <strong class="text-white">{{ sessaoAtiva.operador?.name }}</strong> • Troco Inicial:
                                <strong class="text-white">{{ moeda(sessaoAtiva.saldo_inicial) }}</strong>
                                <template v-if="resumoSessao">
                                    • Vendas na sessão: <strong class="text-emerald-300">{{ moeda(resumoSessao.total_vendas_concluidas) }}</strong>
                                    ({{ resumoSessao.qtd_vendas_concluidas }})
                                </template>
                            </template>
                            <template v-else>
                                Vincule-se a um guichê e informe o fundo de troco inicial para iniciar as vendas.
                            </template>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="hidden items-center gap-2 text-xs text-white/75 xl:flex">
                        <span class="rounded-md border border-white/25 bg-white/10 px-1.5 py-0.5 font-mono font-bold text-white">F2</span> Leitor EAN-13
                        <span class="rounded-md border border-white/25 bg-white/10 px-1.5 py-0.5 font-mono font-bold text-white">F4</span> Pagamento
                        <span class="rounded-md border border-white/25 bg-white/10 px-1.5 py-0.5 font-mono font-bold text-white">F8</span> Limpar
                    </div>

                    <button
                        v-if="podeGerenciarCaixas"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                        @click="modalNovoGuicheAberto = true"
                    >
                        <Plus class="size-3.5" />
                        Novo Guichê
                    </button>

                    <button
                        v-if="sessaoAtiva"
                        type="button"
                        class="rounded-xl border border-rose-300/40 bg-rose-500/25 px-3.5 py-2 text-xs font-bold text-rose-100 backdrop-blur-sm transition hover:bg-rose-500/40"
                        @click="
                            prepararFechamentoCaixa({
                                id: sessaoAtiva.id,
                                numero_guiche: sessaoAtiva.caixa?.numero_guiche,
                                operador_nome: sessaoAtiva.operador?.name,
                                resumo: resumoSessao,
                            })
                        "
                    >
                        Fechar Meu Caixa
                    </button>
                </div>
            </div>
        </section>

        <!-- Painel de Abertura de Caixa -->
        <div v-if="!sessaoAtiva" class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-xl border bg-card p-6 shadow-xs">
                <h2 class="text-lg font-bold">Abertura de Sessão de Caixa</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Nenhuma venda pode ser registrada sem uma sessão de caixa com status <code class="font-mono">ABERTA</code> vinculada ao seu usuário.
                </p>

                <form class="mt-5 space-y-4" @submit.prevent="submeterAberturaCaixa">
                    <div>
                        <label class="mb-1 block text-xs font-medium">Selecione o Terminal Físico (Guichê)</label>
                        <select v-model="formAbrirCaixa.caixa_id" required class="w-full rounded-lg border bg-background px-3 py-2.5 text-sm">
                            <option value="" disabled>Escolha um guichê disponível...</option>
                            <option
                                v-for="cx in caixas"
                                :key="cx.id"
                                :value="cx.id"
                                :disabled="Boolean(cx.sessao_aberta)"
                            >
                                Guichê #{{ cx.numero_guiche }}
                                {{ cx.sessao_aberta ? `(Em uso por ${cx.sessao_aberta.operador?.name})` : '— Disponível' }}
                            </option>
                        </select>
                        <p v-if="formAbrirCaixa.errors.caixa_id" class="mt-1 text-xs text-rose-500">{{ formAbrirCaixa.errors.caixa_id }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium">Saldo Inicial de Troco (R$)</label>
                        <input
                            v-model="formAbrirCaixa.saldo_inicial"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="w-full rounded-lg border bg-background px-3 py-2.5 font-mono text-base"
                        />
                        <p v-if="formAbrirCaixa.errors.saldo_inicial" class="mt-1 text-xs text-rose-500">{{ formAbrirCaixa.errors.saldo_inicial }}</p>
                    </div>

                    <button
                        type="submit"
                        :disabled="formAbrirCaixa.processing"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-500"
                    >
                        <Unlock class="size-4" />
                        Abrir Caixa e Iniciar Operação
                    </button>
                </form>
            </div>

            <!-- Status de todos os Guichês -->
            <div class="rounded-xl border bg-card p-6 shadow-xs">
                <h2 class="text-lg font-bold">Status dos Terminais de Caixa</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Visão dos guichês físicos do supermercado.
                </p>
                <div class="mt-4 divide-y rounded-lg border">
                    <div
                        v-for="cx in caixas"
                        :key="cx.id"
                        class="flex items-center justify-between px-4 py-3 text-sm"
                    >
                        <div>
                            <div class="font-semibold">Guichê #{{ cx.numero_guiche }}</div>
                            <div v-if="cx.sessao_aberta" class="text-xs text-muted-foreground">
                                Operador: {{ cx.sessao_aberta.operador?.name }} • Troco: {{ moeda(cx.sessao_aberta.saldo_inicial) }}
                            </div>
                            <div v-else class="text-xs text-emerald-600 dark:text-emerald-400">Livre para abertura</div>
                        </div>

                        <div class="flex items-center gap-2">
                            <span
                                class="rounded px-2 py-0.5 text-xs font-semibold"
                                :class="cx.sessao_aberta ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300' : 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'"
                            >
                                {{ cx.sessao_aberta ? 'OCUPADO' : 'LIVRE' }}
                            </span>
                            <button
                                v-if="cx.sessao_aberta && can.cancel_venda"
                                type="button"
                                class="rounded border border-rose-500/40 px-2 py-1 text-xs font-medium text-rose-600 hover:bg-rose-500/10"
                                @click="
                                    prepararFechamentoCaixa({
                                        id: cx.sessao_aberta.id,
                                        numero_guiche: cx.numero_guiche,
                                        operador_nome: cx.sessao_aberta.operador?.name,
                                        resumo: cx.sessao_aberta.resumo,
                                    })
                                "
                            >
                                Forçar Fechamento
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FRENTE DE CAIXA ATIVA -->
        <div v-else class="grid gap-6 lg:grid-cols-12">
            <div class="flex flex-col gap-4 lg:col-span-7">
                <div class="rounded-2xl border bg-card p-5 shadow-sm">
                    <label class="mb-2 flex items-center justify-between text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                        <span>Leitura de Código de Barras (EAN-13) ou Busca Rápida [F2]</span>
                        <span>Pressione ENTER para bipar</span>
                    </label>

                    <div class="grid gap-3 sm:grid-cols-12">
                        <div class="sm:col-span-3">
                            <label class="mb-1 block text-[11px] font-medium text-muted-foreground">Qtd / Peso (KG/L)</label>
                            <input
                                v-model.number="quantidadeInput"
                                type="number"
                                step="0.001"
                                min="0.001"
                                class="w-full rounded-lg border bg-background px-3 py-2.5 font-mono text-base font-bold"
                            />
                        </div>

                        <div class="relative sm:col-span-9">
                            <label class="mb-1 block text-[11px] font-medium text-muted-foreground">Código de Barras EAN-13 ou Nome do Produto</label>
                            <div class="relative">
                                <Barcode class="pointer-events-none absolute top-3 left-3 size-5 text-muted-foreground" />
                                <input
                                    ref="inputCodigoBarrasRef"
                                    v-model="termoBusca"
                                    type="text"
                                    placeholder="Bipe o código EAN-13 (ex: 7891000100103) ou digite o nome..."
                                    class="w-full rounded-lg border-2 border-primary/60 bg-background py-2.5 pr-4 pl-10 font-mono text-base focus:border-primary focus:outline-none"
                                    @keydown.enter.prevent="processarEnterCodigoBarras"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="mb-2 text-xs font-medium text-muted-foreground">
                            Clique em um item ou pressione <kbd class="rounded border px-1 font-mono">Enter</kbd> para incluir no cupom:
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <button
                                v-for="prod in sugestoesProdutos"
                                :key="prod.id"
                                type="button"
                                class="flex items-center justify-between rounded-lg border bg-background p-3 text-left transition hover:border-emerald-500 hover:bg-emerald-500/5"
                                @click="adicionarProdutoAoCarrinho(prod)"
                            >
                                <div class="min-w-0 pr-2">
                                    <div class="truncate text-sm font-semibold">{{ prod.nome }}</div>
                                    <div class="flex items-center gap-2 font-mono text-xs text-muted-foreground">
                                        <span>{{ prod.codigo_barras }}</span>
                                        <span>•</span>
                                        <span :class="prod.estoque_atual <= 0 ? 'font-bold text-rose-500' : ''">
                                            Est: {{ prod.estoque_atual }} {{ prod.unidade_medida }}
                                        </span>
                                    </div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <span
                                        v-if="prod.em_promocao"
                                        class="inline-flex items-center gap-0.5 rounded bg-emerald-500/15 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-300"
                                    >
                                        <Tag class="size-2.5" /> OFERTA
                                    </span>
                                    <div class="text-sm font-bold text-emerald-600 tabular-nums dark:text-emerald-400">
                                        {{ moeda(prod.preco_vigente) }}
                                    </div>
                                    <div v-if="prod.em_promocao" class="text-[11px] text-muted-foreground line-through tabular-nums">
                                        {{ moeda(prod.preco_tabela) }}
                                    </div>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Cupons Recentes -->
                <div class="overflow-hidden rounded-2xl border bg-card shadow-sm">
                    <div class="flex items-center justify-between border-b bg-gradient-to-r from-violet-500/10 to-transparent px-5 py-3.5">
                        <div class="flex items-center gap-2">
                            <Receipt class="size-4 text-muted-foreground" />
                            <h3 class="text-sm font-semibold">Cupons Emitidos Recentemente</h3>
                        </div>
                        <span class="text-xs text-muted-foreground">
                            {{ can.cancel_venda ? 'Cancelamento liberado (Gerente/Admin)' : 'Cancelamento requer Gerente' }}
                        </span>
                    </div>

                    <div class="max-h-[300px] divide-y overflow-y-auto">
                        <div v-if="vendasRecentes.length === 0" class="p-6 text-center text-sm text-muted-foreground">
                            Nenhuma venda registrada nesta sessão ainda.
                        </div>
                        <div
                            v-for="venda in vendasRecentes"
                            :key="venda.id"
                            class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm"
                        >
                            <div>
                                <div class="flex items-center gap-2 font-mono font-semibold">
                                    <span>{{ venda.numero_cupom }}</span>
                                    <span
                                        class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase"
                                        :class="
                                            venda.status === 'CONCLUIDA'
                                                ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                                : 'bg-rose-500/15 text-rose-700 dark:text-rose-300'
                                        "
                                    >
                                        {{ venda.status }}
                                    </span>
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ venda.itens?.length ?? 0 }} item(ns) •
                                    Pagto: {{ venda.pagamentos?.map((p) => p.forma_pagamento).join(' + ') }}
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <span class="font-mono font-bold tabular-nums">{{ moeda(venda.valor_total) }}</span>

                                <button
                                    v-if="can.cancel_venda && venda.status === 'CONCLUIDA'"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-md border border-rose-500/40 bg-rose-500/10 px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-500/20 dark:text-rose-300"
                                    @click="abrirCancelamentoVenda(venda)"
                                >
                                    <XCircle class="size-3.5" />
                                    Cancelar Venda
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Coluna Direita: Cupom Atual -->
            <div class="flex flex-col justify-between rounded-2xl border bg-card p-5 shadow-sm lg:col-span-5">
                <div>
                    <div class="flex items-center justify-between border-b pb-3">
                        <div class="flex items-center gap-2">
                            <ShoppingCart class="size-5 text-emerald-600" />
                            <h2 class="text-lg font-bold">Cupom de Venda Atual</h2>
                        </div>
                        <button
                            v-if="carrinho.length > 0"
                            type="button"
                            class="text-xs text-rose-600 hover:underline"
                            @click="limparCupom"
                        >
                            Limpar [F8]
                        </button>
                    </div>

                    <div class="my-4 max-h-[380px] divide-y overflow-y-auto">
                        <div v-if="carrinho.length === 0" class="py-12 text-center text-sm text-muted-foreground">
                            Bipe um código de barras EAN-13 ou selecione um produto ao lado para iniciar a venda.
                        </div>

                        <div
                            v-for="(item, idx) in carrinho"
                            :key="item.produto.id"
                            class="py-3 text-sm"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0 flex-1">
                                    <div class="truncate font-semibold">
                                        {{ idx + 1 }}. {{ item.produto.nome }}
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 font-mono text-xs text-muted-foreground">
                                        <input
                                            v-model.number="item.quantidade"
                                            type="number"
                                            :step="item.produto.unidade_medida === 'UN' ? '1' : '0.001'"
                                            :min="item.produto.unidade_medida === 'UN' ? '1' : '0.001'"
                                            :max="item.produto.estoque_atual"
                                            class="w-20 rounded border bg-background px-1.5 py-0.5 text-center font-mono text-xs"
                                        />
                                        <span>{{ item.produto.unidade_medida }} × {{ moeda(item.preco_unitario_praticado) }}</span>
                                        <span
                                            v-if="item.produto.em_promocao"
                                            class="rounded bg-emerald-500/15 px-1 text-[10px] font-bold text-emerald-700 dark:text-emerald-300"
                                        >
                                            PROMO
                                        </span>
                                    </div>

                                    <div v-if="can.apply_custom_discount" class="mt-1.5 flex items-center gap-1.5 text-xs text-muted-foreground">
                                        <span>Desc. item (R$):</span>
                                        <input
                                            v-model.number="item.valor_desconto_item"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            class="w-20 rounded border bg-background px-1.5 py-0.5 text-right font-mono text-xs"
                                        />
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold tabular-nums">
                                        {{ moeda(Math.max(0, item.quantidade * item.preco_unitario_praticado - (Number(item.valor_desconto_item) || 0))) }}
                                    </span>
                                    <button
                                        type="button"
                                        class="rounded p-1 text-rose-500 hover:bg-rose-500/10"
                                        @click="removerItemCarrinho(idx)"
                                    >
                                        <Trash2 class="size-4" />
                                    </button>
                                </div>
                            </div>

                            <p v-if="validarItemCarrinho(item)" class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">
                                {{ validarItemCarrinho(item) }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-3 border-t pt-4">
                    <div class="flex items-center justify-between text-sm text-muted-foreground">
                        <span>Subtotal dos Itens ({{ carrinho.length }})</span>
                        <span class="font-mono font-medium tabular-nums">{{ moeda(subtotalCarrinho) }}</span>
                    </div>

                    <div v-if="can.apply_custom_discount" class="flex items-center justify-between gap-4 text-sm">
                        <span class="text-muted-foreground">Desconto Geral (R$)</span>
                        <input
                            v-model.number="descontoGeral"
                            type="number"
                            step="0.01"
                            min="0"
                            :max="subtotalCarrinho"
                            class="w-28 rounded-lg border bg-background px-2.5 py-1 text-right font-mono text-sm"
                        />
                    </div>

                    <div class="flex items-center justify-between rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-700 p-4 text-white shadow-md shadow-emerald-600/20">
                        <span class="text-sm font-bold tracking-wider text-emerald-100 uppercase">Total a Pagar</span>
                        <span class="font-mono text-3xl font-extrabold tabular-nums">
                            {{ moeda(valorTotalVenda) }}
                        </span>
                    </div>

                    <button
                        type="button"
                        :disabled="carrinho.length === 0 || temErroItemCarrinho"
                        class="flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 py-3.5 text-base font-bold text-white shadow-md shadow-indigo-600/20 transition hover:from-indigo-500 hover:to-violet-500 disabled:opacity-40"
                        @click="abrirModalPagamento"
                    >
                        <CreditCard class="size-5" />
                        Receber Pagamento [F4]
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal de Múltiplos Pagamentos -->
        <Dialog :open="modalPagamentoAberto" @update:open="modalPagamentoAberto = $event">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Fechamento e Pagamento do Cupom</DialogTitle>
                    <DialogDescription>
                        Combine múltiplos meios de pagamento na mesma compra (ex.: PIX + Cartão ou Dinheiro com troco).
                    </DialogDescription>
                </DialogHeader>

                <div
                    v-if="erroVenda"
                    class="flex items-start gap-2 rounded-lg border border-rose-500/40 bg-rose-500/10 px-3.5 py-2.5 text-xs font-medium text-rose-700 dark:text-rose-300"
                >
                    <AlertCircle class="mt-0.5 size-4 shrink-0" />
                    <span>{{ erroVenda }}</span>
                </div>

                <div class="grid grid-cols-3 gap-3 rounded-xl bg-muted/50 p-4 text-center">
                    <div>
                        <div class="text-xs text-muted-foreground">Total da Venda</div>
                        <div class="font-mono text-lg font-bold tabular-nums">{{ moeda(valorTotalVenda) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">Restante a Pagar</div>
                        <div class="font-mono text-lg font-bold tabular-nums" :class="valorFaltante > 0 ? 'text-amber-600' : 'text-emerald-600'">
                            {{ moeda(valorFaltante) }}
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">Troco</div>
                        <div class="font-mono text-lg font-bold tabular-nums" :class="erroTroco ? 'text-rose-600' : 'text-blue-600'">
                            {{ moeda(trocoCalculado) }}
                        </div>
                    </div>
                </div>

                <div
                    v-if="erroTroco"
                    class="flex items-start gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 px-3.5 py-2.5 text-xs font-medium text-amber-800 dark:text-amber-300"
                >
                    <AlertCircle class="mt-0.5 size-4 shrink-0" />
                    <span>{{ erroTroco }}</span>
                </div>

                <div class="max-h-[260px] space-y-2.5 overflow-y-auto pr-1">
                    <div
                        v-for="(pag, idx) in pagamentos"
                        :key="idx"
                        class="flex items-center gap-2 rounded-lg border bg-background p-2.5"
                    >
                        <select v-model="pag.forma_pagamento" class="flex-1 rounded-md border bg-background px-3 py-2 text-sm font-medium">
                            <option v-for="fp in formasPagamento" :key="fp" :value="fp">
                                {{ labelPagamento(fp) }}
                            </option>
                        </select>

                        <input
                            v-model.number="pag.valor_pago"
                            type="number"
                            step="0.01"
                            min="0.01"
                            class="w-32 rounded-md border bg-background px-3 py-2 text-right font-mono text-sm font-bold"
                            @keydown.enter.prevent="concluirVenda"
                        />

                        <button
                            type="button"
                            class="rounded border px-2 py-2 text-xs font-medium hover:bg-accent"
                            title="Preencher valor restante"
                            @click="preencherRestanteNoPagamento(idx)"
                        >
                            Restante
                        </button>

                        <button
                            v-if="pagamentos.length > 1"
                            type="button"
                            class="rounded p-2 text-rose-500 hover:bg-rose-500/10"
                            @click="removerFormaPagamento(idx)"
                        >
                            <Trash2 class="size-4" />
                        </button>
                    </div>
                </div>

                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline"
                    @click="adicionarFormaPagamento"
                >
                    <Plus class="size-3.5" />
                    Adicionar outra forma de pagamento na mesma compra
                </button>

                <DialogFooter class="gap-2 border-t pt-4">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">Voltar</Button>
                    </DialogClose>
                    <Button
                        type="button"
                        :disabled="valorFaltante > 0 || erroTroco !== null || processandoVenda"
                        class="bg-emerald-600 text-white hover:bg-emerald-500"
                        @click="concluirVenda"
                    >
                        <CheckCircle2 class="size-4" />
                        {{ processandoVenda ? 'Processando...' : 'Confirmar Venda' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Modal de Fechamento de Caixa com Conferência -->
        <Dialog :open="modalFecharCaixaAberto" @update:open="modalFecharCaixaAberto = $event">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        Encerrar Sessão — Guichê #{{ sessaoParaFechar?.numero_guiche }}
                    </DialogTitle>
                    <DialogDescription>
                        Confira o saldo esperado em dinheiro e informe o valor apurado fisicamente na gaveta.
                    </DialogDescription>
                </DialogHeader>

                <div v-if="sessaoParaFechar?.resumo" class="space-y-3 rounded-xl border bg-muted/40 p-4 text-sm">
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Troco inicial (abertura)</span>
                        <span class="font-mono font-medium tabular-nums">{{ moeda(sessaoParaFechar.resumo.saldo_inicial) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Recebido em Dinheiro (líquido)</span>
                        <span class="font-mono font-medium tabular-nums">{{ moeda(sessaoParaFechar.resumo.total_dinheiro_liquido) }}</span>
                    </div>
                    <div class="flex justify-between border-t pt-2 font-bold">
                        <span>Saldo esperado na gaveta</span>
                        <span class="font-mono text-emerald-600 tabular-nums">{{ moeda(sessaoParaFechar.resumo.saldo_esperado) }}</span>
                    </div>
                    <div class="border-t pt-2 text-xs text-muted-foreground">
                        Total vendido ({{ sessaoParaFechar.resumo.qtd_vendas_concluidas }} cupons):
                        <strong class="font-mono text-foreground">{{ moeda(sessaoParaFechar.resumo.total_vendas_concluidas) }}</strong>
                    </div>
                </div>

                <form class="space-y-4" @submit.prevent="submeterFechamentoCaixa">
                    <div>
                        <label class="mb-1 block text-xs font-medium">Saldo Final Apurado em Dinheiro (R$)</label>
                        <input
                            v-model="formFecharCaixa.saldo_final"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            class="w-full rounded-lg border bg-background px-3 py-2.5 font-mono text-base"
                        />
                        <p v-if="formFecharCaixa.errors.saldo_final" class="mt-1 text-xs text-rose-500">
                            {{ formFecharCaixa.errors.saldo_final }}
                        </p>
                        <div
                            v-if="diferencaFechamentoLive !== null"
                            class="mt-1.5 text-xs font-semibold tabular-nums"
                            :class="
                                diferencaFechamentoLive === 0
                                    ? 'text-emerald-600'
                                    : diferencaFechamentoLive > 0
                                      ? 'text-blue-600'
                                      : 'text-rose-600'
                            "
                        >
                            {{
                                diferencaFechamentoLive === 0
                                    ? 'Conferência exata (sem quebra/sobra).'
                                    : diferencaFechamentoLive > 0
                                      ? `Sobra de caixa: +${moeda(diferencaFechamentoLive)}`
                                      : `Quebra de caixa: ${moeda(diferencaFechamentoLive)}`
                            }}
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium">Observação de Fechamento (Opcional)</label>
                        <textarea
                            v-model="formFecharCaixa.observacao"
                            rows="2"
                            maxlength="500"
                            placeholder="Justificativa de sobra/quebra, troca de turno..."
                            class="w-full rounded-lg border bg-background px-3 py-2 text-sm"
                        />
                    </div>

                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button type="button" variant="outline">Cancelar</Button>
                        </DialogClose>
                        <Button type="submit" variant="destructive" :disabled="formFecharCaixa.processing">
                            Confirmar Fechamento
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Modal Novo Guichê (Gerente/Admin) -->
        <Dialog :open="modalNovoGuicheAberto" @update:open="modalNovoGuicheAberto = $event">
            <DialogContent class="sm:max-w-sm">
                <DialogHeader>
                    <DialogTitle>Cadastrar Terminal (Guichê)</DialogTitle>
                    <DialogDescription>Adicione um novo caixa físico ao PDV.</DialogDescription>
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="salvarNovoGuiche">
                    <div>
                        <label class="mb-1 block text-xs font-medium">Número do Guichê</label>
                        <input
                            v-model="formNovoGuiche.numero_guiche"
                            type="number"
                            min="1"
                            required
                            placeholder="Ex: 5"
                            class="w-full rounded-lg border bg-background px-3 py-2 font-mono text-sm"
                        />
                        <p v-if="formNovoGuiche.errors.numero_guiche" class="mt-1 text-xs text-rose-500">
                            {{ formNovoGuiche.errors.numero_guiche }}
                        </p>
                    </div>
                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button type="button" variant="outline">Cancelar</Button>
                        </DialogClose>
                        <Button type="submit" class="bg-emerald-600 text-white hover:bg-emerald-500" :disabled="formNovoGuiche.processing">
                            Cadastrar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Modal de Confirmação de Cancelamento de Venda -->
        <Dialog :open="modalCancelarVendaAberto" @update:open="modalCancelarVendaAberto = $event">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Cancelar venda</DialogTitle>
                    <DialogDescription>
                        Confirma o cancelamento do cupom <strong class="font-mono text-foreground">{{ vendaParaCancelar?.numero_cupom }}</strong>
                        ({{ vendaParaCancelar ? moeda(vendaParaCancelar.valor_total) : '' }})? Todos os itens serão estornados imediatamente ao estoque.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="outline">Voltar</Button>
                    </DialogClose>
                    <Button variant="destructive" @click="confirmarCancelamentoVenda">
                        Confirmar Cancelamento e Estorno
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Modal Cupom Não-Fiscal Imprimível -->
        <Dialog :open="modalCupomAberto" @update:open="modalCupomAberto = $event">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-sm">
                <div v-if="cupomRecente" id="cupom-impressao" class="space-y-3 font-mono text-xs">
                    <div class="border-b border-dashed pb-2 text-center">
                        <div class="text-sm font-bold uppercase">{{ nomeLoja }}</div>
                        <div>CUPOM NÃO FISCAL</div>
                        <div class="mt-1 font-bold">{{ cupomRecente.numero_cupom }}</div>
                        <div class="text-[11px] text-muted-foreground">
                            {{ cupomRecente.data_hora }} • Guichê #{{ cupomRecente.guiche }}
                        </div>
                        <div class="text-[11px] text-muted-foreground">
                            Operador: {{ cupomRecente.operador }}
                        </div>
                    </div>

                    <div class="space-y-1.5 border-b border-dashed pb-2">
                        <div v-for="(item, i) in cupomRecente.itens" :key="i" class="flex justify-between gap-2">
                            <div class="min-w-0">
                                <div class="truncate font-semibold">{{ item.nome }}</div>
                                <div class="text-[11px] text-muted-foreground">
                                    {{ item.quantidade }} {{ item.unidade_medida }} × {{ moeda(item.preco_unitario_praticado) }}
                                    <span v-if="item.valor_desconto_item > 0"> (Desc {{ moeda(item.valor_desconto_item) }})</span>
                                </div>
                            </div>
                            <span class="shrink-0 font-bold tabular-nums">{{ moeda(item.subtotal_item) }}</span>
                        </div>
                    </div>

                    <div class="space-y-1 border-b border-dashed pb-2">
                        <div class="flex justify-between">
                            <span>SUBTOTAL</span>
                            <span>{{ moeda(cupomRecente.subtotal) }}</span>
                        </div>
                        <div v-if="cupomRecente.valor_desconto > 0" class="flex justify-between">
                            <span>DESCONTO</span>
                            <span>-{{ moeda(cupomRecente.valor_desconto) }}</span>
                        </div>
                        <div class="flex justify-between text-sm font-bold">
                            <span>TOTAL</span>
                            <span>{{ moeda(cupomRecente.valor_total) }}</span>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <div v-for="(pag, i) in cupomRecente.pagamentos" :key="i" class="flex justify-between">
                            <span>{{ labelPagamento(pag.forma_pagamento) }}</span>
                            <span>
                                {{ moeda(pag.valor_pago) }}
                                <span v-if="pag.troco > 0"> (Troco {{ moeda(pag.troco) }})</span>
                            </span>
                        </div>
                    </div>
                </div>

                <DialogFooter class="gap-2 pt-2 print:hidden">
                    <Button variant="outline" @click="imprimirCupom">
                        <Printer class="size-4" />
                        Imprimir
                    </Button>
                    <DialogClose as-child>
                        <Button class="bg-emerald-600 text-white hover:bg-emerald-500" @click="focarLeitorCodigoBarras">
                            Nova Venda
                        </Button>
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
