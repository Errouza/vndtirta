@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-sm font-medium text-white/90']) }}>
    {{ $value ?? $slot }}
</label>
