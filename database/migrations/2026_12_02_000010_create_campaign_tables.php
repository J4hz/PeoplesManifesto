<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The campaign side of the platform: the candidate's site, supporters, issues
 * raised before the election, polling agents, result forms and payouts.
 *
 * Phone numbers follow the same rule as citizens: encrypted, with a keyed hash
 * for lookups. Campaign data is deleted after the petition period, so nothing
 * here is linked to the office tables except through the handover.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ward_id')->nullable()->constrained()->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('candidate_name');
            $table->string('office_type', 16);
            $table->string('area_name');
            $table->string('tagline');
            $table->text('about');
            // Agenda items shown on the campaign site, and as promises with progress on the office site.
            $table->jsonb('agenda');
            $table->string('sms_shortcode', 16);
            $table->string('sms_keyword', 16);
            $table->string('ussd_code', 24);
            $table->date('election_on');
            $table->timestamp('handed_over_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('campaign_id')->nullable()->after('leader_id')->constrained()->nullOnDelete();
        });

        Schema::create('campaign_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_ours')->default(false);
            $table->unsignedSmallInteger('position');
            $table->timestamps();
        });

        Schema::create('polling_stations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('centre');
            $table->unsignedSmallInteger('stream')->default(1);
            $table->unsignedInteger('registered_voters');
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->timestamps();
            $table->unique(['campaign_id', 'code']);
        });

        Schema::create('campaign_people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->text('phone');
            $table->string('phone_hash', 64);
            $table->string('centre')->nullable();
            $table->string('role', 16);
            $table->string('channel', 8);
            $table->boolean('sms_updates')->default(false);
            $table->timestamps();
            $table->unique(['campaign_id', 'phone_hash']);
        });

        Schema::create('campaign_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('centre')->nullable();
            $table->string('category', 24);
            $table->text('body');
            $table->string('channel', 8);
            $table->text('phone')->nullable();
            $table->string('phone_hash', 64)->nullable()->index();
            $table->boolean('office_follow_up')->default(false);
            $table->boolean('join_group')->default(false);
            $table->foreignId('submission_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('carried_at')->nullable();
            $table->timestamps();
        });

        Schema::create('campaign_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('phone_hash', 64)->index();
            $table->string('scope', 24);
            $table->string('channel', 8);
            $table->string('wording_version', 8);
            $table->string('status', 12);
            $table->timestamp('created_at');
        });

        Schema::create('campaign_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('category', 24);
            $table->string('centre');
            $table->string('invite_url');
            $table->unsignedInteger('members')->default(0);
            $table->string('moderator');
            $table->timestamps();
            $table->unique(['campaign_id', 'category', 'centre']);
        });

        Schema::create('campaign_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('audience', 32);
            $table->text('body');
            $table->unsignedInteger('recipients');
            $table->unsignedInteger('excluded');
            $table->timestamps();
        });

        Schema::create('campaign_sms_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('phone_hash', 64);
            $table->string('state', 24);
            $table->foreignId('campaign_issue_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['campaign_id', 'phone_hash']);
        });

        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('polling_station_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('phone');
            $table->string('phone_hash', 64);
            $table->string('role', 16);
            $table->string('stage', 12);
            $table->string('paystack_recipient')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->decimal('check_in_latitude', 9, 6)->nullable();
            $table->decimal('check_in_longitude', 9, 6)->nullable();
            $table->unsignedInteger('check_in_distance_m')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->unique(['campaign_id', 'phone_hash']);
        });

        Schema::create('agent_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignId('polling_station_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24);
            $table->text('note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('result_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('polling_station_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->string('photo_path')->nullable();
            $table->string('source', 16);
            $table->decimal('photo_latitude', 9, 6)->nullable();
            $table->decimal('photo_longitude', 9, 6)->nullable();
            $table->unsignedInteger('photo_distance_m')->nullable();
            $table->timestamp('photo_taken_at');
            $table->json('agent_figures');
            $table->json('verifier_figures')->nullable();
            $table->json('checks');
            $table->foreignId('verifier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 12);
            $table->string('flag_reason')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tally_readouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('polling_station_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->json('figures');
            $table->string('outcome', 16);
            $table->text('objection_note')->nullable();
            $table->string('objection_outcome', 16)->nullable();
            $table->timestamps();
        });

        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignId('result_form_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->string('reference', 64)->unique();
            $table->string('transfer_code')->nullable();
            $table->string('status', 12);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('failure_reason')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('phone_hash', 64);
            $table->unsignedInteger('amount');
            $table->string('reference', 64)->unique();
            $table->string('status', 12);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['donations', 'payouts', 'tally_readouts', 'result_forms', 'incidents', 'agent_codes', 'agents',
            'campaign_sms_states', 'campaign_messages', 'campaign_groups', 'campaign_consents', 'campaign_issues',
            'campaign_people', 'polling_stations', 'campaign_candidates'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('campaign_id');
        });

        Schema::dropIfExists('campaigns');
    }
};
