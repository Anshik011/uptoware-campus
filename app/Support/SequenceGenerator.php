<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class SequenceGenerator
{
    public static function next(string $key, ?int $collegeId = null, ?int $year = null): int
    {
        $collegeId ??= app()->bound(TenantContext::class) ? app(TenantContext::class)->getCollegeId() : null;
        $year ??= (int) date('Y');

        return DB::transaction(function () use ($key, $collegeId, $year): int {
            $query = DB::table('tenant_sequences')
                ->where('sequence_key', $key)
                ->where('year', $year);

            if ($collegeId === null) {
                $query->whereNull('college_id');
            } else {
                $query->where('college_id', $collegeId);
            }

            $row = $query->lockForUpdate()->first();

            if (! $row) {
                DB::table('tenant_sequences')->insert([
                    'college_id' => $collegeId,
                    'sequence_key' => $key,
                    'year' => $year,
                    'last_value' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return 1;
            }

            $next = ((int) $row->last_value) + 1;
            DB::table('tenant_sequences')
                ->where('id', $row->id)
                ->update([
                    'last_value' => $next,
                    'updated_at' => now(),
                ]);

            return $next;
        });
    }

    public static function format(string $prefix, string $key, ?int $collegeId = null, int $pad = 4, bool $includeYear = true): string
    {
        $year = (int) date('Y');
        $seq = self::next($key, $collegeId, $year);
        $padded = str_pad((string) $seq, $pad, '0', STR_PAD_LEFT);

        return $includeYear
            ? "{$prefix}-{$year}-{$padded}"
            : "{$prefix}-{$padded}";
    }
}
