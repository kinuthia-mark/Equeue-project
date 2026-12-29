<?php

namespace App\Http\Controllers;

use App\Models\Counter;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function show()
    {
        return view('settings.show', [
            'services' => Service::withCount('tickets')->orderBy('sort')->orderBy('id')->get(),
            'counters' => Counter::with('services')->withCount('tickets')->orderBy('name')->get(),
            'staff' => User::orderBy('name')->get(),
            'unhandled' => Service::where('active', true)
                ->whereDoesntHave('counters', fn ($query) => $query->where('active', true))
                ->pluck('name'),
        ]);
    }

    public function updateBusiness(Request $request)
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:60'],
            // Printed into a style tag, so only a plain hex colour is allowed.
            'accent' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}\z/'],
        ]);
        Setting::current()->update($data + ['accepting' => $request->boolean('accepting')]);

        return $this->saved('Business details saved.');
    }

    public function saveService(Request $request, ?Service $service = null)
    {
        $request->merge(['prefix' => Str::upper((string) $request->input('prefix'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'prefix' => ['required', 'string', 'regex:/^[A-Z]{1,3}\z/', Rule::unique('services')->ignore($service)],
            'sort' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);
        $data['sort'] ??= 0;

        if ($service) {
            $service->update($data + ['active' => $request->boolean('active')]);

            return $this->saved("{$service->name} saved.");
        }

        // The slug links tickets to the service, so it never changes.
        $service = Service::create($data + ['slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(6))]);
        $service->counters()->attach(Counter::pluck('id'));

        return $this->saved("{$service->name} added. Every counter can call it.");
    }

    public function deleteService(Service $service)
    {
        return $this->delete($service);
    }

    public function saveCounter(Request $request, ?Counter $counter = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('counters')->ignore($counter)],
            'services' => ['array'],
            'services.*' => ['integer', 'exists:services,id'],
        ]);

        $counter ??= new Counter;
        $counter->fill(['name' => $data['name'], 'active' => ! $counter->exists || $request->boolean('active')])->save();
        $counter->services()->sync($data['services'] ?? []);

        return $this->saved("{$counter->name} saved.");
    }

    public function deleteCounter(Counter $counter)
    {
        return $this->delete($counter);
    }

    public function addStaff(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
        ]);
        User::create($data + ['is_admin' => $request->boolean('is_admin')]);

        return $this->saved("{$data['name']} can now log in.");
    }

    public function updateStaff(Request $request, User $user)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);
        $data += ['is_admin' => $request->boolean('is_admin'), 'active' => $request->boolean('active')];

        $othersCanManage = User::whereKeyNot($user->id)->where('is_admin', true)->where('active', true)->exists();
        if (! ($data['is_admin'] && $data['active']) && ! $othersCanManage) {
            return $this->saved('At least one active admin is needed. Make someone else an admin first.', 'error');
        }

        $user->update($data);

        return $this->saved("{$user->name} saved.");
    }

    /** Anything with tickets is part of the history, so it can only be switched off. */
    private function delete(Service|Counter $item)
    {
        if ($item->tickets()->exists()) {
            return $this->saved("{$item->name} has tickets, so it can be switched off but not deleted.", 'error');
        }

        $item->delete();

        return $this->saved("{$item->name} deleted.");
    }

    private function saved(string $message, string $type = 'success')
    {
        return redirect()->route('settings')->with($type, $message);
    }
}
