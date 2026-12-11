export type StatusVariant =
    'success' | 'warning' | 'danger' | 'info' | 'neutral';

export interface StatusMeta {
    label: string;
    variant: StatusVariant;
}

export const ASSET_STATUS_MAP: Record<string, StatusMeta> = {
    TERDAFTAR_DRAFT: { label: 'Draf', variant: 'neutral' },
    SIAP_PAKAI: { label: 'Siap Pakai', variant: 'success' },
    DALAM_PERBAIKAN: { label: 'Dalam Perbaikan', variant: 'warning' },
    TIDAK_LAIK_PAKAI: { label: 'Tidak Laik Pakai', variant: 'danger' },
    DALAM_MUTASI: { label: 'Dalam Mutasi', variant: 'info' },
    DIPINJAM: { label: 'Dipinjam', variant: 'info' },
    DIUSULKAN_HAPUS: { label: 'Diusulkan Hapus', variant: 'warning' },
    DIHAPUSKAN: { label: 'Dihapuskan', variant: 'neutral' },
};

export const ASSET_CONDITION_MAP: Record<string, StatusMeta> = {
    BAIK: { label: 'Baik', variant: 'success' },
    RUSAK_RINGAN: { label: 'Rusak Ringan', variant: 'warning' },
    RUSAK_BERAT: { label: 'Rusak Berat', variant: 'danger' },
};

export const URGENCY_MAP: Record<string, StatusMeta> = {
    RENDAH: { label: 'Rendah', variant: 'neutral' },
    SEDANG: { label: 'Sedang', variant: 'info' },
    TINGGI: { label: 'Tinggi', variant: 'warning' },
    KRITIS: { label: 'Kritis', variant: 'danger' },
};

export const TICKET_STATUS_MAP: Record<string, StatusMeta> = {
    BARU: { label: 'Baru', variant: 'neutral' },
    DITUGASKAN: { label: 'Ditugaskan', variant: 'info' },
    DIKERJAKAN: { label: 'Dikerjakan', variant: 'info' },
    MENUNGGU_SUKU_CADANG: { label: 'Menunggu Suku Cadang', variant: 'info' },
    DI_VENDOR: { label: 'Di Vendor', variant: 'info' },
    SELESAI: { label: 'Selesai', variant: 'success' },
    DITUTUP: { label: 'Ditutup', variant: 'success' },
    DIBATALKAN: { label: 'Dibatalkan', variant: 'neutral' },
};

export const COMPLIANCE_MAP: Record<string, StatusMeta> = {
    PERLU_KALIBRASI: { label: 'Perlu Kalibrasi', variant: 'warning' },
    PERLU_SERVIS: { label: 'Perlu Servis', variant: 'warning' },
    GARANSI_HAMPIR_HABIS: { label: 'Garansi Hampir Habis', variant: 'warning' },
    KALIBRASI_KEDALUWARSA: {
        label: 'Kalibrasi Kedaluwarsa',
        variant: 'danger',
    },
};

export const RECEIPT_STATUS_MAP: Record<string, StatusMeta> = {
    DRAF: { label: 'Draf', variant: 'neutral' },
    MENUNGGU_UJI_FUNGSI: { label: 'Menunggu Uji Fungsi', variant: 'info' },
    MENUNGGU_KONFIRMASI_UNIT: {
        label: 'Menunggu Konfirmasi Unit',
        variant: 'info',
    },
    SELESAI: { label: 'Selesai', variant: 'success' },
};

export const FUNCTION_TEST_RESULT_MAP: Record<string, StatusMeta> = {
    LULUS: { label: 'Lulus', variant: 'success' },
    TIDAK_LULUS: { label: 'Tidak Lulus', variant: 'danger' },
};

export const MAINTENANCE_RESULT_MAP: Record<string, StatusMeta> = {
    LULUS: { label: 'Lulus', variant: 'success' },
    LULUS_DENGAN_CATATAN: { label: 'Lulus dgn Catatan', variant: 'warning' },
    TIDAK_LULUS: { label: 'Tidak Lulus', variant: 'danger' },
};

export const MUTATION_STATUS_MAP: Record<string, StatusMeta> = {
    DIAJUKAN: { label: 'Diajukan', variant: 'neutral' },
    DISETUJUI: { label: 'Disetujui', variant: 'info' },
    DITOLAK: { label: 'Ditolak', variant: 'danger' },
    DITERIMA: { label: 'Diterima', variant: 'success' },
    DIBATALKAN: { label: 'Dibatalkan', variant: 'neutral' },
};

export const LOAN_STATUS_MAP: Record<string, StatusMeta> = {
    DIAJUKAN: { label: 'Diajukan', variant: 'neutral' },
    DISETUJUI: { label: 'Disetujui', variant: 'info' },
    DITOLAK: { label: 'Ditolak', variant: 'danger' },
    DIPINJAM: { label: 'Dipinjam', variant: 'info' },
    DIKEMBALIKAN: { label: 'Dikembalikan', variant: 'success' },
    DIBATALKAN: { label: 'Dibatalkan', variant: 'neutral' },
};

export const DISPOSAL_STATUS_MAP: Record<string, StatusMeta> = {
    DRAF: { label: 'Draf', variant: 'neutral' },
    MENUNGGU_REKOMENDASI_TEKNIS: {
        label: 'Menunggu Rekomendasi',
        variant: 'info',
    },
    DIAJUKAN: { label: 'Diajukan', variant: 'info' },
    DISETUJUI: { label: 'Disetujui', variant: 'success' },
    DITOLAK: { label: 'Ditolak', variant: 'danger' },
};

export const OPNAME_STATUS_MAP: Record<string, StatusMeta> = {
    DRAF: { label: 'Draf', variant: 'neutral' },
    BERJALAN: { label: 'Berjalan', variant: 'info' },
    REKONSILIASI: { label: 'Rekonsiliasi', variant: 'warning' },
    DITUTUP: { label: 'Ditutup', variant: 'success' },
};

export const OPNAME_RESULT_MAP: Record<string, StatusMeta> = {
    BELUM_DICEK: { label: 'Belum Dicek', variant: 'neutral' },
    SESUAI: { label: 'Sesuai', variant: 'success' },
    LOKASI_LAIN: { label: 'Lokasi Lain', variant: 'warning' },
    TIDAK_DITEMUKAN: { label: 'Tidak Ditemukan', variant: 'danger' },
};

export function getStatusMeta(
    type:
        | 'asset'
        | 'condition'
        | 'urgency'
        | 'ticket'
        | 'compliance'
        | 'receipt'
        | 'function_test'
        | 'maintenance_result'
        | 'mutation'
        | 'loan'
        | 'disposal'
        | 'opname_status'
        | 'opname_result',
    value: string | null | undefined,
): StatusMeta {
    if (!value) {
        return { label: '-', variant: 'neutral' };
    }

    let map: Record<string, StatusMeta>;
    switch (type) {
        case 'asset':
            map = ASSET_STATUS_MAP;
            break;
        case 'condition':
            map = ASSET_CONDITION_MAP;
            break;
        case 'urgency':
            map = URGENCY_MAP;
            break;
        case 'ticket':
            map = TICKET_STATUS_MAP;
            break;
        case 'compliance':
            map = COMPLIANCE_MAP;
            break;
        case 'receipt':
            map = RECEIPT_STATUS_MAP;
            break;
        case 'function_test':
            map = FUNCTION_TEST_RESULT_MAP;
            break;
        case 'maintenance_result':
            map = MAINTENANCE_RESULT_MAP;
            break;
        case 'mutation':
            map = MUTATION_STATUS_MAP;
            break;
        case 'loan':
            map = LOAN_STATUS_MAP;
            break;
        case 'disposal':
            map = DISPOSAL_STATUS_MAP;
            break;
        case 'opname_status':
            map = OPNAME_STATUS_MAP;
            break;
        case 'opname_result':
            map = OPNAME_RESULT_MAP;
            break;
        default:
            map = {};
    }

    return map[value] || { label: value, variant: 'neutral' };
}
