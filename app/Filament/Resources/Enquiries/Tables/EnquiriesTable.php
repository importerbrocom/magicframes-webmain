<?php

namespace App\Filament\Resources\Enquiries\Tables;

use App\Models\Enquiry;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EnquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Received')->dateTime('d M Y, H:i')->sortable()->extraAttributes(['style' => 'white-space:nowrap']),
                TextColumn::make('name')->searchable()->weight('bold')->extraAttributes(['style' => 'white-space:nowrap']),
                TextColumn::make('phone')->searchable()->copyable()->placeholder('—')->extraAttributes(['style' => 'white-space:nowrap']),
                TextColumn::make('email')->searchable()->copyable()->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('event_type')->label('Event')->badge()->placeholder('—')->toggleable()
                    ->description(fn (Enquiry $r) => count($r->eventList()) > 1 ? '+'.(count($r->eventList()) - 1).' more' : null),
                TextColumn::make('event_date')->date('d M Y')->sortable()->placeholder('—')->extraAttributes(['style' => 'white-space:nowrap']),
                TextColumn::make('crm')->label('CRM')->badge()
                    ->state(fn (Enquiry $r) => $r->crm_synced_at ? 'In CRM' : ($r->crm_error ? 'Not sent' : 'Waiting'))
                    ->color(fn ($state) => match ($state) { 'In CRM' => 'success', 'Not sent' => 'danger', default => 'gray' })
                    ->tooltip(fn (Enquiry $r) => $r->crm_synced_at ? 'Lead #'.$r->crm_lead_id.' in the CRM' : $r->crm_error)
                    ->visible(fn () => app(\App\Services\CrmLeads::class)->enabled())->toggleable(),
                SelectColumn::make('status')->options(Enquiry::STATUSES)->selectablePlaceholder(false)->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated(false)
            ->filters([
                SelectFilter::make('status')->options(Enquiry::STATUSES)->multiple(),
                SelectFilter::make('event_type')->options(fn () => collect(config('enquiry.event_types'))
                    ->merge(Enquiry::query()->whereNotNull('event_type')->distinct()->orderBy('event_type')->pluck('event_type'))
                    ->unique()->mapWithKeys(fn ($t) => [$t => $t])->all()),
                Filter::make('received')->schema([
                    DatePicker::make('from'), DatePicker::make('until'),
                ])->query(fn (Builder $q, array $data) => $q
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                    ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make(), EditAction::make(), DeleteAction::make()->requiresConfirmation()])
            ->toolbarActions([
                BulkActionGroup::make([
                    ...collect(Enquiry::STATUSES)->map(fn ($label, $status) => BulkAction::make("mark_$status")
                        ->label("Mark as $label")
                        ->action(fn (Collection $records) => $records->each->update(['status' => $status]))
                        ->deselectRecordsAfterCompletion())->values()->all(),
                    BulkAction::make('send_to_crm')->label('Send to CRM (Leads)')->icon('heroicon-o-arrow-up-tray')
                        ->visible(fn () => app(\App\Services\CrmLeads::class)->enabled())
                        ->action(function (Collection $records) {
                            $crm = app(\App\Services\CrmLeads::class);
                            $ok = $records->filter(fn (Enquiry $e) => $crm->push($e))->count();
                            \Filament\Notifications\Notification::make()
                                ->title("$ok of {$records->count()} enquiries are in the CRM")
                                ->{$ok === $records->count() ? 'success' : 'warning'}()->send();
                        })->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make()->requiresConfirmation(),
                ]),
            ]);
    }
}
