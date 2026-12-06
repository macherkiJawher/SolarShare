<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EquipmentCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_create_or_manage_equipment(): void
    {
        $equipment = Equipment::factory()->create();

        $this->get(route('equipment.create'))->assertRedirect(route('login'));
        $this->get(route('equipment.mine'))->assertRedirect(route('login'));
        $this->get(route('equipment.edit', $equipment))->assertRedirect(route('login'));
        $this->post(route('equipment.store'), $this->validEquipmentData())->assertRedirect(route('login'));
        $this->put(route('equipment.update', $equipment), $this->validEquipmentData())->assertRedirect(route('login'));
        $this->delete(route('equipment.destroy', $equipment))->assertRedirect(route('login'));
    }

    public function test_owner_can_create_equipment_without_assigning_owner_or_public_status(): void
    {
        $owner = User::factory()->create();
        $forgedOwner = User::factory()->create();

        $this->actingAs($owner)
            ->post(route('equipment.store'), array_merge($this->validEquipmentData(), [
                'owner_id' => $forgedOwner->id,
                'status' => Equipment::STATUS_AVAILABLE,
            ]))
            ->assertRedirect(route('equipment.mine'))
            ->assertSessionHas('success');

        $equipment = Equipment::query()->firstOrFail();
        $this->assertSame($owner->id, $equipment->owner_id);
        $this->assertSame(Equipment::STATUS_PENDING, $equipment->status);
    }

    public function test_owner_can_open_forms_and_only_sees_their_own_equipment_list(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();
        $equipment = Equipment::factory()->for($owner, 'owner')->create();
        $otherEquipment = Equipment::factory()->for($otherOwner, 'owner')->create();

        $this->actingAs($owner)
            ->get(route('equipment.create'))
            ->assertOk()
            ->assertSee('Ajouter un équipement');

        $this->get(route('equipment.edit', $equipment))
            ->assertOk()
            ->assertSee($equipment->name);

        $this->get(route('equipment.mine'))
            ->assertOk()
            ->assertSee($equipment->name)
            ->assertDontSee($otherEquipment->name);
    }

    public function test_equipment_fields_and_category_are_validated(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('equipment.create'))
            ->post(route('equipment.store'), [
                'name' => '',
                'description' => '',
                'category' => 'Catégorie inconnue',
                'power_watt' => -5,
                'daily_price' => 0,
                'location' => '',
            ])
            ->assertRedirect(route('equipment.create'))
            ->assertSessionHasErrors(['name', 'description', 'category', 'power_watt', 'daily_price', 'location']);

        $this->assertDatabaseCount('equipments', 0);
    }

    public function test_owner_can_update_equipment_but_cannot_change_owner_or_status_from_the_form(): void
    {
        $owner = User::factory()->create();
        $forgedOwner = User::factory()->create();
        $equipment = Equipment::factory()->for($owner, 'owner')->create([
            'status' => Equipment::STATUS_PENDING,
        ]);

        $this->actingAs($owner)
            ->put(route('equipment.update', $equipment), array_merge($this->validEquipmentData(), [
                'name' => 'Panneau solaire modifié',
                'owner_id' => $forgedOwner->id,
                'status' => Equipment::STATUS_AVAILABLE,
            ]))
            ->assertRedirect(route('equipment.mine'));

        $equipment->refresh();
        $this->assertSame('Panneau solaire modifié', $equipment->name);
        $this->assertSame($owner->id, $equipment->owner_id);
        $this->assertSame(Equipment::STATUS_PENDING, $equipment->status);
    }

    public function test_another_user_cannot_update_or_archive_an_equipment(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $equipment = Equipment::factory()->for($owner, 'owner')->create();

        $this->actingAs($otherUser)
            ->put(route('equipment.update', $equipment), $this->validEquipmentData())
            ->assertStatus(403);

        $this->actingAs($otherUser)
            ->delete(route('equipment.destroy', $equipment))
            ->assertStatus(403);

        $this->assertDatabaseHas('equipments', ['id' => $equipment->id]);
    }

    public function test_owner_can_archive_equipment_without_deleting_its_image_or_history(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $imagePath = 'equipment-images/archived.png';
        Storage::disk('public')->put($imagePath, $this->pngContent());
        $equipment = Equipment::factory()->for($owner, 'owner')->create(['image' => $imagePath]);

        $this->actingAs($owner)
            ->delete(route('equipment.destroy', $equipment))
            ->assertRedirect(route('equipment.mine'));

        $this->assertSoftDeleted($equipment);
        $this->assertDatabaseHas('equipments', ['id' => $equipment->id]);
        Storage::disk('public')->assertExists($imagePath);
    }

    public function test_only_available_equipment_matching_validated_filters_is_listed(): void
    {
        $match = Equipment::factory()->create([
            'name' => 'Panneau portable SolarShare',
            'description' => 'Production portable pour un atelier.',
            'category' => 'Panneau solaire',
            'location' => 'Toulouse',
            'daily_price' => '20.00',
            'power_watt' => 500,
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
        Equipment::factory()->create([
            'name' => 'Batterie portable',
            'category' => 'Batterie',
            'location' => 'Toulouse',
            'daily_price' => '20.00',
            'power_watt' => 500,
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
        Equipment::factory()->create([
            'name' => 'Panneau portable en attente',
            'category' => 'Panneau solaire',
            'location' => 'Toulouse',
            'daily_price' => '20.00',
            'power_watt' => 500,
            'status' => Equipment::STATUS_PENDING,
        ]);

        $this->get(route('equipment.index', [
            'q' => 'atelier',
            'category' => 'Panneau solaire',
            'location' => 'Toulouse',
            'min_price' => '15',
            'max_price' => '25',
            'min_power_watt' => '400',
            'max_power_watt' => '600',
        ]))
            ->assertOk()
            ->assertSee('Panneau portable SolarShare')
            ->assertSee('images/equipment-placeholder.svg')
            ->assertDontSee('Batterie portable')
            ->assertDontSee('Panneau portable en attente')
            ->assertViewHas('equipments', fn ($equipments) => $equipments->total() === 1
                && $equipments->first()->is($match));
    }

    public function test_catalogue_rejects_reversed_filter_ranges(): void
    {
        $this->from(route('equipment.index'))
            ->get(route('equipment.index', ['min_price' => '30', 'max_price' => '10']))
            ->assertRedirect(route('equipment.index'))
            ->assertSessionHasErrors('max_price');

        $this->from(route('equipment.index'))
            ->get(route('equipment.index', ['min_power_watt' => '500', 'max_power_watt' => '100']))
            ->assertRedirect(route('equipment.index'))
            ->assertSessionHasErrors('max_power_watt');
    }

    public function test_catalogue_sorting_and_pagination_use_the_requested_values(): void
    {
        $owner = User::factory()->create();
        $expensive = Equipment::factory()->for($owner, 'owner')->create([
            'name' => 'Équipement cher',
            'daily_price' => '50.00',
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
        $cheap = Equipment::factory()->for($owner, 'owner')->create([
            'name' => 'Équipement abordable',
            'daily_price' => '10.00',
            'status' => Equipment::STATUS_AVAILABLE,
        ]);

        $this->get(route('equipment.index', ['sort' => 'price_asc']))
            ->assertViewHas('equipments', fn ($equipments) => $equipments->pluck('id')->all() === [$cheap->id, $expensive->id]);

        Equipment::factory()->count(11)->for($owner, 'owner')->create([
            'status' => Equipment::STATUS_AVAILABLE,
        ]);

        $this->get(route('equipment.index', ['page' => 2]))
            ->assertViewHas('equipments', fn ($equipments) => $equipments->total() === 13
                && $equipments->currentPage() === 2
                && $equipments->count() === 1);
    }

    public function test_public_can_view_available_equipment_and_only_owner_can_view_non_public_statuses(): void
    {
        $owner = User::factory()->create();
        $available = Equipment::factory()->for($owner, 'owner')->create([
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
        $pending = Equipment::factory()->for($owner, 'owner')->create([
            'status' => Equipment::STATUS_PENDING,
        ]);

        $this->get(route('equipment.show', $available))
            ->assertOk()
            ->assertSee($available->name)
            ->assertSee('images/equipment-placeholder.svg');
        $this->get(route('equipment.show', $pending))->assertStatus(403);
        $this->actingAs($owner)->get(route('equipment.show', $pending))->assertOk()->assertSee($pending->name);
    }

    public function test_uploaded_image_is_stored_on_the_public_disk_and_invalid_images_are_rejected(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $image = UploadedFile::fake()->createWithContent('panel.png', $this->pngContent());

        $this->actingAs($owner)
            ->post(route('equipment.store'), array_merge($this->validEquipmentData(), ['image' => $image]))
            ->assertRedirect(route('equipment.mine'));

        $storedImage = Equipment::query()->firstOrFail()->image;
        $this->assertNotNull($storedImage);
        $this->assertStringStartsWith('equipments/', $storedImage);
        Storage::disk('public')->assertExists($storedImage);
        $this->assertSame('/storage/'.$storedImage, Equipment::query()->firstOrFail()->image_url);
        $this->actingAs($owner)
            ->get(route('equipment.mine'))
            ->assertOk()
            ->assertSee('/storage/'.$storedImage);

        $this->from(route('equipment.create'))
            ->post(route('equipment.store'), array_merge($this->validEquipmentData(), [
                'image' => UploadedFile::fake()->createWithContent('notes.txt', 'not an image'),
            ]))
            ->assertRedirect(route('equipment.create'))
            ->assertSessionHasErrors('image');

        $this->from(route('equipment.create'))
            ->post(route('equipment.store'), array_merge($this->validEquipmentData(), [
                'image' => UploadedFile::fake()->createWithContent(
                    'large.png',
                    $this->pngContent().str_repeat('x', 5 * 1024 * 1024)
                ),
            ]))
            ->assertRedirect(route('equipment.create'))
            ->assertSessionHasErrors('image');
    }

    public function test_replacing_a_shared_image_does_not_remove_another_equipments_file(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();
        $sharedPath = 'equipment-images/shared.png';
        Storage::disk('public')->put($sharedPath, $this->pngContent());
        $equipment = Equipment::factory()->for($owner, 'owner')->create(['image' => $sharedPath]);
        Equipment::factory()->for($otherOwner, 'owner')->create(['image' => $sharedPath]);

        $this->actingAs($owner)
            ->put(route('equipment.update', $equipment), array_merge($this->validEquipmentData(), [
                'image' => UploadedFile::fake()->createWithContent('replacement.png', $this->pngContent()),
            ]))
            ->assertRedirect(route('equipment.mine'));

        $this->assertNotSame($sharedPath, $equipment->fresh()->image);
        Storage::disk('public')->assertExists($sharedPath);
        Storage::disk('public')->assertExists($equipment->fresh()->image);
    }

    public function test_replacing_an_unshared_image_removes_the_old_file(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $oldPath = 'equipment-images/old.png';
        Storage::disk('public')->put($oldPath, $this->pngContent());
        $equipment = Equipment::factory()->for($owner, 'owner')->create(['image' => $oldPath]);

        $this->actingAs($owner)
            ->put(route('equipment.update', $equipment), array_merge($this->validEquipmentData(), [
                'image' => UploadedFile::fake()->createWithContent('replacement.png', $this->pngContent()),
            ]))
            ->assertRedirect(route('equipment.mine'));

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($equipment->fresh()->image);
        $this->assertStringStartsWith('equipments/', $equipment->fresh()->image);
    }

    public function test_updating_without_a_new_image_keeps_the_existing_file_and_path(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $imagePath = 'equipment-images/keep.png';
        Storage::disk('public')->put($imagePath, $this->pngContent());
        $equipment = Equipment::factory()->for($owner, 'owner')->create(['image' => $imagePath]);

        $this->actingAs($owner)
            ->put(route('equipment.update', $equipment), $this->validEquipmentData())
            ->assertRedirect(route('equipment.mine'));

        $this->assertSame($imagePath, $equipment->fresh()->image);
        Storage::disk('public')->assertExists($imagePath);
    }

    public function test_missing_equipment_image_uses_the_local_placeholder(): void
    {
        Storage::fake('public');
        $equipment = Equipment::factory()->create([
            'image' => 'equipment-images/missing.png',
            'status' => Equipment::STATUS_AVAILABLE,
        ]);

        $this->assertStringEndsWith('/images/equipment-placeholder.svg', $equipment->image_url);

        $this->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee('images/equipment-placeholder.svg')
            ->assertDontSee('equipment-images/missing.png');
    }

    public function test_public_and_owner_equipment_pages_use_storage_urls_and_placeholders(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $imagePath = 'equipments/catalog.png';
        Storage::disk('public')->put($imagePath, $this->pngContent());
        $withImage = Equipment::factory()->for($owner, 'owner')->create([
            'image' => $imagePath,
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
        $missingImage = Equipment::factory()->for($owner, 'owner')->create([
            'image' => 'equipments/missing.png',
            'status' => Equipment::STATUS_AVAILABLE,
        ]);

        $this->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('/storage/'.$imagePath)
            ->assertSee('images/equipment-placeholder.svg');

        $this->get(route('equipment.show', $withImage))
            ->assertOk()
            ->assertSee('/storage/'.$imagePath);
        $this->get(route('equipment.show', $missingImage))
            ->assertOk()
            ->assertSee('images/equipment-placeholder.svg')
            ->assertDontSee('equipments/missing.png');

        $this->actingAs($owner)
            ->get(route('equipment.mine'))
            ->assertOk()
            ->assertSee('/storage/'.$imagePath)
            ->assertSee('images/equipment-placeholder.svg');
    }

    private function validEquipmentData(): array
    {
        return [
            'name' => 'Panneau solaire portable',
            'description' => 'Un équipement de test pour SolarShare.',
            'category' => 'Panneau solaire',
            'brand' => 'SolarShare',
            'power_watt' => 500,
            'daily_price' => '18.50',
            'location' => 'Lyon',
        ];
    }

    private function pngContent(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');
    }
}
