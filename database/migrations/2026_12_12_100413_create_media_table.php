<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('disk', 30)->default('media');
            $table->string('directory');            // vd: 2026/12
            $table->string('filename');             // vd: tam-op-nano.webp
            $table->string('original_name');        // tên file lúc upload
            $table->string('title')->nullable();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');     // byte
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            // Các kích thước đã sinh: {"thumb": "2026/12/x-300.webp", ...}
            $table->json('variants')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('mime_type');
            $table->index('created_at');
        });

        Schema::create('media_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('alt')->nullable();
            $table->timestamps();

            $table->unique(['media_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_translations');
        Schema::dropIfExists('media');
    }
};
