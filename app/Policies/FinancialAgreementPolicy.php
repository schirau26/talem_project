<?php

namespace App\Policies;

use App\Models\FinancialAgreement;
use App\Models\User;

class FinancialAgreementPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, FinancialAgreement $financialAgreement): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, FinancialAgreement $financialAgreement): bool
    {
        return true;
    }

    public function delete(User $user, FinancialAgreement $financialAgreement): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }

    public function restore(User $user, FinancialAgreement $financialAgreement): bool
    {
        return false;
    }

    public function forceDelete(User $user, FinancialAgreement $financialAgreement): bool
    {
        return false;
    }
}
