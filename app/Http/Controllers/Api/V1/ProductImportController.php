<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ProductsCsvImport;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;
class ProductImportController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
       $v = Validator::make($request->all(), [
            'file' => 'required|file|mimes:csv,txt,xls,xlsx|max:5120',
        ], [
            'file.required' => 'Please upload the CSV file.',
            'file.mimes'    => 'File must be a CSV/Excel file.',
            'file.max'      => 'Max file size is 5MB.',
        ]);

        if ($v->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation errors',
                'errors' => $v->errors()
            ], 422);
        }

        $import = new ProductsCsvImport;

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            // This only triggers for built-in import validation - we handle row errors ourselves
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Import failed: '.$e->getMessage()
            ], 500);
        }

        // Build response summary
        return response()->json([
            'status' => true,
            'message' => 'Import finished',
            'imported_products' => $import->getImportedProductsCount(),
            'imported_variants' => $import->getImportedVariantsCount(),
            'errors' => $import->getErrors() // row-wise errors
        ], 200);
    }
    

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
