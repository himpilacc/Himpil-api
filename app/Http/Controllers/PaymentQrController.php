<?php

namespace App\Http\Controllers;

use App\Models\PaymentQr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentQrController extends Controller
{
    private const MAX_BYTES = 307200; // 300 KB

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->role === 'admin', 403, 'Admin only');
    }

    private function shape(PaymentQr $q, bool $withImage = false): array
    {
        $a = [
            'id' => $q->id,
            'label' => $q->label,
            'isActive' => (bool) $q->is_active,
            'uploadedBy' => $q->uploader?->name,
            'createdAt' => $q->created_at->getTimestamp() * 1000,
        ];
        if (isset($q->payments_count)) {
            $a['payments'] = (int) $q->payments_count;
        }
        if ($withImage) {
            $a['image'] = 'data:'.$q->mime.';base64,'.$q->image;
        }

        return $a;
    }

    // The QR in use right now. Staff need it at the payment step.
    public function active()
    {
        $q = PaymentQr::with('uploader')->where('is_active', true)->first();

        return $q ? $this->shape($q, true) : response()->json(null);
    }

    // History of every QR, newest first, without the pictures (they are big)
    public function index(Request $request)
    {
        $this->adminOnly($request);

        return PaymentQr::with('uploader')
            ->select(['id', 'label', 'mime', 'is_active', 'uploaded_by', 'created_at'])
            ->withCount('payments')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PaymentQr $q) => $this->shape($q));
    }

    // One QR with its picture, to look at an older one
    public function show(PaymentQr $paymentQr, Request $request)
    {
        $this->adminOnly($request);

        return $this->shape($paymentQr->load('uploader'), true);
    }

    // Save a new QR and start using it. The old one stays in the history.
    public function store(Request $request)
    {
        $this->adminOnly($request);

        $d = $request->validate([
            'label' => 'required|string|min:2|max:60',
            'image' => 'required|string|max:450000',
        ]);

        if (! preg_match('#^data:(image/(?:png|jpeg|webp));base64,#', substr($d['image'], 0, 40), $m)) {
            abort(422, 'Upload a PNG, JPG or WebP picture');
        }
        $bin = base64_decode(substr($d['image'], strlen($m[0])), true);
        abort_if($bin === false || $bin === '', 422, 'The picture could not be read');
        abort_if(strlen($bin) > self::MAX_BYTES, 422, 'The picture is too big. Use one under 300 KB');

        $info = @getimagesizefromstring($bin);
        abort_if(
            $info === false || ! in_array($info['mime'], ['image/png', 'image/jpeg', 'image/webp'], true),
            422,
            'That file is not a valid picture'
        );

        $qr = DB::transaction(function () use ($d, $info, $bin, $request) {
            PaymentQr::where('is_active', true)->update(['is_active' => false]);

            return PaymentQr::create([
                'label' => trim($d['label']),
                'mime' => $info['mime'],
                'image' => base64_encode($bin),
                'is_active' => true,
                'uploaded_by' => $request->user()->id,
            ]);
        });

        return response()->json($this->shape($qr->load('uploader')), 201);
    }

    // Go back to an older QR
    public function activate(PaymentQr $paymentQr, Request $request)
    {
        $this->adminOnly($request);

        DB::transaction(function () use ($paymentQr) {
            PaymentQr::where('is_active', true)->where('id', '!=', $paymentQr->id)->update(['is_active' => false]);
            $paymentQr->update(['is_active' => true]);
        });

        return response()->noContent();
    }
}
