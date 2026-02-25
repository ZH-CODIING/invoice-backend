<?php

namespace App\Http\Controllers;

use App\Models\Taxpayer;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TaxpayerController extends Controller
{
    /**
     * عرض قائمة بكل المكلفين
     */
    public function index(): JsonResponse
    {
        $taxpayers = Taxpayer::all();
        return response()->json([
            'status' => 'success',
            'data' => $taxpayers
        ]);
    }
    
    /**
     * حذف مكلف من قاعدة البيانات
     */
    public function destroy($id): JsonResponse
    {
        // البحث عن المكلف أو إرجاع خطأ 404 إذا لم يوجد
        $taxpayer = Taxpayer::findOrFail($id);
        
        // تنفيذ عملية الحذف
        $taxpayer->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'تم حذف المكلف بنجاح'
        ], 200);
    }
    
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'vat_registration_number' => 'required|unique:taxpayers|regex:/^\d{15}$/',
            'establishment_name' => 'required|string|max:255',
            'establishment_name_en' => 'nullable|string|max:255',
            'city' => 'required|string|max:100',
            'street' => 'required|string|max:100',
            'building_number' => 'required|string|max:50',
            'postal_code' => 'required|string|max:10',
            'phone' => ['required', 'string', 'regex:/^(\+966|0)[0-9]{9}$/'],
            'email' => 'required|email',
            'industry_classification_code' => 'required|string|max:10'
        ]);

        $taxpayer = Taxpayer::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'تم إنشاء المكلف بنجاح',
            'data' => $taxpayer
        ], 201);
    }

    public function show($id): JsonResponse
    {
        $taxpayer = Taxpayer::findOrFail($id);
        return response()->json(['status' => 'success', 'data' => $taxpayer]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $taxpayer = Taxpayer::findOrFail($id);

        $validated = $request->validate([
            'establishment_name' => 'string|max:255',
            'establishment_name_en' => 'nullable|string|max:255',
            'city' => 'string|max:100',
            'street' => 'string|max:100',
            'building_number' => 'string|max:50',
            'postal_code' => 'string|max:10',
            'phone' => 'string|regex:/^(\+966|0)[0-9]{9}$/',
            'email' => 'email',
            'industry_classification_code' => 'string|max:10'
        ]);

        $taxpayer->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'تم تحديث المكلف بنجاح',
            'data' => $taxpayer
        ]);
    }
}