<?php

namespace App\Core\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class FolioGenerator
{
    public function next(
        int $clinicId,
        string $docType,
        string $prefix,
        ?int $branchId = null,
        int $padding = 4,
        ?int $fiscalYear = null
    ): string {
        $year = $fiscalYear ?? (int) now()->format('Y');

        return DB::transaction(function () use ($clinicId, $branchId, $docType, $prefix, $year, $padding): string {
            $nextNumber = $this->incrementSequence($clinicId, $branchId, $docType, $prefix, $year, $padding);

            return sprintf('%s-%d-%s', $prefix, $year, str_pad((string) $nextNumber, $padding, '0', STR_PAD_LEFT));
        });
    }

    /**
     * Genera folios diarios atómicos con fecha completa: ej. HC-2026-11-24-001.
     */
    public function nextDaily(
        int $clinicId,
        string $docType,
        string $prefix,
        CarbonInterface $date,
        ?int $branchId = null,
        int $padding = 3
    ): string {
        $year = (int) $date->format('Y');
        $dateKey = $date->format('Y-m-d');
        $scopedDocType = sprintf('%s_%s', $docType, $date->format('Ymd'));

        return DB::transaction(function () use ($clinicId, $branchId, $scopedDocType, $prefix, $dateKey, $year, $padding): string {
            $nextNumber = $this->incrementSequence($clinicId, $branchId, $scopedDocType, $prefix, $year, $padding);

            return sprintf('%s-%s-%s', $prefix, $dateKey, str_pad((string) $nextNumber, $padding, '0', STR_PAD_LEFT));
        });
    }

    private function incrementSequence(
        int $clinicId,
        ?int $branchId,
        string $docType,
        string $prefix,
        int $year,
        int $padding
    ): int {
        $query = DB::table('document_sequences')
            ->where('clinic_id', $clinicId)
            ->where('doc_type', $docType)
            ->where('fiscal_year', $year);

        if ($branchId === null) {
            $query->whereNull('branch_id');
        } else {
            $query->where('branch_id', $branchId);
        }

        $sequence = (clone $query)->orderBy('id')->lockForUpdate()->first();

        if ($sequence === null) {
            // Serializa la creación inicial por clínica (evita colisión con branch_id = NULL en MySQL)
            DB::table('clinics')->where('id', $clinicId)->lockForUpdate()->first();
            $sequence = (clone $query)->orderBy('id')->lockForUpdate()->first();

            if ($sequence === null) {
                DB::table('document_sequences')->insert([
                    'clinic_id' => $clinicId,
                    'branch_id' => $branchId,
                    'doc_type' => $docType,
                    'prefix' => $prefix,
                    'fiscal_year' => $year,
                    'last_number' => 1,
                    'padding' => $padding,
                    'updated_at' => now(),
                ]);

                return 1;
            }
        }

        $nextNumber = ((int) $sequence->last_number) + 1;
        DB::table('document_sequences')
            ->where('id', $sequence->id)
            ->update([
                'last_number' => $nextNumber,
                'updated_at' => now(),
            ]);

        return $nextNumber;
    }
}
