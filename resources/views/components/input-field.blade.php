@props(['label', 'name', 'type' => 'text', 'value' => null, 'required' => false, 'placeholder' => null])

<div>
    <label class="label" for="{{ $name }}">{{ $label }} @if ($required) <span class="text-red-500">*</span> @endif</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        placeholder="{{ $placeholder }}"
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'input '.($errors->has($name) ? 'input-error' : '')]) }}
    />
    @error($name)
        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
