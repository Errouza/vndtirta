@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-lg border border-white/20 bg-white/5 text-white shadow-sm placeholder-white/40 focus:border-cyan-400 focus:ring-cyan-400 backdrop-blur-sm transition-colors']) }}>
