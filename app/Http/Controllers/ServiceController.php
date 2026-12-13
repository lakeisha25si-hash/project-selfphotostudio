<?php

namespace App\Http\Controllers;

use App\Enums\ServiceType;
use App\Models\Package;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    /**
     * Tampilkan daftar layanan aktif dan paket dengan dukungan pencarian dan filter jenis layanan.
     */
    public function index(Request $request): View
    {
        $rawSearch = $request->query('q', '');
        $search = is_scalar($rawSearch) ? trim((string) $rawSearch) : '';

        $rawType = $request->query('type', '');
        $selectedType = is_scalar($rawType) ? ServiceType::tryFrom((string) $rawType) : null;

        $services = Service::query()
            ->active()
            ->withCount(['packages' => fn ($q) => $q->active()])
            ->orderBy('id')
            ->get();

        $packagesQuery = Package::query()
            ->active()
            ->whereHas('service', fn ($q) => $q->active())
            ->with(['service', 'facilities']);

        if ($selectedType !== null) {
            $packagesQuery->whereHas('service', fn ($q) => $q->where('type', $selectedType->value));
        }

        if ($search !== '') {
            $packagesQuery->where('name', 'like', '%'.$search.'%');
        }

        $packages = $packagesQuery
            ->orderByDesc('is_featured')
            ->orderBy('price')
            ->get();

        $serviceTypes = ServiceType::cases();
        $transportZones = config('transport.zones', []);

        return view('services.index', compact(
            'services',
            'packages',
            'search',
            'selectedType',
            'serviceTypes',
            'transportZones',
        ));
    }
}
