<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    /**
     * Tampilkan galeri foto hasil sesi dengan filter layanan opsional dan pagination.
     */
    public function index(Request $request): View
    {
        $serviceParam = $request->query('service');
        $selectedServiceId = (is_int($serviceParam) || is_string($serviceParam))
            && filter_var($serviceParam, FILTER_VALIDATE_INT) !== false
            && (int) $serviceParam > 0
            ? (int) $serviceParam
            : null;

        $services = Service::query()
            ->active()
            ->orderBy('id')
            ->get();

        $galleriesQuery = Gallery::query()
            ->published()
            ->with(['service', 'images']);

        if ($selectedServiceId !== null) {
            $galleriesQuery->where('service_id', $selectedServiceId);
        }

        $galleries = $galleriesQuery
            ->latest()
            ->paginate(6)
            ->withQueryString();

        return view('gallery.index', compact(
            'services',
            'galleries',
            'selectedServiceId',
        ));
    }
}
