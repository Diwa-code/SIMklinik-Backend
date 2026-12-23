<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserRepository
{
    public function query(): Builder
    {
        return User::query();
    }

    public function update(User $user, array $attributes): bool
    {
        return $user->update($attributes);
    }

    public function refresh(User $user): ?User
    {
        return $user->fresh();
    }

    public function find(string $id): ?User
    {
        return User::find($id);
    }
}
