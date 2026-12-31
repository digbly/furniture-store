@extends('frontend.layout')

@php
    $postTitle = $post['title'] ?? '';
    $postDescription = trim(strip_tags((string) ($post['description'] ?? '')));
    $postMetaDescription = $postDescription !== ''
        ? \Illuminate\Support\Str::limit($postDescription, 160)
        : __('frontend.meta_description_post', ['title' => $postTitle]);
@endphp

@section('title', $postTitle)
@section('description', $postMetaDescription)
@section('og_type', 'article')
@if (! empty($post['thumbnail']))
    @section('og_image', $post['thumbnail'])
@endif

@section('breadcrumbs')
    @include('frontend.components.breadcrumbs', [
        'title' => $post['title'] ?? '',
        'crumbs' => collect($post['categories'] ?? [])->take(1)->mapWithKeys(fn ($category) => [$category['name'] => $category['url'] ?? '#'])->all(),
    ])
@endsection

@section('content')
    @php
        $messages = $messages ?? trans('frontend');
        $commentStatus = $commentStatus ?? null;
        $comments = $comments ?? ['data' => [], 'total' => 0];
        $formatDate = fn (?string $value): string => ! empty($value)
            ? \Illuminate\Support\Carbon::parse($value)->locale(app()->getLocale())->isoFormat('LL')
            : '';
    @endphp

    <article>
        <header class="mx-auto max-w-3xl text-center">
            <p class="flex flex-wrap justify-center gap-3 text-xs uppercase tracking-[0.2em]">
                @foreach ($post['categories'] ?? [] as $category)
                    <a href="{{ $category['url'] ?? '#' }}" class="inline-flex min-h-6 items-center text-clay">{{ $category['name'] }}</a>
                @endforeach
            </p>
            <h1 class="mt-4 text-3xl leading-tight text-ink sm:text-5xl">{{ $post['title'] ?? '' }}</h1>
            @if (! empty($post['description']))
                <p class="mt-5 text-base leading-7 text-slate-600">{{ $post['description'] }}</p>
            @endif
            <p class="mt-5 text-xs text-slate-500">
                {{ $messages['by'] }} {{ $post['author_name'] ?? $siteName }} ·
                <time datetime="{{ $post['created_at'] ?? '' }}">{{ $formatDate($post['created_at'] ?? null) }}</time> ·
                {{ $post['views'] ?? 0 }} {{ $messages['views'] }}
            </p>
        </header>

        @if (! empty($post['thumbnail']))
            <img src="{{ $post['thumbnail'] }}" alt="" class="mx-auto mt-10 aspect-[14/9] w-full max-w-4xl object-cover">
        @endif

        <div class="mx-auto mt-10 max-w-2xl">
            <div class="article-content">{!! $post['content'] ?? '' !!}</div>
        </div>

        <section id="comments" class="mx-auto mt-16 max-w-3xl border-t border-slate-200 pt-8">
            <h2 class="flex items-center gap-2 text-xl font-bold tracking-tight text-slate-900">
                <svg class="h-5 w-5 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                </svg>
                {{ $messages['comments'] ?? 'Comments' }}
                <span class="text-sm font-semibold text-slate-400">({{ $comments['total'] ?? 0 }})</span>
            </h2>

            @if (! empty($commentStatus))
                <p class="mt-4 border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800" role="status">{{ $commentStatus }}</p>
            @endif

            <div class="mt-6">
                @include('frontend.components.comments.comment-list', ['postId' => $post['id'] ?? null, 'comments' => $comments['data'] ?? []])
            </div>

            @include('frontend.components.pagination', ['paginator' => $comments])

            <div class="mt-10 border border-slate-200 bg-white p-6">
                <h3 class="mb-4 flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-ink">
                    <svg class="h-4 w-4 text-clay" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M12 20h9" />
                        <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
                    </svg>
                    {{ $messages['leave_comment'] ?? 'Leave a comment' }}
                </h3>
                @include('frontend.components.comments.comment-form', [
                    'postId' => $post['id'] ?? null,
                    'submitLabel' => $messages['submit_comment'] ?? 'Post comment',
                ])
            </div>
        </section>
    </article>
@endsection
