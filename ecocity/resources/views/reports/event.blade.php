@extends('layouts.app')
@section('title', __('reports.event_title').': '.$event->title)
@section('content')
<section class="section">
  <div class="container">
    <div class="page-header">
      <h1>{{ __('reports.event_title') }}: {{ $event->title }}</h1>
      <div class="actions">
        <a class="btn btn-secondary" href="{{ route('reports.index') }}">{{ __('reports.back') }}</a>
        <a class="btn btn-primary" href="{{ route('reports.event.csv', $event) }}">{{ __('reports.csv') }}</a>
      </div>
    </div>
    <p class="muted">{{ $event->direction->name }} · @dt($event->starts_at) · {{ $event->status->label() }}</p>

    <dl class="kv">
      <dt>{{ __('reports.teams') }}</dt><dd>{{ $totals['teams'] }}</dd>
      <dt>{{ __('reports.participants') }}</dt><dd>{{ $totals['participants'] }}</dd>
      <dt>{{ __('reports.occupied') }}</dt><dd>{{ $totals['occupied'] }} / {{ $event->capacity }}</dd>
      <dt>{{ __('reports.present') }}</dt><dd>{{ $totals['present'] }}</dd>
      <dt>{{ __('reports.absent') }}</dt><dd>{{ $totals['absent'] }}</dd>
      <dt>{{ __('reports.unmarked') }}</dt><dd>{{ $totals['unmarked'] }}</dd>
      <dt>{{ __('reports.attendance') }}</dt><dd>{{ $totals['attendance'] !== null ? $totals['attendance'].' %' : __('reports.none_value') }}</dd>
    </dl>

    @forelse ($registrations as $reg)
      <h2>{{ $reg->team->name }} ({{ $reg->members->count() }})</h2>
      <div class="table-wrap">
        <table class="table table-cards">
          <thead>
            <tr>
              <th scope="col">{{ __('reports.participant') }}</th>
              <th scope="col">{{ __('reports.email') }}</th>
              <th scope="col">{{ __('reports.phone') }}</th>
              <th scope="col">{{ __('reports.mark') }}</th>
            </tr>
          </thead>
          <tbody>
          @foreach ($reg->members as $m)
            <tr>
              <td data-label="{{ __('reports.participant') }}">{{ $m->user->name }}</td>
              <td data-label="{{ __('reports.email') }}">{{ $m->user->email }}</td>
              <td data-label="{{ __('reports.phone') }}">{{ $m->user->phone_formatted }}</td>
              <td data-label="{{ __('reports.mark') }}">
                @if ($m->attended === null){{ __('reports.none') }}@elseif ($m->attended){{ __('reports.yes') }}@else{{ __('reports.no') }}@endif
              </td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    @empty
      <x-empty>{{ __('reports.no_teams') }}</x-empty>
    @endforelse
  </div>
</section>
@endsection
