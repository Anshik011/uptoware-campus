<?php

namespace App\Support;

use App\Models\College;

class TenantContext
{
    protected ?College $college = null;

    protected bool $bypassed = false;

    public function setCollege(?College $college): void
    {
        $this->college = $college;
    }

    public function setCollegeId(?int $collegeId): void
    {
        $this->college = $collegeId ? College::find($collegeId) : null;
    }

    public function getCollege(): ?College
    {
        return $this->college;
    }

    public function getCollegeId(): ?int
    {
        return $this->college?->id;
    }

    public function isBypassed(): bool
    {
        return $this->bypassed;
    }

    public function runWithoutTenantScope(callable $callback): mixed
    {
        $previous = $this->bypassed;
        $this->bypassed = true;

        try {
            return $callback();
        } finally {
            $this->bypassed = $previous;
        }
    }
}
