<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class LocaleSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_switch_panel_locale_to_polish(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('locale.update'), ['locale' => 'pl'])
            ->assertRedirect(route('dashboard'));

        $this->assertSame('pl', session('locale'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Panel')
            ->assertSee('Subskrypcje')
            ->assertSee('Dodaj subskrypcję');

        $this->assertSame('pl', App::getLocale());
    }

    public function test_locale_update_rejects_unsupported_locale(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('locale.update'), ['locale' => 'de'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('locale');

        $this->assertNull(session('locale'));
    }
}
