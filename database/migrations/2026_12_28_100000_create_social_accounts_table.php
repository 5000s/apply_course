<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSocialAccountsTable extends Migration
{
    /**
     * บัญชี Google/LINE ที่ผูกกับผู้ใช้ (users) สำหรับเข้าสู่ระบบโดยไม่ใช้รหัสผ่าน
     * ผู้ใช้หนึ่งคนผูกได้หลายบัญชี แต่บัญชีผู้ให้บริการหนึ่งบัญชีผูกได้กับผู้ใช้เพียงคนเดียว
     */
    public function up(): void
    {
        if (!Schema::hasTable('social_accounts')) {
            Schema::create('social_accounts', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('user_id')->index();
                $table->string('provider', 20);
                $table->string('provider_user_id', 191);
                $table->string('display_name')->nullable();
                $table->timestamps();

                $table->unique(['provider', 'provider_user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
    }
}
