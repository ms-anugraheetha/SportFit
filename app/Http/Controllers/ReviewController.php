<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use App\Services\ReviewService;
use App\Support\PhotoMetadata;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

        // Phones hide the place a photo was taken inside the file; it must not be published with the review.
        $photos = [];
        foreach ($request->file('images', []) as $file) {
            $photos[] = [$file->extension(), PhotoMetadata::strip($file->getContent())
                ?? throw ValidationException::withMessages(['images' => __('One of the photos could not be read. Please choose another one.')])];
        }

        $review = Review::create([
            'user_id' => $request->user()?->id,
            'product_id' => $product->id,
            'order_id' => $verifier->verifiedOrderId($request->user(), $product->id),
            'reviewer_name' => $data['reviewer_name'],
            'reviewer_email' => strtolower(trim($data['reviewer_email'])),
            'rating' => $data['rating'],
            'review' => $data['review'],
            'status' => 'pending',
        ]);
        $review->forceFill(['verified_purchase' => $review->order_id !== null])->save();

        foreach ($photos as [$extension, $photo]) {
            $path = "reviews/{$review->id}/".Str::random(40).'.'.$extension;
            Storage::disk(config('sportfit.images.disk'))->put($path, $photo);
            $review->images()->create(['image' => $path]);
        }

        return back()->withFragment('reviews')->with('success', __('Thank you! Your review will appear once it has been approved.'))->with('review_sent', true);
    }
}
