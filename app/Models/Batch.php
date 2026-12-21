<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_name',
        'binus_batch_code',
    ];

    public function classes()
    {
        return $this->hasMany(ClassGroup::class);
    }

    public function lecturers()
    {
        return $this->belongsToMany(Lecturer::class);
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }

    public function courseRecords()
    {
        return $this->hasMany(CourseRecord::class);
    }
}
