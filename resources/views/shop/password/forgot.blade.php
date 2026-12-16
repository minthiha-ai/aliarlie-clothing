@extends('layouts.app')

@section('title', 'Reset Password - AliarLIE Clothing')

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
            <h2 class="title">Reset Password</h2>
            <div class="bread-crumbs">
              <a href="{{ route('home') }}">Home<span class="breadcrumb-sep">></span></a>
              <span class="active">Reset Password</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
  <!--== End Page Title Area ==-->

  <section class="account-login-area">
    <div class="container">
      <div class="row">
        <div class="col-lg-7 m-auto">
          <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
              <p class="text-muted mb-4">Enter your account email and we'll send you a link to set a new password. This also works if you signed up with Google.</p>
              <form method="POST" action="{{ route('shop.password.email') }}">
                @csrf
                <div class="form-group mb-3">
                  <label for="reset_email" class="form-label">Email address</label>
                  <input type="email" class="form-control" id="reset_email" name="email" value="{{ old('email', auth('customer')->user()?->email) }}" autocomplete="email" required>
                </div>
                <button class="btn btn-theme btn-black w-100" type="submit">Send link</button>
              </form>
              <div class="mt-3 text-center">
                <a href="{{ route('shop.account') }}" class="btn btn-link">Back to account</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
@endsection
