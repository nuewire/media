<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $table = 'revisions';
        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('revisionable_type');
            $table->unsignedBigInteger('revisionable_id');
            $table->string('user_id', 64)->nullable();
            $table->string('key');
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->timestamps();
            $table->index(['revisionable_id', 'revisionable_type']);
        });
    }

    public function down(): void
    {
        // The revisions table can be shared by other models and packages.
        // It is intentionally not dropped by this package rollback.
    }
};
