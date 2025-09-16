<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'payout_method')) {
                $table->string('payout_method')->nullable();
            }
            if (!Schema::hasColumn('users', 'payout_account')) {
                $table->string('payout_account')->nullable();
            }
            if (!Schema::hasColumn('users', 'payout_name')) {
                $table->string('payout_name')->nullable();
            }
            if (!Schema::hasColumn('users', 'bank_name')) {
                $table->string('bank_name')->nullable();
            }
            if (!Schema::hasColumn('users', 'bank_branch')) {
                $table->string('bank_branch')->nullable();
            }
            if (!Schema::hasColumn('users', 'paynow_email')) {
                $table->string('paynow_email')->nullable();
            }
            if (!Schema::hasColumn('users', 'paypal_email')) {
                $table->string('paypal_email')->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'payout_method',
                'payout_account',
                'payout_name',
                'bank_name',
                'bank_branch',
                'paynow_email',
                'paypal_email'
            ]);
        });
    }
};