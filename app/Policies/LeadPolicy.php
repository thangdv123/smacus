<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

/**
 * Lead: admin thấy tất cả; sales_vi chỉ lead "vi"; sales_export chỉ lead "en". Chỉ admin được xóa.
 */
class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->canHandleLeadLocale($lead->locale);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Lead $lead): bool
    {
        return $user->canHandleLeadLocale($lead->locale);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
