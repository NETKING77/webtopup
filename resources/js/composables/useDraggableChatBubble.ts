import {
    computed,
    nextTick,
    onMounted,
    onUnmounted,
    ref,
    watch,
    type CSSProperties,
    type Ref,
} from 'vue';

interface NormalizedPosition {
    rx: number;
    ry: number;
}

interface SafeAreaInsets {
    top: number;
    right: number;
    bottom: number;
    left: number;
}

interface ViewportMetrics {
    width: number;
    height: number;
    offsetLeft: number;
    offsetTop: number;
    safe: SafeAreaInsets;
    marginTop: number;
    marginRight: number;
    marginBottom: number;
    marginLeft: number;
    bubbleWidth: number;
    bubbleHeight: number;
    minX: number;
    maxX: number;
    minY: number;
    maxY: number;
}

const STORAGE_KEY = 'ggstore_support_bubble_pos';
const MOUSE_DRAG_THRESHOLD = 6;
const TOUCH_DRAG_THRESHOLD = 8;
const CLICK_SUPPRESS_MS = 400;

const SAFE_AREA_BASE_STYLE: CSSProperties = {
    scrollMarginTop: 'env(safe-area-inset-top, 0px)',
    scrollMarginRight: 'env(safe-area-inset-right, 0px)',
    scrollMarginBottom: 'env(safe-area-inset-bottom, 0px)',
    scrollMarginLeft: 'env(safe-area-inset-left, 0px)',
    WebkitTouchCallout: 'none',
};

const hasCustomPosition = ref(false);
const isDragging = ref(false);
const position = ref({ x: 0, y: 0 });
const settledPosition = ref({ x: 0, y: 0 });
const normalizedAnchor = ref<NormalizedPosition>({ rx: 1, ry: 1 });
const viewportMetrics = ref<ViewportMetrics | null>(null);

let activeConsumers = 0;
let hasHydratedStorage = false;
let activeTargetEl: HTMLElement | null = null;
let lastKnownSafeInsets: SafeAreaInsets = {
    top: 0,
    right: 0,
    bottom: 0,
    left: 0,
};
let lastObservedViewportWidth = 0;
let lastObservedViewportHeight = 0;
let rootResizeObserver: ResizeObserver | null = null;

// Active pointer interaction state
let activePointerId: number | null = null;
let activePointerEl: HTMLElement | null = null;
let pointerType = 'mouse';
let startClientX = 0;
let startClientY = 0;
let grabOffsetX = 0;
let grabOffsetY = 0;
let hasDraggedInGesture = false;
let dragMetrics: ViewportMetrics | null = null;
let pendingFrameX: number | null = null;
let pendingFrameY: number | null = null;
let dragRafId: number | null = null;
let suppressClickUntil = 0;
let hasLockedBodySelect = false;
let previousBodyUserSelect = '';

const clamp = (value: number, min: number, max: number): number => {
    if (max < min) {
        return min;
    }

    return Math.min(max, Math.max(min, value));
};

const readSafeAreaInsets = (el: HTMLElement | null): SafeAreaInsets => {
    if (typeof window === 'undefined' || !el || el.offsetWidth <= 0) {
        return lastKnownSafeInsets;
    }

    const computedStyle = window.getComputedStyle(el);
    const insets: SafeAreaInsets = {
        top: Math.max(
            0,
            Math.round(parseFloat(computedStyle.scrollMarginTop) || 0),
        ),
        right: Math.max(
            0,
            Math.round(parseFloat(computedStyle.scrollMarginRight) || 0),
        ),
        bottom: Math.max(
            0,
            Math.round(parseFloat(computedStyle.scrollMarginBottom) || 0),
        ),
        left: Math.max(
            0,
            Math.round(parseFloat(computedStyle.scrollMarginLeft) || 0),
        ),
    };

    lastKnownSafeInsets = insets;

    return insets;
};

const computeViewportMetrics = (el: HTMLElement | null): ViewportMetrics => {
    const docEl = document.documentElement;
    const layoutWidth = docEl.clientWidth || window.innerWidth;
    const layoutHeight = Math.min(
        window.innerHeight,
        docEl.clientHeight || window.innerHeight,
    );

    const vv = window.visualViewport;
    const useVisualViewport = Boolean(
        vv && vv.scale >= 0.95 && vv.scale <= 1.05,
    );

    const width =
        useVisualViewport && vv
            ? Math.min(layoutWidth, Math.floor(vv.width))
            : layoutWidth;
    const height =
        useVisualViewport && vv
            ? Math.min(layoutHeight, Math.floor(vv.height))
            : layoutHeight;
    const offsetLeft =
        useVisualViewport && vv ? Math.max(0, Math.floor(vv.offsetLeft)) : 0;
    const offsetTop =
        useVisualViewport && vv ? Math.max(0, Math.floor(vv.offsetTop)) : 0;

    const fallbackSize = width >= 640 ? 56 : 48;
    const bubbleWidth =
        el && el.offsetWidth > 0 ? el.offsetWidth : fallbackSize;
    const bubbleHeight =
        el && el.offsetHeight > 0 ? el.offsetHeight : fallbackSize;

    const safe = readSafeAreaInsets(el);
    const baseMargin = width >= 640 ? 20 : 16;

    const marginTop = Math.max(baseMargin, safe.top);
    const marginRight = Math.max(baseMargin, safe.right);
    const marginBottom = Math.max(baseMargin, safe.bottom);
    const marginLeft = Math.max(baseMargin, safe.left);

    const minX = offsetLeft + marginLeft;
    const maxX = Math.max(minX, offsetLeft + width - marginRight - bubbleWidth);
    const minY = offsetTop + marginTop;
    const maxY = Math.max(
        minY,
        offsetTop + height - marginBottom - bubbleHeight,
    );

    return {
        width,
        height,
        offsetLeft,
        offsetTop,
        safe,
        marginTop,
        marginRight,
        marginBottom,
        marginLeft,
        bubbleWidth,
        bubbleHeight,
        minX,
        maxX,
        minY,
        maxY,
    };
};

const loadStoredPosition = (): NormalizedPosition | null => {
    if (typeof window === 'undefined') {
        return null;
    }

    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        if (!raw) {
            return null;
        }

        const parsed: unknown = JSON.parse(raw);
        if (
            typeof parsed !== 'object' ||
            parsed === null ||
            !('rx' in parsed) ||
            !('ry' in parsed)
        ) {
            return null;
        }

        const rx = Number((parsed as Record<string, unknown>).rx);
        const ry = Number((parsed as Record<string, unknown>).ry);

        if (!Number.isFinite(rx) || !Number.isFinite(ry)) {
            return null;
        }

        return {
            rx: clamp(rx, 0, 1),
            ry: clamp(ry, 0, 1),
        };
    } catch {
        return null;
    }
};

const persistNormalizedPosition = (anchor: NormalizedPosition): void => {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        window.localStorage.setItem(
            STORAGE_KEY,
            JSON.stringify({
                rx: Number(anchor.rx.toFixed(4)),
                ry: Number(anchor.ry.toFixed(4)),
            }),
        );
    } catch {
        // Ignore storage errors in restricted browsing modes.
    }
};

const syncPositionToViewport = (): void => {
    if (typeof window === 'undefined' || isDragging.value) {
        return;
    }

    const metrics = computeViewportMetrics(activeTargetEl);
    viewportMetrics.value = metrics;
    lastObservedViewportWidth = metrics.width;
    lastObservedViewportHeight = metrics.height;

    if (!hasCustomPosition.value) {
        const defaultPos = { x: metrics.maxX, y: metrics.maxY };
        position.value = defaultPos;
        settledPosition.value = defaultPos;
        return;
    }

    const movableX = Math.max(0, metrics.maxX - metrics.minX);
    const movableY = Math.max(0, metrics.maxY - metrics.minY);

    const nextPos = {
        x: Math.round(
            clamp(
                metrics.minX + normalizedAnchor.value.rx * movableX,
                metrics.minX,
                metrics.maxX,
            ),
        ),
        y: Math.round(
            clamp(
                metrics.minY + normalizedAnchor.value.ry * movableY,
                metrics.minY,
                metrics.maxY,
            ),
        ),
    };

    position.value = nextPos;
    settledPosition.value = nextPos;
};

const lockBodyUserSelect = (): void => {
    if (typeof document === 'undefined' || hasLockedBodySelect) {
        return;
    }

    previousBodyUserSelect = document.body.style.userSelect;
    document.body.style.userSelect = 'none';
    hasLockedBodySelect = true;
};

const unlockBodyUserSelect = (): void => {
    if (typeof document === 'undefined' || !hasLockedBodySelect) {
        return;
    }

    document.body.style.userSelect = previousBodyUserSelect;
    hasLockedBodySelect = false;
};

const cancelPendingDragFrame = (): void => {
    if (dragRafId !== null && typeof window !== 'undefined') {
        window.cancelAnimationFrame(dragRafId);
        dragRafId = null;
    }

    if (pendingFrameX !== null && pendingFrameY !== null) {
        position.value = { x: pendingFrameX, y: pendingFrameY };
        pendingFrameX = null;
        pendingFrameY = null;
    }
};

const handleActiveTouchMove = (event: TouchEvent): void => {
    if (hasDraggedInGesture && event.cancelable) {
        event.preventDefault();
    }
};

const detachDragListeners = (): void => {
    if (typeof window === 'undefined') {
        return;
    }

    window.removeEventListener('pointermove', handleWindowPointerMove);
    window.removeEventListener('pointerup', handleWindowPointerUp);
    window.removeEventListener('pointercancel', handleWindowPointerCancel);
    window.removeEventListener('touchmove', handleActiveTouchMove);
    window.removeEventListener('blur', handleWindowBlur);
};

const finishPointerGesture = (shouldCommit: boolean): void => {
    cancelPendingDragFrame();

    const pointerId = activePointerId;
    const pointerEl = activePointerEl;
    const dragged = hasDraggedInGesture;
    const metrics = dragMetrics;

    detachDragListeners();
    unlockBodyUserSelect();

    if (pointerEl && pointerId !== null) {
        try {
            if (pointerEl.hasPointerCapture(pointerId)) {
                pointerEl.releasePointerCapture(pointerId);
            }
        } catch {
            // Ignore release errors when element has already unmounted.
        }
    }

    activePointerId = null;
    activePointerEl = null;
    dragMetrics = null;
    hasDraggedInGesture = false;
    isDragging.value = false;

    if (dragged) {
        suppressClickUntil = performance.now() + CLICK_SUPPRESS_MS;

        if (shouldCommit && metrics) {
            const movableX = Math.max(0, metrics.maxX - metrics.minX);
            const movableY = Math.max(0, metrics.maxY - metrics.minY);
            const nextAnchor: NormalizedPosition = {
                rx:
                    movableX > 0
                        ? clamp(
                              (position.value.x - metrics.minX) / movableX,
                              0,
                              1,
                          )
                        : 1,
                ry:
                    movableY > 0
                        ? clamp(
                              (position.value.y - metrics.minY) / movableY,
                              0,
                              1,
                          )
                        : 1,
            };

            normalizedAnchor.value = nextAnchor;
            settledPosition.value = { ...position.value };
            persistNormalizedPosition(nextAnchor);
        }

        syncPositionToViewport();
    }
};

const schedulePositionUpdate = (x: number, y: number): void => {
    pendingFrameX = x;
    pendingFrameY = y;

    if (dragRafId !== null) {
        return;
    }

    dragRafId = window.requestAnimationFrame(() => {
        dragRafId = null;
        if (pendingFrameX !== null && pendingFrameY !== null) {
            position.value = { x: pendingFrameX, y: pendingFrameY };
            pendingFrameX = null;
            pendingFrameY = null;
        }
    });
};

const handleWindowPointerMove = (event: PointerEvent): void => {
    if (event.pointerId !== activePointerId || !dragMetrics) {
        return;
    }

    const dx = event.clientX - startClientX;
    const dy = event.clientY - startClientY;
    const threshold =
        pointerType === 'touch' ? TOUCH_DRAG_THRESHOLD : MOUSE_DRAG_THRESHOLD;
    let startedNow = false;

    if (!hasDraggedInGesture) {
        if (Math.hypot(dx, dy) < threshold) {
            return;
        }

        startedNow = true;
        hasDraggedInGesture = true;
        isDragging.value = true;
        hasCustomPosition.value = true;
        lockBodyUserSelect();

        if (activePointerEl) {
            try {
                activePointerEl.setPointerCapture(event.pointerId);
            } catch {
                // Fallback to window listeners when capture is unsupported.
            }
        }
    }

    const nextX = Math.round(
        clamp(event.clientX - grabOffsetX, dragMetrics.minX, dragMetrics.maxX),
    );
    const nextY = Math.round(
        clamp(event.clientY - grabOffsetY, dragMetrics.minY, dragMetrics.maxY),
    );

    if (startedNow) {
        position.value = { x: nextX, y: nextY };
        return;
    }

    schedulePositionUpdate(nextX, nextY);
};

const handleWindowPointerUp = (event: PointerEvent): void => {
    if (event.pointerId !== activePointerId) {
        return;
    }

    finishPointerGesture(true);
};

const handleWindowPointerCancel = (event: PointerEvent): void => {
    if (event.pointerId !== activePointerId) {
        return;
    }

    finishPointerGesture(true);
};

const handleWindowBlur = (): void => {
    if (activePointerId === null) {
        return;
    }

    finishPointerGesture(true);
};

const handlePointerDown = (event: PointerEvent): void => {
    if (typeof window === 'undefined') {
        return;
    }

    if (activePointerId !== null || !event.isPrimary) {
        return;
    }

    if (event.pointerType === 'mouse' && event.button !== 0) {
        return;
    }

    const el = (event.currentTarget as HTMLElement | null) ?? activeTargetEl;
    if (!el) {
        return;
    }

    suppressClickUntil = 0;
    activeTargetEl = el;
    activePointerEl = el;
    activePointerId = event.pointerId;
    pointerType = event.pointerType || 'mouse';
    startClientX = event.clientX;
    startClientY = event.clientY;
    hasDraggedInGesture = false;

    const metrics = computeViewportMetrics(el);
    dragMetrics = metrics;
    viewportMetrics.value = metrics;

    // Derive unscaled top-left coordinates from the live visual center so drag starts with zero jump.
    const rect = el.getBoundingClientRect();
    const centerX = rect.left + rect.width / 2;
    const centerY = rect.top + rect.height / 2;
    const originLeft = clamp(
        centerX - metrics.bubbleWidth / 2,
        metrics.minX,
        metrics.maxX,
    );
    const originTop = clamp(
        centerY - metrics.bubbleHeight / 2,
        metrics.minY,
        metrics.maxY,
    );

    grabOffsetX = event.clientX - originLeft;
    grabOffsetY = event.clientY - originTop;

    window.addEventListener('pointermove', handleWindowPointerMove, {
        passive: true,
    });
    window.addEventListener('pointerup', handleWindowPointerUp);
    window.addEventListener('pointercancel', handleWindowPointerCancel);
    window.addEventListener('touchmove', handleActiveTouchMove, {
        passive: false,
    });
    window.addEventListener('blur', handleWindowBlur);
};

const consumeSuppressedClick = (): boolean => {
    if (typeof performance === 'undefined') {
        return false;
    }

    if (performance.now() < suppressClickUntil) {
        suppressClickUntil = 0;
        return true;
    }

    return false;
};

const handleViewportResize = (): void => {
    syncPositionToViewport();
};

const attachViewportListeners = (): void => {
    if (typeof window === 'undefined') {
        return;
    }

    window.addEventListener('resize', handleViewportResize, { passive: true });
    window.addEventListener('orientationchange', handleViewportResize, {
        passive: true,
    });
    window.screen?.orientation?.addEventListener(
        'change',
        handleViewportResize,
    );
    window.visualViewport?.addEventListener('resize', handleViewportResize, {
        passive: true,
    });
    window.visualViewport?.addEventListener('scroll', handleViewportResize, {
        passive: true,
    });

    if (typeof ResizeObserver !== 'undefined') {
        rootResizeObserver = new ResizeObserver(() => {
            if (isDragging.value) {
                return;
            }

            const docEl = document.documentElement;
            const currentWidth = docEl.clientWidth || window.innerWidth;
            const currentHeight = Math.min(
                window.innerHeight,
                docEl.clientHeight || window.innerHeight,
            );

            if (
                currentWidth !== lastObservedViewportWidth ||
                currentHeight !== lastObservedViewportHeight
            ) {
                syncPositionToViewport();
            }
        });
        rootResizeObserver.observe(document.documentElement);
    }
};

const detachViewportListeners = (): void => {
    if (typeof window === 'undefined') {
        return;
    }

    window.removeEventListener('resize', handleViewportResize);
    window.removeEventListener('orientationchange', handleViewportResize);
    window.screen?.orientation?.removeEventListener(
        'change',
        handleViewportResize,
    );
    window.visualViewport?.removeEventListener('resize', handleViewportResize);
    window.visualViewport?.removeEventListener('scroll', handleViewportResize);

    if (rootResizeObserver) {
        rootResizeObserver.disconnect();
        rootResizeObserver = null;
    }
};

const bubbleStyle = computed<CSSProperties>(() => {
    if (!hasCustomPosition.value) {
        return SAFE_AREA_BASE_STYLE;
    }

    // Use left/top (not transform: translate3d) so Tailwind v4 CSS `scale`
    // scales around the bubble's center without multiplying the translation offset.
    return {
        ...SAFE_AREA_BASE_STYLE,
        left: `${position.value.x}px`,
        top: `${position.value.y}px`,
        right: 'auto',
        bottom: 'auto',
    };
});

const anchoredWindowStyle = computed<CSSProperties>(() => {
    if (!hasCustomPosition.value || !viewportMetrics.value) {
        return {};
    }

    const metrics = viewportMetrics.value;
    const {
        width: vw,
        height: vh,
        offsetLeft,
        offsetTop,
        marginTop,
        marginRight,
        marginBottom,
        marginLeft,
        bubbleWidth: bw,
        bubbleHeight: bh,
    } = metrics;

    const minLeft = offsetLeft + marginLeft;
    const maxRightEdge = offsetLeft + vw - marginRight;
    const minTop = offsetTop + marginTop;
    const maxBottomEdge = offsetTop + vh - marginBottom;

    const availW = Math.max(260, maxRightEdge - minLeft);
    const availH = Math.max(280, maxBottomEdge - minTop);
    const winW = Math.min(380, availW);
    const gap = 12;

    const bx = settledPosition.value.x;
    const by = settledPosition.value.y;
    const bubbleCenterX = bx + bw / 2;
    const bubbleCenterY = by + bh / 2;
    const viewportCenterX = offsetLeft + vw / 2;

    const spaceAbove = by - minTop - gap;
    const spaceBelow = maxBottomEdge - (by + bh) - gap;
    const spaceLeft = bx - minLeft - gap;
    const spaceRight = maxRightEdge - (bx + bw) - gap;

    const idealStackH = Math.min(540, Math.max(320, availH - bh - gap));
    const minStackH = Math.min(340, idealStackH);

    let winH: number;
    let winTop: number;
    let winLeft: number;
    let originX: 'left' | 'right' =
        bubbleCenterX >= viewportCenterX ? 'right' : 'left';
    let originY: 'top' | 'bottom' | 'center' = 'bottom';

    if (Math.max(spaceAbove, spaceBelow) >= minStackH) {
        if (spaceAbove >= idealStackH || spaceAbove >= spaceBelow) {
            winH = Math.min(540, spaceAbove);
            winTop = by - gap - winH;
            originY = 'bottom';
        } else {
            winH = Math.min(540, spaceBelow);
            winTop = by + bh + gap;
            originY = 'top';
        }

        const preferredLeft =
            bubbleCenterX >= viewportCenterX ? bx + bw - winW : bx;
        winLeft = clamp(preferredLeft, minLeft, maxRightEdge - winW);
    } else if (Math.max(spaceLeft, spaceRight) >= winW) {
        winH = Math.min(540, availH);
        winTop = clamp(bubbleCenterY - winH / 2, minTop, maxBottomEdge - winH);

        if (spaceLeft >= spaceRight) {
            winLeft = Math.max(minLeft, bx - gap - winW);
            originX = 'right';
        } else {
            winLeft = Math.min(maxRightEdge - winW, bx + bw + gap);
            originX = 'left';
        }
        originY = 'center';
    } else {
        winH = Math.min(540, availH);
        winTop = clamp(bubbleCenterY - winH / 2, minTop, maxBottomEdge - winH);
        winLeft =
            bubbleCenterX >= viewportCenterX
                ? minLeft
                : Math.max(minLeft, maxRightEdge - winW);
        originX = bubbleCenterX >= viewportCenterX ? 'right' : 'left';
        originY = 'center';
    }

    return {
        left: `${Math.round(winLeft)}px`,
        top: `${Math.round(winTop)}px`,
        right: 'auto',
        bottom: 'auto',
        width: `${Math.round(winW)}px`,
        height: `${Math.round(winH)}px`,
        transformOrigin: `${originX} ${originY}`,
    };
});

export function useDraggableChatBubble(targetRef: Ref<HTMLElement | null>) {
    let ownedEl: HTMLElement | null = null;

    const releaseOwnedElement = (el: HTMLElement | null) => {
        if (!el) {
            return;
        }

        if (activePointerEl === el) {
            finishPointerGesture(true);
        }

        if (activeTargetEl === el) {
            activeTargetEl = null;
        }
    };

    watch(
        targetRef,
        async (el, prevEl) => {
            if (prevEl && prevEl !== el) {
                releaseOwnedElement(prevEl);
            }

            ownedEl = el;

            if (el) {
                activeTargetEl = el;
                await nextTick();
                syncPositionToViewport();
            } else if (activeTargetEl === null) {
                syncPositionToViewport();
            }
        },
        { flush: 'post' },
    );

    onMounted(async () => {
        if (targetRef.value) {
            ownedEl = targetRef.value;
            activeTargetEl = targetRef.value;
        }

        if (!hasHydratedStorage) {
            hasHydratedStorage = true;
            const stored = loadStoredPosition();
            if (stored) {
                normalizedAnchor.value = stored;
                hasCustomPosition.value = true;
            }
        }

        if (activeConsumers === 0) {
            attachViewportListeners();
        }
        activeConsumers += 1;

        await nextTick();
        syncPositionToViewport();
    });

    onUnmounted(() => {
        releaseOwnedElement(ownedEl ?? targetRef.value);
        ownedEl = null;

        activeConsumers = Math.max(0, activeConsumers - 1);
        if (activeConsumers === 0) {
            if (activePointerId !== null) {
                finishPointerGesture(true);
            }
            detachViewportListeners();
        }
    });

    return {
        isDragging,
        hasCustomPosition,
        bubbleStyle,
        anchoredWindowStyle,
        handlePointerDown,
        consumeSuppressedClick,
        syncPositionToViewport,
    };
}
