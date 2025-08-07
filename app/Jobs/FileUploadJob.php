<?php

namespace App\Jobs;

use App\Services\FileService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;

class FileUploadJob implements ShouldQueue
{
    use Queueable;
    private FileService $fileService;
    private $fullPath, $originalName, $uploadedFile;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private string $modelName,
        private $filePaths,
        private string $directory,
        private int $userId,
        private string $modelClass,
        private string $modelId,
        private string $field
    ) {
        $this->fileService = App::make(FileService::class);
        $this->filePaths = $filePaths;
    }

    /**
     * * Get the uploaded file from the storage path
     * 
     * @param mixed $filePath
     * @return UploadedFile
     */
    private function getUploadedFile($filePath)
    {
        $this->fullPath = Storage::path($filePath);
        $this->originalName = basename($this->fullPath);
        $this->uploadedFile = new UploadedFile($this->fullPath, $this->originalName);
        return $this->uploadedFile;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        switch ($this->modelName) {
            case 'User':
                $this->uploadFile();
                break;
            case 'Test':
                $this->uploadMultipleFiles();
                break;
            default:
                throw new \Exception("Unsupported model: {$this->modelName}");
        }
    }

    private function uploadFile()
    {
        $uploadedFile = $this->getUploadedFile($this->filePaths);

        $imageData = $this->fileService->uploadSingleFile($uploadedFile, $this->directory, $this->userId, $this->field);

        $model = $this->modelClass::find($this->modelId);
        $model->{$this->field} = $imageData['url'];
        $model->public_id = $imageData['public_id'];
        $model->resource_type = $imageData['resource_type'];
        $model->save();

        Storage::delete($this->filePaths);
    }

    private function uploadMultipleFiles()
    {
        $model = $this->modelClass::where('user_id', $this->userId)->where('id', $this->modelId)->first();

        if ($model) {
            $images = []; 
            foreach ($this->filePaths as $filePath) {
                $uploadedFile = $this->getUploadedFile($filePath);
                $imageData = $this->fileService->uploadSingleFile($uploadedFile, $this->directory, $this->userId, $this->field);

                if ($imageData) {
                    $images[] = $imageData;
                }
                Storage::delete($filePath);
            }
            $model->{$this->field} = $images;
            $model->save();
        }
    }
}
