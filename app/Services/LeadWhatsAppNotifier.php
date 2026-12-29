<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\Organization;
use App\Models\User;
use App\Models\WhatsappAccount;
use Illuminate\Support\Facades\Log;

/**
 * Sends a WhatsApp message to a customer of an organisation (bookings, referral
 * thank-yous, payment reminders). Uses the workspace's default connected number,
 * an approved template when one is named, otherwise free-form text inside the
 * 24-hour window.
 */
class LeadWhatsAppNotifier
{
    public function __construct(protected MessageService $messages) {}

    public function ownerFor(Organization $organization): ?User
    {
        return User::where('organization_id', $organization->id)
            ->whereIn('role', ['admin', 'manager'])
            ->orderBy('id')
            ->first();
    }

    public function accountFor(Organization $organization): ?WhatsappAccount
    {
        $owner = $this->ownerFor($organization);

        return $owner
            ? WhatsappAccount::where('user_id', $owner->id)->where('status', 'connected')->orderByDesc('is_default')->first()
            : null;
    }

    /**
     * @param  array<int, string>  $templateValues  values substituted for {{1}}, {{2}}… in the template body
     */
    public function send(
        Organization $organization,
        string $phone,
        ?string $name,
        string $text,
        ?string $templateName = null,
        array $templateValues = [],
        string $sentBy = 'system',
        ?WhatsappAccount $account = null
    ): ?Message {
        try {
            $owner = $this->ownerFor($organization);
            $account ??= $this->accountFor($organization);
            $local = $this->localPhone($phone);

            if (! $owner || ! $account || $local === '') {
                return null;
            }

            $contact = Contact::firstOrCreate(
                ['user_id' => $owner->id, 'phone' => $local],
                ['country_code' => '91', 'status' => 'active', 'source' => 'whatsapp', 'name' => $name ?: 'Customer', 'opted_in_at' => now()]
            );

            if ($contact->opted_out_at) {
                return null;
            }

            $template = $templateName
                ? MessageTemplate::where('user_id', $owner->id)->where('name', $templateName)->where('status', 'approved')->first()
                : null;

            if ($template) {
                preg_match_all('/\{\{(\d+)\}\}/', (string) $template->body, $m);
                $params = [];

                foreach (array_unique($m[1]) as $index) {
                    $params[] = $templateValues[((int) $index) - 1] ?? '';
                }

                return $this->messages->sendTemplate($owner, $account, $contact, $template, $params);
            }

            return $this->messages->sendText($owner, $account, $contact, $text, $sentBy);
        } catch (\Throwable $e) {
            Log::channel('whatsapp')->warning('WhatsApp notification failed', ['organization_id' => $organization->id, 'error' => $e->getMessage()]);

            return null;
        }
    }

    protected function localPhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        return strlen($digits) > 10 ? substr($digits, -10) : $digits;
    }
}
