import { reactive, toValue, watchEffect, type MaybeRefOrGetter } from 'vue';

export interface MainLayoutOptions {
    showSearch?: boolean;
    hasMobileStickyBar?: boolean;
}

const mainLayoutState = reactive<Required<MainLayoutOptions>>({
    showSearch: true,
    hasMobileStickyBar: false,
});

export function useMainLayoutState() {
    return mainLayoutState;
}

export function useMainLayout(
    options: MaybeRefOrGetter<MainLayoutOptions> = {},
) {
    watchEffect(() => {
        const resolved = toValue(options);
        mainLayoutState.showSearch = resolved.showSearch ?? true;
        mainLayoutState.hasMobileStickyBar = Boolean(
            resolved.hasMobileStickyBar,
        );
    });
}
