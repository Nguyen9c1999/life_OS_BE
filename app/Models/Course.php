<?php

namespace App\Models;

class Course extends OwnedModel
{
    protected $table = 'courses';

    protected $fillable = ['id', 'user_id', 'title', 'category', 'description', 'notes', 'resource_url'];

    protected function casts(): array
    {
        return [];
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('position');
    }
}
