<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLineAccountsTable extends Migration
{
    /**
     * บัญชี LINE ที่ผูกกับสมาชิก (สมาชิกหนึ่งคนผูกได้หลายบัญชี และ LINE หนึ่งบัญชีผูกได้หลายสมาชิก เช่น สมัครแทนครอบครัว)
     */
    public function up(): void
    {
        if (!Schema::hasTable('line_accounts')) {
            Schema::create('line_accounts', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('member_id')->index();
                $table->string('line_user_id', 64)->index();
                $table->timestamps();

                $table->unique(['member_id', 'line_user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('line_accounts');
    }
}
