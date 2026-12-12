<x-admin-layout title="Reviews">
    <div class="flex gap-2 mb-4 text-sm">
        @foreach (['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
            <a href="{{ route('admin.reviews.index', ['status' => $key]) }}" class="px-3 py-1 rounded {{ $status === $key ? 'bg-gray-900 text-white' : 'bg-gray-200' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
        @endforeach
    </div>

    @forelse ($reviews as $review)
        <div class="bg-white rounded shadow-sm p-4 mb-3 text-sm">
            <div class="flex flex-wrap justify-between gap-2">
                <div>
                    <span class="font-semibold">{{ $review->reviewer_name ?? $review->user?->name ?? 'Customer' }}</span>
                    <span class="text-gray-500">{{ $review->reviewer_email }}</span>
                    @if ($review->verified_purchase)<span class="ms-2 text-xs bg-green-100 text-green-800 px-2 py-0.5 rounded">Verified Buyer</span>@endif
                </div>
                <div class="text-amber-600">{{ str_repeat('★', (int) $review->rating) }}<span class="text-gray-300">{{ str_repeat('★', 5 - (int) $review->rating) }}</span></div>
            </div>
            <div class="text-gray-500 mt-1">on {{ $review->product?->name ?? 'a deleted product' }} · {{ $review->created_at->format('d M Y') }}</div>
            <p class="mt-2 whitespace-pre-line">{{ $review->review }}</p>
            @if ($review->images->isNotEmpty())
                <div class="flex gap-2 mt-2">@foreach ($review->images as $img)<a href="{{ $img->url }}" target="_blank"><img src="{{ $img->url }}" class="h-20 w-20 object-cover rounded" alt=""></a>@endforeach</div>
            @endif
            <div class="flex gap-3 mt-3">
                @if ($review->status !== 'approved')
                    <form method="POST" action="{{ route('admin.reviews.approve', $review) }}">@csrf<button class="text-green-700 font-medium">Approve</button></form>
                @endif
                @if ($review->status !== 'rejected')
                    <form method="POST" action="{{ route('admin.reviews.reject', $review) }}">@csrf<button class="text-amber-700">Reject</button></form>
                @endif
                <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" onsubmit="return confirm('Delete this review?')">@csrf @method('DELETE')<button class="text-red-600">Delete</button></form>
            </div>
        </div>
    @empty
        <p class="text-gray-500">Nothing here.</p>
    @endforelse
    {{ $reviews->links() }}
</x-admin-layout>
