<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProcurementDocument extends Model
{
    protected $fillable = [
        'reference_number',
        'title',
        'department',
        'document_type',
        'status',
        'submitted_by',
        'submitted_at',
        'tracking_number',
        'received_at',
        'verification_status',
        'verification_notes',
        'routed_to',
        'routing_notes',
        'procurement_method',
        'processing_notes',
        'evaluation_findings',
        'evaluation_recommendation',
        'award_decision',
        'award_reference',
        'awarded_at',
        'contract_type',
        'contract_reference',
        'contract_date',
        'contract_released_at',
        'delivery_status',
        'delivered_at',
        'inspected_at',
        'delivery_notes',
        'completed_at',
        'archive_reference',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'received_at' => 'datetime',
            'awarded_at' => 'date',
            'contract_date' => 'date',
            'contract_released_at' => 'date',
            'delivered_at' => 'date',
            'inspected_at' => 'date',
            'completed_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ProcurementDocumentEvent::class)->latest();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ProcurementDocumentAttachment::class)->latest();
    }

    public function movements(): HasMany
    {
        return $this->hasMany(ProcurementDocumentMovement::class)->oldest('forwarded_at');
    }
}
