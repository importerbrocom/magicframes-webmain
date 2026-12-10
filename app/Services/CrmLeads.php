<?php

namespace App\Services;

use App\Models\Enquiry;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends contact-form enquiries to the Magic Frames CRM (Leads).
 *
 * Configured in .env: CRM_LEADS_URL (e.g. https://magic.nokkoo.in/integrations/website/leads)
 * and CRM_LEADS_TOKEN (same value as WEBSITE_LEAD_TOKEN in the CRM's .env). Without both,
 * nothing is sent. The enquiry is always saved on the website first; a failed send is
 * recorded on the enquiry and retried by `crm:push` (scheduled every 10 minutes).
 * The CRM ignores repeats of the same enquiry id, so retrying is safe.
 */
class CrmLeads
{
    /** Give up retrying automatically after this many attempts (the admin can still resend). */
    public const MAX_ATTEMPTS = 20;

    public function enabled(): bool
    {
        return filled(config('services.crm.leads_url')) && filled(config('services.crm.token'));
    }

    /** @return bool true when the CRM has the lead */
    public function push(Enquiry $enquiry): bool
    {
        if (! $this->enabled() || $enquiry->crm_synced_at) {
            return (bool) $enquiry->crm_synced_at;
        }

        $enquiry->forceFill(['crm_attempts' => $enquiry->crm_attempts + 1]);

        try {
            $res = Http::timeout((int) config('services.crm.timeout', 8))->acceptJson()->asJson()
                ->withUserAgent('MagicFramesWebsite/1.0 (+'.rtrim((string) config('app.url'), '/').')')
                ->withHeaders(['X-Website-Token' => (string) config('services.crm.token')])
                ->post((string) config('services.crm.leads_url'), $this->payload($enquiry));

            if ($res->successful() && $res->json('lead_id')) {
                $enquiry->forceFill(['crm_lead_id' => (int) $res->json('lead_id'), 'crm_synced_at' => now(), 'crm_error' => null])->saveQuietly();

                return true;
            }

            $msg = $res->json('message') ?: 'CRM answered '.$res->status().'.';
            if (str_contains($res->body(), 'Imunify360')) {
                $msg = 'Blocked by the CRM server firewall (Imunify360). Ask the CRM hosting to whitelist this website server IP.';
            }
            if ($res->status() === 422 && is_array($res->json('errors'))) {
                $msg .= ' '.collect($res->json('errors'))->flatten()->first();
            }
            $this->fail($enquiry, $msg);
        } catch (Throwable $e) {
            $this->fail($enquiry, 'Could not reach the CRM: '.$e->getMessage());
        }

        return false;
    }

    public function payload(Enquiry $enquiry): array
    {
        return [
            'enquiry_id' => $enquiry->id,
            'name' => $enquiry->name,
            'phone' => $enquiry->phone,
            'email' => $enquiry->email,
            'message' => $enquiry->message,
            'source_page' => $enquiry->source_page,
            'submitted_at' => $enquiry->created_at?->toIso8601String(),
            'events' => collect($enquiry->eventList())->map(fn ($e) => [
                'type' => $e['type'] ?? null, 'date' => $e['date'] ?? null, 'place' => $e['place'] ?? null,
            ])->values()->all(),
        ];
    }

    private function fail(Enquiry $enquiry, string $message): void
    {
        $enquiry->forceFill(['crm_error' => mb_substr($message, 0, 255)])->saveQuietly();
        Log::warning('CRM lead push failed: '.$message, ['enquiry_id' => $enquiry->id]);
    }
}
