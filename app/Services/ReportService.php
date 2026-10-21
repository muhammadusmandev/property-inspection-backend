<?php

namespace App\Services;

use App\Models\{ Report, ReportChecklistItem };
use App\Models\ReportInspectionArea;
use App\Models\ReportInspectionAreaItem;
use App\Models\Template;
use App\Resources\ReportResource;
use App\Services\Contracts\ReportService as ReportServiceContract;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Storage;
use Auth;
use DB;

class ReportService implements ReportServiceContract
{
    // protected ReportRepository $reportRepository;

    // public function __construct(ReportRepository $reportRepository)
    // {
    //     $this->reportRepository = $reportRepository;
    // }

    public function listReports(): AnonymousResourceCollection
    {
        $columnQuery = request()->input('columnQuery');
        $columnName = request()->input('columnName');

        $query = Report::with(['property', 'template'])
            ->where('user_id', Auth::id())
            ->orderBy('created_at', 'DESC');

        if ($columnName && $columnQuery) {
            if (str_contains($columnName, '.')) {      // search query on relation
                [$relation, $column] = explode('.', $columnName);

                $query->whereHas($relation, function ($q) use ($column, $columnQuery) {
                    $q->where($column, 'LIKE', "%{$columnQuery}%");
                });
            } else {
                $query->where($columnName, 'LIKE', "%{$columnQuery}%");
            }
        }
        
        $paginate = request_bool('paginate', true);

        if (!$paginate) {
            $reports = $query->get();
        } else {
            $reports = $query->paginate(request()->input('perPage') ?? 10);
        }

        return ReportResource::collection($reports);
    }

    public function createReport(array $data): ReportResource
    {
        DB::beginTransaction();

        try {

            $data['user_id'] = auth()->id();
            $data['status'] = 'draft';
            $data['workflow_step'] = 'inspection_pending';
            $report = Report::create($data);

            if (!empty($data['template_id'])) {
                $template = Template::with('areas.items')->find($data['template_id']);

                if ($template && $template->areas->count()) {

                    foreach ($template->areas as $areaIndex => $area) {

                        $reportInspectionArea = ReportInspectionArea::create([
                            'report_id' => $report->id,
                            'name' => $area->name,
                            'description' => $area->description,
                            'order' => $areaIndex
                        ]);

                        if ($area->items && $area->items->count()) {
                            foreach ($area->items as $itemIndex => $item) {
                                ReportInspectionAreaItem::create([
                                    'report_inspection_area_id' => $reportInspectionArea->id,
                                    'name' => $item->name,
                                    'description' => $item->description,
                                    'order' => $itemIndex
                                ]);
                            }
                        }
                    }
                }
            }

            // Todo: this should be here but draft also here somehow both not on one place
            $report->status = 'in_progress';            
            $report->update();

            DB::commit();
            return new ReportResource($report);

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function deleteReport(int $id)
    {
        $report = Report::find($id);
        if (!$report) {
            throw new \Exception('Report not found.');
        }

        if ($report->user_id !== Auth::id()) {
            throw new AuthorizationException('Unauthorized access.');
        }

        $report->delete();

    }

    public function showReport(int|string $id): ReportResource
    {
        $report = Report::with([
            'areas' => function ($query) {
                $query->latest();
            },
            'areas.items',
            'areas.defects'
        ])
        ->where('id', $id)
        ->orWhere('uuid', $id)
        ->first();
        return new ReportResource($report);

    }

    public function updateReport(int $id, array $data): Report
    {
        DB::beginTransaction();

        try {
            $report = Report::find($id);

            if ($report->workflow_step !== 'inspection_pending') {
                throw new \Exception('This report is locked and cannot be edited.');
            }

            $report->update([
                "title" => $data['title'],
                "property_id" => $data['property_id'],
                "type" => $data['type'],
                "report_date" => $data['report_date'],
                "occupancy_status" => $data['occupancy_status'] ?? null,
                "access_instructions" => $data['access_instructions'] ?? null,
                "key_location" => $data['key_location'] ?? null,
                "key_return_instructions" => $data['key_return_instructions'] ?? null,
                "scheduled_date" => $data['scheduled_date'] ?? null,
                "scheduled_time" => $data['scheduled_time'] ?? null,
                "special_instructions" => $data['special_instructions'] ?? null,
            ]);
                
            DB::commit();
            return $report;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function saveMedia($model, $files)
    {
        if (!$files)
            return;

        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                if (!Storage::disk('public')->exists('reports')) {
                    Storage::disk('public')->makeDirectory('reports');
                }
                $path = $file->store('reports', 'public');

                $model->media()->create([
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'type' => $file->getClientMimeType(),
                ]);
            }
        }
    }
}

