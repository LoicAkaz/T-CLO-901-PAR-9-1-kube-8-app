<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRentalsTable extends Migration
{
    public function up()
    {
        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // restrict: an item with rental history cannot be deleted by accident
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('pending'); // pending|approved|active|returned|rejected|cancelled
            $table->decimal('daily_rate', 10, 2); // price snapshot when requested
            $table->decimal('total_price', 12, 2);
            $table->text('notes')->nullable();       // customer message
            $table->text('staff_note')->nullable();  // staff comment (e.g. rejection reason)
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();

            $table->index(['equipment_id', 'status', 'start_date', 'end_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('rentals');
    }
}
