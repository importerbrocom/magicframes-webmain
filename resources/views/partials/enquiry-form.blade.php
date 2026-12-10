@php
  $prefill = '';
  if ($want = request()->query('service')) {
    $hit = collect(\App\Services\SiteData::services())->firstWhere('slug', (string) $want);
    $prefill = $hit ? 'I am interested in '.$hit['title'].'. ' : '';
  }
@endphp
{{-- Real enquiry form: submitted by public/js/site.js to POST /api/v1/enquiries --}}
@php $uid = 'f'.substr(md5(uniqid('', true)), 0, 6); @endphp
<form class="rsvp__form" data-enquiry novalidate @isset($reveal) data-reveal="right" @endisset>
  <div class="field"><input type="text" name="name" required minlength="2" maxlength="120" placeholder=" " id="{{ $uid }}-name" autocomplete="name" /><label for="{{ $uid }}-name">Your Name</label><small class="field__error" data-error="name"></small></div>
  <div class="field"><input type="tel" name="phone" required maxlength="40" placeholder=" " id="{{ $uid }}-phone" autocomplete="tel" inputmode="tel" /><label for="{{ $uid }}-phone">Phone Number</label><small class="field__error" data-error="phone"></small></div>

  {{-- Events: visitors can add as many as they need; each has a type (from the list, or their own via Customize), date and place --}}
  <div class="events" data-events data-max="{{ \App\Http\Controllers\Api\V1\EnquiryController::MAX_EVENTS }}">
    <p class="events__title">Your Events</p>
    <div class="events__list" data-event-list></div>
    <small class="field__error" data-error="events"></small>
    <button type="button" class="events__add" data-event-add><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Event</button>
  </div>
  <template data-event-tpl>
    <div class="event" data-event>
      <div class="event__top">
        <span class="event__num" data-event-num>Event 1</span>
        <button type="button" class="event__btn event__btn--del" data-event-del><i class="fa-regular fa-trash-can" aria-hidden="true"></i> Delete</button>
      </div>
      <div class="field field--static event__type">
        <div class="event__pick" data-mode="list">
          <select data-event-select aria-label="Event type"><option value="">Select…</option>@foreach(config('enquiry.event_types') as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach</select>
          <button type="button" class="event__btn" data-event-customize><i class="fa-solid fa-pen" aria-hidden="true"></i> Customize</button>
        </div>
        <div class="event__pick" data-mode="edit" hidden>
          <input type="text" data-event-custom maxlength="60" placeholder="Type your event, e.g. Baptism" aria-label="Your own event name" />
          <button type="button" class="event__btn event__btn--ok" data-event-save><i class="fa-solid fa-check" aria-hidden="true"></i> Save</button>
          <button type="button" class="event__btn" data-event-cancel>Cancel</button>
        </div>
        <div class="event__pick" data-mode="saved" hidden>
          <span class="event__chip" data-event-name></span>
          <button type="button" class="event__btn" data-event-edit><i class="fa-solid fa-pen" aria-hidden="true"></i> Edit</button>
          <button type="button" class="event__btn event__btn--del" data-event-uncustom><i class="fa-solid fa-xmark" aria-hidden="true"></i> Remove</button>
        </div>
        <label>Event Type</label>
        <small class="field__error" data-error="events.N.type"></small>
      </div>
      <div class="field-row">
        <div class="field field--static"><input type="date" data-event-date min="{{ date('Y-m-d') }}" aria-label="Event date" /><label>Event Date</label><small class="field__error" data-error="events.N.date"></small></div>
        <div class="field field--static"><input type="text" data-event-place maxlength="150" placeholder="City or venue" aria-label="Event place" /><label>Place</label><small class="field__error" data-error="events.N.place"></small></div>
      </div>
    </div>
  </template>

  <div class="field"><textarea name="message" rows="4" required minlength="10" maxlength="3000" placeholder=" " id="{{ $uid }}-msg">{{ $prefill ?? '' }}</textarea><label for="{{ $uid }}-msg">Tell us about your day</label><small class="field__error" data-error="message"></small></div>
  {{-- Honeypot: invisible to people, tempting to bots --}}
  <div class="hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off" /></label></div>
  <button class="btn" type="submit">Send Request</button>
  <p class="form-status" role="status" aria-live="polite" data-status></p>
</form>
