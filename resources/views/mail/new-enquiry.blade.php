New enquiry received on {{ config('app.name') }}

Name:       {{ $enquiry->name }}
Phone:      {{ $enquiry->phone ?: '—' }}
@if($enquiry->email)
Email:      {{ $enquiry->email }}
@endif
Received:   {{ $enquiry->created_at->format('d M Y H:i') }}

Events:
@forelse($enquiry->eventList() as $i => $e)
{{ $i + 1 }}. {{ $e['type'] ?: 'Event' }}@if(!empty($e['date'])) — {{ \Illuminate\Support\Carbon::parse($e['date'])->format('d M Y') }}@endif @if(!empty($e['place'])) — {{ $e['place'] }}@endif

@empty
—
@endforelse

Message:
{{ $enquiry->message ?: '—' }}

Manage it in the admin panel: {{ url('/admin/enquiries/'.$enquiry->id) }}
