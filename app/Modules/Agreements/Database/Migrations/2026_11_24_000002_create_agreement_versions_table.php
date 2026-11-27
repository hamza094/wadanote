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
        Schema::create('agreement_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agreement_id')->constrained('agreements');
            $table->unsignedInteger('version_number');
            $table->unsignedBigInteger('amount');
            $table->char('currency', 3);
            $table->date('due_date')->nullable();
            $table->text('repayment_terms')->nullable();
            $table->string('status')->default('proposed')->index();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['agreement_id', 'version_number']);
        });

        Schema::table('agreements', function (Blueprint $table) {
            $table->foreign('current_version_id')
                ->references('id')
                ->on('agreement_versions')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agreements', function (Blueprint $table) {
            $table->dropForeign(['current_version_id']);
        });

        Schema::dropIfExists('agreement_versions');
    }
};
