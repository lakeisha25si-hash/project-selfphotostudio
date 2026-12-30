<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\Package;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Tampilkan halaman beranda publik beserta katalog ringkas, galeri, dan testimoni.
     */
    public function index(): View
    {
        $services = Service::query()
            ->active()
            ->withCount(['packages' => fn ($q) => $q->active()])
            ->orderBy('id')
            ->get();

        $featuredPackages = Package::query()
            ->active()
            ->featured()
            ->whereHas('service', fn ($q) => $q->active())
            ->with(['service', 'facilities'])
            ->orderBy('price')
            ->get();

        $galleries = Gallery::query()
            ->published()
            ->with(['service', 'images'])
            ->latest()
            ->take(6)
            ->get();

        $testimonials = Testimonial::query()
            ->published()
            ->with(['user', 'reservation.package.service'])
            ->latest()
            ->take(6)
            ->get();

        $realRatingSummary = Testimonial::realRatingSummary();

        $transportZones = config('transport.zones', []);

        return view('home', compact(
            'services',
            'featuredPackages',
            'galleries',
            'testimonials',
            'realRatingSummary',
            'transportZones',
        ));
    }
}
