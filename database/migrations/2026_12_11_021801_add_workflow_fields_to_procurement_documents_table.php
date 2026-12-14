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
        Schema::table('procurement_documents', function (Blueprint $table) {
            $table->string('tracking_number')->nullable()->unique();
            $table->timestamp('received_at')->nullable();
            $table->string('verification_status', 30)->nullable();
            $table->text('verification_notes')->nullable();
            $table->string('routed_to')->nullable();
            $table->text('routing_notes')->nullable();
            $table->string('procurement_method')->nullable();
            $table->text('processing_notes')->nullable();
            $table->longText('evaluation_findings')->nullable();
            $table->longText('evaluation_recommendation')->nullable();
            $table->string('award_decision', 30)->nullable();
            $table->string('award_reference')->nullable();
            $table->date('awarded_at')->nullable();
            $table->string('contract_type', 30)->nullable();
            $table->string('contract_reference')->nullable();
            $table->date('contract_date')->nullable();
            $table->date('contract_released_at')->nullable();
            $table->string('delivery_status', 30)->nullable();
            $table->date('delivered_at')->nullable();
            $table->date('inspected_at')->nullable();
            $table->text('delivery_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('archive_reference')->nullable();
            $table->timestamp('archived_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('procurement_documents', function (Blueprint $table) {
            $table->dropUnique(['tracking_number']);
            $table->dropColumn([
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
            ]);
        });
    }
};
