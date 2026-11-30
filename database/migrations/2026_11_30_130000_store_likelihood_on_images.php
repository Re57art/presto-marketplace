<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = ['adult', 'spoof', 'medical', 'violence', 'racy'];

    private const ICONS = [
        0 => 'text-body-tertiary fa-solid fa-circle',
        1 => 'text-secondary fa-solid fa-circle-check',
        3 => 'text-warning fa-solid fa-circle-exclamation',
        5 => 'text-danger fa-solid fa-circle-minus',
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $column) {
            foreach (self::ICONS as $value => $icon) {
                DB::table('images')->where($column, $icon)->update([$column => (string) $value]);
            }
        }

        Schema::table('images', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                $table->unsignedTinyInteger($column)->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            foreach (self::COLUMNS as $column) {
                $table->string($column)->nullable()->change();
            }
        });

        foreach (self::COLUMNS as $column) {
            foreach (self::ICONS as $value => $icon) {
                DB::table('images')->where($column, (string) $value)->update([$column => $icon]);
            }
        }
    }
};
