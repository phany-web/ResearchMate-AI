<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\ResearchProject;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user, ResearchProject $project): bool
    {
        return ! $project->trashed() && $project->status !== 'archived' && (new ResearchProjectPolicy)->view($user, $project);
    }

    public function view(User $user, Document $document): bool
    {
        $project = $document->project;
        return ! $document->trashed() && $project !== null && $this->viewAny($user, $project);
    }

    public function create(User $user, ResearchProject $project): bool
    {
        return ! $project->trashed() && $project->status !== 'archived' && (new ResearchProjectPolicy)->update($user, $project);
    }

    public function update(User $user, Document $document): bool { return false; }
    public function delete(User $user, Document $document): bool { return false; }
    public function restore(User $user, Document $document): bool { return false; }
    public function forceDelete(User $user, Document $document): bool { return false; }
}
