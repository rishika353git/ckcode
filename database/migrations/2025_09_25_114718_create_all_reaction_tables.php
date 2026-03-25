<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // PollReaction
        Schema::create('poll_reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('status')->default(0); // 0=no reaction, 1=upvote, 2=downvote
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('polls')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // RepostReaction
        Schema::create('repost_reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('status')->default(0);
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('reposts')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // ServiceReaction
        Schema::create('service_reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('status')->default(0);
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('services')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // WelcomeReaction
        Schema::create('welcome_reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('status')->default(0);
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('welcomes')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // ForumNormalPostReaction
        Schema::create('forum_normal_post_reaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('status')->default(0);
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('forum_normal_post')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // KudosReaction
        Schema::create('kudos_reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('status')->default(0);
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('kudos')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // CertificateReaction
        Schema::create('certificate_reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('status')->default(0);
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('certificates')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // EducationReaction
        Schema::create('education_reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('status')->default(0);
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('education')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // NewPositionReaction
        Schema::create('new_position_reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('status')->default(0);
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('new_positions')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // WorkAniversaryReaction
        Schema::create('work_aniversary_reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('status')->default(0);
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('workaniversary')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // ForumOfflineEventPostReaction
        Schema::create('forum_offline_event_post_reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('status')->default(0);
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('forum_offline_event_post')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        // ForumOnlineEventPostReaction
        Schema::create('forum_online_event_post_reactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('user_id');
            $table->tinyInteger('status')->default(0);
            $table->timestamps();

            $table->foreign('post_id')->references('id')->on('forum_online_event_post')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_reactions');
        Schema::dropIfExists('repost_reactions');
        Schema::dropIfExists('service_reactions');
        Schema::dropIfExists('welcome_reactions');
        Schema::dropIfExists('forum_normal_post_reaction');
        Schema::dropIfExists('kudos_reactions');
        Schema::dropIfExists('certificate_reactions');
        Schema::dropIfExists('education_reactions');
        Schema::dropIfExists('new_position_reactions');
        Schema::dropIfExists('work_aniversary_reactions');
        Schema::dropIfExists('forum_offline_event_post_reactions');
        Schema::dropIfExists('forum_online_event_post_reactions');
    }
};
