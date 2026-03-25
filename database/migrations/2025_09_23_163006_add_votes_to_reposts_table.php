<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reposts', function (Blueprint $table) {
            $table->integer('upvote')->default(0);
            $table->integer('downvote')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
         Schema::table('reposts', function (Blueprint $table) {
            $table->dropColumn(['upvote', 'downvote']);
        });
    }
};
