<?php

namespace App\Services;

use App\Jobs\FileDeleteJob;
use App\Jobs\FileUploadJob;
use App\Models\Test;
use App\Services\FileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TestService
{
    public function __construct(
        private FileService $fileService,
        private CRUDService $crudService
    ) {
    }

    public function getAllTests()
    {
        return $this->crudService->getAllPaginatedRecord(Test::class);
    }

    public function getTestById(string $id)
    {
        return $this->crudService->getRecordById(Test::class, $id);
    }

    public function createTest(Request $request, array $data)
    {
        $user = Auth::user();

        $files = $request->file('images', []);

        $test = $this->crudService->createRecordWithRelationship(
            'tests',
            [
                'description' => $data['description'],
            ]
        );

        $tempPaths = [];

        if ($request->hasFile('images')) {
            foreach ($files as $file) {
                $tempPaths[] = $file->store('temp');
            }
            FileUploadJob::dispatch(
                'Test',
                $tempPaths,
                'tests',
                $user->id,
                Test::class,
                $test->id,
                'images'
            );
        }

        return $test;
    }

    public function updateTest(Request $request, string $id)
    {
        $user = Auth::user();
        $test = Test::findOrFail($id);

        $files = $request->file('images', []);

        $tempPaths = [];
        foreach ($files as $file)
            $tempPaths[] = $file->store('temp');

        if (!empty($files)) {
            FileDeleteJob::dispatch(
                modelName: 'Test',
                files: $test->images
            );
            FileUploadJob::dispatch(
                'Test',
                $tempPaths,
                'tests',
                $user->id,
                Test::class,
                $test->id,
                'images'
            );
        }

        return $test;
    }

    public function deleteTest(string $id)
    {
        $test = $this->crudService->getRecordById(Test::class, $id);
        FileDeleteJob::dispatch(
            modelName: 'Test',
            files: $test->images ?? [],
        );
        $this->crudService->deleteRecord(Test::class, $id);
    }
}