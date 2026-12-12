@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'block w-full min-h-[2.75rem] rounded-md border-ink/20 bg-white text-ink placeholder:text-ink/40 focus:border-ink focus:ring-1 focus:ring-ink disabled:bg-sand disabled:text-ink/50']) }}>
