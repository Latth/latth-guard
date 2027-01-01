<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\StoreReview;
use Illuminate\Http\Request;

class StoreReviewController extends Controller
{
    public function index(Request $request)
    {
        $reviews = $request->user()->reviews()->latest()->get();

        return view('pages.store.reviews', compact('reviews'));
    }

    public function store(StoreReviewRequest $request)
    {
        $request->user()->reviews()->create($request->validated());

        return back()->with('success', __('Review added.'));
    }

    public function toggle(StoreReview $review)
    {
        $review->update(['status' => ! $review->status]);

        return back()->with('success', $review->status ? __('The review is on your page.') : __('The review is hidden.'));
    }

    public function destroy(StoreReview $review)
    {
        $review->delete();

        return back()->with('success', __('Review deleted.'));
    }
}
