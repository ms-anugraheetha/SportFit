<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\Request;

/** Public review submission. Every review waits for moderation before it is shown. */
class ReviewController extends Controller
{
    public function store(Request $request, string $slug, ReviewService $verifier)
    {
        $product = Product::where('slug', $slug)->where('is_hidden', false)->where('is_available', true)->firstOrFail();

        $data = $request->validate([
            'reviewer_name' => ['required', 'string', 'max:150'],
            'reviewer_email' => ['required', 'email', 'max:255'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['required', 'string', 'min:5', 'max:2000'],
            'images' => ['nullable', 'array', 'max:3'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $review = Review::create([
            'user_id' => $request->user()?->id,
            'product_id' => $product->id,
            'order_id' => $verifier->verifiedOrderId($data['reviewer_email'], $product->id),
            'reviewer_name' => $data['reviewer_name'],
            'reviewer_email' => strtolower(trim($data['reviewer_email'])),
            'rating' => $data['rating'],
            'review' => $data['review'],
            'status' => 'pending',
        ]);
        $review->forceFill(['verified_purchase' => $review->order_id !== null])->save();

        $disk = config('sportfit.images.disk');
        foreach ($request->file('images', []) as $file) {
            $review->images()->create(['image' => $file->store("reviews/{$review->id}", $disk)]);
        }

        return back()->withFragment('reviews')->with('success', __('Thank you! Your review will appear once it has been approved.'))->with('review_sent', true);
    }
}
