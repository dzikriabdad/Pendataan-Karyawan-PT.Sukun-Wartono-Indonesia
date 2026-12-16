<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departemen', function (Blueprint $table) {
            if (!Schema::hasColumn('departemen', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('nama_departemen');
            }
            if (!Schema::hasColumn('departemen', 'updated_by')) {
                $table->string('updated_by', 100)->nullable()->after('is_active');
            }
        });

        Schema::table('unit_organisasi', function (Blueprint $table) {
            if (!Schema::hasColumn('unit_organisasi', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('nama_unit');
            }
            if (!Schema::hasColumn('unit_organisasi', 'updated_by')) {
                $table->string('updated_by', 100)->nullable()->after('is_active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('departemen', function (Blueprint $table) {
            $cols = array_filter(['is_active', 'updated_by'], fn ($c) => Schema::hasColumn('departemen', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('unit_organisasi', function (Blueprint $table) {
            $cols = array_filter(['is_active', 'updated_by'], fn ($c) => Schema::hasColumn('unit_organisasi', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
