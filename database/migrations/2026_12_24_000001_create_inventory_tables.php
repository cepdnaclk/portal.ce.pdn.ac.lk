<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInventoryTables extends Migration
{
  /**
   * Run the migrations.
   *
   * @return void
   */
  public function up()
  {
    foreach (['component_types', 'consumable_types', 'equipment_types'] as $name) {
      Schema::create($name, function (Blueprint $table) use ($name) {
        $table->id()->startingValue(10);
        $table->foreignId('parent_id')->nullable()->constrained($name)->restrictOnDelete();
        $table->string('title');
        $table->string('subtitle')->nullable();
        $table->text('description')->nullable();
        $table->string('thumb')->nullable();
        $table->timestamps();
      });
    }

    $this->createItemTable('component_items', 'component_types', function (Blueprint $table) {
      $table->string('brand')->nullable();
      $table->string('productCode')->nullable();
      $table->text('description')->nullable();
      $table->text('specifications')->nullable();
      $table->text('datasheet')->nullable();
    });

    $this->createItemTable('consumable_items', 'consumable_types', function (Blueprint $table) {
      $table->text('formFactor')->nullable();
      $table->text('specifications')->nullable();
      $table->text('datasheetURL')->nullable();
    });

    $this->createItemTable('equipment_items', 'equipment_types', function (Blueprint $table) {
      $table->string('brand')->nullable();
      $table->string('productCode')->nullable();
      $table->text('description')->nullable();
      $table->text('specifications')->nullable();
      $table->text('instructions')->nullable();
      $table->boolean('isElectrical')->default(false);
      $table->double('powerRating')->nullable();
      $table->double('width')->nullable();
      $table->double('length')->nullable();
      $table->double('height')->nullable();
      $table->double('weight')->nullable();
    });
  }

  private function createItemTable(string $name, string $typeTable, Closure $columns): void
  {
    Schema::create($name, function (Blueprint $table) use ($typeTable, $columns) {
      $table->id()->startingValue(1000);
      $table->foreignId('type_id')->constrained($typeTable)->restrictOnDelete();
      $table->string('title');
      $columns($table);
      $table->integer('quantity')->nullable()->default(0);
      $table->decimal('price', 10, 2)->nullable();
      $table->string('thumb')->nullable();
      $table->timestamps();
    });
  }

  /**
   * Reverse the migrations.
   *
   * @return void
   */
  public function down()
  {
    $tables = [
      'component_items', 'consumable_items', 'equipment_items',
      'component_types', 'consumable_types', 'equipment_types',
    ];

    foreach ($tables as $table) {
      Schema::dropIfExists($table);
    }
  }
}
