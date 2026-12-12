@props(['title' => 'Admin'])
<!DOCTYPE html>
<html lang="en" dir="ltr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title }} · {{ config('app.name') }} Admin</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=montserrat:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-100 text-gray-900">
        <div class="min-h-screen md:flex">
            <aside class="md:w-56 bg-gray-900 text-gray-200 md:min-h-screen shrink-0">
                <div class="px-4 py-4 text-lg font-semibold text-white">{{ config('app.name') }} <span class="text-xs font-normal text-gray-400">Admin</span></div>
                <nav class="px-2 pb-4 space-y-1 text-sm">
                    @php
                        $link = fn ($active) => 'block rounded px-3 py-2 '.($active ? 'bg-gray-700 text-white' : 'hover:bg-gray-800');
                    @endphp
                    <a href="{{ route('admin.dashboard') }}" class="{{ $link(request()->routeIs('admin.dashboard')) }}">Dashboard</a>
                    @can('manage-orders')
                        <a href="{{ route('admin.orders.index') }}" class="{{ $link(request()->routeIs('admin.orders.*')) }}">Orders</a>
                        <a href="{{ route('admin.reviews.index') }}" class="{{ $link(request()->routeIs('admin.reviews.*')) }}">Reviews</a>
                        <a href="{{ route('admin.enquiries.index') }}" class="{{ $link(request()->routeIs('admin.enquiries.*')) }}">Enquiries</a>
                    @endcan
                    @can('view-customers')
                        <a href="{{ route('admin.customers.index') }}" class="{{ $link(request()->routeIs('admin.customers.*')) }}">Customers</a>
                    @endcan
                    @can('manage-catalogue')
                        <a href="{{ route('admin.products.index') }}" class="{{ $link(request()->routeIs('admin.products.*')) }}">Products</a>
                        <a href="{{ route('admin.categories.index') }}" class="{{ $link(request()->routeIs('admin.categories.*')) }}">Categories</a>
                        <a href="{{ route('admin.attributes.index') }}" class="{{ $link(request()->routeIs('admin.attributes.*')) }}">Attributes</a>
                    @endcan
                    @can('manage-settings')
                        <a href="{{ route('admin.banners.index') }}" class="{{ $link(request()->routeIs('admin.banners.*')) }}">Homepage banners</a>
                        <a href="{{ route('admin.pages.index') }}" class="{{ $link(request()->routeIs('admin.pages.*')) }}">Support pages</a>
                        <a href="{{ route('admin.areas.index') }}" class="{{ $link(request()->routeIs('admin.areas.*')) }}">Delivery areas</a>
                        <a href="{{ route('admin.settings.edit') }}" class="{{ $link(request()->routeIs('admin.settings.*')) }}">Settings</a>
                    @endcan
                    <a href="{{ route('home') }}" class="{{ $link(false) }}" target="_blank">View store ↗</a>
                </nav>
                <div class="px-4 py-3 border-t border-gray-800 text-xs text-gray-400">
                    <div>{{ Auth::user()->name }}</div>
                    <div>{{ Auth::user()->role->label() }}</div>
                    <form method="POST" action="{{ route('logout') }}" class="mt-2">
                        @csrf
                        <button type="submit" class="underline hover:text-white">Log out</button>
                    </form>
                </div>
            </aside>

            <main class="flex-1 p-6">
                <div class="max-w-6xl">
                    <h1 class="text-2xl font-semibold mb-4">{{ $title }}</h1>

                    @if (session('success'))
                        <div class="bg-green-100 text-green-800 px-4 py-2 rounded mb-4">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="bg-red-100 text-red-800 px-4 py-2 rounded mb-4">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="bg-red-100 text-red-800 px-4 py-2 rounded mb-4">
                            <ul class="list-disc ps-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
