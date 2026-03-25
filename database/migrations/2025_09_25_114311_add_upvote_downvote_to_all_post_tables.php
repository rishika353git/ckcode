<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
// Forum Normal Post
Schema::table('forum_normal_post', function (Blueprint $table) {
    if (!Schema::hasColumn('forum_normal_post', 'upvote')) {
        $table->unsignedInteger('upvote')->default(0);
    }
    if (!Schema::hasColumn('forum_normal_post', 'downvote')) {
        $table->unsignedInteger('downvote')->default(0);
    }
});

// Forum Offline Event Post
Schema::table('forum_offline_event_post', function (Blueprint $table) {
    if (!Schema::hasColumn('forum_offline_event_post', 'upvote')) {
        $table->unsignedInteger('upvote')->default(0);
    }
    if (!Schema::hasColumn('forum_offline_event_post', 'downvote')) {
        $table->unsignedInteger('downvote')->default(0);
    }
});

// Forum Online Event Post
Schema::table('forum_online_event_post', function (Blueprint $table) {
    if (!Schema::hasColumn('forum_online_event_post', 'upvote')) {
        $table->unsignedInteger('upvote')->default(0);
    }
    if (!Schema::hasColumn('forum_online_event_post', 'downvote')) {
        $table->unsignedInteger('downvote')->default(0);
    }
});

// Work Aniversary
Schema::table('workaniversary', function (Blueprint $table) {
    if (!Schema::hasColumn('workaniversary', 'upvote')) {
        $table->unsignedInteger('upvote')->default(0);
    }
    if (!Schema::hasColumn('workaniversary', 'downvote')) {
        $table->unsignedInteger('downvote')->default(0);
    }
});

    }

    public function down(): void
    {
$tables = [
    'kudos', 'certificates', 'education',
    'forum_normal_post', 'forum_offline_event_post', 'forum_online_event_post',
    'polls', 'reposts', 'services', 'welcomes',
    'new_positions', 'workaniversary'
];


        foreach ($tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                if (Schema::hasColumn($table->getTable(), 'upvote')) {
                    $table->dropColumn('upvote');
                }
                if (Schema::hasColumn($table->getTable(), 'downvote')) {
                    $table->dropColumn('downvote');
                }
            });
        }
    }
};
