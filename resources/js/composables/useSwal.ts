import type { SweetAlertOptions } from 'sweetalert2';

let swalPromise: Promise<typeof import('sweetalert2').default> | null = null;

const loadSwal = () => {
    if (!swalPromise) {
        swalPromise = import('sweetalert2').then((module) => module.default);
    }

    return swalPromise;
};

export function useSwal() {
    const confirm = async (options: SweetAlertOptions = {}) => {
        const Swal = await loadSwal();

        const defaultOptions: SweetAlertOptions = {
            title: 'Apakah Anda yakin?',
            text: 'Tindakan ini tidak dapat dibatalkan!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            customClass: {
                confirmButton:
                    'inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-destructive text-destructive-foreground hover:bg-destructive/90 h-10 px-4 py-2 ml-2',
                cancelButton:
                    'inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none text-destructive-foreground disabled:opacity-50 border border-input bg-background h-10 px-4 py-2',
            },
            buttonsStyling: false,
        };

        return Swal.fire({
            ...defaultOptions,
            ...options,
        } as SweetAlertOptions);
    };

    const toast = {
        fire: async (options: SweetAlertOptions = {}) => {
            const Swal = await loadSwal();

            return Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
                didOpen: (toastElement) => {
                    toastElement.onmouseenter = Swal.stopTimer;
                    toastElement.onmouseleave = Swal.resumeTimer;
                },
            }).fire(options);
        },
    };

    return {
        confirm,
        toast,
    };
}
