<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    links: PaginationLink[];
    meta?: {
        from: number | null;
        to: number | null;
        total: number;
    };
}>();

const previousUrl = computed(() => props.links[0]?.url ?? null);
const nextUrl = computed(
    () => props.links[props.links.length - 1]?.url ?? null,
);

function formatLabel(label: string): string {
    return label
        .replace('&laquo;', '‹')
        .replace('&raquo;', '›')
        .replace('Previous', 'Anterior')
        .replace('Next', 'Próximo');
}
</script>

<template>
    <div
        v-if="links.length > 3 || meta"
        class="flex flex-col items-center justify-between gap-4 rounded-xl border bg-card px-4 py-3 shadow-xs sm:px-6 md:flex-row"
    >
        <div class="flex w-full flex-1 justify-between sm:hidden">
            <Button v-if="previousUrl" variant="outline" size="sm" as-child>
                <Link :href="previousUrl">Anterior</Link>
            </Button>
            <Button v-else variant="outline" size="sm" disabled>Anterior</Button>

            <Button v-if="nextUrl" variant="outline" size="sm" as-child class="ml-3">
                <Link :href="nextUrl">Próximo</Link>
            </Button>
            <Button v-else variant="outline" size="sm" disabled class="ml-3">Próximo</Button>
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
            <p v-if="meta" class="text-sm text-muted-foreground">
                Mostrando de
                <span class="font-medium text-foreground tabular-nums">{{ meta.from ?? 0 }}</span>
                até
                <span class="font-medium text-foreground tabular-nums">{{ meta.to ?? 0 }}</span>
                de
                <span class="font-medium text-foreground tabular-nums">{{ meta.total }}</span>
                resultados
            </p>
            <p v-else class="text-sm text-muted-foreground">Navegação de páginas</p>

            <div v-if="links.length > 3" class="flex items-center gap-1">
                <template v-for="(link, key) in links" :key="key">
                    <Button
                        v-if="link.url"
                        :variant="link.active ? 'default' : 'outline'"
                        size="icon"
                        as-child
                        :class="[
                            link.active ? 'pointer-events-none' : '',
                            'h-8 w-auto min-w-8 px-2.5 text-xs tabular-nums',
                        ]"
                    >
                        <Link :href="link.url">{{ formatLabel(link.label) }}</Link>
                    </Button>
                    <Button
                        v-else
                        variant="outline"
                        size="icon"
                        disabled
                        class="h-8 w-auto min-w-8 cursor-not-allowed px-2.5 text-xs opacity-50"
                    >
                        {{ formatLabel(link.label) }}
                    </Button>
                </template>
            </div>
        </div>
    </div>
</template>
