<?php

namespace App\Http\Controllers;

use App\Models\FAQ;
use Illuminate\Http\Request;

class FAQController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $faqs = Faq::orderBy('order')->get();
        return response()->json($faqs);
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
            'question' => 'required|string',
            'answer'   => 'required|string',
            'locale'   => 'required|string|in:en,ar',
            'order'    => 'nullable|integer',
        ]);

        $faq = Faq::create($request->all());

        return response()->json([
            'message' => 'FAQ created successfully',
            'faq'     => $faq
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $faq = Faq::find($id);

        if (!$faq) {
            return response()->json(['message' => 'FAQ not found'], 404);
        }

        return response()->json($faq);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(FAQ $fAQ)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $faq = Faq::find($id);

        if (!$faq) {
            return response()->json(['message' => 'FAQ not found'], 404);
        }

        $request->validate([
            'question' => 'sometimes|string',
            'answer'   => 'sometimes|string',
            'locale'   => 'sometimes|string|in:en,ar',
            'order'    => 'nullable|integer',
        ]);

        $faq->update($request->all());

        return response()->json([
            'message' => 'FAQ updated successfully',
            'faq'     => $faq
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $faq = Faq::find($id);

        if (!$faq) {
            return response()->json(['message' => 'FAQ not found'], 404);
        }

        $faq->delete();

        return response()->json(['message' => 'FAQ deleted successfully']);
    }
}