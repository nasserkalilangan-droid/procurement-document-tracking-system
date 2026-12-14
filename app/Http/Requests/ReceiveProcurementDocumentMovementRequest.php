<?php

namespace App\Http\Requests;

use App\Models\ProcurementDocument;
use App\Models\ProcurementDocumentMovement;
use Illuminate\Foundation\Http\FormRequest;

class ReceiveProcurementDocumentMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document');
        $movement = $this->route('movement');

        return $document instanceof ProcurementDocument
            && $movement instanceof ProcurementDocumentMovement
            && $movement->procurement_document_id === $document->id
            && ($this->user()?->can('receiveMovement', [$document, $movement]) ?? false);
    }

    public function rules(): array
    {
        return [
            'remarks' => ['required', 'string', 'max:5000'],
        ];
    }
}
