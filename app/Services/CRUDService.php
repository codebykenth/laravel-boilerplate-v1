<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;

class CRUDService
{
    public function getOwnedRecords(string $modelClass, $user = null)
    {
        $data = $modelClass::where('user_id', $user->id)->latest()->get();

        return $data;
    }

    public function getAllRecord(string $modelClass)
    {
        return $modelClass::all();
    }

    public function getAllPaginatedRecord(string $modelClass)
    {
        return $modelClass::paginate(20);
    }

    public function getRecordById(string $modelClass, int $id)
    {
        return $modelClass::findOrFail($id);
    }

    public function createRecord(string $modelClass, array $data)
    {
        return $modelClass::create($data);
    }

    public function createRecordWithRelationship(string $relationship, array $data)
    {
        $user = Auth::user();
        return $user->$relationship()->create($data);
    }

    public function updateRecord(string $modelClass, int $id, array $data)
    {
        $record = $this->getRecordById($modelClass, $id);
        $record->update($data);
        return $record;
    }

    public function deleteRecord(string $modelClass, int $id)
    {
        $record = $this->getRecordById($modelClass, $id);
        return $record->delete();
    }
}
