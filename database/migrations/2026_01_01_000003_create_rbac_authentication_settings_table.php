<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Resolve the target table name.
     */
    protected function getTableName(): string
    {
        return config('rbac-suite.tables.authentication_settings', 'authentication_settings');
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tableName = $this->getTableName();

        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->string('auth_code', 50)->unique();
                $table->string('auth_name', 100);
                $table->boolean('is_enabled')->default(1);
                $table->integer('otp_attempt')->nullable();
                $table->integer('otp_reset_time')->nullable();
                $table->integer('otp_expiry_time')->nullable();
                $table->boolean('is_active')->nullable()->default(1);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableName = $this->getTableName();

        Schema::dropIfExists($tableName);
    }
};
