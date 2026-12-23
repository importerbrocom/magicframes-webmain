<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\NewEnquiryMail;
use App\Models\Enquiry;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EnquiryController extends Controller
{
    public const MAX_EVENTS = 20;

    /** Event types for the contact form dropdown. */
    public function options(): JsonResponse
    {
        return response()->json(['data' => ['event_types' => config('enquiry.event_types')]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['nullable', 'email:rfc', 'max:190'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-.\s]{6,30}$/'],
            'country_code' => ['nullable', 'string', 'max:6', 'regex:/^\+[0-9]{1,4}$/'],
            // Old single-event fields (still accepted, e.g. from cached pages)
            'event_type' => ['nullable', 'string', 'max:60', 'in:'.implode(',', config('enquiry.event_types'))],
            'event_date' => ['nullable', 'date', 'after_or_equal:today', 'before:+10 years'],
            // Several events: type is a predefined one, or the visitor's own name when custom = true
            'events' => ['nullable', 'array', 'max:'.self::MAX_EVENTS],
            'events.*' => ['array:type,custom,date,place'],
            'events.*.custom' => ['nullable', 'boolean'],
            'events.*.type' => ['nullable', 'string', 'max:60', function ($attr, $value, $fail) use ($request) {
                $i = (int) explode('.', $attr)[1];
                if (! $request->boolean("events.$i.custom") && filled($value) && ! in_array($value, config('enquiry.event_types'), true)) {
                    $fail('Please choose an event from the list, or use Customize to type your own.');
                }
            }],
            'events.*.date' => ['nullable', 'date', 'after_or_equal:today', 'before:+10 years'],
            'events.*.place' => ['nullable', 'string', 'max:150'],
            'message' => ['nullable', 'string', 'max:3000'],
            'source_page' => ['nullable', 'string', 'max:255'],
            // Honeypot: real visitors never see or fill this field.
            'website' => ['nullable', 'string', 'max:255'],
        ], [
            'phone.required' => 'Please enter your phone number.',
            'phone.regex' => 'Please enter a valid phone number.',
            'event_date.after_or_equal' => 'The event date cannot be in the past.',
            'events.*.date.after_or_equal' => 'The event date cannot be in the past.',
            'events.*.date.date' => 'Please enter a valid date.',
            'events.*.type.max' => 'Event names can be up to 60 characters.',
            'events.*.place.max' => 'The place can be up to 150 characters.',
            'events.max' => 'You can add up to '.self::MAX_EVENTS.' events.',
        ]);

        // Bots that fill the hidden field get a normal-looking success and nothing is stored.
        if (filled($data['website'] ?? null)) {
            return response()->json(['message' => 'Thank you! We will get back to you soon.'], 201);
        }

        // Keep only events with something filled in; plain text only.
        $events = collect($data['events'] ?? [])->map(fn ($e) => [
            'type' => filled($e['type'] ?? null) ? mb_substr(trim(strip_tags($e['type'])), 0, 60) : null,
            'date' => $e['date'] ?? null,
            'place' => filled($e['place'] ?? null) ? mb_substr(trim(strip_tags($e['place'])), 0, 150) : null,
        ])->filter(fn ($e) => $e['type'] || $e['date'] || $e['place'])->values();
        if ($events->isEmpty() && (filled($data['event_type'] ?? null) || filled($data['event_date'] ?? null))) {
            $events = collect([['type' => $data['event_type'] ?? null, 'date' => $data['event_date'] ?? null, 'place' => null]]);
        }
        $first = $events->first();

        $enquiry = Enquiry::create([
            'name' => strip_tags($data['name']),
            'email' => $data['email'] ?? null,
            'phone' => $this->fullPhone($data),
            'event_type' => $first['type'] ?? null,
            'event_date' => $first['date'] ?? null,
            'events' => $events->isNotEmpty() ? $events->all() : null,
            'message' => filled($data['message'] ?? null) ? trim(strip_tags($data['message'])) : null,
            'source_page' => isset($data['source_page']) ? mb_substr(strip_tags($data['source_page']), 0, 255) : null,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'status' => Enquiry::STATUS_NEW,
        ]);

        $this->notify($enquiry);

        // New lead in the CRM, after the visitor already has their answer. A failure is
        // recorded on the enquiry and retried by `crm:push`.
        dispatch(fn () => app(\App\Services\CrmLeads::class)->push($enquiry))->afterResponse();

        return response()->json(['message' => 'Thank you! We will get back to you soon.'], 201);
    }

    /** Email alert; a mail failure must never lose the enquiry or break the form. */
    private function notify(Enquiry $enquiry): void
    {
        $to = Setting::get('contact.email') ?: config('enquiry.notify_email');
        if (! $to) {
            return;
        }

        try {
            Mail::to($to)->send(new NewEnquiryMail($enquiry));
        } catch (\Throwable $e) {
            Log::error('Enquiry notification failed: '.$e->getMessage(), ['enquiry_id' => $enquiry->id]);
        }
    }

    /** "+91 9820872510" when a country code was chosen; the number is kept as typed when it already starts with "+". */
    private function fullPhone(array $data): string
    {
        $number = trim((string) $data['phone']);
        $code = trim((string) ($data['country_code'] ?? ''));

        return ($code !== '' && ! str_starts_with($number, '+')) ? $code.' '.$number : $number;
    }
}
