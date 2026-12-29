@php
    $messages = $messages ?? trans('frontend');
    $comments = $comments ?? [];
    $postId = $postId ?? null;
@endphp
@if (count($comments) === 0)
    <div class="rounded-xl border border-dashed border-slate-200 bg-white px-6 py-10 text-center">
        <p class="text-sm text-slate-500">{{ $messages['no_comments'] ?? 'No comments yet.' }}</p>
    </div>
@else
    <ul class="space-y-6">
        @foreach ($comments as $comment)
            @include('frontend.components.comments.comment-item', ['postId' => $postId, 'comment' => $comment])
        @endforeach
    </ul>
@endif
