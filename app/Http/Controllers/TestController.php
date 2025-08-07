<?php

namespace App\Http\Controllers;

use App\Models\Test;
use App\Services\TestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    public function __construct(
        private TestService $testService
    ) {
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tests = $this->testService->getAllTests();

        return response()->json([
            'success' => true,
            'count' => count($tests),
            'data' => $tests
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'description' => 'required|string|max:255',
            'images[]' => 'array',
            'images.*' => 'file|max:102400' // 100 MB per file
        ]);

        DB::beginTransaction();
        $data = $this->testService->createTest($request, $data);
        DB::commit();

        return response()->json([
            'message' => 'Test created',
            'data' => $data
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return Test::findOrFail($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'images[]' => 'array',
            'images.*' => 'file'
        ]);

        DB::beginTransaction();
        $data = $this->testService->updateTest($request, $id);
        DB::commit();

        return response()->json([
            'message' => 'Test updated',
            'data' => $data
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        DB::beginTransaction();
        $this->testService->deleteTest($id);
        DB::commit();
        return response()->json([
            'message' => 'Test deleted'
        ]);
    }
}
