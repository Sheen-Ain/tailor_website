@extends('layouts.app')

@section('title', __('orders.edit_title'))

@section('content')
    @include('modules.orders._wizard')
@endsection
