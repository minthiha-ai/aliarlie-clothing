@extends('layouts.app')

@section('title', $page->title.' - AliarLIE Clothing')

@section('content')
  @php
    $bannerImage = $banner?->image
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($banner->image)
        : asset('assets/img/photos/bg-page2.jpg');
  @endphp

  <!--== Start Page Title Area ==-->
  <section class="page-title-area bg-overlay-black2-6 bg-img" data-bg-img="{{ $bannerImage }}">
    <div class="container">
      <div class="row">
        <div class="col-lg-12">
          <div class="page-title-content">
            <h2 class="title">{{ $page->title }}</h2>
            <div class="bread-crumbs">
              <a href="{{ route('home') }}">Home<span class="breadcrumb-sep">></span></a>
              <span class="active">{{ $page->title }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!--== End Page Title Area ==-->

  <section class="py-5">
    <div class="container">
      <div class="row">
        <div class="col-lg-8 m-auto page-body">
          {!! str($page->body)->sanitizeHtml() !!}
        </div>
      </div>
    </div>
  </section>
@endsection

@push('styles')
  <style>
    /* The theme removes list markers everywhere. */
    .page-body ul { list-style: disc; padding-left: 1.5rem; margin-bottom: 1rem; }
    .page-body ol { list-style: decimal; padding-left: 1.5rem; margin-bottom: 1rem; }
    .page-body li { list-style: inherit; }
    .page-body h2, .page-body h3 { margin-top: 1.5rem; }
  </style>
@endpush
