@php
    $messages = $messages ?? trans('frontend');
    $parentId = $parentId ?? null;
    $compact = $compact ?? false;
    $submitLabel = $submitLabel ?? ($messages['submit_comment'] ?? 'Post comment');
    $user = auth()->user();
    $fieldClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-clay focus:outline-none focus:ring-2 focus:ring-clay/20';
    $oldContent = (string) old('parent_id', '') === (string) ($parentId ?? '') ? old('content', '') : '';
@endphp
<form action="{{ home_url('posts/'.$postId.'/comments', app()->getLocale()) }}" method="POST" class="space-y-4">
    @csrf

    @if ($parentId !== null && $parentId !== '')
        <input type="hidden" name="parent_id" value="{{ $parentId }}">
    @endif

    <div class="{{ $compact ? 'grid gap-3' : 'grid gap-3 sm:grid-cols-2' }}">
        <div>
            <label for="comment-name-{{ $parentId ?? 'root' }}" class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $messages['name'] ?? 'Name' }}</label>
            <input
                id="comment-name-{{ $parentId ?? 'root' }}"
                type="text"
                name="name"
                value="{{ old('name', $user?->name ?? '') }}"
                autocomplete="name"
                required
                class="{{ $fieldClass }}"
            >
            @if (isset($errors) && $errors->has('name'))
                <p class="mt-1 text-xs text-rose-600">{{ $errors->first('name') }}</p>
            @endif
        </div>

        <div>
            <label for="comment-email-{{ $parentId ?? 'root' }}" class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $messages['email'] ?? 'Email' }}</label>
            <input
                id="comment-email-{{ $parentId ?? 'root' }}"
                type="email"
                name="email"
                value="{{ old('email', $user?->email ?? '') }}"
                autocomplete="email"
                required
                class="{{ $fieldClass }}"
            >
            @if (isset($errors) && $errors->has('email'))
                <p class="mt-1 text-xs text-rose-600">{{ $errors->first('email') }}</p>
            @endif
        </div>
    </div>

    <div>
        <label for="comment-content-{{ $parentId ?? 'root' }}" class="mb-1.5 block text-xs font-semibold text-slate-600">{{ $messages['content'] ?? 'Comment' }}</label>
        <textarea
            id="comment-content-{{ $parentId ?? 'root' }}"
            name="content"
            rows="{{ $compact ? 3 : 4 }}"
            required
            class="{{ $fieldClass }}"
        >{{ $oldContent }}</textarea>
        @if (isset($errors) && $errors->has('content'))
            <p class="mt-1 text-xs text-rose-600">{{ $errors->first('content') }}</p>
        @endif
    </div>

    <button
        type="submit"
        class="inline-flex items-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-dark disabled:opacity-60"
    >
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="m22 2-7 20-4-9-9-4Z" />
            <path d="M22 2 11 13" />
        </svg>
        {{ $submitLabel }}
    </button>
</form>
