<?php

namespace App\Policies;

use App\Models\DocumentSubmission;
use App\Models\User;

class DocumentPolicy
{
    public function view(User $user, DocumentSubmission $submission): bool
    {
        return $user->id === $submission->user_id;
    }

    public function download(User $user, DocumentSubmission $submission): bool
    {
        return $user->id === $submission->user_id;
    }

    public function update(User $user, DocumentSubmission $submission): bool
    {
        return $user->id === $submission->user_id;
    }

    public function delete(User $user, DocumentSubmission $submission): bool
    {
        return $user->id === $submission->user_id;
    }

    public function manageTemplates(User $user): bool
    {
        // Os modelos são pessoais; a propriedade é verificada no controller.
        return $user->exists;
    }
}
