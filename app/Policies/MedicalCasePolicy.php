<?php

namespace App\Policies;

use App\Models\MedicalCase;
use App\Models\User;

class MedicalCasePolicy
{
    private function staffMatchesTenant(User $user, MedicalCase $medicalCase): bool
    {
        if ($user->doctor_id !== null) {
            return (int) $user->doctor_id === (int) $medicalCase->doctor_id;
        }

        $current = currentDoctor();

        return $current === null || (int) $current->id === (int) $medicalCase->doctor_id;
    }

    public function view(User $user, MedicalCase $medicalCase): bool
    {
        return $user->id === $medicalCase->user_id
            || ($user->isClinicalStaff() && $this->staffMatchesTenant($user, $medicalCase));
    }

    public function download(User $user, MedicalCase $medicalCase): bool
    {
        return $this->view($user, $medicalCase);
    }

    public function create(User $user): bool
    {
        return $user->role === 'patient' || $user->isClinicalStaff();
    }

    public function updateDraft(User $user, MedicalCase $medicalCase): bool
    {
        return $user->id === $medicalCase->user_id && $medicalCase->isEditableDraft();
    }

    public function submitDraft(User $user, MedicalCase $medicalCase): bool
    {
        return $user->id === $medicalCase->user_id
            && in_array($medicalCase->status, [MedicalCase::STATUS_DRAFT, MedicalCase::STATUS_DOCUMENTS_REQUESTED], true);
    }

    public function submitTriage(User $user, MedicalCase $medicalCase): bool
    {
        return $user->id === $medicalCase->user_id
            && in_array($medicalCase->status, [
                MedicalCase::STATUS_DRAFT,
                MedicalCase::STATUS_DOCUMENTS_REQUESTED,
                MedicalCase::STATUS_PENDING_TRIAGE,
            ], true);
    }

    public function pay(User $user, MedicalCase $medicalCase): bool
    {
        return $user->id === $medicalCase->user_id && $medicalCase->isEligibleForPayment();
    }

    public function deleteDraft(User $user, MedicalCase $medicalCase): bool
    {
        return $user->id === $medicalCase->user_id
            && in_array($medicalCase->status, [MedicalCase::STATUS_DRAFT, MedicalCase::STATUS_DOCUMENTS_REQUESTED], true);
    }

    public function assistantVerifyIntake(User $user, MedicalCase $medicalCase): bool
    {
        return $user->isClinicalStaff()
            && $this->staffMatchesTenant($user, $medicalCase)
            && in_array($medicalCase->status, [
                MedicalCase::STATUS_DRAFT,
                MedicalCase::STATUS_DOCUMENTS_REQUESTED,
                MedicalCase::STATUS_PENDING_TRIAGE,
            ], true);
    }

    public function triage(User $user, MedicalCase $medicalCase): bool
    {
        return $user->isMedicalStaff()
            && $this->staffMatchesTenant($user, $medicalCase)
            && in_array($medicalCase->status, [
                MedicalCase::STATUS_DRAFT,
                MedicalCase::STATUS_DOCUMENTS_REQUESTED,
                MedicalCase::STATUS_PENDING_TRIAGE,
            ], true);
    }

    public function updateReport(User $user, MedicalCase $medicalCase): bool
    {
        return $user->isMedicalStaff() && $this->staffMatchesTenant($user, $medicalCase);
    }

    public function accessWorkspace(User $user, MedicalCase $medicalCase): bool
    {
        if (! $user->isMedicalStaff() || ! $this->staffMatchesTenant($user, $medicalCase)) {
            return false;
        }

        if ($medicalCase->assigned_doctor_id !== null && $medicalCase->assigned_doctor_id !== $user->id && ! $user->isAdmin()) {
            return false;
        }

        return $medicalCase->isPaidOrTriageApproved();
    }
}
