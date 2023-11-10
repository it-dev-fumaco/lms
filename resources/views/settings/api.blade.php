@extends('layout', [
    'namePage' => ucwords($platform) . ' API',
    'activePage' => $platform .'_api',
    'user' => isset($user) ? $user : ''
])

@section('page-header')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">API Configuration</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item"><a href="#">API Configuration</a></li>
                    <li class="breadcrumb-item active text-capitalize">{{ $platform }}</li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>
@endsection
@section('content')
<!-- Main content -->
<section class="content">
    @if(session()->has('success'))
        <div class="row">
            <div class="col">
                <div class="alert alert-success alert-dismissible fade show text-center" role="alert">
                    {!! session()->get('success') !!}
                </div>
            </div>
        </div>
    @endif
    @if(session()->has('error'))
        <div class="row">
            <div class="col">
                <div class="alert alert-danger alert-dismissible fade show text-center" role="alert">
                    {!! session()->get('error') !!}
                </div>
            </div>
        </div>
    @endif
    <div class="col-md-6">
        <form action="/settings/api/{{ $platform }}" method="post">
            @csrf
            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title"><span class="text-capitalize">{{ $platform }}</span> API</h3>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="inputClientCompany">Base URL</label>
                        <input type="text" name="BASE_URL" class="form-control" value="{{ config($platform.'.base_url') }}">
                    </div>
                    <div class="form-group">
                        <label for="inputProjectLeader">API Key</label>
                        <input type="text" name="API_KEY" class="form-control" value="{{ config($platform.'.app_key') }}">
                    </div>
                    <div class="form-group">
                        <label for="inputProjectLeader">Secret Key</label>
                        <input type="text" name="CLIENT_ID" class="form-control" value="{{ config($platform.'.secret_key') }}">
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> SAVE</button>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection
@section('script')

@endsection
