<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center min-h-[2.75rem] px-4 py-2 bg-white border border-ink/20 rounded-md font-semibold text-xs text-ink uppercase tracking-widest hover:bg-sand focus:outline-none focus:ring-2 focus:ring-ink focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
