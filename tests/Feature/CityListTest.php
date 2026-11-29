<?php

namespace Tests\Feature;

use App\Models\Region\City;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CityListTest extends TestCase
{
    use RefreshDatabase;

    public function test_city_list_paginates_and_applies_its_advertised_filters(): void
    {
        $actor = UserFactory::new()->create(['password' => 'test-password']);
        $actor->givePermissionTo(Permission::findOrCreate('city-list', 'api'));
        $this->actingAs($actor, 'api');

        $damascus = City::create(['name' => ['ar' => 'دمشق', 'en' => 'Damascus'], 'code' => 'DAM']);
        City::create(['name' => ['ar' => 'حمص', 'en' => 'Homs'], 'code' => 'HMS']);

        $this->getJson('/api/cities?page=2&per_page=1&with_areas=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $damascus->id)
            ->assertJsonPath('data.0.areas', [])
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('filters', [
                ['name' => 'name', 'label' => 'اسم المدينة', 'type' => 'text', 'options' => []],
                ['name' => 'code', 'label' => 'رمز المدينة', 'type' => 'text', 'options' => []],
            ]);

        $this->getJson('/api/cities?name=Dam')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'DAM')
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/cities?code=HMS')
            ->assertOk()
            ->assertJsonPath('data.0.name.ar', 'حمص')
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/cities?name=Dam&code=HMS')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0)
            ->assertJsonCount(2, 'filters');
    }
}
