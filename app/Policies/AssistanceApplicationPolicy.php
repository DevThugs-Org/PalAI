<?php

namespace App\Policies;

use App\Models\AssistanceApplication;
use App\Models\User;

class AssistanceApplicationPolicy
{
    public function view(User $user, AssistanceApplication $record): bool
    {
        return $this->manage($user, $record) || ($this->review($user, $record) && $record->status->value !== 'draft');
    }

    public function manage(User $user, AssistanceApplication $record): bool
    {
        return $user->role->name === 'farmer' && $record->user_id === $user->id;
    }

    public function update(User $user, AssistanceApplication $record): bool
    {
        return $this->manage($user, $record) && $record->editable();
    }

    public function review(User $user, AssistanceApplication $record): bool
    {
        return $user->role->name === 'admin';
    }
}
