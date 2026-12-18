<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;

class Course extends Model
{
    protected $fillable = [
        'organization_id',
        'title',
        'slug',
        'description',
        'visibility',
        'status',
        'price',
        'currency',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('position');
    }
}