<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        
        if (!Schema::hasTable('users')) {
            return;
        }
        

        $columnInfo = DB::select("SHOW COLUMNS FROM users WHERE Field = 'id'");
        if (empty($columnInfo)) {
            return;
        }
        
        $columnType = $columnInfo[0]->Type ?? '';

        if (str_contains($columnType, 'char(36)') || str_contains($columnType, 'varchar(36)')) {
            return;
        }

        Schema::dropIfExists('users');
        
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->enum('role', ['admin', 'user'])->default('user');
            $table->string('last_login_ip')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('email');
            $table->index('role');
        });
    }

    public function down(): void
    {
    }
};
