<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendCrmSegmentCampaignJob;
use App\Models\User;
use App\Models\VoucherTemplate;
use App\Services\RfmService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

// Controller Kampanye CRM: mengatur pesan email per segmen RFM, melampirkan voucher, & dispatch pengiriman massal via Queue Job.
class CrmCampaignController extends Controller
{
    public function __construct(private RfmService $rfmService)
    {
    }

    // [GET] /admin/crm-campaigns (admin.crm-campaigns.index):
    // Mengambil aturan segmen dari 'rfm_segment_criteria', kelompokkan pelanggan via RfmService, & kirim ke Admin/CrmCampaigns/Index.vue
    public function index()
    {
        $now = Carbon::now('Asia/Jakarta');
        
        // 1. Fetch criteria and dynamic rayuan messages for all 6 segments
        $segmentsData = DB::table('rfm_segment_criteria')->orderBy('id')->get();

        // 2. Fetch customer distribution across segments
        $customers = User::where('is_admin', false)->with('orders')->get();
        $rfmAnalysis = $this->rfmService->analyzeUsers($customers, $now);

        // Group analyzed users by segment
        $groupedUsers = collect();
        foreach ($rfmAnalysis['users'] as $u) {
            $seg = $u['rfm']['segment'] ?? 'Belum Pernah Belanja';
            if (!$groupedUsers->has($seg)) {
                $groupedUsers->put($seg, collect());
            }
            $groupedUsers->get($seg)->push([
                'id' => $u['id'],
                'name' => $u['name'],
                'email' => $u['email'] ?? null,
                'phone' => $u['phone'] ?? null,
                'orders_count' => $u['orders_count'] ?? 0,
                'recency_days' => $u['rfm']['recency_days'] ?? null,
                'monetary_total' => $u['rfm']['monetary_total_spent'] ?? 0,
                'has_email' => !empty($u['email']),
            ]);
        }

        // 3. Fetch all active voucher templates
        $allTemplates = VoucherTemplate::where('valid_until', '>=', $now)
            ->orderBy('title')
            ->get();
        $voucherTemplatesGrouped = $allTemplates->groupBy('rfm_segment');

        $campaigns = $segmentsData->map(function ($item) use ($groupedUsers, $voucherTemplatesGrouped) {
            $usersInSegment = $groupedUsers->get($item->segment_name, collect());
            $customerCount = $usersInSegment->count();
            $emailCount = $usersInSegment->where('has_email', true)->count();
            $templates = $voucherTemplatesGrouped->get($item->segment_name, collect())->values();

            return [
                'id' => $item->id,
                'segment_name' => $item->segment_name,
                'behavior_label' => $item->behavior_label,
                'description' => $item->description,
                'badge_color' => $item->badge_color,
                'greeting_title' => $item->greeting_title,
                'crm_message' => $item->crm_message,
                'streak_label' => $item->streak_label,
                'icon_name' => $item->icon_name ?? 'Sparkles',
                'last_broadcast_at' => $item->last_broadcast_at,
                'customer_count' => $customerCount,
                'email_count' => $emailCount,
                'customers' => $usersInSegment->values(),
                'voucher_templates' => $templates,
            ];
        });

        $totalWithEmail = $customers->filter(fn ($c) => !empty($c->email))->count();

        return Inertia::render('Admin/CrmCampaigns/Index', [
            'campaigns' => $campaigns,
            'totalCustomers' => $customers->count(),
            'totalWithEmail' => $totalWithEmail,
            'allVoucherTemplates' => $allTemplates,
        ]);
    }

    // [PUT] /admin/crm-campaigns/{id} (admin.crm-campaigns.update): simpan perubahan teks pesan rayuan di tabel 'rfm_segment_criteria'
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'greeting_title' => 'required|string|max:255',
            'crm_message' => 'required|string|max:1000',
            'streak_label' => 'nullable|string|max:100',
            'icon_name' => 'nullable|string|max:50',
        ]);

        DB::table('rfm_segment_criteria')->where('id', $id)->update([
            ...$validated,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Pesan rayuan CRM untuk segmen berhasil diperbarui.');
    }

    // [POST] /admin/crm-campaigns/{id}/attach-voucher: ubah segmen template voucher agar ikut terkirim dalam kampanye segmen ini
    public function attachVoucher(Request $request, $id)
    {
        $validated = $request->validate([
            'voucher_template_id' => 'required|exists:voucher_templates,id',
        ]);

        $segmentCriteria = DB::table('rfm_segment_criteria')->where('id', $id)->first();
        if (!$segmentCriteria) {
            return back()->with('error', 'Segmen tidak ditemukan.');
        }

        $template = VoucherTemplate::findOrFail($validated['voucher_template_id']);
        $template->update([
            'rfm_segment' => $segmentCriteria->segment_name,
        ]);

        return back()->with('success', "Voucher '{$template->title}' berhasil dihubungkan ke segmen {$segmentCriteria->segment_name}.");
    }

    // [POST] /admin/crm-campaigns/{voucherTemplate}/detach-voucher: lepas keterkaitan template voucher dari segmen
    public function detachVoucher(Request $request, VoucherTemplate $voucherTemplate)
    {
        $oldSegment = $voucherTemplate->rfm_segment;
        $voucherTemplate->update([
            'rfm_segment' => 'Umum',
        ]);

        return back()->with('success', "Voucher '{$voucherTemplate->title}' berhasil dilepas dari segmen {$oldSegment}.");
    }

    // [POST] /admin/crm-campaigns/{id}/broadcast: antrekan pengiriman email ke semua pelanggan ber-email di 1 segmen (via SendCrmSegmentCampaignJob)
    public function broadcast(Request $request, $id)
    {
        $segmentCriteria = DB::table('rfm_segment_criteria')->where('id', $id)->first();
        if (!$segmentCriteria) {
            abort(404);
        }

        $now = Carbon::now('Asia/Jakarta');
        $customers = User::where('is_admin', false)->whereNotNull('email')->with('orders')->get();
        $rfmAnalysis = $this->rfmService->analyzeUsers($customers, $now);

        $targetUsers = $rfmAnalysis['users']->filter(function ($item) use ($segmentCriteria) {
            return ($item['rfm']['segment'] ?? null) === $segmentCriteria->segment_name;
        });

        $dispatchedCount = 0;
        foreach ($targetUsers as $record) {
            $userId = $record['id'];
            SendCrmSegmentCampaignJob::dispatch(
                $userId,
                $segmentCriteria->segment_name,
                $segmentCriteria->greeting_title ?? 'Ada Pesan Spesial Buat Kamu',
                $segmentCriteria->crm_message ?? 'Nikmati hidangan lezat Dova Kitchen hari ini!'
            );
            $dispatchedCount++;
        }

        DB::table('rfm_segment_criteria')->where('id', $id)->update([
            'last_broadcast_at' => now('Asia/Jakarta'),
        ]);

        return back()->with('success', "Kampanye email berhasil dijadwalkan ke {$dispatchedCount} pelanggan di antrean background worker.");
    }

    // [POST] /admin/crm-campaigns/broadcast-all: antrekan pengiriman email kampanye ke seluruh pelanggan ber-email di semua segmen
    public function broadcastAll(Request $request)
    {
        $now = Carbon::now('Asia/Jakarta');
        $segmentsData = DB::table('rfm_segment_criteria')->get()->keyBy('segment_name');
        $customers = User::where('is_admin', false)->whereNotNull('email')->with('orders')->get();
        $rfmAnalysis = $this->rfmService->analyzeUsers($customers, $now);

        $dispatchedCount = 0;
        foreach ($rfmAnalysis['users'] as $record) {
            $userId = $record['id'];
            $segmentName = $record['rfm']['segment'] ?? null;
            $criteria = $segmentsData->get($segmentName);

            if ($criteria) {
                SendCrmSegmentCampaignJob::dispatch(
                    $userId,
                    $segmentName,
                    $criteria->greeting_title ?? 'Ada Pesan Spesial Buat Kamu',
                    $criteria->crm_message ?? 'Nikmati hidangan lezat Dova Kitchen hari ini!'
                );
                $dispatchedCount++;
            }
        }

        DB::table('rfm_segment_criteria')->update([
            'last_broadcast_at' => now('Asia/Jakarta'),
        ]);

        return back()->with('success', "Total {$dispatchedCount} email kampanye berhasil dijadwalkan ke seluruh segmen di antrean background worker.");
    }

    // [POST] /admin/crm-campaigns/{id}/send-user/{user}: antrekan pengiriman email CRM ke 1 pelanggan spesifik
    public function sendToUser(Request $request, $id, User $user)
    {
        $segmentCriteria = DB::table('rfm_segment_criteria')->where('id', $id)->first();
        if (!$segmentCriteria) {
            return back()->with('error', 'Segmen tidak ditemukan.');
        }

        if (empty($user->email)) {
            return back()->with('error', "Pelanggan {$user->name} belum memiliki alamat email.");
        }

        SendCrmSegmentCampaignJob::dispatch(
            $user->id,
            $segmentCriteria->segment_name,
            $segmentCriteria->greeting_title ?? 'Ada Pesan Spesial Buat Kamu',
            $segmentCriteria->crm_message ?? 'Nikmati hidangan lezat Dova Kitchen hari ini!'
        );

        return back()->with('success', "Email rayuan CRM berhasil dijadwalkan dan dikirimkan ke {$user->name} ({$user->email}).");
    }
}
