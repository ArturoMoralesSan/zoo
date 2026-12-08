<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Diploma\UpdateDiplomaSettingRequest;
use App\Models\DiplomaSetting;
use App\Models\Level;
use App\Services\Diplomas\DiplomaEligibility;
use App\Services\Diplomas\DiplomaPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class DiplomaSettingController extends Controller
{
    public function edit(): InertiaResponse
    {
        $setting = DiplomaSetting::current();

        return Inertia::render('admin/diploma/Edit', [
            'setting' => [
                'is_enabled' => $setting->is_enabled,
                'level_id' => $setting->level_id,
                'min_donation_amount' => $setting->min_donation_amount !== null
                    ? (float) $setting->min_donation_amount
                    : null,
                'signer_name' => $setting->signer_name,
                'signer_title' => $setting->signer_title,
            ],
            'levels' => Level::query()
                ->orderBy('min_points')
                ->get(['id', 'name', 'min_points']),
        ]);
    }

    public function update(UpdateDiplomaSettingRequest $request): RedirectResponse
    {
        DiplomaSetting::current()->update(
            collect($request->validated())
                ->map(fn ($value) => is_string($value) ? (trim($value) ?: null) : $value)
                ->all()
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Diploma actualizado correctamente.']);

        return to_route('admin.diploma.edit');
    }

    /**
     * Vista previa con la configuración guardada y un nombre de ejemplo.
     */
    public function preview(DiplomaPdf $pdf): Response
    {
        $setting = DiplomaSetting::current()->loadMissing('level');

        return response($pdf->render(
            'Nombre del visitante',
            [DiplomaEligibility::REASON_LEVEL, DiplomaEligibility::REASON_DONATION],
            $setting->level?->name,
            $setting,
        ), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.DiplomaPdf::FILENAME.'"',
        ]);
    }
}
