@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ 'ページ切り替え' }}">

        <div class="flex gap-2 items-center justify-between sm:hidden">

            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-stone-600 bg-white border border-stone-300 cursor-not-allowed leading-5 rounded-md">
                    {!! '« 前へ' !!}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center px-4 py-2 text-sm font-medium text-stone-800 bg-white border border-stone-300 leading-5 rounded-md hover:text-stone-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800 active:bg-stone-100 active:text-stone-800 transition ease-in-out duration-150 hover:bg-stone-100">
                    {!! '« 前へ' !!}
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center px-4 py-2 text-sm font-medium text-stone-800 bg-white border border-stone-300 leading-5 rounded-md hover:text-stone-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800 active:bg-stone-100 active:text-stone-800 transition ease-in-out duration-150 hover:bg-stone-100">
                    {!! '次へ »' !!}
                </a>
            @else
                <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-stone-600 bg-white border border-stone-300 cursor-not-allowed leading-5 rounded-md">
                    {!! '次へ »' !!}
                </span>
            @endif

        </div>

        <div class="hidden sm:flex-1 sm:flex sm:gap-2 sm:items-center sm:justify-between">

            <div>
                <p class="text-sm text-stone-700 leading-5">
                    全<span class="font-medium">{{ $paginator->total() }}</span>件中
                    @if ($paginator->firstItem())
                        <span class="font-medium">{{ $paginator->firstItem() }}</span>～
                        <span class="font-medium">{{ $paginator->lastItem() }}</span>件を表示
                    @else
                        {{ $paginator->count() }}件を表示
                    @endif
                </p>
            </div>

            <div>
                <span class="inline-flex rtl:flex-row-reverse shadow-sm rounded-md">

                    {{-- Previous Page Link --}}
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="{{ '« 前へ' }}">
                            <span class="inline-flex items-center px-2 py-2 text-sm font-medium text-stone-500 bg-white border border-stone-300 cursor-not-allowed rounded-l-md leading-5" aria-hidden="true">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center px-2 py-2 text-sm font-medium text-stone-500 bg-white border border-stone-300 rounded-l-md leading-5 hover:text-stone-400 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800 active:bg-stone-100 active:text-stone-500 transition ease-in-out duration-150" aria-label="{{ '« 前へ' }}">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    @endif

                    {{-- Pagination Elements --}}
                    @foreach ($elements as $element)
                        {{-- "Three Dots" Separator --}}
                        @if (is_string($element))
                            <span aria-disabled="true">
                                <span class="inline-flex items-center px-4 py-2 -ml-px text-sm font-medium text-stone-700 bg-white border border-stone-300 cursor-default leading-5">{{ $element }}</span>
                            </span>
                        @endif

                        {{-- Array Of Links --}}
                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page">
                                        <span class="inline-flex items-center px-4 py-2 -ml-px text-sm font-medium text-stone-700 bg-amber-50 border border-amber-700 cursor-default leading-5">{{ $page }}</span>
                                    </span>
                                @else
                                    <a href="{{ $url }}" class="inline-flex items-center px-4 py-2 -ml-px text-sm font-medium text-stone-700 bg-white border border-stone-300 leading-5 hover:text-stone-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800 active:bg-stone-100 active:text-stone-700 transition ease-in-out duration-150 hover:bg-stone-100" aria-label="{{ $page . 'ページ目へ移動' }}">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next Page Link --}}
                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center px-2 py-2 -ml-px text-sm font-medium text-stone-500 bg-white border border-stone-300 rounded-r-md leading-5 hover:text-stone-400 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800 active:bg-stone-100 active:text-stone-500 transition ease-in-out duration-150" aria-label="{{ '次へ »' }}">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    @else
                        <span aria-disabled="true" aria-label="{{ '次へ »' }}">
                            <span class="inline-flex items-center px-2 py-2 -ml-px text-sm font-medium text-stone-500 bg-white border border-stone-300 cursor-not-allowed rounded-r-md leading-5" aria-hidden="true">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif
