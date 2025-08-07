<?php

namespace App\Jobs;

use App\Services\FileService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Job responsible for deleting files associated with a model.
 */
class FileDeleteJob implements ShouldQueue
{
    use Queueable;

    private FileService $fileService;
    /**
     * Create a new job instance.
     */
    public function __construct(
        private string $modelName,
        private ?string $publicId = null,
        private ?string $resourceType = null,
        private ?array $files = null
    ) {
        $this->fileService = app(FileService::class); // Inject FileService
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        switch ($this->modelName) {
            case 'User':
                $this->deleteSingleFile();
                break;
            case 'Test':
                $this->deleteMultipleFiles();
                break;
            default:
                throw new \Exception("Unsupported model type: {$this->modelName}");
        }
    }

    /**
     * Deletes a single file.
     */
    private function deleteSingleFile()
    {
        $this->fileService->deleteFile(
            $this->publicId,
            $this->resourceType
        );
    }

    /**
     * Deletes multiple files.
     */
    private function deleteMultipleFiles()
    {
        foreach ($this->files as $file) {
            if (!empty($file['public_id']) && !empty($file['resource_type'])) {
                $this->fileService->deleteFile($file['public_id'], $file['resource_type']);
            }
        }
        return true;
    }
}
