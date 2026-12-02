<?php
namespace App\core\subject;

interface SubjectInterface {
    public function getAllSubjects();
    public function getSubjectById($id);
    public function findSubjectByTitle($designName);
}

