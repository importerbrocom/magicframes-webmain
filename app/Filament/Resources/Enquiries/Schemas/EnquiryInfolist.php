<?php

namespace App\Filament\Resources\Enquiries\Schemas;

use App\Models\Enquiry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EnquiryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Customer')->columns(3)->schema([
                TextEntry::make('name'),
                TextEntry::make('email')->placeholder('—')->copyable()->url(fn (Enquiry $r) => $r->email ? 'mailto:'.$r->email : null),
                TextEntry::make('phone')->placeholder('—')->copyable()->url(fn (Enquiry $r) => $r->phone ? 'tel:'.preg_replace('/[^0-9+]/', '', $r->phone) : null),
            ]),
            Section::make('Events')->columns(3)->schema([
                TextEntry::make('events_list')->label('Events (type — date — place)')->columnSpan(2)
                    ->state(fn (Enquiry $r) => $r->eventsSummary("\n") ?: null)->placeholder('—')
                    ->formatStateUsing(fn ($state) => nl2br(e($state)))->html(),
                TextEntry::make('created_at')->label('Submitted')->dateTime('d M Y, H:i'),
                TextEntry::make('message')->columnSpanFull()->prose()->placeholder('—'),
            ]),
            Section::make('Handling')->columns(3)->schema([
                TextEntry::make('status')->badge()
                    ->formatStateUsing(fn ($state) => Enquiry::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        Enquiry::STATUS_NEW => 'warning', Enquiry::STATUS_CONTACTED => 'info',
                        Enquiry::STATUS_IN_PROGRESS => 'primary', default => 'success',
                    }),
                TextEntry::make('status_changed_at')->dateTime('d M Y, H:i')->placeholder('—'),
                TextEntry::make('source_page')->placeholder('—'),
                TextEntry::make('crm_status')->label('CRM (Leads)')
                    ->state(fn (Enquiry $r) => $r->crm_synced_at ? 'Sent as lead #'.$r->crm_lead_id.' on '.$r->crm_synced_at->format('d M Y, H:i')
                        : ($r->crm_error ? 'Not sent yet: '.$r->crm_error : 'Waiting to be sent'))
                    ->visible(fn () => app(\App\Services\CrmLeads::class)->enabled())->columnSpan(2),
                TextEntry::make('admin_notes')->placeholder('No notes yet')->columnSpanFull(),
            ]),
        ]);
    }
}
