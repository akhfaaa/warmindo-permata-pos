<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_menu_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role', 40)->unique();
            $table->json('allowed_menus');
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        $now = now();
        foreach (User::DEFAULT_ROLE_MENUS as $role => $menus) {
            DB::table('role_menu_permissions')->updateOrInsert(
                ['role' => $role],
                [
                    'allowed_menus' => json_encode(array_values($menus)),
                    'deleted_at'    => null,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_menu_permissions');
    }
};
