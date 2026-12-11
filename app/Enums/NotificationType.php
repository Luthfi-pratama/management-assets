<?php

namespace App\Enums;

enum NotificationType: string
{
    case TICKET_CREATED = 'ticket.created';
    case TICKET_ASSIGNED = 'ticket.assigned';
    case TICKET_COMPLETED = 'ticket.completed';
    case TICKET_SLA_BREACHED = 'ticket.sla_breached';
    case MAINTENANCE_DUE = 'maintenance.due';
    case APPROVAL_PENDING = 'approval.pending';
    case APPROVAL_REMINDER = 'approval.reminder';
    case MUTATION_REQUESTED = 'mutation.requested';
    case MUTATION_READY = 'mutation.ready_to_receive';
    case MUTATION_REJECTED = 'mutation.rejected';
    case LOAN_REQUESTED = 'loan.requested';
    case LOAN_DECIDED = 'loan.decided';
    case LOAN_OVERDUE = 'loan.overdue';
    case DISPOSAL_RECOMMEND_REQUESTED = 'disposal.recommend_requested';
    case DISPOSAL_APPROVED = 'disposal.approved';
    case DISPOSAL_REJECTED = 'disposal.rejected';
    case WARRANTY_EXPIRING = 'warranty.expiring';
    case CONTRACT_EXPIRING = 'contract.expiring';

    public function label(): string
    {
        return match ($this) {
            self::TICKET_CREATED => 'Tiket Kerusakan Baru',
            self::TICKET_ASSIGNED => 'Penugasan Tiket',
            self::TICKET_COMPLETED => 'Perbaikan Tiket Selesai',
            self::TICKET_SLA_BREACHED => 'Peringatan SLA Tiket Terlewati',
            self::MAINTENANCE_DUE => 'Jatuh Tempo PM & Kalibrasi',
            self::APPROVAL_PENDING => 'Persetujuan Menunggu',
            self::APPROVAL_REMINDER => 'Pengingat Persetujuan Tertunda',
            self::MUTATION_REQUESTED => 'Pengajuan Mutasi Baru',
            self::MUTATION_READY => 'Mutasi Siap Diterima',
            self::MUTATION_REJECTED => 'Mutasi Ditolak',
            self::LOAN_REQUESTED => 'Permintaan Peminjaman',
            self::LOAN_DECIDED => 'Keputusan Peminjaman',
            self::LOAN_OVERDUE => 'Peminjaman Lewat Tanggal Kembali',
            self::DISPOSAL_RECOMMEND_REQUESTED => 'Permintaan Rekomendasi Penghapusan',
            self::DISPOSAL_APPROVED => 'Usulan Penghapusan Disetujui',
            self::DISPOSAL_REJECTED => 'Usulan Penghapusan Ditolak',
            self::WARRANTY_EXPIRING => 'Garansi Aset Akan Berakhir',
            self::CONTRACT_EXPIRING => 'Kontrak Servis Akan Berakhir',
        };
    }
}
