<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class ReviewController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $reviews = Review::with(['user', 'car'])->get();
        return response()->json($reviews, 200);
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'car_id'     => 'required|exists:cars,id',
            'booking_id' => 'required|exists:bookings,id',
            'rating'     => 'required|integer|min:1|max:5',
            'comment'    => 'nullable|string',
        ]);

        $userId = Auth::id(); 
        if (!$userId) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $booking = Booking::whereKey($request->booking_id)
            ->where('user_id', $userId)
            ->where('car_id', $request->car_id)
            ->first();

        if (!$booking) {
            return response()->json(['error' => 'You can only review cars you booked'], 403);
        }

        $review = Review::create([
            'user_id'    => $userId,
            'car_id'     => $request->car_id,
            'booking_id' => $request->booking_id,
            'rating'     => $request->rating,
            'comment'    => $request->comment,
        ]);

        return response()->json([
            'message' => 'Review submitted successfully',
            'review'  => $review
        ], 201);
    }


    /**
     * Display the specified resource.
     */
    public function show(Review $review)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Review $review)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Review $review)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Review $review)
    {
        //
    }
}