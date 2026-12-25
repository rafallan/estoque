<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    Boxes,
    KeyRound,
    LayoutGrid,
    PackageSearch,
    ScrollText,
    ShieldCheck,
    ShoppingCart,
    UserCog,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavItem } from '@/types';

const page = usePage();
const can = computed(() => page.props.auth?.can ?? {});
const roles = computed(() => page.props.auth?.roles ?? []);
const isAdmin = computed(() => Boolean(page.props.auth?.is_admin));

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Dashboard',
            href: '/dashboard',
            icon: LayoutGrid,
        },
    ];

    if (can.value.operate_pdv) {
        items.push({
            title: 'Frente de Caixa (PDV)',
            href: '/pdv',
            icon: ShoppingCart,
        });
    }

    if (can.value.view_produtos) {
        items.push({
            title: 'Catálogo & Promoções',
            href: '/catalogo',
            icon: PackageSearch,
        });
    }

    if (can.value.view_estoque) {
        items.push({
            title: 'Controle de Estoque',
            href: '/estoque',
            icon: Boxes,
        });
    }

    if (can.value.view_relatorio_vendas || can.value.view_relatorio_estoque) {
        items.push({
            title: 'Relatórios',
            href: '/relatorios',
            icon: BarChart3,
        });
    }

    return items;
});

const accessNavItems: NavItem[] = [
    {
        title: 'Usuários',
        href: '/acesso/usuarios',
        icon: UserCog,
    },
    {
        title: 'Papéis',
        href: '/acesso/papeis',
        icon: ShieldCheck,
    },
    {
        title: 'Permissões',
        href: '/acesso/permissoes',
        icon: KeyRound,
    },
    {
        title: 'Auditoria',
        href: '/acesso/auditoria',
        icon: ScrollText,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/dashboard">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <div v-if="roles.length > 0" class="px-2 pt-1 group-data-[collapsible=icon]:hidden">
                <div class="flex items-center gap-1.5 rounded-md border border-sidebar-border bg-sidebar-accent/50 px-2.5 py-1 text-xs font-medium text-sidebar-foreground">
                    <ShieldCheck class="size-3.5 text-emerald-600 dark:text-emerald-400" />
                    <span>Perfil: {{ roles.join(', ') }}</span>
                </div>
            </div>
        </SidebarHeader>

        <SidebarContent class="gap-4">
            <NavMain :items="mainNavItems" title="Menu Principal" />
            <NavMain
                v-if="isAdmin"
                :items="accessNavItems"
                title="Gestão de Acesso"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
