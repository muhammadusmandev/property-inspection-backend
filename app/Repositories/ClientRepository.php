<?php

namespace App\Repositories;

use App\Models\{ User, Property };
use App\Repositories\Contracts\ClientRepository as ClientRepositoryContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;
use App\Resources\{ ClientResource, PropertyResource };
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ClientRepository implements ClientRepositoryContract
{
    public function getAllForInspector(int $inspectorId, int $perPage = 10): AnonymousResourceCollection
    {
        $columnQuery = request()->input('columnQuery');
        $columnName = request()->input('columnName');
        
        $query = User::where('inspector_id', $inspectorId)
            ->with('inspector')
            ->latest();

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
            $clients = $query->get();
        } else{
            $clients = $query->paginate(request()->input('perPage') ?? $perPage);
        }

        return ClientResource::collection($clients);
    }

    public function findById(int $id): ?User
    {
        return User::with('inspector')
            ->find($id);
    }

    public function create(array $data): User
    {
        $logoPath = null;

        try {
            return DB::transaction(function () use ($data, &$logoPath) {
                $user =  User::create([
                    'name' => $data['first_name'] . ' ' . $data['last_name'],
                    'email' => $data['email'],
                    'phone_number' => $data['phone_number'] ? phone($data['phone_number'])->formatE164() : null,
                    'password' => Hash::make(\Str::random(8)), // Todo: password if needed for client
                    'gender' => $data['gender'],
                    'inspector_id'  => $data['inspector_id'],
                    'is_active' => true,

                    // Company details
                    'company' => $data['company'] ?? null,
                    'website' => $data['website'] ?? null,
                    'incorporation_no' => $data['incorporation_no'] ?? null,

                    // Address details
                    'address' => $data['address'] ?? null,
                    'address_2' => $data['address_2'] ?? null,
                    'city' => $data['city'] ?? null,
                    'state' => $data['state'] ?? null,
                    'postal_code' => $data['postal_code'] ?? null,
                    'country' => $data['country'] ?? null,
                ]);

                $user->assignRole('client');

                // Upload company logo
                if (!empty($data['logo']) && $data['logo'] instanceof UploadedFile) {

                    $file = $data['logo'];

                    $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();

                    $image = Image::read($file->getRealPath())
                        ->scaleDown(width: 500, height: 500);

                    $logoPath = 'company_logos/' . $filename;

                    Storage::disk('public')->put(
                        $logoPath,
                        (string) $image->encodeByExtension(
                            $file->getClientOriginalExtension(),
                            quality: 90
                        )
                    );

                    $user->media()->create([
                        'file_path' => $logoPath,
                        'original_name' => $file->getClientOriginalName(),
                        'type' => $file->getClientMimeType(),
                    ]);
                }

                return $user->load('media');
            });
        } catch (\Throwable $e) {

            // Remove uploaded file if database transaction fails
            if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                Storage::disk('public')->delete($logoPath);
            }

            throw $e;
        }
    }

    public function update(User $client, array $data): User
    {
        $newLogoPath = null;
        $oldLogoPath = null;

        try {
            DB::transaction(function () use (
                $client,
                $data,
                &$newLogoPath,
                &$oldLogoPath
            ) {
                // Update personal name
                $firstName = $data['first_name']
                    ?? $client->name;

                $lastName = $data['last_name']
                    ?? '';

                if (isset($data['first_name']) || isset($data['last_name'])) {

                    $existingName = explode(' ', $client->name, 2);

                    $firstName = $data['first_name'] ?? $existingName[0];
                    $lastName = $data['last_name'] ?? ($existingName[1] ?? '');

                    $client->name = trim($firstName . ' ' . $lastName);
                }

                // Update other fields
                $fields = [
                    'email',
                    'phone_number',
                    'gender',
                    'company',
                    'website',
                    'incorporation_no',
                    'address',
                    'address_2',
                    'city',
                    'state',
                    'postal_code',
                    'country',
                ];

                foreach ($fields as $field) {
                    if (array_key_exists($field, $data)) {
                        $client->{$field} = $field === 'phone_number' && !empty($data[$field])
                            ? phone($data[$field])->formatE164()
                            : $data[$field];
                    }
                }

                $client->save();

                // Find existing company logo
                $oldLogo = $client->media()
                    ->where('file_path', 'like', 'company_logos/%')
                    ->first();

                // Remove logo if requested
                if (!empty($data['remove_logo'])) {

                    if ($oldLogo) {
                        $oldLogoPath = $oldLogo->file_path;
                        $oldLogo->delete();
                    }
                }

                // Upload new logo
                if (
                    !empty($data['logo']) &&
                    $data['logo'] instanceof UploadedFile
                ) {
                    $file = $data['logo'];

                    $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();

                    $image = Image::read($file->getRealPath())
                        ->scaleDown(width: 500, height: 500);

                    $newLogoPath = 'company_logos/' . $filename;

                    Storage::disk('public')->put(
                        $newLogoPath,
                        (string) $image->encodeByExtension(
                            $file->getClientOriginalExtension(),
                            quality: 90
                        )
                    );

                    // Remove old media record
                    if ($oldLogo) {
                        $oldLogoPath = $oldLogo->file_path;
                        $oldLogo->delete();
                    }

                    // Save new media record
                    $client->media()->create([
                        'file_path' => $newLogoPath,
                        'original_name' => $file->getClientOriginalName(),
                        'type' => $file->getClientMimeType(),
                    ]);
                }
            });

            // Delete old physical file only after successful DB transaction
            if (
                $oldLogoPath &&
                $oldLogoPath !== $newLogoPath &&
                Storage::disk('public')->exists($oldLogoPath)
            ) {
                Storage::disk('public')->delete($oldLogoPath);
            }

            return $client->fresh()->load('media');

        } catch (\Throwable $e) {

            // Remove newly uploaded file if transaction fails
            if (
                $newLogoPath &&
                Storage::disk('public')->exists($newLogoPath)
            ) {
                Storage::disk('public')->delete($newLogoPath);
            }

            throw $e;
        }
    }

    public function delete(User $client): bool
    {
        return DB::transaction(function () use ($client) {
            // Get company logo media record (single model)
            $logo = $client->media()
                ->where('file_path', 'like', 'company_logos/%')
                ->first();

            $logoPath = $logo?->file_path;

            // Delete media database record
            if ($logo) {
                $logo->delete();
            }

            $deleted = $client->delete();

            if ($deleted && $logoPath) {
                DB::afterCommit(function () use ($logoPath) {
                    if (Storage::disk('public')->exists($logoPath)) {
                        Storage::disk('public')->delete($logoPath);
                    }
                });
            }

            return $deleted;
        });
    }

    public function getClientProperties(int $clientId, int $perPage = 10): AnonymousResourceCollection
    {
        $columnQuery = request()->input('columnQuery');
        $columnName = request()->input('columnName');

        $query = Property::with('branch', 'rooms','client')
            ->where('user_id', auth()->id())
            ->where(function ($query) use ($clientId) {
                $query->where('client_id', $clientId)
                    ->orWhereNull('client_id');
            })
            ->latest();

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
            $properties = $query->get();
        } else{
            $properties = $query->paginate(request()->input('perPage') ?? $perPage);
        }

        return PropertyResource::collection($properties);
    }

    public function associateProperty(array $data): bool
    {
        $updateStatus =  Property::find($data['property_id'])->update([
            'client_id' => $data['associate_status'] === true ? $data['client_id'] : null
        ]);

        return $updateStatus;
    }
}
