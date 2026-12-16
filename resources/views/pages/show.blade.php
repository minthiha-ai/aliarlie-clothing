@extends('layouts.app')

@section('title', "{$page->title} | AliarLIE Clothing")
@section('description', \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(strip_tags(str_replace('<', ' <', \Illuminate\Support\Str::sanitizeHtml((string) $page->body)))), 160))

@section('content')
  <x-page-head :title="$page->title" />
  <div class="shell">
    <div class="prose-page">{!! str($page->body)->sanitizeHtml() !!}</div>
  </div>
@endsection
