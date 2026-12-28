<?php

namespace App\Services;

use App\Models\User;

/**
 * Deletes an account with everything that belongs to it. The database rows cascade
 * (also an owned family group), the cover files do not.
 */
class AccountDeletionService
{
    public function __construct(private CoverImageService $covers)
    {
    }

    public function delete(User $user): void
    {
        $coverPaths = $this->covers->pathsForBooks($user->books()->pluck('id'));
        $user->delete();
        $this->covers->deleteUnused($coverPaths);
    }

    /**
     * Without an admin nobody could manage the instance any more
     */
    public function isLastAdmin(User $user): bool
    {
        return $user->is_admin && User::where('is_admin', true)->whereKeyNot($user->id)->doesntExist();
    }
}
