<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\PipelineStage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrganizationSetupService
{
    /**
     * Create organization with default pipeline stages
     */
    public function create(array $data, User $user): Organization
    {
        return DB::transaction(function () use ($data, $user) {
            // Create organization
            $organization = Organization::create([
                'name' => $data['business_name'],
                'slug' => Str::slug($data['business_name']) . '-' . Str::random(6),
                'industry' => $data['industry'],
                'phone' => $data['phone'] ?? $user->phone,
                'email' => $data['email'] ?? $user->email,
                'city' => $data['city'] ?? null,
                'plan' => 'free',
                'settings' => [
                    'timezone' => 'Asia/Kolkata',
                    'currency' => 'INR',
                    'date_format' => 'd/m/Y',
                    'team_size' => $data['team_size'] ?? 'solo',
                ],
            ]);

            // Assign user to organization as admin
            $user->update([
                'organization_id' => $organization->id,
                'role' => 'admin',
            ]);

            // Create pipeline stages based on industry
            $this->createPipelineStages($organization, $data['industry']);

            return $organization;
        });
    }

    /**
     * Create an organization together with its own admin user.
     * Used by the Super Admin panel to provision a brand new account.
     */
    public function createWithAdmin(array $data): Organization
    {
        return DB::transaction(function () use ($data) {
            $plan = $data['plan'] ?? 'free';

            $organization = Organization::create([
                'name' => $data['name'],
                'slug' => Str::slug($data['name']) . '-' . Str::random(6),
                'industry' => $data['industry'] ?? 'other',
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? $data['admin_email'],
                'website' => $data['website'] ?? null,
                'city' => $data['city'] ?? null,
                'state' => $data['state'] ?? null,
                'gstin' => $data['gstin'] ?? null,
                'plan' => $plan,
                'plan_expires_at' => $plan === 'free'
                    ? null
                    : now()->addDays((int) ($data['plan_duration_days'] ?? 30)),
                'is_active' => true,
                'settings' => [
                    'timezone' => 'Asia/Kolkata',
                    'currency' => 'INR',
                    'date_format' => 'd/m/Y',
                ],
            ]);

            User::create([
                'organization_id' => $organization->id,
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'phone' => $data['admin_phone'] ?? null,
                'password' => $data['admin_password'],
                'role' => 'admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $this->createPipelineStages($organization, $organization->industry);

            return $organization;
        });
    }

    /**
     * Create industry-specific pipeline stages
     */
    public function createPipelineStages(Organization $organization, string $industry): void
    {
        $templates = config("leadflow.pipeline_templates.{$industry}",
            config('leadflow.pipeline_templates.other')
        );

        foreach ($templates as $index => $template) {
            PipelineStage::create([
                'organization_id' => $organization->id,
                'name' => $template['name'],
                'color' => $template['color'],
                'position' => $template['position'] ?? ($index + 1),
                'is_won' => $template['is_won'] ?? false,
                'is_lost' => $template['is_lost'] ?? false,
                'is_default' => $index === 0,
            ]);
        }
    }

    /**
     * Get default stage for new leads
     */
    public function getDefaultStage(Organization $organization): PipelineStage
    {
        return $organization->pipelineStages()
            ->where('is_default', true)
            ->first()
            ?? $organization->pipelineStages()
                ->orderBy('position')
                ->first();
    }
}