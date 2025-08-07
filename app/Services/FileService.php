<?php

namespace App\Services;

use Illuminate\Http\Request;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Str;

class FileService
{
    /**
     * Generate a unique file path for storing files in Cloudinary.
     *
     * @param string $directory
     * @param int $image_id
     * @param string $originalName
     * @param mixed $referenceId
     * @return string
     */
    public function generateFileName($directory, $image_id, string $originalName, $referenceId = null)
    {
        $timestamp = time();
        $basePath = $referenceId
            ? "$directory/$image_id/$referenceId"
            : "$directory/$image_id";

        return "$basePath/{$timestamp}_{$originalName}";
    }

    /**
     * Upload a single file to Cloudinary.
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @param string $directory
     * @param mixed $image_id
     * @param string $fileName
     * @param mixed $referenceId
     * @return array
     */
    public function uploadSingleFile($file, string $directory, $image_id, string $fileName, $referenceId = null)
    {
        $fileName = $file->getClientOriginalName();
        $folderPath = $this->generateFileName($directory, $image_id, $fileName, $referenceId);
        $publicId = Str::random();
        $extension = strtolower($file->getClientOriginalExtension());

        $videoExtensions = ['mp4', 'mov', 'avi', 'wmv', 'flv', 'mkv', 'webm'];
        $resourceType = in_array($extension, $videoExtensions) ? 'video' : 'image';

        $options = [
            'public_id' => $publicId,
            'folder' => $folderPath,
            'resource_type' => $resourceType === 'video' ? 'video' : 'auto',
            // 'eager' => [
            //     [
            //         'quality' => 'auto',
            //         'fetch_format' => 'auto',
            //         'width' => 800,
            //         'crop' => 'scale'
            //     ]
            // ]
        ];

        // Add chunk size so it can handle upto 100mb file size
        if ($resourceType === 'video') {
            $options['chunk_size'] = 6000000; // 6 MB chunks
        }

        $uploadedFile = Cloudinary::uploadApi()->upload($file->getRealPath(), $options);


        $publicId = "$folderPath/$publicId";
        $fileUrl = $uploadedFile['secure_url'];

        return [
            'url' => $fileUrl,
            'public_id' => $publicId,
            'resource_type' => $resourceType
        ];
    }

    /**
     * Upload a single file from a request.
     *
     * @param Request $request
     * @param string $directory
     * @param mixed $image_id
     * @param string $requestName
     * @param mixed $referenceId
     * @return array|null
     */
    public function uploadFile(Request $request, string $directory, $image_id, string $requestName, $referenceId = null)
    {
        if ($request->hasFile($requestName)) {
            $file = $request->file($requestName);
            $imageData = $this->uploadSingleFile($file, $directory, $image_id, $requestName, $referenceId);
        }
        return $imageData ?? null;
    }

    /**
     * Update a single file: delete the old one and upload a new one.
     *
     * @param string $publicId
     * @param string $resourceType
     * @param Request $request
     * @param string $directory
     * @param mixed $image_id
     * @param string $requestName
     * @param mixed $referenceId
     * @return array|null
     */
    public function updateFile(string $publicId, string $resourceType, Request $request, string $directory, $image_id, string $requestName, $referenceId = null)
    {
        if ($request->hasFile($requestName)) {
            $this->deleteFile($publicId, $resourceType);
            $fileUrl = $this->uploadFile($request, $directory, $image_id, $requestName, $referenceId);
        }
        return $fileUrl;
    }

    /**
     * Delete a single file from Cloudinary.
     *
     * @param string $publicId
     * @param string $resourceType
     * @return bool
     */
    public function deleteFile(string $publicId, string $resourceType)
    {
        $result = Cloudinary::uploadApi()->destroy($publicId, [
            'resource_type' => $resourceType
        ]);
        return $result['result'] === 'ok';
    }

    /**
     * Upload multiple files to Cloudinary.
     *
     * @param array $files
     * @param string $directory
     * @param mixed $image_id
     * @param mixed $referenceId
     * @return array
     */
    public function uploadMultipleFiles(array $files, string $directory, $image_id, $referenceId = null)
    {
        $uploadedFiles = [];
        foreach ($files as $file) {
            $imageData = $this->uploadSingleFile($file, $directory, $image_id, $file->getClientOriginalName(), $referenceId);
            $uploadedFiles[] = $imageData;
        }
        return $uploadedFiles;
    }

    /**
     * Update multiple files: delete old files and upload new ones.
     *
     * @param array $oldFiles
     * @param array $newFiles
     * @param string $directory
     * @param mixed $image_id
     * @param mixed $referenceId
     * @return array
     */
    public function updateMultipleFiles(array $oldFiles, array $newFiles, string $directory, $image_id, $referenceId = null)
    {
        // Delete old files
        foreach ($oldFiles as $file) {
            if (!empty($file['public_id']) && !empty($file['resource_type'])) {
                $this->deleteFile($file['public_id'], $file['resource_type']);
            }
        }
        // Upload new files
        return $this->uploadMultipleFiles($newFiles, $directory, $image_id, $referenceId);
    }

    /**
     * Delete multiple files from Cloudinary.
     *
     * @param array $files
     * @return bool
     */
    public function deleteMultipleFiles(array $files)
    {
        foreach ($files as $file) {
            if (!empty($file['public_id']) && !empty($file['resource_type'])) {
                $this->deleteFile($file['public_id'], $file['resource_type']);
            }
        }
        return true;
    }
}