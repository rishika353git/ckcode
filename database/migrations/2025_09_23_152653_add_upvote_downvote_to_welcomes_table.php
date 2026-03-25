<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('welcomes', function (Blueprint $table) {
            $table->integer('upvote')->default(0)->after('post_type');
            $table->integer('downvote')->default(0)->after('upvote');
        });
    }

    public function down()
    {
        Schema::table('welcomes', function (Blueprint $table) {
            $table->dropColumn(['upvote', 'downvote']);
        });
    }
};
