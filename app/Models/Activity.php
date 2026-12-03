<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'event', 'subject_type', 'subject_label'];

    private const SUBJECTS = [
        'Project' => 'project',
        'Service' => 'service',
        'Career' => 'career',
        'Certification' => 'certification',
        'TechStack' => 'tech stack',
        'InfraTool' => 'infra tool',
        'Specialist' => 'specialist',
        'Profile' => 'profile',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verb(): string
    {
        return ucfirst($this->event);
    }

    public function subjectName(): string
    {
        return self::SUBJECTS[$this->subject_type] ?? strtolower($this->subject_type);
    }

    public function icon(): string
    {
        return match ($this->event) {
            'created' => 'plus',
            'deleted' => 'trash',
            default => 'pencil',
        };
    }
}
