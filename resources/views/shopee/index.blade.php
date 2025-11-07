@extends('layouts.flux')

@section('content')

<flux:button href="{{ $authorizationLink }}">
    Link Shopee
</flux:button>


<a href="/shopee/orders">
    Orders
</a>
@endsection
