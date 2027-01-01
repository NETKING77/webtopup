<script setup lang="ts">
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
</script>

<template>
    <div class="@container">
        <div
            class="grid grid-cols-1 gap-3 @lg:grid-cols-2 @lg:gap-4 @4xl:grid-cols-4"
        >
            <Card v-for="i in 4" :key="i">
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle class="text-sm font-medium">
                        <Skeleton class="h-4 w-24 max-w-full" />
                    </CardTitle>
                    <Skeleton class="h-4 w-4 shrink-0" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        <Skeleton class="h-8 w-16 max-w-full" />
                    </div>
                    <p class="mt-2 text-xs text-muted-foreground">
                        <Skeleton class="h-3 w-28 max-w-full" />
                    </p>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
