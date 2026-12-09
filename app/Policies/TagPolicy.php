<?php

namespace App\Policies;

use App\Models\Tag;
use App\Models\User;

class TagPolicy
{
    /**
     * Determine whether the user can see the tags list.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the tag.
     */
    public function view(User $user, Tag $tag): bool
    {
        return $this->owns($user, $tag);
    }

    /**
     * Determine whether the user can create tags.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the tag.
     */
    public function update(User $user, Tag $tag): bool
    {
        return $this->owns($user, $tag);
    }

    /**
     * Determine whether the user can delete the tag.
     */
    public function delete(User $user, Tag $tag): bool
    {
        return $this->owns($user, $tag);
    }

    private function owns(User $user, Tag $tag): bool
    {
        return $user->id === $tag->user_id;
    }
}
