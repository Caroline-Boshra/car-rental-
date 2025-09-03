<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;
use App\models\Booking;
use App\models\Car;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;




class BookingsController extends Controller
{
    
    public function index()
    {
        $user =Auth::user();

        $bookings = Booking::with('car')
            ->where('user_id', $user->id)
            ->get();

        return response()->json($bookings);
    }


    public function show($id)
    {
        $booking = Booking::with('car', 'user')->find($id);

        if (!$booking) {
            return response()->json([
                'message' => 'Booking not found'
            ], 404);
        }

        return response()->json([
            'id'          => $booking->id,
            'user_name'   => $booking->user->name,
            'car_name'    => $booking->car->name,
            'car_model'   => $booking->car->model,
            'date_from'   => $booking->date_from,
            'date_to'     => $booking->date_to,
            'status'      => $booking->status,
            'total_price' => $booking->total_price,
        ]);
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string',
            'email'     => 'required|email',
            'phone'     => 'required|string',
            'date_from' => 'required|date',
            'date_to'   => 'required|date|after_or_equal:date_from',
            'car_id'    => 'required|exists:cars,id',
            'id_card'   => 'required|image|mimes:jpg,jpeg,png|max:2048',
            'driving_license' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $idCardPath = $request->file('id_card')->store('bookings/id_cards', 'public');
        $licensePath = $request->file('driving_license')->store('bookings/licenses', 'public');

        $car  = Car::findOrFail($validated['car_id']);
        $user = $request->user();

    
        $hasConflict = Booking::where('car_id', $request->car_id)
            ->where('status', 'approved')
            ->where(function ($query) use ($request) {
                $query->whereBetween('date_from', [$request->date_from, $request->date_to])
                    ->orWhereBetween('date_to', [$request->date_from, $request->date_to])
                    ->orWhere(function ($q) use ($request) {
                        $q->where('date_from', '<=', $request->date_from)
                        ->where('date_to', '>=', $request->date_to);
                    });
            })->exists();

        if ($hasConflict) {
            
            $suggestions = Car::where('category_id', $car->category_id)
                ->where('id', '!=', $car->id)
                ->whereBetween('price_per_day', [$car->price_per_day * 0.8, $car->price_per_day * 1.2])
                ->limit(3)
                ->get(['id', 'name', 'model', 'price_per_day', 'main_image']);

          
            $booking = Booking::create([
                'full_name'        => $request->full_name,
                'email'            => $request->email,
                'phone'            => $request->phone,
                'date_from'        => $request->date_from,
                'date_to'          => $request->date_to,
                'car_id'           => $request->car_id,
                'id_card'          => $idCardPath,
                'driving_license'  => $licensePath,
                'user_id'          => $user->id,
                'status'           => 'rejected',
            ]);

            return response()->json([
                'message'     => 'Sorry, this car is not available for the selected dates!,You can choose another one.',
                'booking_id'  => $booking->id,
                'suggestions' => $suggestions
            ], 200);
        }

        
        $from = Carbon::parse($validated['date_from']);
        $to   = Carbon::parse($validated['date_to']);
        $days = $from->diffInDays($to) + 1;
        $total_price = $days * $car->price_per_day;

        $booking = Booking::create([
            'full_name'   => $request->full_name,
            'email'       => $request->email,
            'phone'       => $request->phone,
            'date_from'   => $request->date_from,
            'date_to'     => $request->date_to,
            'car_id'      => $request->car_id,
            'id_card'     => $idCardPath,
            'driving_license' => $licensePath,
            'user_id'     => $user->id,
            'total_price' => $total_price,
            'status'      => 'approved',
        ]);

        return response()->json([
            'message' => 'Your booking request has been approved.',
            'booking' => [
                'id'          => $booking->id,
                'user_name'   => $user->name,
                'car_name'    => $car->name,
                'car_model'   => $car->model,
                'date_from'   => $booking->date_from,
                'date_to'     => $booking->date_to,
                'days'        => $days,
                'total_price' => $total_price,
                'id_card'     => $idCardPath,
                'driving_license' => $licensePath,
                'status'      => 'Approved',
            ]
        ], 200);
    }




   public function update(Request $request, $id)
    {
        $booking = Booking::find($id);

        if (!$booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        $validated = $request->validate([
            'status'    => 'sometimes|in:pending,approved,rejected',
            'full_name' => 'sometimes|required|string',
            'email'     => 'sometimes|required|email',
            'phone'     => 'sometimes|required|string',
            'date_from' => 'sometimes|required|date',
            'date_to'   => 'sometimes|required|date|after_or_equal:date_from',
            'id_card'   => 'sometimes|image|mimes:jpg,jpeg,png|max:2048',
            'driving_license' => 'sometimes|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $booking->fill($validated);

        
        if ($request->filled('date_from') && $request->filled('date_to')) {
            $hasConflict = Booking::where('car_id', $booking->car_id)
                ->where('id', '!=', $booking->id) 
                ->where('status', 'approved')
                ->where(function ($query) use ($booking) {
                    $query->whereBetween('date_from', [$booking->date_from, $booking->date_to])
                        ->orWhereBetween('date_to', [$booking->date_from, $booking->date_to])
                        ->orWhere(function ($q) use ($booking) {
                            $q->where('date_from', '<=', $booking->date_from)
                                ->where('date_to', '>=', $booking->date_to);
                        });
                })->exists();

            if ($hasConflict) {
                $car = $booking->car;
                $suggestions = Car::where('category_id', $car->category_id)
                    ->where('id', '!=', $car->id)
                    ->whereBetween('price_per_day', [$car->price_per_day * 0.8, $car->price_per_day * 1.2])
                    ->limit(3)
                    ->get(['id', 'name', 'model', 'price_per_day', 'main_image']);

                return response()->json([
                    'message'     => 'Sorry, this car is not available for the new selected dates.',
                    'suggestions' => $suggestions
                ], 200);
            }
        }

        
        if ($request->hasFile('id_card')) {
            if ($booking->id_card && Storage::disk('public')->exists($booking->id_card)) {
                Storage::disk('public')->delete($booking->id_card);
            }
            $booking->id_card = $request->file('id_card')->store('bookings/id_cards', 'public');
        }

        
        if ($request->hasFile('driving_license')) {
            if ($booking->driving_license && Storage::disk('public')->exists($booking->driving_license)) {
                Storage::disk('public')->delete($booking->driving_license);
            }
            $booking->driving_license = $request->file('driving_license')->store('bookings/licenses', 'public');
        }

        
        if ($booking->date_from && $booking->date_to) {
            $car = $booking->car;
            $from = \Carbon\Carbon::parse($booking->date_from);
            $to   = \Carbon\Carbon::parse($booking->date_to);
            $days = $from->diffInDays($to) + 1;
            $booking->total_price = $days * $car->price_per_day;
        }

        $booking->save();

        return response()->json([
            'message' => 'Booking updated successfully',
            'booking' => $booking->fresh()->append(['id_card_url', 'driving_license_url'])
        ]);
    }





    public function cancel(Request $request, $id)
    {
        $booking = Booking::find($id);

        if (!$booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }


        if ($booking->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }


        if ($booking->created_at->diffInHours(now()) > 24) {
            return response()->json(['message' => 'You can only cancel within 24 hours of booking'], 400);
        }


        $booking->status = 'canceled';
        $booking->save();

        return response()->json([
            'message' => 'Booking canceled successfully',
            'booking' => $booking
        ]);
    }


    public function allBookings()
    {

        $bookings = Booking::with('car', 'user')->get();
        if (!$bookings) {
            return response()->json(['message' => 'No Bookings found'], 404);
        }
        return response()->json([
            'message' => 'All bookings retrieved successfully',
            'bookings' => $bookings
        ]);
    }

    public function changeStatus(Request $request, $id)
    {
        $booking = Booking::find($id);

        if (!$booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        $validated = $request->validate([
            'status' => 'required|in:pending,approved,rejected',
        ]);

        $booking->status = $validated['status'];
        $booking->save();

        return response()->json([
            'message' => 'Booking status updated successfully',
            'booking' => $booking
        ]);
    }
    
    
    public function bookingsStats()
    {
        $stats = Booking::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'pending'   => $stats['pending']   ?? 0,
            'approved'  => $stats['approved']  ?? 0,
            'rejected'  => $stats['rejected']  ?? 0,
            'cancelled' => $stats['cancelled'] ?? 0,
        ]);
    }

    
    public function totalEarnings()
    {
        $earnings = Booking::where('status', 'approved')->sum('total_price');

        return response()->json([
            'total_earnings' => "$". $earnings,  
        ]);
    }

    
    public function mostBookedCar()
    {
        $mostBooked = Booking::select('car_id', DB::raw('count(*) as total'))
            ->groupBy('car_id')
            ->orderByDesc('total')
            ->first();

        if (!$mostBooked) {
            return response()->json([
                'message' => 'No bookings yet'
            ]);
        }

        $car = Car::find($mostBooked->car_id);

        return response()->json([
            'car_id'   => $car->id,
            'car_name' => $car->name,
            'total_bookings' => $mostBooked->total
        ]);
    }

    
    public function carsStats()
    {
        $totalCars    = Car::count();
        $available    = Car::where('available', true)->count();
        $notAvailable = $totalCars - $available;

        return response()->json([
            'total_cars'     => $totalCars,
            'available'      => $available,
            'not_available'  => $notAvailable,
        ]);
    }
}