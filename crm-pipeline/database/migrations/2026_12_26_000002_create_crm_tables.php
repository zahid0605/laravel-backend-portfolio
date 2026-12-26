<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id(); $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('company'); $table->string('contact_name'); $table->string('contact_email');
            $table->string('stage')->default('new'); $table->unsignedBigInteger('estimated_value_cents')->default(0);
            $table->text('notes')->nullable(); $table->timestamps();
            $table->index(['owner_id', 'stage', 'id']);
        });
        Schema::create('lead_activities', function (Blueprint $table) {
            $table->id(); $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('from_stage')->nullable(); $table->string('to_stage');
            $table->text('reason')->nullable(); $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('lead_activities'); Schema::dropIfExists('leads'); }
};
