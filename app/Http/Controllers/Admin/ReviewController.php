<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Review moderation for Owner and Order Staff. */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->input('status'), ['pending', 'approved', 'rejected'], true) ? $request->input('status') : 'pending';

        return view('admin.reviews.index', [
            'status' => $status,
            'reviews' => Review::where('status', $status)->with(['product', 'images'])->latest('id')->paginate(20)->withQueryString(),
            'counts' => Review::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function approve(Request $request, Review $review, ReviewService $verifier): RedirectResponse
    {
        // Re-check the badge now: the order may have been delivered after the review was written.
        $orderId = $review->order_id ?? $verifier->verifiedOrderId($review->reviewer_email ?? $review->user?->email, $review->product_id);

        $review->forceFill([
            'status' => 'approved',
            'order_id' => $orderId,
            'verified_purchase' => $orderId !== null,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ])->save();

        return back()->with('success', 'Review approved.');
    }

    public function reject(Request $request, Review $review): RedirectResponse
    {
        $review->forceFill(['status' => 'rejected', 'approved_by' => $request->user()->id, 'approved_at' => now()])->save();

        return back()->with('success', 'Review rejected.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $disk = Storage::disk(config('sportfit.images.disk'));
        foreach ($review->images as $image) {
            $disk->delete($image->image);
        }
        $review->images()->delete();
        $review->delete();

        return back()->with('success', 'Review deleted.');
    }
}
