<script setup lang="ts">
import fastProcessIcon from '@/assets/icons/fast-process.svg';
import securePaymentIcon from '@/assets/icons/secure-payment.svg';
import support247Icon from '@/assets/icons/support-247.svg';
import { useLocale } from '@/composables/useLocale';
import { PPOBBrandDataItem } from '@/types/cms/ppob';
import { ShoppingBag } from 'lucide-vue-next';
import { nextTick, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    brand: PPOBBrandDataItem;
}>();

const { t } = useLocale();

const thumbnailImgRef = ref<HTMLImageElement | null>(null);
const thumbnailAspectRatio = ref<string | undefined>(undefined);

const syncThumbnailRatio = (img: HTMLImageElement | null) => {
    if (!img || img.naturalWidth <= 0 || img.naturalHeight <= 0) {
        return;
    }

    const ratio = Math.min(
        Math.max(img.naturalWidth / img.naturalHeight, 0.5),
        1.5,
    );
    thumbnailAspectRatio.value = `${ratio}`;
};

const handleThumbnailImageLoad = (event: Event) => {
    syncThumbnailRatio(event.target as HTMLImageElement | null);
};

onMounted(() => {
    if (thumbnailImgRef.value?.complete) {
        syncThumbnailRatio(thumbnailImgRef.value);
    }
});

watch(
    () => props.brand.image,
    () => {
        thumbnailAspectRatio.value = undefined;
        nextTick(() => {
            if (thumbnailImgRef.value?.complete) {
                syncThumbnailRatio(thumbnailImgRef.value);
            }
        });
    },
);
</script>

<template>
    <div>
        <!-- Full-Width Top Banner -->
        <div
            class="relative h-40 overflow-hidden bg-muted min-[380px]:h-48 sm:h-60 lg:h-72 xl:h-80"
        >
            <img
                v-if="brand.banner"
                :src="brand.banner"
                :alt="brand.name"
                class="h-full w-full object-cover object-center"
                loading="eager"
                fetchpriority="high"
                decoding="sync"
            />
            <div
                v-else
                aria-hidden="true"
                class="absolute inset-0 bg-secondary"
            >
                <div
                    class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,hsl(24.58_94.98%_53.14%/0.22),transparent_70%)]"
                />
            </div>
        </div>

        <!-- Overlapping Product Thumbnail + Title & Trust Bar -->
        <section
            aria-labelledby="main-title"
            class="relative flex min-h-32 w-full items-center border-b border-border/50 bg-secondary/80 lg:min-h-[160px]"
        >
            <div class="mx-auto w-full max-w-7xl px-3 sm:px-4 lg:px-6">
                <div class="flex items-center gap-3.5 sm:gap-5 md:gap-7">
                    <!-- Floating Tilted Thumbnail Overlapping Banner -->
                    <div class="flex shrink-0 items-start">
                        <div
                            class="relative -top-10 min-[380px]:-top-14 md:-top-24"
                        >
                            <div
                                class="relative z-20 -mb-8 aspect-[2/3] h-28 -rotate-3 overflow-hidden rounded-2xl border-2 border-border/70 bg-card shadow-2xl ring-2 ring-background transition-transform duration-300 hover:rotate-0 min-[380px]:-mb-12 min-[380px]:h-36 sm:h-44 md:-mb-20 md:h-52 md:-rotate-[4deg] lg:h-60"
                                :style="
                                    brand.image && thumbnailAspectRatio
                                        ? { aspectRatio: thumbnailAspectRatio }
                                        : undefined
                                "
                            >
                                <img
                                    v-if="brand.image"
                                    ref="thumbnailImgRef"
                                    :src="brand.image"
                                    :alt="brand.name"
                                    class="h-full w-full object-cover"
                                    loading="eager"
                                    :fetchpriority="
                                        !brand.banner ? 'high' : undefined
                                    "
                                    :decoding="!brand.banner ? 'sync' : 'async'"
                                    @load="handleThumbnailImageLoad"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center text-muted-foreground"
                                >
                                    <ShoppingBag class="size-10 opacity-30" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Brand Title, Subtitle & Desktop Trust Row -->
                    <div class="min-w-0 flex-1 py-4 sm:py-5">
                        <h1
                            id="main-title"
                            class="truncate text-sm leading-7 font-bold tracking-wider text-foreground uppercase sm:text-lg lg:text-xl"
                        >
                            {{ brand.name }}
                        </h1>
                        <p
                            v-if="brand.category?.name"
                            class="truncate text-xs font-medium text-muted-foreground sm:text-base/6"
                        >
                            {{ brand.category.name }}
                        </p>

                        <!-- Desktop Trust Items -->
                        <div
                            class="mt-3.5 hidden flex-wrap items-center gap-x-5 gap-y-2 text-xs md:flex"
                        >
                            <div class="flex items-center gap-2">
                                <img
                                    :src="fastProcessIcon"
                                    alt=""
                                    aria-hidden="true"
                                    width="24"
                                    height="24"
                                    decoding="async"
                                    class="size-6 shrink-0 object-contain"
                                />
                                <span
                                    class="text-xs leading-7 font-medium text-foreground"
                                >
                                    {{ t('brand.fastProcess') }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <img
                                    :src="support247Icon"
                                    alt=""
                                    aria-hidden="true"
                                    width="24"
                                    height="24"
                                    decoding="async"
                                    class="size-6 shrink-0 object-contain"
                                />
                                <span
                                    class="text-xs leading-7 font-medium text-foreground"
                                >
                                    {{ t('brand.chat247') }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <img
                                    :src="securePaymentIcon"
                                    alt=""
                                    aria-hidden="true"
                                    width="22"
                                    height="22"
                                    decoding="async"
                                    class="size-5.5 shrink-0 object-contain"
                                />
                                <span
                                    class="text-xs leading-7 font-medium text-foreground"
                                >
                                    {{ t('brand.securePayment') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mobile Trust Strip -->
                <div
                    class="flex w-full items-center justify-evenly gap-2 border-t border-border/40 py-2.5 md:hidden"
                >
                    <div class="flex items-center gap-1.5">
                        <img
                            :src="fastProcessIcon"
                            alt=""
                            aria-hidden="true"
                            width="20"
                            height="20"
                            decoding="async"
                            class="size-5 shrink-0 object-contain"
                        />
                        <span
                            class="text-[10px] font-medium text-foreground min-[380px]:text-[11px]"
                        >
                            {{ t('brand.fastProcess') }}
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <img
                            :src="support247Icon"
                            alt=""
                            aria-hidden="true"
                            width="20"
                            height="20"
                            decoding="async"
                            class="size-5 shrink-0 object-contain"
                        />
                        <span
                            class="text-[10px] font-medium text-foreground min-[380px]:text-[11px]"
                        >
                            {{ t('brand.chat247') }}
                        </span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <img
                            :src="securePaymentIcon"
                            alt=""
                            aria-hidden="true"
                            width="18"
                            height="18"
                            decoding="async"
                            class="size-4.5 shrink-0 object-contain"
                        />
                        <span
                            class="text-[10px] font-medium text-foreground min-[380px]:text-[11px]"
                        >
                            {{ t('brand.securePayment') }}
                        </span>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
