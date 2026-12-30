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
     * Tampilkan daftar testimoni pelanggan dengan filter status publikasi dan sumber.
     */
    public function index(Request $request): View
    {
        $rawStatus = $request->query('status', '');
        $selectedStatus = is_string($rawStatus) && in_array($rawStatus, ['published', 'pending'], true)
            ? $rawStatus
            : '';

        $rawSource = $request->query('source', 'all');
        $selectedSource = is_string($rawSource) && in_array($rawSource, ['all', 'reservation', 'public', 'dummy'], true)
            ? $rawSource
            : 'all';

        $testimonialsQuery = Testimonial::query()
            ->with(['user', 'reservation.package.service']);

        if ($selectedStatus === 'published') {
            $testimonialsQuery->where('is_published', true);
        } elseif ($selectedStatus === 'pending') {
            $testimonialsQuery->where('is_published', false);
        }

        if ($selectedSource === 'reservation') {
            $testimonialsQuery->fromReservation();
        } elseif ($selectedSource === 'public') {
            $testimonialsQuery->fromPublic();
        } elseif ($selectedSource === 'dummy') {
            $testimonialsQuery->dummy();
        }

        $testimonials = $testimonialsQuery
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $dummyCount = Testimonial::query()->dummy()->count();
        $realRatingSummary = Testimonial::realRatingSummary();

        return view('admin.testimonials.index', compact(
            'testimonials',
            'selectedStatus',
            'selectedSource',
            'dummyCount',
            'realRatingSummary',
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

    /**
     * Hapus seluruh testimoni dummy sekaligus.
     */
    public function destroyAllDummy(): RedirectResponse
    {
        $deleted = Testimonial::query()->dummy()->delete();

        if ($deleted === 0) {
            return back()->with('info', 'Tidak ada testimoni dummy yang perlu dihapus.');
        }

        return back()->with('success', "{$deleted} testimoni dummy berhasil dihapus.");
    }
}
