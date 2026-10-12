<?php

namespace App\Services\Contracts;

use App\Models\Template;
use App\Resources\TemplateResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

interface TemplateService
{
    public function listTemplates(): AnonymousResourceCollection;
    public function createTemplate(array $data): TemplateResource;
    public function showTemplate(int $id): TemplateResource;
    public function updateTemplate(int $id, array $data): TemplateResource;
    public function deleteTemplate(int $id): void;
}
