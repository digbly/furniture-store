{{-- Centred heading with a short rule underneath. --}}
<div class="mb-10 text-center">
    <{{ $tag ?? 'h2' }} class="text-xl font-bold uppercase tracking-wide {{ $class ?? 'text-ink' }} sm:text-2xl">{{ $title }}</{{ $tag ?? 'h2' }}>
    <span class="mx-auto mt-3 block h-0.5 w-6 bg-current {{ $class ?? 'text-ink' }}" aria-hidden="true"></span>
    @if (! empty($subtitle))
        <p class="mx-auto mt-4 max-w-2xl text-sm leading-6 {{ $class ?? 'text-slate-500' }}">{{ $subtitle }}</p>
    @endif
</div>
