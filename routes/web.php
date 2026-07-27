<?php

use Illuminate\Support\Facades\Route;
use App\Models\Student;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard/students', function () {
    $students = Student::all();
    return view('students.index', compact('students'));
});