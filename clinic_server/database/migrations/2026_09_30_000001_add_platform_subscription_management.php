<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_subscription_events', function (Blueprint $table) {
            $table->dropForeign(['organization_id']);
            $table->unsignedBigInteger('organization_id')->nullable()->change();
            $table->foreign('organization_id')->references('id')->on('organizations')->restrictOnDelete();
        });
        Schema::create('platform_plan_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('platform_plans')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_cents');
            $table->unsignedSmallInteger('duration_months')->default(12);
            $table->json('feature_codes');
            $table->timestamps();
            $table->unique(['plan_id', 'version']);
        });
        Schema::table('organization_subscriptions', function (Blueprint $table) {
            $table->foreignId('plan_version_id')->nullable()->constrained('platform_plan_versions')->restrictOnDelete();
            $table->json('feature_codes')->nullable();
        });
        Schema::create('organization_feature_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->foreignId('feature_id')->constrained('clinic_features')->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('expires_at');
            $table->dateTime('revoked_at')->nullable();
            $table->string('reason', 500);
            $table->foreignId('granted_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'expires_at']);
        });

        // Preserve existing authorizations; do not invent prices, customers or orders.
        $features = DB::table('clinic_edition_features')->join('clinic_features', 'clinic_features.id', '=', 'feature_id')
            ->whereNull('clinic_features.deleted_at')->where('clinic_features.status', 1)
            ->where('clinic_features.workspace_type', '!=', 'platform')
            ->get(['edition_id', 'code'])->groupBy('edition_id');
        foreach (DB::table('organization_subscriptions')->get(['id', 'edition_id']) as $subscription) {
            DB::table('organization_subscriptions')->where('id', $subscription->id)->update([
                'feature_codes' => json_encode(($features[$subscription->edition_id] ?? collect())->pluck('code')->values()->all()),
            ]);
        }
        foreach (DB::table('platform_plans')->whereNull('deleted_at')->get() as $plan) {
            DB::table('platform_plan_versions')->insert([
                'plan_id' => $plan->id, 'version' => 1, 'name' => $plan->name,
                'price_cents' => $plan->annual_price_cents, 'duration_months' => 12,
                'feature_codes' => json_encode(($features[$plan->edition_id] ?? collect())->pluck('code')->values()->all()),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_feature_grants');
        Schema::table('organization_subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_version_id');
            $table->dropColumn('feature_codes');
        });
        Schema::dropIfExists('platform_plan_versions');
    }
};
