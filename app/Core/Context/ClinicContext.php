<?php

namespace App\Core\Context;

use App\Modules\AuthRbac\Models\Branch;
use App\Modules\AuthRbac\Models\Clinic;

class ClinicContext
{
    private ?int $clinicId = null;

    private ?int $branchId = null;

    private ?Clinic $clinic = null;

    private ?Branch $branch = null;

    public function set(?Clinic $clinic, ?Branch $branch = null): void
    {
        $this->clinic = $clinic;
        $this->clinicId = $clinic?->id;
        $this->branch = $branch;
        $this->branchId = $branch?->id;

        if ($this->clinicId !== null) {
            setPermissionsTeamId($this->clinicId);
        }
    }

    public function setIds(?int $clinicId, ?int $branchId = null): void
    {
        $this->clinic = null;
        $this->branch = null;
        $this->clinicId = $clinicId;
        $this->branchId = $branchId;

        if ($this->clinicId !== null) {
            setPermissionsTeamId($this->clinicId);
        }
    }

    public function clear(): void
    {
        $this->clinic = null;
        $this->branch = null;
        $this->clinicId = null;
        $this->branchId = null;
    }

    public function clinicId(): ?int
    {
        return $this->clinicId;
    }

    public function branchId(): ?int
    {
        return $this->branchId;
    }

    public function clinic(): ?Clinic
    {
        if ($this->clinic === null && $this->clinicId !== null) {
            $this->clinic = Clinic::query()->find($this->clinicId);
        }

        return $this->clinic;
    }

    public function branch(): ?Branch
    {
        if ($this->branch === null && $this->branchId !== null) {
            $this->branch = Branch::query()->find($this->branchId);
        }

        return $this->branch;
    }
}
