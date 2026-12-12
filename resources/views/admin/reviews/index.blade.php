<x-admin-layout title="Reviews">
    <div class="flex flex-wrap gap-2 mb-4 text-sm" role="tablist" aria-label="Review status">
        @foreach (['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label)
            <a href="{{ route('admin.reviews.index', ['status' => $key]) }}" class="inline-flex items-center min-h-[2.75rem] md:min-h-[2.25rem] px-3 rounded-md font-medium {{ $status === $key ? 'bg-ink text-white' : 'bg-white border border-ink/15 hover:bg-sand' }}" @if ($status === $key) aria-current="page" @endif>{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
        @endforeach
    </div>

    @forelse ($reviews as $review)
        <div class="adm-card p-4 mb-3 text-sm">
            <div class="flex flex-wrap justify-between gap-2">
                <div>
                    <span class="font-semibold">{{ $review->reviewer_name ?? $review->user?->name ?? 'Customer' }}</span>
                    <span class="text-gray-500">{{ $review->reviewer_email }}</span>
                    @if ($review->verified_purchase)<span class="ms-2 adm-badge adm-badge-ok">Verified Buyer</span>@endif
                </div>
                <div class="text-amber-600">{{ str_repeat('★', (int) $review->rating) }}<span class="text-gray-300">{{ str_repeat('★', 5 - (int) $review->rating) }}</span></div>
            </div>
            <div class="text-gray-500 mt-1">on {{ $review->product?->name ?? 'a deleted product' }} · {{ $review->created_at->format('d M Y') }}</div>
            <p class="mt-2 whitespace-pre-line">{{ $review->review }}</p>
            @if ($review->images->isNotEmpty())
                <div class="flex gap-2 mt-2">@foreach ($review->images as $img)<a href="{{ $img->url }}" target="_blank"><img src="{{ $img->url }}" class="h-20 w-20 object-cover rounded" alt=""></a>@endforeach</div>
            @endif
            <div class="flex flex-wrap gap-2 mt-3">
                @if ($review->status !== 'approved')
                    <form method="POST" action="{{ route('admin.reviews.approve', $review) }}">@csrf<button class="adm-btn adm-btn-primary adm-btn-sm">Approve</button></form>
                @endif
                @if ($review->status !== 'rejected')
                    <form method="POST" action="{{ route('admin.reviews.reject', $review) }}">@csrf<button class="adm-btn adm-btn-secondary adm-btn-sm">Reject</button></form>
                @endif
                <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" onsubmit="return confirm('Delete this review?')">@csrf @method('DELETE')<button class="adm-btn adm-btn-danger adm-btn-sm">Delete</button></form>
            </div>
        </div>
    @empty
        <div class="adm-card p-8 text-center text-gray-500">Nothing here.</div>
    @endforelse
    <div class="mt-4">{{ $reviews->links() }}</div>
</x-admin-layout>
