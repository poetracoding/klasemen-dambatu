@extends('layouts.app')

@section('title', 'Pratinjau Berita')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-4 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200/70 dark:border-amber-800/70 px-4 py-3 text-sm font-semibold text-amber-900 dark:text-amber-200">Pratinjau berita admin</div>
    <article class="overflow-hidden rounded-3xl border border-stone-200/90 dark:border-slate-800 bg-[#fffdfa] dark:bg-slate-900 shadow-xs">
        @include('partials.berita_article', ['isPreview' => true])
    </article>
</div>
@endsection
