<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Minat;
use App\Services\AuditService;
use App\Services\EksporService;
use App\Support\Waktu;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EksporController extends Controller
{
    public function __construct(
        private EksporService $ekspor,
        private AuditService $audit,
    ) {}

    public function unduh(Request $request, string $dataset)
    {
        if (! in_array($dataset, EksporService::DATASET, true)) {
            abort(404);
        }
        $data = $request->validate([
            'semester_id' => ['nullable', 'uuid', 'exists:semester,id'],
            'rumpun' => ['nullable', Rule::in(array_keys(Minat::RUMPUN))],
            'minat_id' => ['nullable', 'uuid', 'exists:minat,id'],
            'fasilitator_id' => ['nullable', 'uuid', 'exists:users,id'],
            'mentor_id' => ['nullable', 'uuid', 'exists:users,id'],
            'periode_mulai' => ['nullable', 'date_format:Y-m-d'],
            'periode_selesai' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'semester_id.uuid' => 'Filter tidak valid.',
            'semester_id.exists' => 'Filter tidak valid.',
            'rumpun.in' => 'Filter tidak valid.',
            'minat_id.uuid' => 'Filter tidak valid.',
            'minat_id.exists' => 'Filter tidak valid.',
            'fasilitator_id.uuid' => 'Filter tidak valid.',
            'fasilitator_id.exists' => 'Filter tidak valid.',
            'mentor_id.uuid' => 'Filter tidak valid.',
            'mentor_id.exists' => 'Filter tidak valid.',
            'periode_mulai.date_format' => 'Rentang periode tidak valid.',
            'periode_selesai.date_format' => 'Rentang periode tidak valid.',
        ]);

        if (! empty($data['periode_mulai']) && ! empty($data['periode_selesai']) && $data['periode_mulai'] > $data['periode_selesai']) {
            throw ValidationException::withMessages(['periode_mulai' => 'Rentang periode tidak valid.']);
        }

        if (! empty($data['rumpun']) && ! empty($data['minat_id'])) {
            $m = Minat::find($data['minat_id']);
            if (! $m || $m->rumpun !== $data['rumpun']) {
                throw ValidationException::withMessages(['minat_id' => 'Filter tidak valid.']);
            }
        }
        $filter = array_filter($data, fn ($v) => $v !== null && $v !== '');
        $this->audit->catat($request->user(), 'ekspor', 'ekspor', null, null, [
            'kumpulan_data' => $dataset,
            'filter' => $filter,
        ]);
        $nama = 'ekspor_'.$dataset.'_'.Waktu::now()->format('Ymd-Hi').'.csv';

        return response()->streamDownload(function () use ($dataset, $filter) {
            $out = fopen('php://output', 'w');
            $this->ekspor->tulisCsv($dataset, $filter, $out);
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
