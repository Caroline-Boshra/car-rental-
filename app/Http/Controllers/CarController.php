<?php

namespace App\Http\Controllers;

use App\Models\Car;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CarController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    
    // public function index()
    // {
    //     return response()->json(Car::with('images')->get());
    // }
    public function index(Request $request)
    {
        $query = Car::with(['images', 'category', 'bookings', 'reviews.user']); // اضيفي bookings للتأكد

        
        if ($request->has('category')) {
            $query->where('category_id', $request->category);
        }

        
        if ($request->has(['min_price', 'max_price'])) {
            $query->whereBetween('price_per_day', [$request->min_price, $request->max_price]);
        }

        // فلترة حسب التواريخ
        //     if ($request->has(['from', 'to'])) {
        //     $from = \Carbon\Carbon::parse($request->from)->startOfDay();
        //     $to   = \Carbon\Carbon::parse($request->to)->endOfDay();
        //     $query->whereDoesntHave('bookings', function($q) use ($from, $to) {
        //         // أي حجز يتقاطع مع الفترة
        //         $q->where(function($sub) use ($from, $to) {
        //             $sub->where('date_from', '<=', $to)
        //                 ->where('date_to', '>=', $from);
        //         });
        //     });
        //    }

        $cars = $query->get();

        if ($cars->isEmpty()) {
            return response()->json(['message' => 'No cars found with the selected filters.'], 404);
        }

        return response()->json($cars, 200);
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
            'name'=>'required|string',
            'description'=>'required|string',
            'color'=>'required|string',
            'brand'=>'required|string',
            'model'=>'required',
            'price_per_day'=>'required|numeric',
            'available' => 'required|boolean',
            'year' => 'nullable|integer|min:1900|max:' . date('Y'),
            'main_image' => 'required|image|mimes:jpg,jpeg,png',
            'images.*' => 'required|image|mimes:jpg,jpeg,png',
            'category_id'   => 'required|exists:categories,id',

        ]);
        $mainImagePath = null;
        if ($request->hasFile('main_image')) {
            $mainImagePath = $request->file('main_image')->store('cars', 'public');
        }
        $car = Car::create([
            'name' => $request->name,
            'description' => $request->description,
            'brand' => $request->brand,
            'main_image' => $mainImagePath,
            'color' => $request->color,
            'model' => $request->model,
            'price_per_day' => $request->price_per_day,
            'available' => $request->available ?? true,
            'year' => $request->year,
            'category_id' => $request->category_id,
            
        ]);

    
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('cars', 'public');
                $car->images()->create(['image' => $path]);
            }
        }

      return response()->json([
         'message' => 'Car created successfully',
         'car'     => $car->load('category'),
         ], 200);
    }

    /**
     * Display the specified resource.
     
     */
    public function show($id)
    {
        $car = Car::with('images')->find($id);

        if (!$car) {
            return response()->json([
                'message' => 'Car not found'
            ], 404);
        }

        return response()->json($car);
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Car $car)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
   public function update(Request $request, $id)
    {
        $car = Car::find($id);
        if (!$car) {
            return response()->json(['message' => 'Car not found'], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'main_image' => 'sometimes|required|image|mimes:jpg,jpeg,png|max:2048',
            'color' => 'sometimes|required|string|max:50',
            'brand' => 'sometimes|required|string|max:100',
            'model' => 'sometimes|required|string|max:100',
            'price_per_day' => 'sometimes|required|numeric',
            'available' => 'sometimes|required|boolean',
            'year' => 'sometimes|nullable|integer|min:1900|max:' . date('Y'),
            'images.*' => 'sometimes|required|image|mimes:jpg,jpeg,png|max:2048',
            'category_id'   => 'sometimes|required|exists:categories,id',
        ]);

        
        if ($request->hasFile('main_image')) {
            if ($car->main_image && Storage::disk('public')->exists($car->main_image)) {
                Storage::disk('public')->delete($car->main_image);
            }
            $validated['main_image'] = $request->file('main_image')->store('cars/main', 'public');
        }

       
        $car->update($validated);

        
        if ($request->hasFile('images')) {
            
            foreach ($car->images as $oldImage) {
                if (Storage::disk('public')->exists($oldImage->image)) {
                    Storage::disk('public')->delete($oldImage->image);
                }
                $oldImage->delete();
            }

            
            foreach ($request->file('images') as $image) {
                $path = $image->store('cars/gallery', 'public');
                $car->images()->create(['image' => $path]);
            }
        }

        return response()->json([
            'message' => 'Car updated successfully',
            'car' => $car->load('images', 'category')
        ]);
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $car = Car::with('images')->find($id);

        if (!$car) {
            return response()->json(['message' => 'Car not found'], 404);
        }

        if ($car->main_image) {
            Storage::disk('public')->delete($car->main_image);
        }

        foreach ($car->images as $image) {
            Storage::disk('public')->delete($image->image);
        }

        $car->delete();

        return response()->json(['message' => 'Car deleted successfully'], 200);
    }


    public function availability($carId)
    {
        $car = Car::find($carId);

        if (!$car) {
            return response()->json(['message' => 'Car not found'], 404);
        }

        $bookings = $car->bookings()
            ->where('status', 'approved')
            ->get(['date_from', 'date_to']);

        if ($bookings->isEmpty()) {
            return response()->json([
                'car' => [
                    'id' => $car->id,
                    'name' => $car->name,
                    'status' => 'available',
                ],
                'message' => 'This car is currently available for booking.'
            ]);
        }

        return response()->json([
            'car' => [
                'id' => $car->id,
                'name' => $car->name,
                'status' => 'partially unavailable',
                'unavailable_periods' => $bookings->map(function ($booking) {
                    return [
                        'from' => $booking->date_from,
                        'to'   => $booking->date_to,
                    ];
                }),
            ],
            'message' => 'This car has some unavailable dates. Please check before booking.'
        ]);
    }



}