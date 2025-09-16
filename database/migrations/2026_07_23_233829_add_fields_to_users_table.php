<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            // ----- Basic fields (added only if missing) -----
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role')->default('customer')->after('email');
            }
            if (!Schema::hasColumn('users', 'country')) {
                $table->string('country')->nullable()->after('role');
            }
            if (!Schema::hasColumn('users', 'city')) {
                $table->string('city')->nullable()->after('country');
            }
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone')->nullable()->after('city');
            }
            if (!Schema::hasColumn('users', 'store_name')) {
                $table->string('store_name')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('users', 'store_description')) {
                $table->text('store_description')->nullable()->after('store_name');
            }
            if (!Schema::hasColumn('users', 'verified')) {
                $table->boolean('verified')->default(false)->after('store_description');
            }
            if (!Schema::hasColumn('users', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('verified');
            }
            if (!Schema::hasColumn('users', 'profile_image')) {
                $table->string('profile_image')->nullable()->after('verified_at');
            }

            // ----- Payment fields (added only if missing) -----
            if (!Schema::hasColumn('users', 'payout_method')) {
                $table->string('payout_method')->nullable()->after('profile_image');
            }
            if (!Schema::hasColumn('users', 'payout_account')) {
                $table->string('payout_account')->nullable()->after('payout_method');
            }
            if (!Schema::hasColumn('users', 'payout_name')) {
                $table->string('payout_name')->nullable()->after('payout_account');
            }
            if (!Schema::hasColumn('users', 'bank_name')) {
                $table->string('bank_name')->nullable()->after('payout_name');
            }
            if (!Schema::hasColumn('users', 'bank_branch')) {
                $table->string('bank_branch')->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('users', 'paynow_email')) {
                $table->string('paynow_email')->nullable()->after('bank_branch');
            }
            if (!Schema::hasColumn('users', 'paypal_email')) {
                $table->string('paypal_email')->nullable()->after('paynow_email');
            }
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role', 'country', 'city', 'phone',
                'store_name', 'store_description',
                'verified', 'verified_at', 'profile_image',
                'payout_method', 'payout_account', 'payout_name',
                'bank_name', 'bank_branch', 'paynow_email', 'paypal_email'
            ]);
        });
    }
};