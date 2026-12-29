<form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
    @csrf
    <button type="submit" class="touch-target px-3 text-sm font-medium text-gray-600 underline hover:text-ink">Log out</button>
</form>
