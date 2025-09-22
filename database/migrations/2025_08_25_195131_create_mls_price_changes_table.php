<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateMlsPriceChangesTable extends Migration
{
    public function up()
    {
        Schema::create('mls_price_changes', function (Blueprint $table) {
            $table->id();
            $table->string('mls_number');
            $table->string('address')->nullable();
            $table->decimal('old_rent', 10, 2);
            $table->decimal('new_rent', 10, 2);
            $table->string('listing_url')->nullable();
            $table->timestamp('changed_at')->useCurrent();
            $table->timestamps();
        });
    }
    public function down()
    {
        Schema::dropIfExists('mls_price_changes');
    }
}
