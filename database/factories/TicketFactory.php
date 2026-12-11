<?php

namespace Database\Factories;

use App\Enums\TechnicianField;
use App\Enums\TicketStatus;
use App\Enums\TicketUsability;
use App\Enums\Urgency;
use App\Models\Asset;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    public function definition(): array
    {
        $created = now('Asia/Jakarta');

        return [
            'number' => sprintf('TKT/%s/%s/%04d', $created->format('Y'), $created->format('m'), fake()->unique()->numberBetween(1, 9999)),
            'asset_id' => Asset::factory(),
            'reporter_id' => User::factory(),
            'urgency' => Urgency::SEDANG,
            'symptom' => 'Alat tidak menyala saat tombol power ditekan dan lampu indikator mati.',
            'usability' => TicketUsability::TIDAK,
            'status' => TicketStatus::BARU,
            'technician_field' => TechnicianField::ELEKTROMEDIS,
            'response_due_at' => $created->copy()->addHours(8),
            'resolution_due_at' => $created->copy()->addDays(5),
            'cost' => 0,
            'reopened_count' => 0,
            'is_sla_breached' => false,
        ];
    }
}
