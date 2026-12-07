@extends('layouts.app')
@section('title', __('reports.title'))
@section('content')
<section class="section">
  <div class="container">
    <div class="page-header"><h1>{{ __('reports.title') }}</h1></div>

    <form method="get" action="{{ route('reports.index') }}" class="filters">
      <x-field name="from" type="date" :label="__('reports.from')" :value="$fromDate" />
      <x-field name="to" type="date" :label="__('reports.to')" :value="$toDate" />
      <div class="actions"><button type="submit" class="btn btn-primary">{{ __('reports.apply') }}</button></div>
    </form>
    <p class="muted">{{ __('reports.period') }}: {{ $fromDate }} — {{ $toDate }}</p>

    <h2>{{ __('reports.summary') }}</h2>
    <div class="table-wrap">
      <table class="table table-cards">
        <thead>
          <tr>
            <th scope="col">{{ __('reports.direction') }}</th>
            <th scope="col">{{ __('reports.events') }}</th>
            @foreach (\App\Enums\EventStatus::cases() as $s)<th scope="col">{{ $s->label() }}</th>@endforeach
            <th scope="col">{{ __('reports.teams') }}</th>
            <th scope="col">{{ __('reports.participants') }}</th>
            <th scope="col">{{ __('reports.fill') }}</th>
            <th scope="col">{{ __('reports.attendance') }}</th>
          </tr>
        </thead>
        <tbody>
        @foreach ($summary as $row)
          <tr>
            <th scope="row" data-label="{{ __('reports.direction') }}">{{ $row->direction->name }}</th>
            <td data-label="{{ __('reports.events') }}">{{ $row->total }}</td>
            @foreach (\App\Enums\EventStatus::cases() as $s)
              <td data-label="{{ $s->label() }}">{{ $row->status_counts[$s->value] }}</td>
            @endforeach
            <td data-label="{{ __('reports.teams') }}">{{ $row->teams }}</td>
            <td data-label="{{ __('reports.participants') }}">{{ $row->participants }}</td>
            <td data-label="{{ __('reports.fill') }}">{{ $row->fill !== null ? $row->fill.' %' : __('reports.none_value') }}</td>
            <td data-label="{{ __('reports.attendance') }}">{{ $row->attendance !== null ? $row->attendance.' %' : __('reports.none_value') }}</td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>

    <h2>{{ __('reports.top') }}</h2>
    @if ($top->isEmpty())
      <x-empty>{{ __('reports.top_empty') }}</x-empty>
    @else
      <div class="table-wrap">
        <table class="table table-cards">
          <thead><tr><th scope="col">#</th><th scope="col">{{ __('reports.volunteer') }}</th><th scope="col">{{ __('reports.visited') }}</th></tr></thead>
          <tbody>
          @foreach ($top as $i => $v)
            <tr>
              <td data-label="#">{{ $i + 1 }}</td>
              <td data-label="{{ __('reports.volunteer') }}">{{ $v->name }}</td>
              <td data-label="{{ __('reports.visited') }}">{{ $v->visited }}</td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    @endif

    <h2>{{ __('reports.events_list') }}</h2>
    @if ($events->isEmpty())
      <x-empty>{{ __('audit.empty') }}</x-empty>
    @else
      <div class="table-wrap">
        <table class="table table-cards">
          <tbody>
          @foreach ($events as $e)
            <tr>
              <td data-label="{{ __('reports.events') }}">{{ $e->title }}</td>
              <td data-label="{{ __('reports.direction') }}">{{ $e->direction->name }}</td>
              <td data-label="{{ __('reports.period') }}">@dt($e->starts_at)</td>
              <td data-label="{{ __('reports.occupied') }}">{{ $e->occupiedSeats() }} / {{ $e->capacity }}</td>
              <td><a class="btn btn-sm btn-secondary" href="{{ route('reports.event', $e) }}">{{ __('reports.open') }}</a></td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
      @if ($eventsTotal > $events->count())
        <p class="muted">{{ __('reports.events_cap', ['shown' => $events->count(), 'total' => $eventsTotal]) }}</p>
      @endif
    @endif
  </div>
</section>
@endsection
