<?php

namespace App\Policies;

use App\Models\ResearchProject;
use App\Models\User;

class ResearchProjectPolicy
{
    public const READ_ROLES = ['owner', 'editor', 'viewer', 'supervisor'];

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ResearchProject $researchProject): bool
    {
        return ! $researchProject->trashed() && $researchProject->status !== 'archived' && ($this->isOwner($user, $researchProject)
            || $this->hasActiveRole($user, $researchProject, self::READ_ROLES));
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, ResearchProject $researchProject): bool
    {
        return ! $researchProject->trashed() && $researchProject->status !== 'archived' && ($this->isOwner($user, $researchProject)
            || $this->hasActiveRole($user, $researchProject, ['editor']));
    }

    public function updateCloudConsent(User $user, ResearchProject $researchProject): bool
    {
        return ! $researchProject->trashed() && $researchProject->status !== 'archived' && $this->isOwner($user, $researchProject);
    }

    public function delete(User $user, ResearchProject $researchProject): bool
    {
        return ! $researchProject->trashed() && $researchProject->status !== 'archived' && $this->isOwner($user, $researchProject);
    }

    public function restore(User $user, ResearchProject $researchProject): bool
    {
        return false;
    }

    public function forceDelete(User $user, ResearchProject $researchProject): bool
    {
        return false;
    }

    private function isOwner(User $user, ResearchProject $project): bool
    {
        return $project->owner_id === $user->id;
    }

    private function hasActiveRole(User $user, ResearchProject $project, array $roles): bool
    {
        return $project->members()->where('user_id', $user->id)
            ->whereNotNull('joined_at')
            ->whereIn('role', $roles)
            ->exists();
    }
}
