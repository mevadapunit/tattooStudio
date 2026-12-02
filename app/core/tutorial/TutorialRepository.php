<?php

namespace App\core\tutorial;

use App\Models\Tutorial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TutorialRepository implements TutorialInterface
{
   public function getAllTutorials(Request $request)
    {
        $query = Tutorial::query()->orderBy('sort', 'asc');

        // Search filter
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                ->orWhere('category', 'like', '%' . $search . '%')
                ->orWhere('title_description', 'like', '%' . $search . '%');
            });
        }

        // Category filter
        if ($request->has('category') && $request->category) {
            $query->where('category', $request->category);
        }

        return $query->paginate(10);
    }

    public function getAllTutorialsForLockUnlock()
    {
        return Tutorial::orderBy('sort', 'asc')->get();
    }

    public function getTutorialById($id)
    {
        return Tutorial::findOrFail($id);
    }

    public function createTutorial(array $data)
    {
        return Tutorial::create($data);
    }

    public function updateTutorial($id, array $data)
    {
        $tutorial = Tutorial::findOrFail($id);
        $tutorial->update($data);
        return $tutorial;
    }

    public function deleteTutorial($id)
    {
        $tutorial = Tutorial::findOrFail($id);
        return $tutorial->delete();
    }

    public function updateSortOrder(array $sortedIds)
    {
        foreach ($sortedIds as $index => $id) {
            Tutorial::where('id', $id)->update(['sort' => $index]);
        }
        return true;
    }
}