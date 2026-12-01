<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStockMovementsTable extends Migration
{
    public function up()
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->string('type', 10); // in | out | adjust
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('balance_after');
            $table->string('reference')->nullable(); // site, supplier, PO number...
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['equipment_id', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('stock_movements');
    }
}
