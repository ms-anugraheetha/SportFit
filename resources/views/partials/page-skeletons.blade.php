{{-- Page-shaped loading placeholders, copied onto the page by pageSkeleton and showMore in resources/js/app.js. --}}
<template id="skeleton-cards">
    @for ($i = 0; $i < 6; $i++)<x-skeleton-card />@endfor
</template>

<template id="skeleton-home">
    <p class="sr-only" role="status">{{ __('Loading...') }}</p>
    <div aria-hidden="true">
        <div class="bg-ink h-[60svh] md:h-[70svh]">
            <div class="container-page h-full flex flex-col justify-end md:justify-center pb-24 md:pb-0">
                <div class="skeleton h-9 md:h-14 w-4/5 max-w-xl opacity-20"></div>
                <div class="skeleton h-9 md:h-14 w-3/5 max-w-md mt-3 opacity-20"></div>
                <div class="skeleton h-11 w-36 mt-8 opacity-20"></div>
            </div>
        </div>
        <div class="container-page mt-8 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6">
            @for ($i = 0; $i < 4; $i++)<div class="skeleton aspect-[4/5] !rounded-2xl"></div>@endfor
        </div>
    </div>
</template>

<template id="skeleton-list">
    <p class="sr-only" role="status">{{ __('Loading...') }}</p>
    <div class="container-page py-5 md:py-8" aria-hidden="true">
        <div class="skeleton h-3 w-28"></div>
        <div class="skeleton h-8 w-56 mt-5"></div>
        <div class="skeleton h-4 w-24 mt-2"></div>
        <div class="mt-4 md:mt-6 flex gap-2">
            <div class="skeleton h-11 w-24 !rounded-full"></div>
            <div class="skeleton h-11 w-24 !rounded-full hidden md:block"></div>
            <div class="skeleton h-11 w-28 !rounded-full hidden md:block"></div>
            <div class="skeleton h-11 w-32 !rounded-full ms-auto"></div>
        </div>
        <div class="mt-5 md:mt-8 grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4 md:gap-6">
            @for ($i = 0; $i < 6; $i++)<x-skeleton-card />@endfor
        </div>
    </div>
</template>

<template id="skeleton-product">
    <p class="sr-only" role="status">{{ __('Loading...') }}</p>
    <div class="container-page" aria-hidden="true">
        <div class="min-h-[2.75rem] flex items-center"><div class="skeleton h-3 w-40"></div></div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-12 mt-2 md:mt-4">
            <div class="skeleton aspect-square -mx-4 sm:mx-0 !rounded-none sm:!rounded-2xl lg:col-span-7"></div>
            <div class="lg:col-span-5">
                <div class="skeleton h-3 w-24 mt-4"></div>
                <div class="skeleton h-9 w-4/5 mt-4"></div>
                <div class="skeleton h-10 w-40 mt-5"></div>
                <div class="skeleton h-4 w-full mt-6"></div>
                <div class="skeleton h-4 w-3/4 mt-2"></div>
                <div class="skeleton h-12 w-full !rounded-full mt-8"></div>
                <div class="skeleton h-48 w-full !rounded-2xl mt-6"></div>
            </div>
        </div>
    </div>
</template>
