<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TestController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return "Index function of TestController";
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return "Create function of TestController";

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        return "Store function of TestController";

    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return "show function of TestController";

    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return "edit function of TestController";

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        return "update function of TestController";

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        return "Delete function of TestController";

    }
}
