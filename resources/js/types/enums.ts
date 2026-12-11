export enum AssetStatus {
    TERDAFTAR_DRAFT = 'TERDAFTAR_DRAFT',
    SIAP_PAKAI = 'SIAP_PAKAI',
    DALAM_PERBAIKAN = 'DALAM_PERBAIKAN',
    TIDAK_LAIK_PAKAI = 'TIDAK_LAIK_PAKAI',
    DALAM_MUTASI = 'DALAM_MUTASI',
    DIPINJAM = 'DIPINJAM',
    DIUSULKAN_HAPUS = 'DIUSULKAN_HAPUS',
    DIHAPUSKAN = 'DIHAPUSKAN',
}

export enum AssetCondition {
    BAIK = 'BAIK',
    RUSAK_RINGAN = 'RUSAK_RINGAN',
    RUSAK_BERAT = 'RUSAK_BERAT',
}

export enum Urgency {
    RENDAH = 'RENDAH',
    SEDANG = 'SEDANG',
    TINGGI = 'TINGGI',
    KRITIS = 'KRITIS',
}

export enum TechnicianField {
    ELEKTROMEDIS = 'ELEKTROMEDIS',
    SARPRAS = 'SARPRAS',
    IT = 'IT',
}

export enum TicketStatus {
    BARU = 'BARU',
    DITUGASKAN = 'DITUGASKAN',
    DIKERJAKAN = 'DIKERJAKAN',
    MENUNGGU_SUKU_CADANG = 'MENUNGGU_SUKU_CADANG',
    DI_VENDOR = 'DI_VENDOR',
    SELESAI = 'SELESAI',
    DITUTUP = 'DITUTUP',
    DIBATALKAN = 'DIBATALKAN',
}

export enum AttachmentCategory {
    FOTO = 'FOTO',
    BAST = 'BAST',
    MANUAL = 'MANUAL',
    SERTIFIKAT = 'SERTIFIKAT',
    BERITA_ACARA = 'BERITA_ACARA',
    LAINNYA = 'LAINNYA',
}

export enum AssetImportStatus {
    PREVIEW = 'PREVIEW',
    SELESAI = 'SELESAI',
    GAGAL = 'GAGAL',
}

export enum AssetReceiptStatus {
    DRAF = 'DRAF',
    MENUNGGU_UJI_FUNGSI = 'MENUNGGU_UJI_FUNGSI',
    MENUNGGU_KONFIRMASI_UNIT = 'MENUNGGU_KONFIRMASI_UNIT',
    SELESAI = 'SELESAI',
}

export enum FunctionTestResult {
    LULUS = 'LULUS',
    TIDAK_LULUS = 'TIDAK_LULUS',
}

export enum TicketUsability {
    YA = 'YA',
    TERBATAS = 'TERBATAS',
    TIDAK = 'TIDAK',
}

export enum TicketFunctionTestResult {
    LAIK = 'LAIK',
    TIDAK_LAIK = 'TIDAK_LAIK',
}

export enum MaintenanceResult {
    LULUS = 'LULUS',
    LULUS_DENGAN_CATATAN = 'LULUS_DENGAN_CATATAN',
    TIDAK_LULUS = 'TIDAK_LULUS',
}
