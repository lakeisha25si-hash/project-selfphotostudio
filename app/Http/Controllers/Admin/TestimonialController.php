<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    /**
     * Tampilkan daftar testimoni pelanggan dengan filter status publikasi.
     */
    public function index(Request $request): View
    {
        $rawStatus = $request->query('status', '');
        $selectedStatus = is_string($rawStatus) && in_array($rawStatus, ['published', 'pending'], true)
            ? $rawStatus
            : '';

        $testimonialsQuery = Testimonial::query()
            ->with(['user', 'reservation.package.service']);

        if ($selectedStatus === 'published') {
            $testimonialsQuery->where('is_published', true);
        } elseif ($selectedStatus === 'pending') {
            $testimonialsQuery->where('is_published', false);
        }

        $testimonials = $testimonialsQuery
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.testimonials.index', compact(
            'testimonials',
            'selectedStatus',
        ));
    }

    /**
     * Ubah status publikasi testimoni (ditampilkan atau disembunyikan).
     */
    public function toggle(Testimonial $testimonial): RedirectResponse
    {
        $nextState = ! $testimonial->is_published;
        $testimonial->update(['is_published' => $nextState]);

        $statusLabel = $nextState ? 'dipublikasikan' : 'disembunyikan';

        return back()->with('success', "Testimoni berhasil {$statusLabel}.");
    }

    /**
     * Hapus testimoni pelanggan secara permanen.
     */
    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();

        return back()->with('success', 'Testimoni berhasil dihapus.');
    }
}
