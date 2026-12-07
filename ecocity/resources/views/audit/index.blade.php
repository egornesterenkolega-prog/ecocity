@extends('layouts.app')
@section('title', __('audit.title'))
@section('content')
<section class="section">
  <div class="container">
    <div class="page-header"><h1>{{ __('audit.title') }}</h1></div>

    <form method="get" action="{{ route('audit.index') }}" class="filters">
      <x-select name="user_id" :label="__('audit.filters.user')" :options="$userOptions" :value="request('user_id')" :placeholder="__('audit.all')" />
      <x-select name="subject_type" :label="__('audit.filters.subject_type')" :options="$subjectOptions" :value="request('subject_type')" :placeholder="__('audit.all')" />
      <x-select name="action" :label="__('audit.filters.action')" :options="$actionOptions" :value="request('action')" :placeholder="__('audit.all')" />
      <x-field name="from" type="date" :label="__('audit.filters.from')" :value="request('from')" />
      <x-field name="to" type="date" :label="__('audit.filters.to')" :value="request('to')" />
      <div class="actions">
        <button type="submit" class="btn btn-primary">{{ __('audit.filter') }}</button>
        <a class="btn btn-secondary" href="{{ route('audit.index') }}">{{ __('audit.reset') }}</a>
      </div>
    </form>

    @if ($logs->isEmpty())
      <x-empty>{{ __('audit.empty') }}</x-empty>
    @else
      <div class="table-wrap">
        <table class="table table-cards">
          <thead>
            <tr>
              <th scope="col">{{ __('audit.cols.date') }}</th>
              <th scope="col">{{ __('audit.cols.user') }}</th>
              <th scope="col">{{ __('audit.cols.action') }}</th>
              <th scope="col">{{ __('audit.cols.object') }}</th>
              <th scope="col">{{ __('audit.cols.changes') }}</th>
              <th scope="col">{{ __('audit.cols.ip') }}</th>
            </tr>
          </thead>
          <tbody>
          @foreach ($logs as $log)
            <tr>
              <td data-label="{{ __('audit.cols.date') }}">@dt($log->created_at)</td>
              <td data-label="{{ __('audit.cols.user') }}">{{ $log->user?->name ?? __('audit.system') }}</td>
              <td data-label="{{ __('audit.cols.action') }}">{{ __('audit.actions.'.$log->action) === 'audit.actions.'.$log->action ? $log->action : __('audit.actions.'.$log->action) }}</td>
              <td data-label="{{ __('audit.cols.object') }}">@if ($log->subject_type){{ __('audit.subjects.'.$log->subject_type) === 'audit.subjects.'.$log->subject_type ? $log->subject_type : __('audit.subjects.'.$log->subject_type) }} #{{ $log->subject_id }}@endif</td>
              <td data-label="{{ __('audit.cols.changes') }}">
                @if ($log->old_values)<div class="muted">{{ __('audit.old') }}:</div><pre>{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>@endif
                @if ($log->new_values)<div class="muted">{{ __('audit.new') }}:</div><pre>{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>@endif
              </td>
              <td data-label="{{ __('audit.cols.ip') }}">{{ $log->ip }}</td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
      {{ $logs->links() }}
    @endif
  </div>
</section>
@endsection
