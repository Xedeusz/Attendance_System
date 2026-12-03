@props(['categories' => [], 'value' => null, 'id' => 'event_category', 'label' => 'Event category'])
@php($fieldId = $id)
<div class="form-group">
    <div class="field-label-row"><label class="field-label" for="{{ $fieldId }}">{{ $label }}</label><span class="field-required" aria-hidden="true">Required</span></div>
    <select id="{{ $fieldId }}" name="event_category" class="field" x-ref="eventCategory" required @error('event_category') aria-invalid="true" @enderror>
        <option value="">Select Event Category</option>
        @foreach($categories as $key => $text)
            <option value="{{ $key }}" @selected((string) old('event_category', $value) === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
    @error('event_category')<p class="field-error" id="{{ $fieldId }}-error">{{ $message }}</p>@enderror
</div>
