@extends('layouts.app')

@section('title', 'Set New Password - AliarLIE Clothing')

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
            <h2 class="title">Set New Password</h2>
            <div class="bread-crumbs">
              <a href="{{ route('home') }}">Home<span class="breadcrumb-sep">></span></a>
              <span class="active">Set New Password</span>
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
              <form method="POST" action="{{ route('shop.password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="form-group mb-3">
                  <label for="reset_email" class="form-label">Email address</label>
                  <input type="email" class="form-control" id="reset_email" name="email" value="{{ old('email', $email) }}" autocomplete="username" required>
                </div>
                <div class="form-group mb-3">
                  <label for="reset_password" class="form-label">New password</label>
                  <input type="password" class="form-control" id="reset_password" name="password" minlength="8" autocomplete="new-password" required>
                  <small class="form-text text-muted">At least 8 characters.</small>
                </div>
                <div class="form-group mb-3">
                  <label for="reset_password_confirmation" class="form-label">Confirm new password</label>
                  <input type="password" class="form-control" id="reset_password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" required>
                </div>
                <button class="btn btn-theme btn-black w-100" type="submit">Save password</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
@endsection
