<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePublicTestimonialRequest;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    /**
     * Tampilkan daftar ulasan publik yang telah dipublikasikan beserta ringkasan rating asli.
     */
    public function index(): View
    {
        $testimonials = Testimonial::query()
            ->published()
            ->with(['user', 'reservation.package.service'])
            ->latest('id')
            ->paginate(9);

        $realRatingSummary = Testimonial::realRatingSummary();
        $hasDummyTestimonials = Testimonial::query()
            ->published()
            ->dummy()
            ->exists();

        return view('testimonials.index', compact(
            'testimonials',
            'realRatingSummary',
            'hasDummyTestimonials',
        ));
    }

    /**
     * Simpan ulasan, kritik, dan saran dari pengunjung publik untuk dimoderasi admin.
     */
    public function store(StorePublicTestimonialRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        Testimonial::query()->create([
            'user_id' => $user?->id,
            'reservation_id' => null,
            'source' => 'public',
            'author_name' => filled($validated['author_name'] ?? null) ? $validated['author_name'] : $user?->name,
            'author_email' => filled($validated['author_email'] ?? null) ? $validated['author_email'] : $user?->email,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'],
            'criticism' => $validated['criticism'] ?? null,
            'suggestion' => $validated['suggestion'] ?? null,
            'is_published' => false,
            'is_dummy' => false,
        ]);

        $redirectUrl = $request->input('return_to') === 'home'
            ? route('home').'#testimoni'
            : route('testimonials.index');

        return redirect($redirectUrl)
            ->with('success', 'Terima kasih! Masukan Anda telah diterima dan menunggu moderasi admin sebelum ditampilkan.');
    }
}
