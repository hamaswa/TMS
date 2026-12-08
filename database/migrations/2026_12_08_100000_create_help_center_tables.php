<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The topic buttons the help chat opens with. Written by the platform, the same for every shop.
        Schema::create('help_topics', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 100)->nullable();
            $table->string('name_ur', 100)->nullable();
            $table->string('icon', 40)->nullable();
            // null = every shop, otherwise only shops with this module (tailoring / clothing).
            $table->string('module', 20)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order'], 'help_topics_active_sort_idx');
        });

        // One question with its answer steps, and the page it is about.
        Schema::create('help_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('help_topic_id')->constrained('help_topics')->cascadeOnDelete();
            $table->string('slug', 100)->unique();
            $table->string('question', 200)->nullable();
            $table->string('question_ur', 200)->nullable();
            // One step per line; shown as a numbered list.
            $table->text('answer')->nullable();
            $table->text('answer_ur')->nullable();
            // Extra words people type for this question, including Roman Urdu.
            $table->string('keywords', 500)->nullable();
            // The "Take me there" page, e.g. admin.suppliers.index with {"create":1}.
            $table->string('route_name', 120)->nullable();
            $table->json('route_params')->nullable();
            // Route patterns where this question is offered first, e.g. ["admin.suppliers.*"].
            $table->json('page_routes')->nullable();
            // Who may see it: module, a business permission ("a|b" = either), or the owner only.
            $table->string('module', 20)->nullable();
            $table->string('permission', 120)->nullable();
            $table->boolean('owner_only')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['help_topic_id', 'is_active', 'sort_order'], 'help_articles_topic_sort_idx');
        });

        // What people searched and opened, so missing questions can be added.
        Schema::create('help_search_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('business_id')->nullable()->constrained('businesses')->nullOnDelete();
            $table->string('kind', 10); // search | open
            $table->string('query', 200)->nullable();
            $table->string('locale', 5)->default('ur');
            $table->unsignedSmallInteger('results_count')->default(0);
            $table->foreignId('help_article_id')->nullable()->constrained('help_articles')->nullOnDelete();
            $table->string('page_route', 120)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['kind', 'results_count', 'created_at'], 'help_logs_unanswered_idx');
            $table->index(['business_id', 'created_at'], 'help_logs_business_idx');
        });

        // The thumbs up / down under an answer; one vote per person per question.
        Schema::create('help_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('help_article_id')->constrained('help_articles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('helpful');
            $table->timestamps();

            $table->unique(['help_article_id', 'user_id'], 'help_feedback_article_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('help_feedback');
        Schema::dropIfExists('help_search_logs');
        Schema::dropIfExists('help_articles');
        Schema::dropIfExists('help_topics');
    }
};
