@extends('layouts.app')
@section('title', 'Заявка отправлена')
@section('content')
<section class="section"><div class="container stack">
    <h1>Спасибо! Заявка принята</h1>
    <p>Номер вашей заявки: <strong>№{{ $applicationId }}</strong>. После рассмотрения координатор EcoCity свяжется с вами по электронной почте.</p>
    <p><a class="btn btn-primary" href="{{ route('home') }}">На главную</a></p>
</div></section>
@endsection
