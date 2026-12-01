@extends('layouts.app')

@section('title', 'Pratinjau Berita')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900">Pratinjau berita admin</div>
    <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xs">
        @include('partials.berita_article', ['isPreview' => true])
    </article>
</div>
@endsection
