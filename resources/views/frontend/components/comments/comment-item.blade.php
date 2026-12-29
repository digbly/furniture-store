@php
    $messages = $messages ?? trans('frontend');
    $replies = $comment['replies'] ?? [];
    $authorName = (string) ($comment['author_name'] ?? '');
    $initial = $authorName !== '' ? mb_strtoupper(mb_substr($authorName, 0, 1)) : '?';
    $createdAt = ! empty($comment['created_at'])
        ? \Illuminate\Support\Carbon::parse($comment['created_at'])->format('M j, Y, h:i A')
        : '';
@endphp
<li class="space-y-4">
    <div class="flex gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand/10 text-sm font-bold text-ink">{{ $initial }}</span>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span class="text-sm font-semibold text-slate-800">{{ $authorName }}</span>
                <span class="text-xs text-slate-400">{{ $createdAt }}</span>
            </div>
            <p class="mt-1.5 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $comment['content'] ?? '' }}</p>

            <details class="group mt-3">
                <summary class="inline-flex cursor-pointer list-none items-center gap-1.5 text-xs font-semibold text-clay transition-colors hover:text-brand-dark">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M9 17H7A5 5 0 0 1 7 7h2M15 7h2a5 5 0 0 1 0 10h-2M8 12h8" />
                    </svg>
                    {{ $messages['reply'] ?? 'Reply' }}
                </summary>
                <div class="mt-3 rounded-xl bg-paper p-4">
                    @include('frontend.components.comments.comment-form', [
                        'postId' => $postId,
                        'parentId' => $comment['id'] ?? null,
                        'compact' => true,
                        'submitLabel' => $messages['reply'] ?? 'Reply',
                    ])
                </div>
            </details>
        </div>
    </div>

    @if (count($replies) > 0)
        <ul class="ml-6 space-y-4 border-l-2 border-clay/15 pl-4 sm:ml-12">
            @foreach ($replies as $reply)
                @include('frontend.components.comments.comment-item', ['postId' => $postId, 'comment' => $reply])
            @endforeach
        </ul>
    @endif
</li>
