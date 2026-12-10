<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Diploma\UpdateDiplomaSettingRequest;
use App\Models\DiplomaSetting;
use App\Models\Level;
use App\Services\Diplomas\DiplomaEligibility;
use App\Services\Diplomas\DiplomaPdf;
use App\Support\UploadExtension;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
                'letterhead_url' => $setting->letterhead_path
                    ? Storage::disk('public')->url($setting->letterhead_path)
                    : null,
            ],
            'levels' => Level::query()
                ->orderBy('min_points')
                ->get(['id', 'name', 'min_points']),
        ]);
    }

    public function update(UpdateDiplomaSettingRequest $request): RedirectResponse
    {
        $setting = DiplomaSetting::current();
        $data = collect($request->safe()->except(['letterhead', 'remove_letterhead']))
            ->map(fn ($value) => is_string($value) ? (trim($value) ?: null) : $value)
            ->all();

        $oldLetterhead = $setting->letterhead_path;
        $file = $request->file('letterhead');

        if ($file instanceof UploadedFile) {
            $extension = UploadExtension::for($file, ['jpg', 'jpeg', 'png'], 'letterhead');
            $data['letterhead_path'] = $file->storeAs('diplomas', 'membrete-'.Str::uuid().'.'.$extension, 'public');
        } elseif ($request->boolean('remove_letterhead')) {
            $data['letterhead_path'] = null;
        }

        $setting->update($data);

        // El archivo anterior se borra solo cuando la fila ya apunta al nuevo.
        if ($oldLetterhead && $oldLetterhead !== $setting->letterhead_path) {
            Storage::disk('public')->delete($oldLetterhead);
        }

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
