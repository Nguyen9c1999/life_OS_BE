<?php

namespace App\Models;

class Lesson extends OwnedModel
{
    protected $table = 'lessons';

    protected $fillable = ['id', 'user_id', 'course_id', 'title', 'done', 'position'];

    protected function casts(): array
    {
        return ['done' => 'boolean', 'position' => 'integer'];
    }
}
