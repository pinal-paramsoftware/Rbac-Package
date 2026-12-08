<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Parth\LaravelRbacSuite\Support\SchemaTracker;
use Parth\LaravelRbacSuite\Facades\RbacSuite;

return new class extends Migration
{
    /**
     * Resolve the target table name.
     */
    protected function getTableName(): string
    {
        return config('rbac-suite.tables.user_two_factor', 'user_two_factor');
    }

    /**
     * Resolve the target users table name.
     */
    protected function getUsersTable(): string
    {
        $userModel = RbacSuite::userModel();
        if ($userModel && class_exists($userModel)) {
            return (new $userModel)->getTable();
        }

        return config('rbac-suite.tables.users', 'users');
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tableName = $this->getTableName();
        $usersTable = $this->getUsersTable();

        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) use ($usersTable) {
                $table->id();
                // one 2FA row per user
                $table->foreignId('user_id')->unique()->constrained($usersTable)->cascadeOnDelete();
                // text: the encrypted 2FA secret is longer than 100 characters
                $table->text('secret_key')->nullable();
                $table->boolean('is_enabled')->default(0);
                $table->boolean('is_active')->nullable()->default(1);
                $table->boolean('is_setup_completed')->default(0)->nullable();
                $table->unsignedBigInteger('last_verified_window')->nullable();
                $table->timestamps();
            });

            SchemaTracker::recordCreatedTable($tableName);
        }
    }

    /**
     * Reverse the migrations safely.
     */
    public function down(): void
    {
        $tableName = $this->getTableName();

        if (SchemaTracker::wasCreatedByPackage('table', $tableName)) {
            Schema::dropIfExists($tableName);
            SchemaTracker::forgetTrackedItem('table', $tableName);
        }

        SchemaTracker::dropManifestIfEmpty();
    }
};
