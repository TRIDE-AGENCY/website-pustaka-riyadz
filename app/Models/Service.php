<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    public const PUBLISHING_WORKFLOW_STEPS = [
        ['name' => 'Penerimaan Naskah', 'description' => null],
        ['name' => 'Layout', 'description' => null],
        ['name' => 'Sampul', 'description' => null],
        ['name' => 'Sertifikat', 'description' => null],
        ['name' => 'ISBN/QRCBN', 'description' => null],
        ['name' => 'LoA', 'description' => null],
        ['name' => 'Finalisasi', 'description' => null],
    ];

    protected $fillable = [
        'name',
        'slug',
        'short_description',
        'description',
        'starting_price',
        'sections',
        'image',
        'is_active',
        'workflow_steps',
    ];

    protected $casts = [
        'sections' => 'array',
        'is_active' => 'boolean',
        'workflow_steps' => 'array',
    ];

    public function packages()
    {
        return $this->hasMany(ServicePackage::class);
    }

    public function effectiveWorkflowSteps(): array
    {
        return array_values($this->workflow_steps ?: []);
    }
}
