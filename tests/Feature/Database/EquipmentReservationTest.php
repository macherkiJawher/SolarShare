<?php

namespace Tests\Feature\Database;

use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\User;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EquipmentReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_equipment_and_reservation_relationships_are_available(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $equipment = Equipment::factory()->for($owner, 'owner')->create();
        $reservation = Reservation::factory()
            ->for($equipment, 'equipment')
            ->for($renter, 'renter')
            ->create();

        $this->assertDatabaseHas('equipments', [
            'id' => $equipment->id,
            'owner_id' => $owner->id,
        ]);
        $this->assertTrue($owner->equipments->contains($equipment));
        $this->assertSame($owner->id, $equipment->owner->id);
        $this->assertTrue($equipment->reservations->contains($reservation));
        $this->assertTrue($renter->reservations->contains($reservation));
        $this->assertSame($equipment->id, $reservation->equipment->id);
        $this->assertSame($renter->id, $reservation->renter->id);
    }

    public function test_equipment_and_reservation_database_defaults_are_applied(): void
    {
        $owner = User::factory()->create();
        $equipment = $owner->equipments()->create([
            'name' => 'Panneau solaire portable',
            'description' => 'Panneau de démonstration',
            'category' => 'Panneau solaire',
            'daily_price' => '18.50',
            'location' => 'Lyon',
        ]);

        $this->assertSame(Equipment::STATUS_DRAFT, $equipment->fresh()->status);
        $this->assertNull($equipment->fresh()->deleted_at);

        $renter = User::factory()->create();
        $reservation = $equipment->reservations()->make([
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'daily_price' => '18.50',
            'total_price' => '18.50',
        ]);
        $reservation->renter()->associate($renter);
        $reservation->save();

        $this->assertSame(Reservation::STATUS_PENDING, $reservation->fresh()->status);
        $this->assertSame('18.50', $reservation->fresh()->daily_price);
        $this->assertSame('18.50', $reservation->fresh()->total_price);
    }

    public function test_equipment_status_is_limited_to_the_allowed_values(): void
    {
        foreach (Equipment::STATUSES as $status) {
            Equipment::factory()->create(['status' => $status]);
        }

        $this->expectException(QueryException::class);

        Equipment::factory()->create(['status' => 'INVALID']);
    }

    public function test_reservation_status_is_limited_to_the_allowed_values(): void
    {
        foreach (Reservation::STATUSES as $status) {
            Reservation::factory()->create(['status' => $status]);
        }

        $this->expectException(QueryException::class);

        Reservation::factory()->create(['status' => 'INVALID']);
    }

    public function test_soft_deleting_equipment_preserves_reservations_and_history_access(): void
    {
        $reservation = Reservation::factory()->create();
        $equipment = $reservation->equipment;

        $equipment->delete();

        $this->assertSoftDeleted($equipment);
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id]);
        $this->assertTrue($reservation->fresh()->equipment->trashed());
    }

    public function test_foreign_keys_restrict_deleting_users_and_equipment_with_history(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $equipment = Equipment::factory()->for($owner, 'owner')->create();
        $reservation = Reservation::factory()
            ->for($equipment, 'equipment')
            ->for($renter, 'renter')
            ->create();

        $this->assertDeletionIsRestricted(fn () => $owner->delete(), 'users', $owner->id);
        $this->assertDeletionIsRestricted(fn () => $renter->delete(), 'users', $renter->id);
        $this->assertDeletionIsRestricted(fn () => $equipment->forceDelete(), 'equipments', $equipment->id);

        $this->assertDatabaseHas('reservations', ['id' => $reservation->id]);
    }

    public function test_required_foreign_key_and_status_columns_have_indexes(): void
    {
        $this->assertTableHasIndexes('equipments', ['owner_id', 'status']);
        $this->assertTableHasIndexes('reservations', [
            'equipment_id',
            'renter_id',
            'status',
            'start_date',
            'end_date',
        ]);
    }

    private function assertTableHasIndexes(string $table, array $columns): void
    {
        $indexedColumns = collect(Schema::getIndexes($table))
            ->flatMap(fn (array $index) => $index['columns'])
            ->all();

        foreach ($columns as $column) {
            $this->assertContains($column, $indexedColumns, "Expected an index for {$table}.{$column}.");
        }
    }

    private function assertDeletionIsRestricted(Closure $delete, string $table, int $id): void
    {
        try {
            $delete();
        } catch (QueryException) {
            $this->assertDatabaseHas($table, ['id' => $id]);

            return;
        }

        $this->fail("Expected deletion of {$table} row {$id} to be restricted.");
    }
}
