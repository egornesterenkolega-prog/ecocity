@if ($paginator->hasPages())
    <nav aria-label="Постраничная навигация">
        <ul class="pagination">
            @if ($paginator->onFirstPage())
                <li class="disabled"><span aria-disabled="true">« Назад</span></li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev">« Назад</a></li>
            @endif

            @if (isset($elements))
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li class="disabled"><span>{{ $element }}</span></li>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <li><span aria-current="page">{{ $page }}</span></li>
                            @else
                                <li><a href="{{ $url }}" aria-label="Страница {{ $page }}">{{ $page }}</a></li>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            @else
                <li><span aria-current="page">{{ $paginator->currentPage() }}</span></li>
            @endif

            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next">Вперёд »</a></li>
            @else
                <li class="disabled"><span aria-disabled="true">Вперёд »</span></li>
            @endif
        </ul>
    </nav>
@endif
