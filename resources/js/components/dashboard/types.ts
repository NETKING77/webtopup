export interface DashboardStats {
    notProcessed: number;
    waiting: number;
    ready: number;
    gifted: number;
    revenue: number;
    paymentReview: number;
}

export interface DashboardAnalytics {
    currentYear: number;
    previousYear: number;
    currentMonthIndex: number;
    monthly: {
        cur: number[];
        prev: number[];
        ordersCur: number[];
        ordersPrev: number[];
    };
    heatmap: number[][];
    weeklyManual: number[];
    dailyActivity: number[];
}

export type QueueTab = 'review' | 'waiting' | 'notProcessed';

export function formatIdr(amount: number): string {
    return (
        'Rp ' +
        new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0,
        }).format(Math.round(amount || 0))
    );
}

export function formatShortIdr(amount: number): string {
    const value = Math.round(amount || 0);

    if (value >= 1_000_000_000) {
        return `Rp ${(value / 1_000_000_000).toFixed(1).replace(/\.0$/, '')} M`;
    }

    if (value >= 1_000_000) {
        return `Rp ${(value / 1_000_000).toFixed(1).replace(/\.0$/, '')} jt`;
    }

    if (value >= 1_000) {
        return `Rp ${Math.round(value / 1_000)} rb`;
    }

    return `Rp ${value}`;
}
