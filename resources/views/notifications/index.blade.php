@extends('layouts.app')
@section('title', __('notifications_ui.title'))
@section('content')
<section class="section">
  <div class="container">
    <div class="page-header">
      <h1>{{ __('notifications_ui.title') }}</h1>
      @if ($notifications->total() > 0)
        <form method="post" action="{{ route('notifications.read-all') }}">
          @csrf
          <button type="submit" class="btn btn-secondary">{{ __('notifications_ui.mark_all') }}</button>
        </form>
      @endif
    </div>

    @forelse ($notifications as $n)
      <article class="card stack {{ $n->read_at ? '' : 'unread' }}">
        <div class="card-body">
          <p>
            @unless ($n->read_at)<span class="badge badge-info">{{ __('notifications_ui.unread') }}</span>@endunless
            {{ $n->data['message'] ?? '' }}
          </p>
          <p class="muted">
            <time datetime="{{ $n->created_at->toIso8601String() }}">@dt($n->created_at)</time>
            ({{ $n->created_at->diffForHumans() }})
          </p>
          <div class="actions">
            @if (! empty($n->data['url']))
              <a class="btn btn-sm btn-secondary" href="{{ $n->data['url'] }}">{{ __('notifications_ui.open') }}</a>
            @endif
            @unless ($n->read_at)
              <form method="post" action="{{ route('notifications.read', $n->id) }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-primary">{{ __('notifications_ui.mark_read') }}</button>
              </form>
            @endunless
          </div>
        </div>
      </article>
    @empty
      <x-empty>{{ __('notifications_ui.empty') }}</x-empty>
    @endforelse

    {{ $notifications->links() }}
  </div>
</section>
@endsection
