@extends('layouts.app')
@section('title', 'Buat Laporan TBM')
@section('heading', 'Buat Laporan TBM')
@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Toolbox Meeting', 'url' => route('tbm.index')],
        ['label' => 'Buat Laporan'],
    ]])
@endsection
@section('content')
    @include('tbm._form', ['action' => route('tbm.store'), 'method' => 'POST'])
@endsection
