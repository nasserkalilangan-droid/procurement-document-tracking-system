<?php

namespace App\Http\Requests;

use App\Models\ProcurementDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProcurementDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document');

        return $document instanceof ProcurementDocument
            ? $this->user()?->can('update', $document) ?? false
            : ($this->user()?->can('create', ProcurementDocument::class) ?? false);
    }

    public function rules(): array
    {
        return [
            'reference_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('procurement_documents', 'reference_number')->ignore($this->route('document')?->id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'department' => ['required', 'string', 'max:255'],
            'document_type' => ['required', 'string', 'max:100'],
            'submission_notes' => ['nullable', 'string', 'max:5000'],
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
