<?php

namespace App\Policies;

use App\Models\Teacher;
use App\Models\User;

class TeacherPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Teacher $teacher): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Teacher $teacher): bool
    {
        return true;
    }

    public function delete(User $user, Teacher $teacher): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }

    public function restore(User $user, Teacher $teacher): bool
    {
        return false;
    }

    public function forceDelete(User $user, Teacher $teacher): bool
    {
        return false;
    }
}
