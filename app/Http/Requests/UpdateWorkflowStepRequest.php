<?php

namespace App\Http\Requests;

use App\Models\ProcurementDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkflowStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document');
        $step = (string) $this->route('step');

        return $document instanceof ProcurementDocument
            && in_array($step, [
                'receive',
                'verify',
                'route',
                'process',
                'evaluate',
                'award',
                'contract',
                'delivery',
                'complete',
                'archive',
            ], true)
            && ($this->user()?->can($step, $document) ?? false);
    }

    public function rules(): array
    {
        $step = (string) $this->route('step');

        $rules = match ($step) {
            'receive' => [
                'notes' => ['nullable', 'string', 'max:5000'],
            ],
            'verify' => [
                'verification_status' => ['required', Rule::in(['complete', 'incomplete', 'for_correction', 'returned_to_end_user'])],
                'notes' => ['required', 'string', 'max:5000'],
            ],
            'route' => [
                'routed_to' => ['required', 'string', 'max:255'],
                'notes' => ['required', 'string', 'max:5000'],
            ],
            'process' => [
                'procurement_method' => ['required', 'string', 'max:100'],
                'notes' => ['required', 'string', 'max:5000'],
            ],
            'evaluate' => [
                'evaluation_findings' => ['required', 'string', 'max:10000'],
                'evaluation_recommendation' => ['required', 'string', 'max:10000'],
                'notes' => ['nullable', 'string', 'max:5000'],
            ],
            'award' => [
                'award_decision' => ['required', Rule::in(['approved', 'rejected'])],
                'award_reference' => ['required_if:award_decision,approved', 'nullable', 'string', 'max:150'],
                'awarded_at' => ['required_if:award_decision,approved', 'nullable', 'date'],
                'notes' => ['required', 'string', 'max:5000'],
            ],
            'contract' => [
                'contract_type' => ['required', Rule::in(['purchase_order', 'contract'])],
                'contract_reference' => ['required', 'string', 'max:150'],
                'contract_date' => ['required', 'date'],
                'contract_released_at' => ['required', 'date'],
                'notes' => ['nullable', 'string', 'max:5000'],
            ],
            'delivery' => [
                'delivery_status' => ['required', Rule::in(['accepted', 'partial', 'rejected'])],
                'delivered_at' => ['nullable', 'date'],
                'inspected_at' => ['required', 'date'],
                'notes' => ['required', 'string', 'max:5000'],
            ],
            'complete' => [
                'completion_confirmed' => ['accepted'],
                'notes' => ['required', 'string', 'max:5000'],
            ],
            'archive' => [
                'archive_reference' => ['required', 'string', 'max:150'],
                'notes' => ['nullable', 'string', 'max:5000'],
            ],
            default => [],
        };

        return $rules + [
            'attachments' => ['sometimes', 'array', 'max:10'],
            'attachments.*' => [
                'file',
                'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png',
                'extensions:pdf,doc,docx,xls,xlsx,jpg,jpeg,png',
                'max:15360',
            ],
        ];
    }
}
