<?php

namespace App\Services;

use App\Models\WhatsappAccount;
use App\Models\WhatsappFlow;
use Illuminate\Support\Str;

class WhatsappFlowSyncService
{
    public function __construct(
        protected WhatsappApiService $whatsappApi,
        protected WhatsappFlowBuilderMapper $builderMapper
    ) {}

    public function syncAccountFlows(WhatsappAccount $account): array
    {
        $result = $this->whatsappApi->getFlows($account);

        if (!$result['success']) {
            return [
                'success' => false,
                'error' => $result['error'] ?? 'Failed to fetch flows from Meta',
                'synced' => 0,
            ];
        }

        $synced = 0;

        foreach ($result['data'] as $remoteFlow) {
            $flowId = $remoteFlow['id'] ?? null;
            if (!$flowId) continue;

            $details = $this->whatsappApi->getFlowDetails($account, $flowId);
            $flowData = $details['success'] ? ($details['data'] ?? []) : $remoteFlow;

            $name = $flowData['name'] ?? $remoteFlow['name'] ?? ('flow_' . $flowId);
            $status = strtolower($flowData['status'] ?? $remoteFlow['status'] ?? 'draft');

            $screens = [];
            if (!empty($flowData['flow_json']['screens'])) {
                $screens = $flowData['flow_json']['screens'];
            } elseif (!empty($remoteFlow['flow_json']['screens'])) {
                $screens = $remoteFlow['flow_json']['screens'];
            }

            $mapped = $this->builderMapper->mapScreensToBuilder($screens);

            $existing = WhatsappFlow::where('user_id', $account->user_id)
                ->where('whatsapp_account_id', $account->id)
                ->where('flow_id_meta', $flowId)
                ->first();

            WhatsappFlow::updateOrCreate(
                [
                    'user_id' => $account->user_id,
                    'whatsapp_account_id' => $account->id,
                    'flow_id_meta' => $flowId,
                ],
                [
                    'name' => $name,
                    'flow_token' => $existing?->flow_token ?? ('flow_' . Str::random(24)),
                    'screens' => $screens,
                    'builder_data' => $mapped['builder_data'],
                    'is_editable_in_builder' => $mapped['editable'],
                    'builder_warning' => $mapped['warning'],
                    'last_synced_from_meta_at' => now(),
                    'status' => $this->mapMetaStatus($status),
                ]
            );

            $synced++;
        }

        return [
            'success' => true,
            'synced' => $synced,
        ];
    }

    protected function mapMetaStatus(string $status): string
    {
        return match (strtolower($status)) {
            'published' => 'published',
            'deprecated' => 'deprecated',
            'draft' => 'draft',
            default => 'draft',
        };
    }
}