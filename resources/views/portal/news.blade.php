@extends('layouts.ui-nasabah')

@section('title', __('app.news.title'))

@section('hero')
    @php
        $lastSyncedWib = $lastSyncedAt?->copy()->timezone('Asia/Jakarta');
    @endphp
    <x-page-hero
        :title="__('app.news.title')"
        icon="bi-newspaper"
        :breadcrumbs="[
            ['label' => __('app.portal_nasabah'), 'url' => route('nasabah.dashboard')],
            ['label' => __('app.nav.news')],
        ]"
        :badge="$lastSyncedWib ? __('app.news.last_updated', ['time' => $lastSyncedWib->translatedFormat('d M Y, H:i')]) : null"
    >
        {{ __('app.news.subtitle') }}
    </x-page-hero>
@endsection

@section('content')
    @if($articles->isEmpty())
        <div class="card shadow-sm">
            <div class="card-body">
                <x-empty-state
                    icon="bi-newspaper"
                    :message="__('app.news.empty')"
                />
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach($articles as $article)
                @php
                    $publishedWib = $article->published_at?->copy()->timezone('Asia/Jakarta');
                @endphp
                <div class="col-12 col-md-6 col-lg-4">
                    <article class="card sk-news-card h-100 shadow-sm">
                        <div class="sk-news-card__media">
                            @if($article->image_url)
                                <img
                                    src="{{ $article->image_url }}"
                                    alt="{{ $article->title }}"
                                    class="sk-news-card__img"
                                    loading="lazy"
                                    referrerpolicy="no-referrer"
                                >
                            @else
                                <div class="sk-news-card__placeholder" aria-hidden="true">
                                    <i class="bi bi-newspaper"></i>
                                </div>
                            @endif
                        </div>

                        <div class="card-body d-flex flex-column">
                            <div class="sk-news-card__meta mb-2">
                                <span class="sk-news-card__source">
                                    <i class="bi bi-broadcast me-1" aria-hidden="true"></i>{{ $article->source_name }}
                                </span>
                                <time
                                    class="sk-news-card__date"
                                    datetime="{{ $publishedWib?->toIso8601String() }}"
                                >
                                    {{ $publishedWib ? $publishedWib->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}
                                </time>
                            </div>

                            <h2 class="sk-news-card__title h6 fw-bold mb-2">
                                <a
                                    href="{{ $article->url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="sk-news-card__link"
                                >
                                    {{ $article->title }}
                                </a>
                            </h2>

                            @if($article->summary)
                                <p class="sk-news-card__summary text-muted small mb-3">
                                    {{ $article->summary }}
                                </p>
                            @endif

                            <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                                <a
                                    href="{{ $article->url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-sm btn-outline-success"
                                >
                                    {{ __('app.news.read_original') }}
                                    <i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            @if($articles->hasPages())
                {{ $articles->links() }}
            @else
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                    <small class="text-muted">
                        {{ __('app.pagination.showing') }} {{ $articles->firstItem() }}&ndash;{{ $articles->lastItem() }} {{ __('app.pagination.of') }} {{ number_format($articles->total(), 0, ',', '.') }} {{ __('app.pagination.items.news') }}
                    </small>
                </div>
            @endif
        </div>
    @endif

    <p class="sk-news-disclaimer text-muted small mt-4 mb-0">
        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ __('app.news.disclaimer') }}
    </p>
@endsection
