<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_tags(): void
    {
        $this->get(route('tags.index'))->assertRedirect(route('login'));
        $this->get(route('tags.create'))->assertRedirect(route('login'));
    }

    public function test_unverified_users_cannot_access_tags(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('tags.index'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_user_can_create_a_tag(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('tags.store'), [
            'name' => '  work  ',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('tags.index'));

        $this->assertDatabaseHas('tags', [
            'user_id' => $user->id,
            'name' => 'work',
        ]);
    }

    public function test_tag_name_must_be_unique_per_user(): void
    {
        $user = User::factory()->create();
        Tag::factory()->for($user)->create(['name' => 'software']);

        $response = $this->actingAs($user)->post(route('tags.store'), [
            'name' => 'software',
        ]);

        $response->assertSessionHasErrors(['name']);
        $this->assertSame(1, $user->tags()->count());
    }

    public function test_different_users_can_reuse_the_same_tag_name(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        Tag::factory()->for($userA)->create(['name' => 'software']);

        $response = $this->actingAs($userB)->post(route('tags.store'), [
            'name' => 'software',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('tags.index'));

        $this->assertDatabaseHas('tags', [
            'user_id' => $userB->id,
            'name' => 'software',
        ]);
    }

    public function test_user_can_update_their_tag(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->for($user)->create(['name' => 'old']);

        $response = $this->actingAs($user)->put(route('tags.update', $tag), [
            'name' => 'new',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('tags.index'));

        $this->assertSame('new', $tag->fresh()->name);
    }

    public function test_user_cannot_update_another_users_tag(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->create(['name' => 'foreign']);

        $response = $this->actingAs($user)->put(route('tags.update', $tag), [
            'name' => 'hacked',
        ]);

        $response->assertForbidden();
        $this->assertSame('foreign', $tag->fresh()->name);
    }

    public function test_user_can_delete_their_tag(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->for($user)->create();

        $response = $this->actingAs($user)->delete(route('tags.destroy', $tag));

        $response->assertRedirect(route('tags.index'));
        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
    }

    public function test_user_cannot_delete_another_users_tag(): void
    {
        $user = User::factory()->create();
        $tag = Tag::factory()->create();

        $response = $this->actingAs($user)->delete(route('tags.destroy', $tag));

        $response->assertForbidden();
        $this->assertDatabaseHas('tags', ['id' => $tag->id]);
    }
}
