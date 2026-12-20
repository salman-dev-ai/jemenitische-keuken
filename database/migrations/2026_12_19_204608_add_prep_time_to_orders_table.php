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
        Schema::table('orders', function (Blueprint $table) {
            // مدة التجهيز المختارة (بالدقائق): 30 / 60 / وقت مخصص
            $table->unsignedSmallInteger('prep_minutes')->nullable()->after('locale');

            // وقت الجاهزية المتوقع (يُحسب عند الحفظ = وقت التعيين + المدة)
            $table->timestamp('estimated_ready_at')->nullable()->after('prep_minutes');

            // وقت الجاهزية الفعلي — يُضبط يدوياً بزر «Mark as Ready»
            $table->timestamp('ready_at')->nullable()->after('estimated_ready_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['prep_minutes', 'estimated_ready_at', 'ready_at']);
        });
    }
};
