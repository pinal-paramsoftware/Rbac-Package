@extends('layouts.master-without-nav')
@section('title')
    Error 404
@endsection
@section('content')
    <div class="my-5 pt-sm-5">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="text-center">
                        <div class="row justify-content-center">
                            <div class="col-sm-4">
                                <div class="error-img">
                                    <img src="{{ asset('assets/images/404-error.png') }}" alt=""
                                        class="img-fluid mx-auto d-block">
                                </div>
                            </div>
                        </div>
                        <h4 class="text-uppercase mt-4">Sorry, page not found</h4>
                        <p class="text-muted">The page you are looking for does not exist or has been moved.</p>
                        <div class="mt-5">
                            <a class="btn btn-primary waves-effect waves-light" href="{{ route('dashboard') }}">Back to
                                Dashboard</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
