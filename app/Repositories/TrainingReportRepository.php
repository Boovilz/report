<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\TrainingReport;
use App\Models\User;
use App\Repositories\Contracts\TrainingReportRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Repository: TrainingReportRepository
 *
 * ทำหน้าที่เข้าถึงข้อมูลตาราง training_reports โดยตรงผ่าน Eloquent
 * เป็น implementation เดียวของ TrainingReportRepositoryInterface ที่ระบบใช้งานจริงในปัจจุบัน
 * (ผูก binding ไว้ใน App\Providers\RepositoryServiceProvider)
 */
final class TrainingReportRepository implements TrainingReportRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function findOrFail(int $id): TrainingReport
    {
        return TrainingReport::query()->findOrFail($id);
    }

    /**
     * {@inheritDoc}
     */
    public function findByUuid(string $uuid): ?TrainingReport
    {
        return TrainingReport::query()->where('uuid', $uuid)->first();
    }

    /**
     * {@inheritDoc}
     */
    public function getForUser(User $user): Collection
    {
        return TrainingReport::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->get();
    }

    /**
     * {@inheritDoc}
     */
    public function paginateForUser(User $user, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return TrainingReport::query()
            ->where('user_id', $user->id)
            ->when(
                isset($filters['status']),
                fn ($query) => $query->where('status', $filters['status']),
            )
            ->latest('created_at')
            ->paginate($perPage);
    }

    /**
     * {@inheritDoc}
     */
    public function create(array $attributes): TrainingReport
    {
        return TrainingReport::query()->create($attributes);
    }

    /**
     * {@inheritDoc}
     */
    public function update(TrainingReport $trainingReport, array $attributes): TrainingReport
    {
        $trainingReport->update($attributes);

        return $trainingReport->refresh();
    }

    /**
     * {@inheritDoc}
     */
    public function delete(TrainingReport $trainingReport): bool
    {
        return (bool) $trainingReport->delete();
    }
}
