<ul class="pagination center">
    @if ($paginator->onFirstPage())<li class="disabled"><a><i class="material-icons">chevron_left</i></a></li>@else<li><a href="{{ $paginator->previousPageUrl() }}"><i class="material-icons">chevron_left</i></a></li>@endif
    @foreach ($elements as $element)
        @if (is_string($element))<li class="disabled"><a>{{ $element }}</a></li>@endif
        @if (is_array($element))@foreach ($element as $page => $url)<li class="{{ $page == $paginator->currentPage() ? 'active blue' : 'waves-effect' }}"><a href="{{ $url }}">{{ $page }}</a></li>@endforeach @endif
    @endforeach
    @if ($paginator->hasMorePages())<li class="waves-effect"><a href="{{ $paginator->nextPageUrl() }}"><i class="material-icons">chevron_right</i></a></li>@else<li class="disabled"><a><i class="material-icons">chevron_right</i></a></li>@endif
</ul>