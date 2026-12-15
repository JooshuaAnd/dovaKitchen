<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherTemplate;
use App\Services\RfmService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

// Controller Manajemen Voucher & Kriteria RFM:
// Mengelola template voucher per segmen RFM, penerbitan voucher ke pelanggan, dan pengaturan ambang batas segmen RFM.
class VoucherController extends Controller
{
    private const RFM_SEGMENTS = [
        'Pelanggan Baru',
        'Belum Pernah Belanja',
        'Pelanggan Loyal',
        'Big Spender',
        'Pembeli Reguler',
        'Tidak Aktif',
    ];

    private const RFM_CODE_PREFIXES = [
        'Pelanggan Baru' => 'WELCOME',
        'Belum Pernah Belanja' => 'PERDANA',
        'Pelanggan Loyal' => 'LOYAL',
        'Big Spender' => 'SPEND',
        'Pembeli Reguler' => 'REGULER',
        'Tidak Aktif' => 'WINBACK',
    ];

    public function __construct(private RfmService $rfmService)
    {
    }

    // [GET] /admin/vouchers (admin.vouchers.index): hapus template/voucher kedaluwarsa, lalu tampilkan Admin/Vouchers/Index.vue
    public function index(Request $request)
    {
        $selectedSegment = $request->query('rfm_segment');
        if ($selectedSegment !== null && !in_array($selectedSegment, self::RFM_SEGMENTS, true)) {
            abort(422, 'Kategori RFM tidak valid.');
        }

        $now = now('Asia/Jakarta');
        VoucherTemplate::where('valid_until', '<', $now)->delete();
        Voucher::where('valid_until', '<', $now)
            ->where('is_used', false)
            ->delete();

        return Inertia::render('Admin/Vouchers/Index', [
            'segments' => self::RFM_SEGMENTS,
            'selectedSegment' => $selectedSegment ?? '',
            'templates' => VoucherTemplate::query()
                ->whereIn('rfm_segment', self::RFM_SEGMENTS)
                ->when($selectedSegment, fn ($query) => $query->where('rfm_segment', $selectedSegment))
                ->latest()
                ->get(),
            'criteria' => \App\Models\RfmSegmentCriterion::orderBy('id')->get(),
        ]);
    }

    // [POST] /admin/vouchers (admin.vouchers.store): simpan template voucher baru per segmen RFM ke tabel 'voucher_templates'
    public function storeSegment(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'rfm_segment' => ['required', 'string', Rule::in(self::RFM_SEGMENTS)],
            'discount_type' => 'required|in:percentage,fixed',
            'discount_value' => 'required|numeric|min:1',
            'min_purchase' => 'nullable|numeric|min:0',
            'valid_until' => 'required|date|after_or_equal:today',
            'notes' => 'nullable|string|max:500',
        ]);

        VoucherTemplate::create([
            ...$validated,
            'code_prefix' => self::RFM_CODE_PREFIXES[$validated['rfm_segment']],
            'min_purchase' => $validated['min_purchase'] ?? 0,
            'valid_until' => Carbon::parse($validated['valid_until'])->endOfDay(),
        ]);

        return back()->with('success', "Template voucher untuk segmen {$validated['rfm_segment']} berhasil dibuat.");
    }

    // [POST] /admin/users/{user}/vouchers/{voucherTemplate} (admin.users.vouchers.assign):
    // Dipanggil dari UserDetailModal.vue -> validasi kecocokan segmen RFM -> buat voucher unik di tabel 'vouchers' + kirim email RfmVoucherMail
    public function assignTemplate(User $user, VoucherTemplate $voucherTemplate)
    {
        abort_if($voucherTemplate->valid_until->isPast(), 422, 'Template voucher sudah kedaluwarsa.');

        $rfm = $this->rfmService->analyzeSingleUser($user->load('orders'), Carbon::now('Asia/Jakarta'));
        abort_unless($rfm['segment'] === $voucherTemplate->rfm_segment, 422, 'Voucher ini tidak sesuai dengan segmen RFM pelanggan.');

        $alreadyAssigned = $user->vouchers()
            ->where('title', $voucherTemplate->title)
            ->where('rfm_segment', $voucherTemplate->rfm_segment)
            ->where('discount_type', $voucherTemplate->discount_type)
            ->where('discount_value', $voucherTemplate->discount_value)
            ->where('min_purchase', $voucherTemplate->min_purchase)
            ->whereDate('valid_until', $voucherTemplate->valid_until->toDateString())
            ->exists();

        if ($alreadyAssigned) {
            return back()->with('error', "Voucher {$voucherTemplate->title} sudah diberikan kepada {$user->name}.");
        }

        $voucher = Voucher::create([
            'user_id' => $user->id,
            'code' => $this->generateVoucherCode($voucherTemplate, $user),
            'discount_type' => $voucherTemplate->discount_type,
            'discount_value' => $voucherTemplate->discount_value,
            'min_purchase' => $voucherTemplate->min_purchase,
            'valid_until' => $voucherTemplate->valid_until,
            'rfm_segment' => $voucherTemplate->rfm_segment,
            'title' => $voucherTemplate->title,
            'notes' => $voucherTemplate->notes,
        ]);

        if ($user->email) {
            try {
                \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\RfmVoucherMail($user, $voucher));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Gagal mengirim email voucher RFM ke {$user->email}: " . $e->getMessage());
            }
        }

        return back()->with('success', "Voucher {$voucherTemplate->title} berhasil diterbitkan untuk {$user->name}.");
    }
    /**
     * Issue a new personalized CRM voucher for a customer based on RFM insights.
     */
    // [POST] /admin/users/{user}/vouchers (admin.users.vouchers.store): terbitkan voucher custom langsung ke 1 pelanggan
    public function store(Request $request, User $user)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:vouchers,code',
            'discount_type' => 'required|in:percentage,fixed',
            'discount_value' => 'required|numeric|min:1',
            'min_purchase' => 'nullable|numeric|min:0',
            'valid_until' => 'required|date',
            'rfm_segment' => 'nullable|string|max:100',
            'title' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
        ]);

        $code = strtoupper(trim($validated['code']));

        $voucher = Voucher::create([
            'user_id' => $user->id,
            'code' => $code,
            'discount_type' => $validated['discount_type'],
            'discount_value' => (float) $validated['discount_value'],
            'min_purchase' => (float) ($validated['min_purchase'] ?? 0),
            'valid_until' => Carbon::parse($validated['valid_until'])->endOfDay(),
            'rfm_segment' => $validated['rfm_segment'] ?? null,
            'title' => $validated['title'] ?? ('Voucher CRM Segmen ' . ($validated['rfm_segment'] ?? 'Spesial')),
            'notes' => $validated['notes'] ?? null,
            'is_used' => false,
        ]);

        if ($user->email) {
            try {
                \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\RfmVoucherMail($user, $voucher));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Gagal mengirim email voucher CRM ke {$user->email}: " . $e->getMessage());
            }
        }

        return redirect()->back()->with('success', "Voucher {$voucher->code} berhasil diterbitkan untuk {$user->name}!");
    }

    /**
     * Delete an unused voucher.
     */
    // [DELETE] /admin/vouchers/{voucher} (admin.vouchers.destroy): hapus voucher pelanggan yang belum dipakai
    public function destroy(Voucher $voucher)
    {
        if ($voucher->is_used) {
            return redirect()->back()->with('error', 'Voucher yang sudah terpakai tidak dapat dihapus.');
        }

        $voucher->delete();

        return redirect()->back()->with('success', 'Voucher berhasil dibatalkan dan dihapus.');
    }

    // [DELETE] /admin/voucher-templates/{voucherTemplate} (admin.voucher-templates.destroy): hapus template voucher dari halaman Vouchers/Index.vue
    public function destroyTemplate(VoucherTemplate $voucherTemplate)
    {
        $voucherTemplate->delete();

        return back()->with('success', 'Template voucher berhasil dihapus.');
    }

    // [PUT] /admin/vouchers/criteria/{criterion} (admin.vouchers.criteria.update): ubah aturan ambang batas segmen di tabel 'rfm_segment_criteria'
    public function updateCriteria(Request $request, \App\Models\RfmSegmentCriterion $criterion)
    {
        $validated = $request->validate([
            'behavior_label' => 'required|string|max:255',
            'account_age_days' => 'nullable|integer|min:1',
            'inactive_days' => 'nullable|integer|min:1',
            'min_frequency' => 'nullable|integer|min:1',
            'min_monetary' => 'nullable|numeric|min:0',
            'description' => 'nullable|string|max:500',
            'crm_recommendation' => 'nullable|string|max:500',
        ]);

        $criterion->update($validated);

        return back()->with('success', "Kriteria & ambang batas untuk segmen {$criterion->segment_name} berhasil diperbarui di database.");
    }

    private function generateVoucherCode(VoucherTemplate $template, User $user): string
    {
        do {
            $code = "{$template->code_prefix}-{$user->id}-" . Str::upper(Str::random(6));
        } while (Voucher::where('code', $code)->exists());

        return $code;
    }
}
