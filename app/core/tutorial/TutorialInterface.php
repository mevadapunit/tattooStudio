<?php

namespace App\core\tutorial;

use App\Models\Tutorial;
use Illuminate\Http\Request;

interface TutorialInterface
{
    public function getAllTutorials(Request $request);
    public function getTutorialById($id);
    public function createTutorial(array $data);
    public function updateTutorial($id, array $data);
    public function deleteTutorial($id);
    public function updateSortOrder(array $sortedIds);
}