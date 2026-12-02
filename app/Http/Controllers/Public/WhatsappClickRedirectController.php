<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\WhatsappClick;
use App\Models\WhatsappClickLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WhatsappClickRedirectController extends Controller
{
    public function __invoke(Request $request, string $slug): RedirectResponse
    {
        $link = WhatsappClickLink::with('organization')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        abort_unless($link->organization?->is_active, 404);

        $campaignName = $this->value($request, 'campaign')
            ?? $link->campaign_name
            ?? $this->value($request, 'utm_campaign');

        $click = DB::transaction(function () use ($request, $link, $campaignName) {
            do {
                $code = Str::upper(Str::random(8));
            } while (WhatsappClick::where('code', $code)->exists());

            $click = $link->clicks()->create([
                'code' => $code,
                'campaign_name' => $campaignName,
                'utm_source' => $this->value($request, 'utm_source'),
                'utm_medium' => $this->value($request, 'utm_medium'),
                'utm_campaign' => $this->value($request, 'utm_campaign'),
                'utm_content' => $this->value($request, 'utm_content'),
                'utm_term' => $this->value($request, 'utm_term'),
                'fbclid' => $this->value($request, 'fbclid'),
                'gclid' => $this->value($request, 'gclid'),
                'landing_page_url' => $this->safeReferer($request->headers->get('referer')),
            ]);

            $link->increment('clicks_count');

            return $click;
        });

        $phone = preg_replace('/\D+/', '', $link->phone_number);
        $message = trim($link->message) . "\n\nRef: L365-{$click->code}";

        // This is deliberately a fixed WhatsApp destination, not a user-controlled URL.
        return redirect()->away('https://wa.me/' . $phone . '?text=' . rawurlencode($message));
    }

    private function value(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (!is_string($value)) {
            return null;
        }

        $value = trim(strip_tags($value));

        return $value === '' ? null : Str::limit($value, 255, '');
    }

    private function safeReferer(?string $referer): ?string
    {
        if (!$referer || !filter_var($referer, FILTER_VALIDATE_URL)) {
            return null;
        }

        return Str::limit($referer, 2000, '');
    }
}
