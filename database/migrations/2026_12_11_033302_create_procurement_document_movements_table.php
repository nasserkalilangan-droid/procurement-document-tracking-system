<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('procurement_document_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procurement_document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('forwarded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('forwarded_by_name');
            $table->string('forwarded_by_office')->nullable();
            $table->foreignId('forwarded_to_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('forwarded_to_name');
            $table->string('forwarded_to_office')->nullable();
            $table->string('workflow_status', 40);
            $table->string('status', 30)->default('awaiting_receipt');
            $table->text('forward_notes');
            $table->timestamp('forwarded_at');
            $table->foreignId('received_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('received_by_name')->nullable();
            $table->string('received_by_office')->nullable();
            $table->text('receive_notes')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->index(['procurement_document_id', 'forwarded_at'], 'pdm_document_forwarded_idx');
            $table->index(['forwarded_to_id', 'status'], 'pdm_recipient_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('procurement_document_movements');
    }
};
