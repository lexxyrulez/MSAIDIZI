<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('helpers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('birth_year');
            $table->string('region', 40);
            $table->string('area', 100);
            $table->json('skills');
            $table->unsignedTinyInteger('experience')->default(0);
            $table->string('education', 20)->nullable();
            $table->string('stay', 10);
            $table->unsignedInteger('salary')->nullable();
            $table->text('about')->nullable();
            $table->json('photos');
            $table->string('letter');
            $table->string('leader_name', 100);
            $table->string('leader_title', 20);
            $table->string('leader_phone', 15);
            $table->string('parent_name', 100);
            $table->string('parent_relation', 20);
            $table->string('parent_phone', 15);
            $table->string('letter_status', 10)->default('pending');
            $table->string('letter_note', 300)->nullable();
            $table->timestamp('leader_called_at')->nullable();
            $table->timestamp('parent_called_at')->nullable();
            $table->text('check_note')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->boolean('available')->default(true);
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
            $table->index(['letter_status', 'available', 'region']);
        });

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('helper_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['helper_id', 'user_id']);
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reported_id')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 20);
            $table->string('details', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('helpers');
    }
};
