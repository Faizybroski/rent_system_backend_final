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
        Schema::create('leasing_data', function (Blueprint $table) {
            $table->id();
            $table->string('ShortName')->unique();
            $table->date('MoveInDate')->nullable();
            $table->string('MARAgent')->nullable();
            $table->string('ClientExperienceSpecialist')->nullable();
            $table->string('LeasingAgent')->nullable();
            $table->string('Location')->nullable();
            $table->string('Property')->nullable();
            $table->string('Address')->nullable();
            $table->string('Suite')->nullable();
            $table->string('Beds')->nullable();
            $table->string('Baths')->nullable();
            $table->string('SF')->nullable();
            $table->string('ParkingLocker')->nullable();
            $table->string('Balcony')->nullable();
            $table->string('Rent')->nullable();
            $table->string('RentPerSF')->nullable();
            $table->date('VacateDate')->nullable();
            $table->date('Availability')->nullable();
            $table->date('ShowOnMLSDate')->nullable();
            $table->string('SuiteStatus')->nullable();
            $table->string('ECC')->nullable();
            $table->string('Parking1')->nullable();
            $table->string('Parking2')->nullable();
            $table->string('Locker1')->nullable();
            $table->string('Locker2')->nullable();
            $table->text('AListComment')->nullable();
            $table->string('leasing_status')->default('leasing');
            $table->date('date_uploaded')->nullable();
            $table->string("LeaseSignDate")->nullable();
            $table->longText("leasing_rep_1")->nullable();
            $table->longText("leasing_rep_2")->nullable();
            $table->integer('availability_days')->default(0);
            $table->date('last_increment_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leasing_data');
    }
};
