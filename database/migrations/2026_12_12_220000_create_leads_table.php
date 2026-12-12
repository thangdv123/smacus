<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Module 12 — Lead & yêu cầu báo giá (CLAUDE.md mục 6).
     */
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 5)->default('vi');
            $table->string('type', 20)->default('quote');      // App\Enums\LeadType
            $table->string('status', 20)->default('new');      // App\Enums\LeadStatus
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();                 // ghi chú nội bộ

            // Thông tin khách
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('company_website')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('country', 100)->nullable();
            $table->string('province_state', 100)->nullable();

            // Yêu cầu
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_interest')->nullable();
            $table->string('quantity', 100)->nullable();
            $table->string('destination_port', 150)->nullable();
            $table->string('incoterm', 20)->nullable();
            $table->text('message')->nullable();
            $table->boolean('consent')->default(false);

            // Nguồn (chỉ xem)
            $table->string('source_url', 2048)->nullable();
            $table->string('referrer', 2048)->nullable();
            $table->string('utm_source')->nullable();
            $table->string('utm_medium')->nullable();
            $table->string('utm_campaign')->nullable();
            $table->string('gclid')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 1024)->nullable();

            $table->timestamp('quoted_at')->nullable();        // tự ghi khi chuyển sang "Đã gửi báo giá"
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['locale', 'type']);
        });

        // File khách gửi kèm: lưu ở disk riêng tư (storage/app/private), KHÔNG vào thư viện media công khai.
        Schema::create('lead_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('disk', 50)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_attachments');
        Schema::dropIfExists('leads');
    }
};
