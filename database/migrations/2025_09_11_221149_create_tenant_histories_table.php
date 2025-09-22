<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tenant_histories', function (Blueprint $table) {
            $table->id();
            $table->string('short_name')->unique();
            $table->string('leasing_out')->nullable();
            $table->string('leasing_agent')->nullable();
            $table->string('move_in_date')->nullable();
            $table->string('vacate_date')->nullable();
            $table->string('mra_agent')->nullable();
            $table->string('client_experience_specialist')->nullable();
            $table->string('dom')->nullable();
            $table->string('availability')->nullable();
            $table->string('ecc')->nullable();
            $table->string('parking_1')->nullable();
            $table->string('parking_2')->nullable();
            $table->string('locker_1')->nullable();
            $table->string('locker_2')->nullable();
            $table->text('a_list_comment')->nullable();
            $table->string('utilities')->nullable();
            $table->string('utilities_providers')->nullable();
            $table->string('client_experience_representative')->nullable();
            $table->string('rent_sf')->nullable();
            $table->string('mls_rent')->nullable();
            $table->string('mls_dom')->nullable();
            $table->string('mls')->nullable();
            $table->string('show_on_mls_date')->nullable();
            $table->string('suite_status')->nullable();
            $table->string('beds')->nullable();
            $table->string('baths')->nullable();
            $table->string('sf')->nullable();
            $table->longText('details_url')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenant_histories');
    }
};
