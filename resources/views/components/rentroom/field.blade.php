{{-- Campo di un form del modulo RentRoom: etichetta, input (o textarea) e messaggio di errore.
     Gli attributi in più (maxlength, min, step...) vengono passati all'input. --}}
@props([
    'name',               // nome del campo (anche chiave dell'errore e del valore old())
    'label',              // testo dell'etichetta
    'type' => 'text',     // tipo di input; 'textarea' per un'area di testo
    'value' => null,      // valore attuale, usato se non c'è un old()
    'required' => false,
    'hint' => null,       // suggerimento sotto il campo (facoltativo)
    'wide' => false,      // se true il campo occupa tutta la larghezza del form
])

<div @class(['rr-field', 'rr-form__full' => $wide])>
    <label for="{{ $name }}">
        {{ $label }}@if ($required) <span class="rr-field__req">*</span>@endif
    </label>

    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" {{ $attributes }} @required($required)>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}" {{ $attributes }} @required($required)>
    @endif

    @if ($hint)
        <small class="rr-field__hint">{{ $hint }}</small>
    @endif

    @error($name)
        <small class="rr-field__error">{{ $message }}</small>
    @enderror
</div>