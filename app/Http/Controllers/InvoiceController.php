<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Taxpayer;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class InvoiceController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'taxpayer_id'                   => 'required|exists:taxpayers,id',
            'invoice_type'                  => 'required|in:388,383,381,382',
            'invoice_subtype'                => 'required|in:standard,simplified',
            'invoice_date'                  => 'required|date_format:Y-m-d H:i:s',
            'due_date'                      => 'nullable|date_format:Y-m-d H:i:s|after:invoice_date',
            'customer_vat_number'           => 'nullable|required_if:invoice_subtype,standard|regex:/^\d{15}$/',
            'customer_name'                 => 'required|string|max:255',
            'customer_email'                => 'nullable|email',
            'customer_phone'                => 'nullable|string',
            'customer_city'                 => 'nullable|string|max:100',
            'customer_street'               => 'nullable|string|max:100',
            'customer_building_number'      => 'nullable|string|max:50',
            'customer_postal_code'          => 'nullable|string|max:10',
            'notes'                         => 'nullable|string',
            'items'                         => 'required|array|min:1',
            'items.*.description'           => 'required|string',
            'items.*.quantity'              => 'required|integer|min:1',
            'items.*.unit_price'            => 'required|numeric|min:0',
            'items.*.vat_rate'              => 'required|numeric|in:0,5,15',
            'items.*.tax_exemption_reason'  => 'nullable|string',
        ]);

        return DB::transaction(function () use ($validated) {
            $taxpayer = Taxpayer::findOrFail($validated['taxpayer_id']);

            // ── حساب الإجماليات ──────────────────────────────────────
            $subtotal   = 0;
            $vat_amount = 0;

            foreach ($validated['items'] as $item) {
                $line_amount = $item['quantity'] * $item['unit_price'];
                $subtotal   += $line_amount;
                $vat_amount += ($line_amount * $item['vat_rate']) / 100;
            }

            $invoice_number = $this->generateInvoiceNumber($taxpayer->id);

            $invoice = Invoice::create([
                'taxpayer_id'              => $validated['taxpayer_id'],
                'invoice_number'           => $invoice_number,
                'invoice_type'             => $validated['invoice_type'],
                'invoice_subtype'          => $validated['invoice_subtype'],
                'invoice_date'             => $validated['invoice_date'],
                'due_date'                 => $validated['due_date'] ?? null,
                'subtotal'                 => $subtotal,
                'vat_amount'               => $vat_amount,
                'total'                    => $subtotal + $vat_amount,
                'customer_vat_number'      => $validated['customer_vat_number'] ?? null,
                'customer_name'            => $validated['customer_name'],
                'customer_email'           => $validated['customer_email'] ?? null,
                'customer_phone'           => $validated['customer_phone'] ?? null,
                'customer_city'            => $validated['customer_city'] ?? null,
                'customer_street'          => $validated['customer_street'] ?? null,
                'customer_building_number' => $validated['customer_building_number'] ?? null,
                'customer_postal_code'     => $validated['customer_postal_code'] ?? null,
                'notes'                    => $validated['notes'] ?? null,
                'uuid'                     => (string) Str::uuid(),
                'status'                   => 'draft',
            ]);

            // ── إنشاء بنود الفاتورة ───────────────────────────────────
            foreach ($validated['items'] as $item) {
                $line_amount = $item['quantity'] * $item['unit_price'];
                $item_vat    = ($line_amount * $item['vat_rate']) / 100;

                InvoiceItem::create([
                    'invoice_id'           => $invoice->id,
                    'description'          => $item['description'],
                    'quantity'             => $item['quantity'],
                    'unit_price'           => $item['unit_price'],
                    'line_amount'          => $line_amount,
                    'vat_rate'             => $item['vat_rate'],
                    'vat_amount'           => $item_vat,
                    'tax_exemption_reason' => $item['tax_exemption_reason'] ?? null,
                ]);
            }

            // ── توليد الـ Hash ثم QR Code (يجب أن يكون الـ Hash أولاً) ──
            $this->generateInvoiceHash($invoice);
            $invoice->refresh(); // نجلب الـ hash المحفوظ قبل توليد QR
            $this->generateQRCode($invoice);

            return response()->json([
                'status'  => 'success',
                'message' => 'تم إنشاء الفاتورة بنجاح',
                'data'    => $this->formatInvoiceResponse($invoice->fresh('taxpayer', 'items')),
            ], 201);
        });
    }

    public function show($id): JsonResponse
    {
        $invoice = Invoice::with('taxpayer', 'items')->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data'   => $this->formatInvoiceResponse($invoice),
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);

        if ($invoice->status !== 'draft') {
            return response()->json([
                'status'  => 'error',
                'message' => 'لا يمكن تعديل فاتورة تم إرسالها',
            ], 422);
        }

        $validated = $request->validate([
            'invoice_date'             => 'date_format:Y-m-d H:i:s',
            'due_date'                 => 'nullable|date_format:Y-m-d H:i:s',
            'invoice_subtype'          => 'in:standard,simplified',
            'customer_name'            => 'string|max:255',
            'customer_vat_number'      => 'nullable|regex:/^\d{15}$/',
            'customer_email'           => 'nullable|email',
            'customer_phone'           => 'nullable|string',
            'customer_city'            => 'nullable|string|max:100',
            'customer_street'          => 'nullable|string|max:100',
            'customer_building_number' => 'nullable|string|max:50',
            'customer_postal_code'     => 'nullable|string|max:10',
            'notes'                    => 'nullable|string',
            'items'                    => 'array',
            'items.*.description'      => 'required_with:items|string',
            'items.*.quantity'         => 'required_with:items|integer|min:1',
            'items.*.unit_price'       => 'required_with:items|numeric|min:0',
            'items.*.vat_rate'         => 'required_with:items|numeric|in:0,5,15',
        ]);

        return DB::transaction(function () use ($invoice, $validated) {
            // نُحدِّث الحقول الأساسية فقط (بدون items)
            $invoice->update(collect($validated)->except('items')->toArray());

            // ── لو اتغيّر رقم المشتري الضريبي ولسه الفاتورة simplified، نرقّيها standard تلقائياً ──
            if (!empty($validated['customer_vat_number']) && $invoice->invoice_subtype === 'simplified') {
                $invoice->update(['invoice_subtype' => 'standard']);
            }

            if (isset($validated['items'])) {
                $invoice->items()->delete();

                $subtotal   = 0;
                $vat_amount = 0;

                foreach ($validated['items'] as $item) {
                    $line_amount = $item['quantity'] * $item['unit_price'];
                    $item_vat    = ($line_amount * $item['vat_rate']) / 100;
                    $subtotal   += $line_amount;
                    $vat_amount += $item_vat;

                    InvoiceItem::create([
                        'invoice_id'  => $invoice->id,
                        'description' => $item['description'],
                        'quantity'    => $item['quantity'],
                        'unit_price'  => $item['unit_price'],
                        'line_amount' => $line_amount,
                        'vat_rate'    => $item['vat_rate'],
                        'vat_amount'  => $item_vat,
                    ]);
                }

                $invoice->update([
                    'subtotal'   => $subtotal,
                    'vat_amount' => $vat_amount,
                    'total'      => $subtotal + $vat_amount,
                ]);
            }

            // نُعيد توليد الـ Hash والـ QR بعد أي تعديل
            $this->generateInvoiceHash($invoice);
            $invoice->refresh();
            $this->generateQRCode($invoice);

            return response()->json([
                'status'  => 'success',
                'message' => 'تم تحديث الفاتورة بنجاح',
                'data'    => $this->formatInvoiceResponse($invoice->fresh('taxpayer', 'items')),
            ]);
        });
    }

public function submit(Request $request, $id): JsonResponse
{
    // 1. جلب الفاتورة مع بيانات المكلف والبنود
    $invoice = Invoice::with('taxpayer', 'items')->findOrFail($id);

    if ($invoice->status !== 'draft') {
        return response()->json([
            'status' => 'error',
            'message' => 'هذه الفاتورة تم إرسالها مسبقاً أو ملغاة'
        ], 422);
    }

    // 2. توليد ملف الـ XML (الدالة التي كتبناها سابقاً)
    $xmlContent = $this->generateZatcaXml($invoice);

    // 3. تجهيز البيانات للإرسال للهيئة (تنسيق ZATCA Reporting API)
    $payload = [
        'invoiceHash' => $invoice->invoice_hash,
        'uuid'        => $invoice->uuid,
        'invoice'     => base64_encode($xmlContent), // تحويل الـ XML لـ Base64
    ];

    try {
        // 4. إرسال الطلب لـ ZATCA (باستخدام روابط الـ Sandbox للتجربة)
        $response = \Illuminate\Support\Facades\Http::withHeaders([
            'Accept'            => 'application/json',
            'Accept-Language'   => 'ar',
            'Authorization'     => 'Basic ' . base64_encode(env('ZATCA_API_KEY')), // تأكد من وضع المفتاح في .env
            'Clearance-Status'  => '0', // 0 للفاتورة المبسطة (Reporting)
        ])->post(env('ZATCA_API_URL') . '/invoices/reporting-single', $payload);

        // 5. معالجة رد الهيئة
        $result = $response->json();

        if ($response->successful() && ($result['reportingStatus'] ?? '') === 'REPORTED') {
            $invoice->update([
                'status' => 'submitted',
                'zatca_response' => json_encode($result) // حفظ الرد للرجوع إليه
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'تم قبول الفاتورة في منصة هيئة الزكاة',
                'zatca_info' => $result
            ]);
        } else {
            // في حال وجود أخطاء في الفاتورة (مثلاً خطأ في الحسابات أو الحقول)
            return response()->json([
                'status' => 'error',
                'message' => 'رفضت الهيئة الفاتورة بسبب أخطاء في البيانات',
                'errors' => $result['validationResults'] ?? $result
            ], 400);
        }

    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'تعذر الاتصال بخوادم الهيئة: ' . $e->getMessage()
        ], 500);
    }
}

    public function cancel($id): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);

        if (!in_array($invoice->status, ['draft', 'submitted'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'لا يمكن إلغاء هذه الفاتورة',
            ], 422);
        }

        $invoice->update(['status' => 'cancelled']);

        return response()->json([
            'status'  => 'success',
            'message' => 'تم إلغاء الفاتورة بنجاح',
            'data'    => $this->formatInvoiceResponse($invoice->fresh('taxpayer', 'items')),
        ]);
    }

    public function list(Request $request): JsonResponse
    {
        $query = Invoice::with('taxpayer', 'items');

        if ($request->filled('taxpayer_id')) {
            $query->where('taxpayer_id', $request->taxpayer_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('invoice_subtype')) {
            $query->where('invoice_subtype', $request->invoice_subtype);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('invoice_date', [
                $request->from_date . ' 00:00:00',
                $request->to_date   . ' 23:59:59',
            ]);
        }

        $invoices = $query->latest('invoice_date')->paginate($request->get('per_page', 15));

        return response()->json([
            'status' => 'success',
            'data'   => $invoices->map(fn ($invoice) => $this->formatInvoiceResponse($invoice)),
            'pagination' => [
                'total'        => $invoices->total(),
                'per_page'     => $invoices->perPage(),
                'current_page' => $invoices->currentPage(),
                'last_page'    => $invoices->lastPage(),
            ],
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────
    //  Private helpers
    // ──────────────────────────────────────────────────────────────────────

    private function generateInvoiceNumber(int $taxpayer_id): string
    {
        $count = Invoice::where('taxpayer_id', $taxpayer_id)->count() + 1;

        return date('Y')
            . str_pad($taxpayer_id, 5, '0', STR_PAD_LEFT)
            . str_pad($count,       6, '0', STR_PAD_LEFT);
    }

    /**
     * يُولِّد hash بصيغة SHA-256 ويحفظه في قاعدة البيانات.
     * يجب استدعاء هذه الدالة قبل generateQRCode().
     */
    private function generateInvoiceHash(Invoice $invoice): void
    {
        $hashString = implode('|', [
            $invoice->invoice_number,
            $invoice->invoice_date->format('Y-m-d\TH:i:s\Z'), // ISO-8601
            $invoice->taxpayer->vat_registration_number,
            number_format((float) $invoice->total,      2, '.', ''),
            number_format((float) $invoice->vat_amount, 2, '.', ''),
        ]);

        $invoice->update(['invoice_hash' => hash('sha256', $hashString)]);
    }

    /**
     * يُولِّد QR Code بتنسيق TLV المطلوب من هيئة الزكاة (ZATCA)
     * ثم يُرمِّزه بـ Base64 ويحفظه في قاعدة البيانات.
     *
     * ملاحظة هامة: هذا التنسيق (تاغات 1-6) متوافق مع Phase 1 فقط.
     * للتوافق مع Phase 2 لازم إضافة Tag 7 (ECDSA signature)، Tag 8
     * (ECDSA public key)، و Tag 9 (CA signature) بعد إتمام عملية
     * الـ Onboarding والحصول على شهادة الـ Compliance CSID من ZATCA.
     *
     * التاغات المطلوبة:
     *   01 - اسم المنشأة
     *   02 - رقم التسجيل الضريبي
     *   03 - تاريخ ووقت الفاتورة (ISO-8601)
     *   04 - الإجمالي شامل الضريبة
     *   05 - قيمة ضريبة القيمة المضافة
     *   06 - Hash الفاتورة (اختياري لـ B2C، إلزامي لـ B2B)
     */
    private function generateQRCode(Invoice $invoice): void
    {
        $fields = [
            1 => $invoice->taxpayer->establishment_name,
            2 => $invoice->taxpayer->vat_registration_number,
            3 => $invoice->invoice_date->format('Y-m-d\TH:i:s\Z'),
            4 => number_format((float) $invoice->total,      2, '.', ''),
            5 => number_format((float) $invoice->vat_amount, 2, '.', ''),
            6 => $invoice->invoice_hash,
        ];

        $tlv = '';
        foreach ($fields as $tag => $value) {
            $valueBytes = mb_convert_encoding((string) $value, 'UTF-8');
            $tlv .= chr($tag) . chr(strlen($valueBytes)) . $valueBytes;
        }

        $invoice->update(['qr_code' => base64_encode($tlv)]);
    }
    private function generateZatcaXml(Invoice $invoice): string
{
    $taxpayer = $invoice->taxpayer;
    $issueDate = $invoice->invoice_date->format('Y-m-d');
    $issueTime = $invoice->invoice_date->format('H:i:s');

    // بداية هيكل ملف الـ XML (UBL 2.1)
    $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2"></Invoice>');

    // معلومات الفاتورة الأساسية
    $xml->addChild('cbc:ProfileID', 'reporting:1.0');
    $xml->addChild('cbc:ID', $invoice->invoice_number);
    $xml->addChild('cbc:UUID', $invoice->uuid);
    $xml->addChild('cbc:IssueDate', $issueDate);
    $xml->addChild('cbc:IssueTime', $issueTime);

    // نوع الفاتورة: الكود الرقمي (388/383/381/382) + الـ name attribute
    // اللي بيحدد لـ ZATCA هل هي عادية (0100000) أم مبسطة (0200000)،
    // بناءً على invoice_subtype المخزّن فعلياً بدل ما تكون ثابتة دايماً.
    $invoiceType = $xml->addChild('cbc:InvoiceTypeCode', $invoice->invoice_type);
    $invoiceType->addAttribute(
        'name',
        $invoice->invoice_subtype === 'simplified' ? '0200000' : '0100000'
    );

    $xml->addChild('cbc:DocumentCurrencyCode', 'SAR');
    $xml->addChild('cbc:TaxCurrencyCode', 'SAR');

    // معلومات المورد (Taxpayer / AccountingSupplierParty)
    $supplier = $xml->addChild('cac:AccountingSupplierParty');
    $party = $supplier->addChild('cac:Party');
    
    $partyId = $party->addChild('cac:PartyIdentification');
    $partyId->addChild('cbc:ID', $taxpayer->vat_registration_number)->addAttribute('schemeID', 'CRN');

    $partyPostal = $party->addChild('cac:PostalAddress');
    $partyPostal->addChild('cbc:StreetName', $taxpayer->street);
    $partyPostal->addChild('cbc:BuildingNumber', $taxpayer->building_number);
    $partyPostal->addChild('cbc:CityName', $taxpayer->city);
    $partyPostal->addChild('cbc:PostalZone', $taxpayer->postal_code);
    $partyPostal->addChild('cbc:CountrySubentity', $taxpayer->city);
    $partyPostal->addChild('cac:Country')->addChild('cbc:IdentificationCode', 'SA');

    $partyTax = $party->addChild('cac:PartyTaxScheme');
    $partyTax->addChild('cbc:CompanyID', $taxpayer->vat_registration_number);
    $partyTax->addChild('cac:TaxScheme')->addChild('cbc:ID', 'VAT');

    $partyLegal = $party->addChild('cac:PartyLegalEntity');
    $partyLegal->addChild('cbc:RegistrationName', $taxpayer->establishment_name);

    // إجماليات الفاتورة (LegalMonetaryTotal)
    $monetaryTotal = $xml->addChild('cac:LegalMonetaryTotal');
    $monetaryTotal->addChild('cbc:LineExtensionAmount', number_format($invoice->subtotal, 2, '.', ''))->addAttribute('currencyID', 'SAR');
    $monetaryTotal->addChild('cbc:TaxExclusiveAmount', number_format($invoice->subtotal, 2, '.', ''))->addAttribute('currencyID', 'SAR');
    $monetaryTotal->addChild('cbc:TaxInclusiveAmount', number_format($invoice->total, 2, '.', ''))->addAttribute('currencyID', 'SAR');
    $monetaryTotal->addChild('cbc:PayableAmount', number_format($invoice->total, 2, '.', ''))->addAttribute('currencyID', 'SAR');

    // إضافة البنود (Invoice Lines)
    foreach ($invoice->items as $index => $item) {
        $line = $xml->addChild('cac:InvoiceLine');
        $line->addChild('cbc:ID', $index + 1);
        $line->addChild('cbc:InvoicedQuantity', $item->quantity)->addAttribute('unitCode', 'PCE');
        $line->addChild('cbc:LineExtensionAmount', number_format($item->line_amount, 2, '.', ''))->addAttribute('currencyID', 'SAR');
        
        $itemNode = $line->addChild('cac:Item');
        $itemNode->addChild('cbc:Name', $item->description);
        $taxScheme = $itemNode->addChild('cac:ClassifiedTaxCategory');
        $taxScheme->addChild('cbc:Percent', number_format($item->vat_rate, 2, '.', ''));
        $taxScheme->addChild('cac:TaxScheme')->addChild('cbc:ID', 'VAT');

        $price = $line->addChild('cac:Price');
        $price->addChild('cbc:PriceAmount', number_format($item->unit_price, 2, '.', ''))->addAttribute('currencyID', 'SAR');
    }

    return $xml->asXML();
}

    private function formatInvoiceResponse(Invoice $invoice): array
    {
        return [
            'id'              => $invoice->id,
            'invoice_number'  => $invoice->invoice_number,
            'uuid'            => $invoice->uuid,
            'invoice_type'    => $invoice->invoice_type,
            'invoice_subtype' => $invoice->invoice_subtype,
            'status'          => $invoice->status,
            'invoice_date'    => $invoice->invoice_date->format('Y-m-d H:i:s'),
            'due_date'        => $invoice->due_date?->format('Y-m-d H:i:s'),

            'taxpayer' => [
                'id'                      => $invoice->taxpayer->id,
                'vat_registration_number' => $invoice->taxpayer->vat_registration_number,
                'establishment_name'      => $invoice->taxpayer->establishment_name,
                'city'                    => $invoice->taxpayer->city,
                'phone'                   => $invoice->taxpayer->phone,
                'email'                   => $invoice->taxpayer->email,
            ],

            'customer' => [
                'vat_number'      => $invoice->customer_vat_number,
                'name'            => $invoice->customer_name,
                'email'           => $invoice->customer_email,
                'phone'           => $invoice->customer_phone,
                'city'            => $invoice->customer_city,
                'street'          => $invoice->customer_street,
                'building_number' => $invoice->customer_building_number,
                'postal_code'     => $invoice->customer_postal_code,
            ],

            'items' => $invoice->items->map(fn ($item) => [
                'id'                   => $item->id,
                'description'          => $item->description,
                'quantity'             => $item->quantity,
                'unit_price'           => $item->unit_price,
                'line_amount'          => $item->line_amount,
                'vat_rate'             => $item->vat_rate,
                'vat_amount'           => $item->vat_amount,
                'tax_exemption_reason' => $item->tax_exemption_reason,
            ]),

            'totals' => [
                'subtotal'   => $invoice->subtotal,
                'vat_amount' => $invoice->vat_amount,
                'total'      => $invoice->total,
            ],

            'notes'        => $invoice->notes,
            'invoice_hash' => $invoice->invoice_hash,
            'qr_code'      => $invoice->qr_code,
            'created_at'   => $invoice->created_at->format('Y-m-d H:i:s'),
            'updated_at'   => $invoice->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
