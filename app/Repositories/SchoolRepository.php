<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\School;
use App\Repositories\Contracts\SchoolRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Repository: SchoolRepository
 *
 * ทำหน้าที่เข้าถึงข้อมูลตาราง schools โดยตรงผ่าน Eloquent
 */
final class SchoolRepository implements SchoolRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function findOrFail(int $id): School
    {
        return School::query()->findOrFail($id);
    }

    /**
     * {@inheritDoc}
     */
    public function getActive(): Collection
    {
        return School::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * {@inheritDoc}
     */
    public function create(array $attributes): School
    {
        return School::query()->create($attributes);
    }

    /**
     * {@inheritDoc}
     */
    public function update(School $school, array $attributes): School
    {
        $school->update($attributes);

        return $school->refresh();
    }
}
