<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddScopesToPortalAppsTable extends Migration
{
  /**
   * Run the migrations.
   *
   * @return void
   */
  public function up()
  {
    Schema::table('portal_apps', function (Blueprint $table) {
      $table->json('scopes')->nullable()->after('status');
    });

    // Apps that exist today were issued for email, the only service there was
    DB::table('portal_apps')->update(['scopes' => json_encode(['email'])]);
  }

  /**
   * Reverse the migrations.
   *
   * @return void
   */
  public function down()
  {
    Schema::table('portal_apps', function (Blueprint $table) {
      $table->dropColumn('scopes');
    });
  }
}