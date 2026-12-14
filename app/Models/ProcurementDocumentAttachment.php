<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementDocumentAttachment extends Model
{
    protected $fillable = [
        'procurement_document_id',
        'uploaded_by',
        'category',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(ProcurementDocument::class, 'procurement_document_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
