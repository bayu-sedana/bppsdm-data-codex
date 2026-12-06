<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApiClientController extends Controller
{
    public function index(Request $request): View
    {
        $clients = ApiClient::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.$request->string('search')->trim().'%';
                $query->where(fn ($query) => $query->where('client_name', 'like', $search)->orWhere('username', 'like', $search));
            })
            ->orderBy('client_name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.api-clients.index', compact('clients'));
    }

    public function create(): View
    {
        return view('admin.api-clients.form', ['client' => new ApiClient]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateClient($request);
        $validated['is_active'] = $request->boolean('is_active');
        ApiClient::query()->create($validated);

        return redirect()->route('admin.api-clients.index')->with('success', 'Klien API berhasil dibuat.');
    }

    public function edit(ApiClient $apiClient): View
    {
        return view('admin.api-clients.form', ['client' => $apiClient]);
    }

    public function update(Request $request, ApiClient $apiClient): RedirectResponse
    {
        $validated = $this->validateClient($request, $apiClient);
        $validated['is_active'] = $request->boolean('is_active');
        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }
        $apiClient->update($validated);

        return redirect()->route('admin.api-clients.index')->with('success', 'Klien API berhasil diperbarui.');
    }

    public function destroy(ApiClient $apiClient): RedirectResponse
    {
        $apiClient->delete();

        return redirect()->route('admin.api-clients.index')->with('success', 'Klien API berhasil dihapus.');
    }

    private function validateClient(Request $request, ?ApiClient $client = null): array
    {
        return $request->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('api_clients')->ignore($client)],
            'password' => [$client ? 'nullable' : 'required', 'string', 'min:12', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
