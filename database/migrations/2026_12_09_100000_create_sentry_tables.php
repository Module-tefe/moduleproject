<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sentry_users', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('name')->nullable();
            $table->string('password');
            $table->string('avatar', 16)->default('👤');
            $table->boolean('is_active')->default(true);
            $table->timestamp('password_changed_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sentry_projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('status', 32)->default('ACTIVE');
            $table->boolean('multi_division_mode')->default(true);
            $table->string('github_repo')->default('TefaMajastic/starter-core');
            $table->json('protected_files')->nullable();
            $table->string('obsidian_github_repo')->nullable();
            $table->string('obsidian_branch', 64)->default('main');
            $table->string('obsidian_root_path')->default('');
            $table->json('master_tables')->nullable();
            $table->json('available_dev_roles')->nullable();
            $table->foreignId('mentor_user_id')->nullable()->constrained('sentry_users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sentry_divisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('sentry_projects')->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('subweb_name')->nullable();
            $table->string('subweb_domain')->nullable();
            $table->string('database_name')->nullable();
            $table->string('api_prefix')->nullable();
            $table->string('focus')->nullable();
            $table->string('repo_branch')->nullable();
            $table->string('github_repo')->nullable();
            $table->json('extra_protected_files')->nullable();
            $table->json('allowed_files')->nullable();
            $table->timestamps();
        });

        Schema::create('sentry_project_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('sentry_projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('sentry_users')->cascadeOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('sentry_divisions')->nullOnDelete();
            $table->string('role', 64)->nullable();
            $table->boolean('can_verify_division')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['project_id', 'user_id']);
        });

        Schema::create('sentry_sprints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('sentry_projects')->cascadeOnDelete();
            $table->unsignedInteger('week_number')->default(1);
            $table->string('title');
            $table->string('mode', 32)->default('ONLINE');
            $table->string('status', 32)->default('PLANNED');
            $table->string('date_label', 64);
            $table->text('mentor_note')->nullable();
            $table->timestamps();
        });

        Schema::create('sentry_use_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('sentry_projects')->cascadeOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('sentry_divisions')->nullOnDelete();
            $table->string('code', 32);
            $table->string('title');
            $table->text('business_goal');
            $table->string('figma_url')->nullable();
            $table->string('obsidian_note')->nullable();
            $table->timestamps();
        });

        Schema::create('sentry_api_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('sentry_projects')->cascadeOnDelete();
            $table->foreignId('use_case_id')->nullable()->constrained('sentry_use_cases')->nullOnDelete();
            $table->foreignId('provider_division_id')->nullable()->constrained('sentry_divisions')->nullOnDelete();
            $table->json('consumer_division_ids')->nullable();
            $table->string('name');
            $table->string('method', 16)->default('GET');
            $table->string('path');
            $table->string('auth_type')->default('Bearer Token (SSO)');
            $table->string('status', 32)->default('DRAFT');
            $table->string('version', 24)->default('v1.0');
            $table->text('request_example')->nullable();
            $table->text('response_success_example')->nullable();
            $table->text('response_error_example')->nullable();
            $table->string('breaking_note')->nullable();
            $table->timestamps();
        });

        Schema::create('sentry_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('sentry_projects')->cascadeOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('sentry_divisions')->nullOnDelete();
            $table->foreignId('use_case_id')->nullable()->constrained('sentry_use_cases')->nullOnDelete();
            $table->foreignId('api_contract_id')->nullable()->constrained('sentry_api_contracts')->nullOnDelete();
            $table->foreignId('sprint_id')->nullable()->constrained('sentry_sprints')->nullOnDelete();
            $table->foreignId('assignee_user_id')->nullable()->constrained('sentry_users')->nullOnDelete();
            $table->string('title');
            $table->string('type', 32)->default('GENERAL');
            $table->string('endpoint_method', 16)->nullable();
            $table->string('endpoint_route')->nullable();
            $table->string('role_hint', 64)->nullable();
            $table->string('status', 32)->default('TODO');
            $table->text('blocker_note')->nullable();
            $table->string('github_pr_url')->nullable();
            $table->unsignedInteger('pr_number')->nullable();
            $table->text('pr_summary')->nullable();
            $table->foreignId('division_verified_by_user_id')->nullable()->constrained('sentry_users')->nullOnDelete();
            $table->timestamp('division_verified_at')->nullable();
            $table->json('integrity_check')->nullable();
            $table->boolean('is_custom_for_division')->default(false);
            $table->timestamp('last_updated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sentry_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('sentry_projects')->cascadeOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('sentry_divisions')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('sentry_users')->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('sentry_tasks')->nullOnDelete();
            $table->foreignId('sprint_id')->nullable()->constrained('sentry_sprints')->nullOnDelete();
            $table->string('event_type', 48);
            $table->string('title');
            $table->text('detail')->nullable();
            $table->string('meta', 64)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sentry_histories');
        Schema::dropIfExists('sentry_tasks');
        Schema::dropIfExists('sentry_api_contracts');
        Schema::dropIfExists('sentry_use_cases');
        Schema::dropIfExists('sentry_sprints');
        Schema::dropIfExists('sentry_project_memberships');
        Schema::dropIfExists('sentry_divisions');
        Schema::dropIfExists('sentry_projects');
        Schema::dropIfExists('sentry_users');
    }
};
