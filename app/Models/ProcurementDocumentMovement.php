<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementDocumentMovement extends Model
{
    protected $fillable = [
        'procurement_document_id',
        'forwarded_by_id',
        'forwarded_by_name',
        'forwarded_by_office',
        'forwarded_to_id',
        'forwarded_to_name',
        'forwarded_to_office',
        'workflow_status',
        'status',
        'forward_notes',
        'forwarded_at',
        'received_by_id',
        'received_by_name',
        'received_by_office',
        'receive_notes',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'forwarded_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ProcurementDocument::class, 'procurement_document_id');
    }

    public function forwarder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'forwarded_by_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'forwarded_to_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_id');
    }
}
