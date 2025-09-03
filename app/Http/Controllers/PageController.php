<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $pages = Page::orderBy('order')->get();
        return response()->json($pages);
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
        $validated = $request->validate([
            'type'    => 'required|string|max:50',
            'locale'  => 'required|string|max:5',
            'title'   => 'required|string|max:255',
            'content' => 'required|string',
            'order'   => 'nullable|integer',
        ]);

        $page = Page::create($validated);

        return response()->json([
            'message' => 'Page created successfully',
            'page'    => $page,
        ], 200);
    }

    /**
     * Display the specified resource.
     */
    public function show($type)
    {
        $page = Page::where('type', $type)->first();

        if (!$page) {
            return response()->json([
                'message' => 'This page was not found'
            ], 404);
        }

        return response()->json($page);
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Page $page)
    {
        
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $page = Page::find($id);

        $validated = $request->validate([
            'type'    => 'sometimes|string|max:50',
            'locale'  => 'sometimes|string|max:5',
            'title'   => 'sometimes|string|max:255',
            'content' => 'sometimes|string',
            'order'   => 'nullable|integer',
        ]);

        $page->update($validated);

        return response()->json([
            'message' => 'Page updated successfully',
            'page'    => $page,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $page = Page::find($id);
        if (!$page) {
            return response()->json([
            'message' => 'this Page not founded'
        ]);
        }
        $page->delete();

        return response()->json([
            'message' => 'Page deleted successfully'
        ]);
    }
}