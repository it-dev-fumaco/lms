@extends('layouts.flux')

@section('content')
    <a href="{{ $authorizationLink }}">
    Authorize LMS App
</a>


<a href="/shopee/orders">
    Orders
</a>

@isset($message)
<div>{{ $message }}</div>
@endisset
@endsection
