<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Reward\StoreRewardRequest;
use App\Http\Requests\Admin\Reward\UpdateRewardRequest;
use App\Models\Reward;
use App\Support\UploadExtension;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RewardController extends Controller
{
    private const IMAGE_DIRECTORY = 'rewards';

    public function index(Request $request): Response
    {
        $search = $request->input('search');

        $rewards = Reward::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere(
                            'description',
                            'like',
                            "%{$search}%"
                        );
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render(
            'admin/rewards/Index',
            [
                'rewards' => $rewards,
                'filters' => [
                    'search' => $search,
                ],
            ]
        );
    }

    public function create(): Response
    {
        return Inertia::render(
            'admin/rewards/Create'
        );
    }

    public function store(StoreRewardRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['image']);
        $file = $request->file('image');

        if ($file instanceof UploadedFile) {
            $data['image'] = $this->storeImage($file);
        }

        Reward::create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Recompensa creada correctamente.']);

        return to_route('admin.rewards.index');
    }

    public function edit(Reward $reward): Response
    {
        return Inertia::render(
            'admin/rewards/Edit',
            [
                'reward' => $reward,
            ]
        );
    }

    public function update(UpdateRewardRequest $request, Reward $reward): RedirectResponse
    {
        $data = $request->safe()->except(['image', 'remove_image']);
        $oldImage = $reward->image;
        $file = $request->file('image');

        if ($file instanceof UploadedFile) {
            $data['image'] = $this->storeImage($file);
        } elseif ($request->boolean('remove_image')) {
            $data['image'] = null;
        }

        $reward->update($data);

        // El archivo anterior se borra solo cuando la fila ya no apunta a él.
        if ($oldImage !== $reward->image) {
            $this->deleteImage($oldImage);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Recompensa actualizada correctamente.']);

        return to_route('admin.rewards.index');
    }

    public function destroy(
        Reward $reward
    ): RedirectResponse {
        if ($reward->redemptions()->exists()) {
            return back()->with(
                'error',
                'No se puede eliminar una recompensa que ya tiene canjes registrados.'
            );
        }

        $reward->delete();
        $this->deleteImage($reward->image);

        return redirect()
            ->route('admin.rewards.index')
            ->with(
                'success',
                'Recompensa eliminada correctamente.'
            );
    }

    private function storeImage(UploadedFile $file): string
    {
        $filename = Str::uuid().'.'.UploadExtension::for($file, attribute: 'image');

        return (string) $file->storeAs(self::IMAGE_DIRECTORY, $filename, 'public');
    }

    /**
     * Antes la ruta se escribía a mano y podía apuntar a un archivo de otra
     * sección (una tarjeta, una especie): esos no se borran.
     */
    private function deleteImage(?string $path): void
    {
        if ($path && str_starts_with($path, self::IMAGE_DIRECTORY.'/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
