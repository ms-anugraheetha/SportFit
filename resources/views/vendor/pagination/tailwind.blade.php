@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between gap-3 text-sm">
        <p class="hidden sm:block text-gray-500">
            {{ __('Showing') }} <span class="font-semibold text-ink">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-ink">{{ $paginator->lastItem() }}</span>
            {{ __('of') }} <span class="font-semibold text-ink">{{ $paginator->total() }}</span>
        </p>

        {{-- Phones: previous / next only --}}
        <div class="flex flex-1 items-center justify-between gap-3 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-[2.75rem] items-center rounded-md border border-ink/10 px-4 text-gray-400">{{ __('Previous') }}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-ink/15 bg-white px-4 font-semibold hover:bg-sand">{{ __('Previous') }}</a>
            @endif
            <span class="text-gray-500">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-[2.75rem] items-center rounded-md border border-ink/15 bg-white px-4 font-semibold hover:bg-sand">{{ __('Next') }}</a>
            @else
                <span class="inline-flex min-h-[2.75rem] items-center rounded-md border border-ink/10 px-4 text-gray-400">{{ __('Next') }}</span>
            @endif
        </div>

        {{-- Tablet and up: numbered pages --}}
        <ul class="hidden sm:flex items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-md text-gray-300" aria-disabled="true"><x-icon name="prev" class="w-4 h-4 rtl:rotate-180" /></span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-9 w-9 items-center justify-center rounded-md hover:bg-sand" aria-label="{{ __('Previous') }}"><x-icon name="prev" class="w-4 h-4 rtl:rotate-180" /></a>
                @endif
            </li>
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="inline-flex h-9 w-9 items-center justify-center text-gray-400">{{ $element }}</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex h-9 min-w-[2.25rem] items-center justify-center rounded-md bg-ink px-2 font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="inline-flex h-9 min-w-[2.25rem] items-center justify-center rounded-md px-2 hover:bg-sand" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-9 w-9 items-center justify-center rounded-md hover:bg-sand" aria-label="{{ __('Next') }}"><x-icon name="next" class="w-4 h-4 rtl:rotate-180" /></a>
                @else
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-md text-gray-300" aria-disabled="true"><x-icon name="next" class="w-4 h-4 rtl:rotate-180" /></span>
                @endif
            </li>
        </ul>
    </nav>
@endif
