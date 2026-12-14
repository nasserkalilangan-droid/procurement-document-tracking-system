<?php

namespace App\Http\Requests;

use App\Models\ProcurementDocument;
use App\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ForwardProcurementDocumentMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document');

        return $document instanceof ProcurementDocument
            && ($this->user()?->can('forward', $document) ?? false);
    }

    public function rules(): array
    {
        $internalRoles = array_values(array_diff(
            array_keys(UserRole::options()),
            [UserRole::EndUser->value()],
        ));

        return [
            'recipient_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('is_active', true)
                    ->where('approval_status', 'approved')
                    ->whereIn('role', $internalRoles)
                    ->whereNotIn('id', [$this->user()?->id ?? 0]),
            ],
            'remarks' => ['required', 'string', 'max:5000'],
        ];
    }
}
