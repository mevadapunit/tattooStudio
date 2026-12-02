<?php
namespace App\core\subject;

use App\Models\Subject;

class SubjectRepository implements SubjectInterface {
    public function getAllSubjects(){
        return Subject::orderBy('id', 'asc')->get();
    }
    public function getSubjectById($id)
    {
        $subject = Subject::find($id);
        if (!$subject) return false;

        return Subject::find($id);

    }
    public function findSubjectByTitle($designName) {
        $designName = strtolower($designName);

        // 1. Direct reverse match (best case)
        $subject = Subject::whereRaw('? LIKE CONCAT("%", LOWER(title), "%")', [$designName])->first();
        if ($subject) return $subject;

        // 2. Fallback keyword match
        $keywords = explode(' ', $designName);
        foreach ($keywords as $keyword) {
            $subject = Subject::whereRaw('LOWER(title) LIKE ?', ["%{$keyword}%"])->first();
            if ($subject) return $subject;
        }

        return null;
    }
}