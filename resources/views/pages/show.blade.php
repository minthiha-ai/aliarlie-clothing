@extends('layouts.app')

@section('title', "{$page->title} | AliarLIE Clothing")

@section('content')
  <x-page-head :title="$page->title" />
  <div class="shell">
    <div class="prose-page">{!! str($page->body)->sanitizeHtml() !!}</div>
  </div>
@endsection
