<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Các khối nội dung lặp lại trên trang chủ: quy trình, vì sao chọn, khách hàng nói gì, đối tác.
        Schema::create('home_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->index(); // App\Enums\HomeBlockType
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('icon', 30)->nullable(); // icon có sẵn khi không có ảnh
            $table->string('link_url', 500)->nullable(); // website đối tác
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('home_block_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('home_block_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5)->index();
            $table->string('title', 150);
            $table->string('subtitle', 150)->nullable();
            $table->text('content')->nullable();

            $table->unique(['home_block_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_block_translations');
        Schema::dropIfExists('home_blocks');
    }
};
