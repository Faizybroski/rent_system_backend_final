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
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('location')->nullable();
            $table->string('property')->nullable();
            $table->string('full_address')->nullable();
            $table->string('suite')->nullable();
            $table->string('beds')->nullable();
            $table->string('baths')->nullable();
            $table->string('sf')->nullable();
            $table->string('parking_locker')->nullable();
            $table->string('balcony')->nullable();
            $table->string('onsite_property_management')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
