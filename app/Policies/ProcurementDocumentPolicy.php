<?php

namespace App\Policies;

use App\Models\ProcurementDocument;
use App\Models\ProcurementDocumentMovement;
use App\Models\User;
use App\UserRole;

class ProcurementDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, ProcurementDocument $procurementDocument): bool
    {
        return $user->is_active && (
            $user->role !== UserRole::EndUser->value()
            || $procurementDocument->submitted_by === $user->id
        );
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(
            UserRole::Administrator->value(),
            UserRole::EndUser->value(),
        );
    }

    public function update(User $user, ProcurementDocument $procurementDocument): bool
    {
        return $user->is_active
            && in_array($procurementDocument->status, ['incomplete', 'for_correction', 'returned_to_end_user'], true)
            && (
                $user->role === UserRole::Administrator->value()
                || ($user->role === UserRole::EndUser->value() && $procurementDocument->submitted_by === $user->id)
            );
    }

    public function receive(User $user, ProcurementDocument $document): bool
    {
        return $user->is_active && $user->hasAnyRole(UserRole::Administrator->value(), UserRole::Receiving->value());
    }

    public function verify(User $user, ProcurementDocument $document): bool
    {
        return $user->is_active && $user->hasAnyRole(
            UserRole::Administrator->value(),
            UserRole::Receiving->value(),
            UserRole::Procurement->value(),
        );
    }

    public function route(User $user, ProcurementDocument $document): bool
    {
        return $user->is_active && $user->hasAnyRole(UserRole::Administrator->value(), UserRole::Procurement->value());
    }

    public function forward(User $user, ProcurementDocument $document): bool
    {
        return $user->is_active
            && $user->approval_status === 'approved'
            && $user->hasAnyRole(
                UserRole::Administrator->value(),
                UserRole::Receiving->value(),
                UserRole::Procurement->value(),
                UserRole::BacTwg->value(),
                UserRole::Approver->value(),
                UserRole::SupplyRecords->value(),
            )
            && ! in_array($document->status, ['completed', 'archived', 'rejected'], true);
    }

    public function receiveMovement(
        User $user,
        ProcurementDocument $document,
        ProcurementDocumentMovement $movement,
    ): bool {
        return $user->is_active
            && $user->approval_status === 'approved'
            && $movement->procurement_document_id === $document->id
            && $movement->forwarded_to_id === $user->id
            && $movement->status === 'awaiting_receipt';
    }

    public function process(User $user, ProcurementDocument $document): bool
    {
        return $this->route($user, $document);
    }

    public function evaluate(User $user, ProcurementDocument $document): bool
    {
        return $user->is_active && $user->hasAnyRole(UserRole::Administrator->value(), UserRole::BacTwg->value());
    }

    public function award(User $user, ProcurementDocument $document): bool
    {
        return $user->is_active && $user->hasAnyRole(UserRole::Administrator->value(), UserRole::Approver->value());
    }

    public function contract(User $user, ProcurementDocument $document): bool
    {
        return $this->route($user, $document);
    }

    public function delivery(User $user, ProcurementDocument $document): bool
    {
        return $user->is_active && $user->hasAnyRole(
            UserRole::Administrator->value(),
            UserRole::SupplyRecords->value(),
        );
    }

    public function complete(User $user, ProcurementDocument $document): bool
    {
        return $this->delivery($user, $document);
    }

    public function archive(User $user, ProcurementDocument $document): bool
    {
        return $this->delivery($user, $document);
    }

    public function resubmit(User $user, ProcurementDocument $document): bool
    {
        return $this->update($user, $document);
    }
}
