@extends('frontend.layouts.base')

@section('content')
    @include('frontend.inc.breadcrumb')

    @include('frontend.inc.afcicitalia')

    <section class="pb-5">
        <div class="container container-narrow">
            <div class="text-center">
                <a href="https://afcicitalia.com/" target="_blank" rel="noopener noreferrer"
                    class="volunteer-cta-link">
                    Visit AfCiC Italia
                    <span aria-hidden="true">↗</span>
                </a>
            </div>
        </div>
    </section>
@endsection
