<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Api\Mobile\Concerns\FormatsMobileResponses;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Mobile app API contract §8.3 — "Create contact (currently missing)".
 * Kept separate from Api\ContactApiController (which is read-only per the
 * original mobile reference doc) so existing v1 contact responses are untouched.
 */
class MobileContactController extends Controller
{
    use FormatsMobileResponses;

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return $this->mobileError('The given data was invalid.', 'VALIDATION_ERROR', 422, $validator->errors()->toArray());
        }

        $validated = $validator->validated();

        $user = $request->user();
        $owner = $user->getBusinessOwner() ?? $user;

        if (! $owner->canUseFeature('contacts_limit')) {
            return $this->mobileError('Contact limit reached for your plan. Please upgrade.', 'CONTACT_LIMIT_REACHED', 422);
        }

        [$countryCode, $phone] = $this->normalizePhone($validated['phone']);

        $existing = Contact::where('user_id', $owner->id)->where('phone', $phone)->first();

        if ($existing) {
            return response()->json([
                'message' => 'A contact with this phone number already exists.',
                'code' => 'CONTACT_EXISTS',
                'data' => ['id' => $existing->id],
            ], 409);
        }

        $customAttrs = array_filter([
            'company' => $validated['company'] ?? null,
            'note' => $validated['note'] ?? null,
        ]);

        $contact = Contact::create([
            'user_id' => $owner->id,
            'name' => $validated['name'] ?? null,
            'phone' => $phone,
            'country_code' => $countryCode,
            'email' => $validated['email'] ?? null,
            'status' => 'active',
            'source' => 'mobile_app',
            'custom_attributes' => $customAttrs ?: null,
            'opted_in_at' => now(),
        ]);

        ActivityLogger::log('contact_created', 'Contact', $contact->id);

        return response()->json([
            'data' => $this->formatMobileContact($contact->load('tags')),
        ], 201);
    }
}
