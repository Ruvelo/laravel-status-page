<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Ruvelo\StatusPage\StatusPage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(StatusPage::table('components'), function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description', 500)->nullable();
            $table->string('group')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->string('status', 32)->default('operational');
            $table->boolean('visible')->default(true);
            $table->string('check_url', 2048)->nullable();
            $table->unsignedSmallInteger('check_expected_status')->default(200);
            $table->unsignedSmallInteger('check_timeout')->default(5);
            $table->unsignedInteger('check_failures')->default(0);
            $table->timestamp('checked_at')->nullable();
            $table->boolean('check_ok')->nullable();
            $table->string('check_error', 500)->nullable();
            $table->timestamps();

            $table->index(['visible', 'position']);
        });

        Schema::create(StatusPage::table('incidents'), function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('impact', 32)->default('degraded');
            $table->string('state', 32)->default('investigating');
            $table->boolean('automatic')->default(false);
            $table->timestamp('started_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index('resolved_at');
            $table->index('started_at');
        });

        Schema::create(StatusPage::table('incident_updates'), function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained(StatusPage::table('incidents'))->cascadeOnDelete();
            $table->string('state', 32);
            $table->text('body');
            $table->timestamps();

            $table->index(['incident_id', 'created_at']);
        });

        Schema::create(StatusPage::table('incident_component'), function (Blueprint $table) {
            $table->foreignId('incident_id')->constrained(StatusPage::table('incidents'))->cascadeOnDelete();
            $table->foreignId('component_id')->constrained(StatusPage::table('components'))->cascadeOnDelete();
            $table->string('status', 32);

            $table->primary(['incident_id', 'component_id']);
        });

        Schema::create(StatusPage::table('maintenances'), function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('body')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['starts_at', 'ends_at']);
        });

        Schema::create(StatusPage::table('maintenance_component'), function (Blueprint $table) {
            $table->foreignId('maintenance_id')->constrained(StatusPage::table('maintenances'))->cascadeOnDelete();
            $table->foreignId('component_id')->constrained(StatusPage::table('components'))->cascadeOnDelete();

            $table->primary(['maintenance_id', 'component_id']);
        });

        Schema::create(StatusPage::table('subscribers'), function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('locale', 12)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['subscribers', 'maintenance_component', 'maintenances', 'incident_component', 'incident_updates', 'incidents', 'components'] as $name) {
            Schema::dropIfExists(StatusPage::table($name));
        }
    }
};
