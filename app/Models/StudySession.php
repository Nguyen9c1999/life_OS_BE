<?php

namespace App\Models;

class StudySession extends OwnedModel
{
    protected $table = 'study_sessions';

    protected $fillable = ['id', 'user_id', 'date', 'course_id', 'minutes'];

    protected function casts(): array
    {
        return ['minutes' => 'integer'];
    }
}
