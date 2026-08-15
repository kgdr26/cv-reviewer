<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cv extends Model
{
    protected $table = 'cvs';

    protected $primaryKey = 'cvs_id';

    protected $fillable = [
        'cvs_file_name',
        'cvs_file_path',
        'cvs_candidate_name',
        'cvs_summary',
        'cvs_skills',
        'cvs_experience',
        'cvs_education',
        'cvs_recommended_jobs',
        'cvs_ai_response',
    ];

    protected $casts = [
        'cvs_skills' => 'array',
        'cvs_experience' => 'array',
        'cvs_education' => 'array',
        'cvs_recommended_jobs' => 'array',
    ];
}