<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInventoryLocationsTables extends Migration
{
  /**
   * Run the migrations.
   *
   * @return void
   */
  public function up()
  {
    Schema::create('inventory_locations', function (Blueprint $table) {
      $table->id();
      $table->foreignId('parent_id')->nullable()->constrained('inventory_locations')->restrictOnDelete();
      $table->string('title');
      $table->timestamps();
    });

    Schema::create('inventory_item_locations', function (Blueprint $table) {
      $table->id();
      $table->foreignId('location_id')->constrained('inventory_locations')->restrictOnDelete();
      $table->string('item_type');
      $table->unsignedBigInteger('item_id');
      $table->unique(['item_type', 'item_id', 'location_id']);
    });
  }

  /**
   * Reverse the migrations.
   *
   * @return void
   */
  public function down()
  {
    Schema::dropIfExists('inventory_item_locations');
    Schema::dropIfExists('inventory_locations');
  }
}
