<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_type_id')->constrained('conversation_types');
            $table->foreignId('load_id')->nullable()->constrained('loads');
            $table->foreignId('trip_id')->nullable()->constrained('trips');
            $table->timestamps();
        });

        Schema::create('conversation_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();
            $table->unique(['conversation_id', 'user_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignId('sender_user_id')->constrained('users');
            $table->text('body');
            $table->foreignId('document_id')->nullable()->constrained('documents');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('alert_id')->nullable()->constrained('alerts');
            $table->string('title', 200);
            $table->string('body', 500);
            $table->string('url')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('party_id')->constrained('parties');
            $table->foreignId('post_type_id')->constrained('post_types');
            $table->foreignId('incident_type_id')->nullable()->constrained('incident_types');
            $table->foreignId('city_id')->nullable()->constrained('cities');
            $table->string('place', 150)->nullable();
            $table->text('body');
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('post_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->foreignId('document_id')->constrained('documents');
            $table->timestamps();
        });

        Schema::create('post_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
            $table->unique(['post_id', 'user_id']);
        });

        Schema::create('post_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->string('body', 1000);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('post_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->string('reason', 500);
            $table->foreignId('reviewed_by_admin_id')->nullable()->constrained('admins');
            $table->foreignId('report_action_id')->nullable()->constrained('report_actions');
            $table->timestamps();
            $table->unique(['post_id', 'user_id']);
        });

        Schema::create('user_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('admin_id')->constrained('admins');
            $table->string('reason', 500);
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'user_blocks', 'post_reports', 'post_comments', 'post_reactions', 'post_media', 'posts',
            'user_notifications', 'messages', 'conversation_members', 'conversations',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
